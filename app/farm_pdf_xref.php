<?php
declare(strict_types=1);

// PDF editors append changed objects, leaving the old bytes intact. Only entries
// reachable through the final cross-reference chain describe the current drawing.
function farm_pdf_revised(string $data): bool
{
    return substr_count($data,'startxref')>1 || (str_contains($data,'startxref') && preg_match('~/Prev\s+\d+\b~',$data));
}

// Offsets are positive, compressed objects point to their negative container ID.
// Keep zero entries too: a freed object must mask its previous definition.
function farm_pdf_xref_stream(string $dict, string $bytes): array
{
    if (!preg_match('~/W\s*\[\s*([01])\s+([1-4])\s+([0-4])\s*\]~',$dict,$w)
        || !preg_match('~/Size\s+(\d{1,9})\b~',$dict,$size)) return [];
    $ranges = [0,(int)$size[1]];
    if (str_contains($dict,'/Index')) {
        if (!preg_match('~/Index\s*\[([\s\d]{1,4096})\]~',$dict,$m)) return [];
        $ranges = array_map('intval',preg_split('/\s+/',trim($m[1])));
        if (count($ranges)%2) return [];
    }
    if (str_contains($dict,'/Filter')) {
        if (!preg_match('~/Filter\s*(?:/FlateDecode\b|\[\s*/FlateDecode\s*\])~',$dict)) return [];
        $bytes = @gzuncompress($bytes,20480);
        if ($bytes===false) return [];
    }
    $width = $w[1]+$w[2]+$w[3];
    $png = preg_match('~/Predictor\s+1[025]\b~',$dict);
    if ($png && (!preg_match('~/Columns\s+(\d+)\b~',$dict,$m) || (int)$m[1]!==$width)) return [];
    if (!$png && str_contains($dict,'/Predictor') && !preg_match('~/Predictor\s+1\b~',$dict)) return [];
    $prior = array_fill(0,$width,0);
    $index = [];
    $pos = 0;
    for ($i=0;$i<count($ranges);$i+=2) {
        $n = $ranges[$i+1];
        if ($n<=0 || count($index)+$n>2048 || $pos+$n*($width+$png)>strlen($bytes)) return [];
        for ($k=0;$k<$n;$k++) {
            $id = $ranges[$i]+$k;
            if (isset($index[$id])) return [];
            $filter = $png ? ord($bytes[$pos++]) : 0;
            if ($filter!==0 && $filter!==2) return [];
            $fields = [1=>1,2=>0,3=>0];
            $column = 0;
            for ($field=1;$field<=3;$field++) {
                if (!$w[$field]) continue;
                $fields[$field] = 0;
                for ($j=0;$j<$w[$field];$j++,$column++) {
                    $value = ord($bytes[$pos++]) + ($filter===2 ? $prior[$column] : 0);
                    $prior[$column] = $value & 255;
                    $fields[$field] = ($fields[$field]<<8) + $prior[$column];
                }
            }
            $index[$id] = match ($fields[1]) {
                1 => $fields[3]===0 ? $fields[2] : 0,
                2 => -$fields[2],
                default => 0,
            };
        }
    }
    return $pos===strlen($bytes) ? $index : [];
}

function farm_pdf_revision_index(string $data): array
{
    if (!preg_match('~startxref\s+(\d{1,8})\s+%%EOF\s*\z~',substr($data,-2048),$m)) return [];
    $offset = (int)$m[1];
    $visited = $index = [];
    $root = null;
    while (true) {
        if (!$offset || $offset>=strlen($data) || isset($visited[$offset]) || count($visited)>=64) return [];
        $visited[$offset] = true;
        $entries = [];
        if (preg_match('~\Gxref\s+~',$data,$header,0,$offset)) {
            $pos = $offset+strlen($header[0]);
            while (preg_match('~\G(\d{1,9})\s+(\d{1,5})\s+~',$data,$range,0,$pos)) {
                $pos += strlen($range[0]);
                if (!(int)$range[2] || count($entries)+$range[2]>2048) return [];
                for ($i=0;$i<$range[2];$i++) {
                    if (!preg_match('~\G(\d{10})\s+(\d{5})\s+([nf])\s+~',$data,$row,0,$pos)) return [];
                    $pos += strlen($row[0]);
                    $id = $range[1]+$i;
                    if (isset($entries[$id])) return [];
                    $entries[$id] = $row[3]==='n' && (int)$row[2]===0 ? (int)$row[1] : 0;
                }
            }
            if (!preg_match('~\Atrailer\s*(<<.{0,8000}?>>)\s*startxref~s',substr($data,$pos,8192),$m)) return [];
            $dict = $m[1];
        } else {
            if (!preg_match('~\A\d+\s+0\s+obj\s*(<<.{0,8000}?>>)\s*stream(?:\r\n|\r|\n)~s',substr($data,$offset,8192),$header)
                || !preg_match('~/Type\s*/XRef\b~',$header[1]) || !preg_match('~/Length\s+(\d{1,5})\b~',$header[1],$m)) return [];
            $dict = $header[1];
            $entries = farm_pdf_xref_stream($dict,substr($data,$offset+strlen($header[0]),(int)$m[1]));
        }
        if (!$entries || preg_match('~/(?:Encrypt|XRefStm)\b~',$dict)) return [];
        // Newer entries win, even for linearized PDFs whose base /Prev points forward.
        $index += $entries;
        if (count($index)>2048) return [];
        if ($root===null && preg_match('~/Root\s+(\d+)\s+0\s+R\b~',$dict,$m)) $root = (int)$m[1];
        if (!preg_match('~/Prev\b~',$dict)) break;
        if (!preg_match('~/Prev\s+(\d{1,8})\b~',$dict,$m)) return [];
        $offset = (int)$m[1];
    }
    return $root ? [$index,$root] : [];
}
