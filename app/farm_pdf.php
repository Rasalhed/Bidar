<?php
declare(strict_types=1);

require_once __DIR__.'/farm_pdf_layout.php';
require_once __DIR__.'/farm_pdf_drawing.php';

/**
 * Read text tables and positioned labels in Bidar plant-map exports. Never execute PDF
 * instructions, follow links, unpack files to disk or trust file names.
 * Other PDF diagrams remain available to the ordinary drawing importer.
 */
function farm_pdf_check(bool $condition): void
{
    garden_require($condition, L(
        'تعذّرت مطابقة أجزاء المخطط أو خلاياه. أرفق ملف PDF الكامل أو جميع أجزائه في ملف ZIP أو استخدم ملف JSON.',
        'The plan parts or cells could not be verified. Use the full PDF, a ZIP of all parts, or the JSON inventory.'
    ));
}

// PDF ASCII85 groups are big-endian. A final short group is padded with "u".
function farm_pdf_decode(string $stream): string
{
    $stream = preg_replace('/\s+/', '', $stream);
    if (!str_ends_with($stream, '~>')) return '';
    $bytes = '';
    $value = $digits = 0;
    $size = strlen($stream) - 2;
    for ($i = 0; $i < $size; $i++) {
        if ($stream[$i] === 'z' && !$digits) {
            $bytes .= "\0\0\0\0";
            continue;
        }
        $digit = ord($stream[$i]) - 33;
        if ($digit < 0 || $digit > 84) return '';
        $value = $value * 85 + $digit;
        if (++$digits === 5) {
            if ($value > 0xffffffff) return '';
            $bytes .= pack('N', $value);
            $value = $digits = 0;
        }
    }
    if ($digits === 1) return '';
    if ($digits) {
        for ($j = $digits; $j < 5; $j++) $value = $value * 85 + 84;
        if ($value > 0xffffffff) return '';
        $bytes .= substr(pack('N', $value), 0, $digits - 1);
    }
    return @gzuncompress($bytes, 131072) ?: '';
}

/** Require the listed cell and plant ID to agree with the drawn grid. */
function farm_pdf_table(string $page): array
{
    preg_match_all('/\(([^()\r\n]{1,255})\)\s*Tj\b/', $page, $tokens);
    $text = array_map(static fn($s) => trim(preg_replace('/\s+/', ' ', $s)), $tokens[1]);
    $start = array_search('CELL', $text, true);
    farm_pdf_check($start !== false && ($text[$start+1] ?? '') === 'PLANT LABEL / ID, NAME, RECORDED AGE'
        && ($text[$start+2] ?? '') === 'QTY'
        && preg_match('/^(.+?)\s*\/\s*BIDAR PLANT MAP PART (\d{1,2}) OF (\d{1,2})$/D', $text[0], $part)
        && preg_match('/^([1-9]\d{0,3}) individual plants?$/D', $text[2] ?? '', $count));
    $n = (int)$count[1];
    farm_pdf_check((int)$part[2] >= 1 && (int)$part[2] <= (int)$part[3] && (int)$part[3] <= 16
        && $n <= 1000 && count($text) === $start + 3 + 3 * $n);
    $grid = [];
    for ($i = 0; $i < $start; ++$i) {
        if (preg_match('/^[A-Z][1-9][0-9]?$/D', $text[$i])) {
            farm_pdf_check(!isset($grid[$text[$i]]));
            $grid[$text[$i]] = $text[$i+1];
        }
    }
    $rows = [];
    for ($i = $start + 3; $i < count($text); $i += 3) {
        [$cell, $label, $qty] = array_slice($text, $i, 3);
        farm_pdf_check($qty === '1' && preg_match("/^([A-Za-z0-9][A-Za-z0-9._-]{0,59}) ([A-Za-z0-9 .,'-]{1,120}) ([0-9]{1,4})y$/D", $label, $plant)
            && ($grid[$cell] ?? null) === $plant[1]);
        unset($grid[$cell]);
        $rows[] = ['kind'=>'plant', 'ref'=>$plant[1], 'name_en'=>$plant[2], 'age'=>$plant[3] . ($plant[3] === '1' ? ' year' : ' years'),
            'qty'=>1, 'cell'=>$cell];
    }
    farm_pdf_check(!$grid);
    return [$part[1], (int)$part[2], (int)$part[3], $rows];
}

// Original exports use one ASCII85/Flate stream per table or cover. Never
// scan old streams from incremental saves, even inside a ZIP of map parts.
function farm_pdf_export_pages(string $data): array
{
    if (farm_pdf_revised($data)) return farm_pdf_drawing_pages($data);
    $pages = [];
    $offset = 0;
    $filter = '#/Filter\s*\[\s*/ASCII85Decode\s*/FlateDecode\s*\]\s*/Length\s+(\d{1,8})\s*>>\s*stream\r?\n#';
    while (preg_match($filter, $data, $match, PREG_OFFSET_CAPTURE, $offset)) {
        $start = $match[0][1] + strlen($match[0][0]);
        $length = (int)$match[1][0];
        $offset = $start + $length;
        if ($length>65536 || $offset>strlen($data) || count($pages)>=32) return [];
        $pages[] = farm_pdf_decode(substr($data,$start,$length));
    }
    if (!$pages) return farm_pdf_drawing_pages($data);
    return $pages;
}

/** A single standalone PDF may be one part. A bundle must contain every part once. */
function farm_pdf_read(array $files, bool $bundle, bool $physical = false, ?array &$coverage = null): array
{
    $parts = [];
    $layout = null;
    $title = $total = null;
    $streams = $expanded = 0;
    foreach ($files as $data) {
        farm_pdf_check(strlen($data) <= 5000000 && str_starts_with($data, '%PDF-') && str_contains(substr($data,-2048), '%%EOF'));
        $before = count($parts);
        $pages = farm_pdf_export_pages($data);
        foreach ($pages as $page) {
            farm_pdf_check(++$streams <= 32);
            $expanded += strlen($page);
            farm_pdf_check($expanded <= 2097152);
            $table = str_contains($page,'BIDAR PLANT MAP') || str_contains($page,'RECORDED AGE');
            if ($physical && !$table && (count($pages)===1 || (str_contains($page,'Physical layout') && str_contains($page,'planting position')))) {
                farm_pdf_check($layout === null);
                $layout = $page;
                continue;
            }
            if (!$table) continue;
            [$name,$number,$declared,$rows] = farm_pdf_table($page);
            $title ??= $name;
            $total ??= $declared;
            farm_pdf_check($name === $title && $declared === $total && !isset($parts[$number]));
            $parts[$number] = $rows;
        }
        if ($bundle) farm_pdf_check(count($parts) > $before);
    }
    if (!$bundle && !$parts) {
        if (!$physical || count($files)!==1) return [];
        return $layout===null ? [] : farm_pdf_layout($layout,null,[]);
    }
    farm_pdf_check(count($parts) === $total || (!$bundle && $streams === 1));
    ksort($parts);
    $coverage = ['title'=>$title,'total'=>$total,'parts'=>array_keys($parts)];
    $result = array_merge(...array_values($parts));
    farm_pdf_check(count($result) <= 1000 && count(array_unique(array_column($result,'cell'))) === count($result)
        && count(array_unique(array_map('strtolower', array_column($result,'ref')))) === count($result));
    return $layout === null ? $result : farm_pdf_layout($layout,$title,$result);
}

// The master file can include a physical arrangement in addition to editable cells.
function farm_pdf_records(string $data, ?array &$coverage = null): array
{
    $coverage = null;
    return farm_pdf_read([$data], false, true, $coverage);
}

function farm_pdf_rows(string $data): array
{
    return farm_pdf_read([$data], false);
}

function farm_zip_rows(string $tmp): array
{
    garden_require(class_exists('ZipArchive'), L('استخدم ملف PDF الكامل أو ملف JSON. فتح ZIP غير متاح حالياً.',
        'ZIP support is unavailable. Choose the full PDF or JSON inventory.'));
    $zip = new ZipArchive();
    farm_pdf_check(filesize($tmp) <= 5000000 && @$zip->open($tmp, ZipArchive::CHECKCONS | ZipArchive::RDONLY) === true);
    try {
        farm_pdf_check($zip->numFiles > 0 && $zip->numFiles <= 24);
        $remaining = 5000000;
        $files = [];
        for ($i = 0; $i < $zip->numFiles; ++$i) {
            $entry = $zip->statIndex($i);
            farm_pdf_check($entry && !preg_match('~(^/|\\\\|(?:^|/)\.\.(?:/|$))~', $entry['name']));
            if (str_ends_with($entry['name'], '/') && !$entry['size']) continue;
            $size = $entry['size'];
            farm_pdf_check(count($files) < 16 && str_ends_with(strtolower($entry['name']), '.pdf')
                && $size > 0 && $size <= $remaining && ($entry['encryption_method'] ?? 0) === 0
                && in_array($entry['comp_method'], [ZipArchive::CM_STORE, ZipArchive::CM_DEFLATE], true));
            $data = @$zip->getFromIndex($i, $size + 1);
            farm_pdf_check($data !== false && strlen($data) === $size && crc32($data) === $entry['crc']);
            $files[] = $data;
            $remaining -= $size;
        }
        farm_pdf_check((bool)$files);
        return farm_pdf_read($files, true);
    } finally {
        $zip->close();
    }
}
