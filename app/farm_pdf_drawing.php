<?php
declare(strict_types=1);
require_once __DIR__.'/farm_pdf_xref.php';

// The single-page exporter produces direct page dictionaries or stores them in ObjStm.
// Read only page references and bounded text content. No forms, attachments or external files.
function farm_pdf_page_objects(string $dict, string $decoded, int $container, ?array $index): array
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
        $id = (int)$pairs[$i-1];
        if ($index!==null && ($index[$id]??0)!==-$container) continue;
        $object = substr($decoded,$from,$end-$from);
        if (preg_match('~/Type\s*/(?:Pages?|Catalog)\b~',$object)) $pages[$id] = $object;
    }
    return $pages;
}

// Unreferenced pages can survive a save too. Resolve the page tree from the
// current catalog in reading order, including master plans with table pages.
function farm_pdf_active_pages(array $objects, ?int $root): array
{
    if ($root===null) {
        $pages = array_filter($objects,fn($s)=>preg_match('~/Type\s*/Page\b~',$s));
        return count($pages)===1 ? array_values($pages) : [];
    }
    if (!preg_match('~/Pages\s+(\d+)\s+0\s+R\b~',$objects[$root]??'',$m)) return [];
    $queue = [(int)$m[1]];
    $pages = $seen = [];
    while ($queue) {
        $id = array_shift($queue);
        if (isset($seen[$id]) || count($seen)>=64) return [];
        $seen[$id] = true;
        $node = $objects[$id]??'';
        if (preg_match('~/Type\s*/Page\b~',$node)) {
            $pages[] = $node;
            continue;
        }
        if (!preg_match('~/Type\s*/Pages\b~',$node)
            || !preg_match('~/Kids\s*\[\s*((?:\d{1,9}\s+0\s+R\s*){1,32})\]~',$node,$m)) return [];
        preg_match_all('~(\d+)\s+0\s+R~',$m[1],$kids);
        array_unshift($queue,...array_map('intval',$kids[1]));
    }
    return $pages;
}

function farm_pdf_drawing_pages(string $data): array
{
    $index = $root = null;
    if (farm_pdf_revised($data)) {
        $revision = farm_pdf_revision_index($data);
        if (!$revision) return [];
        [$index,$root] = $revision;
    }
    $offset = $count = $expanded = 0;
    $pages = $streams = $seen = [];
    while (preg_match('~(?:\A|[\r\n])(\d{1,9})\s+0\s+obj\b\s*~',$data,$header,PREG_OFFSET_CAPTURE,$offset)) {
        $id = (int)$header[1][0];
        $offset = $header[0][1]+strlen($header[0][0]);
        if ($index!==null && ($index[$id]??0)!==$header[1][1]) continue;
        if (++$count>512 || isset($seen[$id])) return [];
        $seen[$id] = true;
        $prefix = substr($data,$offset,8192);
        if (!preg_match('~\A(<<.{0,8000}?>>)\s*(endobj\b|stream(?:\r\n|\r|\n))~s',$prefix,$obj)) continue;
        $dict = $obj[1];
        $offset += strlen($obj[0]);
        if ($obj[2]==='endobj') {
            if (preg_match('~/Type\s*/(?:Pages?|Catalog)\b~',$dict)) $pages[$id] = $dict;
            continue;
        }
        if (!preg_match('~/Length\s+(\d{1,8})\b(?!\s+\d+\s+R)~',$dict,$length)) return [];
        $n = (int)$length[1];
        $start = $offset;
        $offset += $n;
        if ($offset>strlen($data) || !preg_match('~\A\s*endstream\s+endobj\b~',substr($data,$offset,64))) return [];
        if ($n>262144 || preg_match('~/(?:DecodeParms|Subtype|Length1|F)\b~',$dict)) continue;
        $flate = preg_match('~/Filter\s*(?:/FlateDecode\b|\[\s*/FlateDecode\s*\])~',$dict);
        $ascii85 = preg_match('~/Filter\s*\[\s*/ASCII85Decode\s*/FlateDecode\s*\]~',$dict);
        if (!$flate && !$ascii85 && str_contains($dict,'/Filter')) continue;
        if (preg_match('~/Type\s*/ObjStm\b~',$dict)) {
            $bytes = substr($data,$start,$n);
            $decoded = $flate ? @gzuncompress($bytes,262144) : $bytes;
            if ($decoded===false || ($expanded+=strlen($decoded))>1048576) return [];
            $pages += farm_pdf_page_objects($dict,$decoded,$id,$index);
        } elseif (!str_contains($dict,'/Type')) {
            $streams[$id] = [$start,$n,$flate,$ascii85];
        }
    }
    $decoded = [];
    foreach (farm_pdf_active_pages($pages,$root) as $active) {
        $page = farm_pdf_contents($active,$streams,$data);
        if ($page==='' || count($decoded)>=32 || ($expanded+=strlen($page))>2097152) return [];
        $decoded[] = $page;
    }
    return $decoded;
}

function farm_pdf_contents(string $active, array $streams, string $data): string
{
    if (!preg_match('~/Contents\s*(\[[\s\dR]{1,1024}\]|\d{1,9}\s+0\s+R\b)~',$active,$contents)) return '';
    $refs = trim($contents[1],"[] \t\r\n");
    if (!preg_match('~\A(?:\d{1,9}\s+0\s+R\s*){1,32}\z~',$refs)) return '';
    preg_match_all('~(\d+)\s+0\s+R~',$refs,$matches);
    $page = '';
    // Concatenate exactly, even if a stream ends in the middle of a plant label.
    foreach ($matches[1] as $id) {
        if (!isset($streams[$id])) return '';
        [$start,$n,$flate,$ascii85] = $streams[$id];
        $bytes = substr($data,$start,$n);
        $part = $ascii85 ? farm_pdf_decode($bytes) : ($flate ? @gzuncompress($bytes,262144) : $bytes);
        if ($part===false || ($ascii85 && $part==='') || strlen($page)+strlen($part)>524288) return '';
        $page .= $part;
        unset($streams[$id]);
    }
    return str_replace(["\r\n","\r"],"\n",$page);
}

function farm_pdf_drawing(string $data): string
{
    $pages = farm_pdf_drawing_pages($data);
    return count($pages)===1 ? $pages[0] : '';
}
