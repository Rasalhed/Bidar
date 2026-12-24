<?php
declare(strict_types=1);

// The single-page exporter produces direct page dictionaries or stores them in ObjStm.
// Read only page references and bounded text content. No forms, attachments or external files.
function farm_pdf_page_objects(string $dict, string $decoded): array
{
    if (!preg_match('~/First\s+(\d{1,6})\b~',$dict,$first) || !preg_match('~/N\s+(\d{1,4})\b~',$dict,$size)) return [];
    $start = (int)$first[1];
    $count = (int)$size[1];
    if (!$count || $count>256 || $start>8192 || $start>=strlen($decoded)) return [];
    $pairs = preg_split('/\s+/',trim(substr($decoded,0,$start)));
    if (count($pairs)!==2*$count || !ctype_digit(implode('',$pairs))) return [];
    $pages = [];
    for ($i=1;$i<2*$count;$i+=2) {
        $from = $start + (int)$pairs[$i];
        $end = isset($pairs[$i+2]) ? $start+(int)$pairs[$i+2] : strlen($decoded);
        if ($end<=$from || $end>strlen($decoded)) return [];
        $object = substr($decoded,$from,$end-$from);
        if (preg_match('~/Type\s*/Page\b~',$object)) $pages[] = $object;
    }
    return $pages;
}

function farm_pdf_drawing(string $data): string
{
    // This is a narrow reader for a single physical plan. Reject ambiguous or unsupported files.
    $offset = $count = $expanded = 0;
    $pages = $streams = $seen = [];
    while (preg_match('~(?:\A|[\r\n])(\d{1,9})\s+0\s+obj\b\s*~',$data,$header,PREG_OFFSET_CAPTURE,$offset)) {
        $id = (int)$header[1][0];
        if (++$count>512 || isset($seen[$id])) return '';
        $seen[$id] = true;
        $offset = $header[0][1]+strlen($header[0][0]);
        $prefix = substr($data,$offset,8192);
        if (!preg_match('~\A(<<.{0,8000}?>>)\s*(endobj\b|stream(?:\r\n|\r|\n))~s',$prefix,$obj)) continue;
        $dict = $obj[1];
        $offset += strlen($obj[0]);
        if ($obj[2]==='endobj') {
            if (preg_match('~/Type\s*/Page\b~',$dict)) $pages[] = $dict;
            continue;
        }
        if (!preg_match('~/Length\s+(\d{1,8})\b(?!\s+\d+\s+R)~',$dict,$length)) return '';
        $n = (int)$length[1];
        $start = $offset;
        $offset += $n;
        if ($offset>strlen($data) || !preg_match('~\A\s*endstream\s+endobj\b~',substr($data,$offset,64))) return '';
        if ($n>262144 || preg_match('~/(?:DecodeParms|Subtype|Length1|F)\b~',$dict)) continue;
        $flate = preg_match('~/Filter\s*(?:/FlateDecode\b|\[\s*/FlateDecode\s*\])~',$dict);
        if (!$flate && str_contains($dict,'/Filter')) continue;
        if (preg_match('~/Type\s*/ObjStm\b~',$dict)) {
            $bytes = substr($data,$start,$n);
            $decoded = $flate ? @gzuncompress($bytes,262144) : $bytes;
            if ($decoded===false || ($expanded+=strlen($decoded))>1048576) return '';
            array_push($pages,...farm_pdf_page_objects($dict,$decoded));
        } elseif (!str_contains($dict,'/Type')) {
            $streams[$id] = [$start,$n,$flate];
        }
    }
    if (count($pages)!==1 || !preg_match('~/Contents\s*(\[[\s\dR]{1,1024}\]|\d{1,9}\s+0\s+R\b)~',$pages[0],$contents)) return '';
    $refs = trim($contents[1],"[] \t\r\n");
    if (!preg_match('~\A(?:\d{1,9}\s+0\s+R\s*){1,32}\z~',$refs)) return '';
    preg_match_all('~(\d+)\s+0\s+R~',$refs,$matches);
    $page = '';
    // Concatenate exactly, even if a stream ends in the middle of a plant label.
    foreach ($matches[1] as $id) {
        if (!isset($streams[$id])) return '';
        [$start,$n,$flate] = $streams[$id];
        $bytes = substr($data,$start,$n);
        $part = $flate ? @gzuncompress($bytes,262144) : $bytes;
        if ($part===false || strlen($page)+strlen($part)>524288) return '';
        $page .= $part;
        unset($streams[$id]);
    }
    return str_replace(["\r\n","\r"],"\n",$page);
}
