<?php
declare(strict_types=1);

const MAX_UPLOAD_BYTES = 6 * 1024 * 1024;

/**
 * Save up to $max uploaded photos from $_FILES[$field] (multiple). Images are validated, re-encoded as JPEG
 * (strips EXIF/location data) and scaled to at most 1600 px. Returns relative paths (under uploads/).
 */
function save_photos(string $field, int $max, array &$errors): array
{
    $out = [];
    if (empty($_FILES[$field]) || !is_array($_FILES[$field]['name'])) return $out;
    $f = $_FILES[$field];
    $n = min(count($f['name']), $max);
    for ($i = 0; $i < $n; $i++) {
        if ($f['error'][$i] === UPLOAD_ERR_NO_FILE) continue;
        if ($f['error'][$i] !== UPLOAD_ERR_OK) { $errors[] = t('err_upload'); continue; }
        if ($f['size'][$i] > MAX_UPLOAD_BYTES) { $errors[] = t('err_photo_big'); continue; }
        $tmp = $f['tmp_name'][$i];
        if (!is_uploaded_file($tmp)) continue;
        $info = @getimagesize($tmp);
        $mime = $info['mime'] ?? '';
        if (!in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true)) { $errors[] = t('err_photo_type'); continue; }
        $src = match ($mime) { 'image/jpeg' => @imagecreatefromjpeg($tmp), 'image/png' => @imagecreatefrompng($tmp), default => (function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($tmp) : false) };
        if (!$src) { $errors[] = t('err_photo_type'); continue; }
        if ($mime === 'image/jpeg' && function_exists('exif_read_data')) {
            $ex = @exif_read_data($tmp);
            $o = $ex['Orientation'] ?? 1;
            if ($o === 3) $src = imagerotate($src, 180, 0);
            elseif ($o === 6) $src = imagerotate($src, -90, 0);
            elseif ($o === 8) $src = imagerotate($src, 90, 0);
        }
        [$w, $h] = [imagesx($src), imagesy($src)];
        $scale = min(1.0, 1600 / max($w, $h));
        $nw = max(1, (int)round($w * $scale)); $nh = max(1, (int)round($h * $scale));
        $dst = imagecreatetruecolor($nw, $nh);
        imagefill($dst, 0, 0, imagecolorallocate($dst, 255, 255, 255));
        imagecopyresampled($dst, $src, 0, 0, 0, 0, $nw, $nh, $w, $h);
        $rel = date('Y/m') . '/' . bin2hex(random_bytes(12)) . '.jpg';
        $abs = PUBLIC_DIR . '/uploads/' . $rel;
        if (!is_dir(dirname($abs))) mkdir(dirname($abs), 0775, true);
        imagejpeg($dst, $abs, 82);
        $out[] = $rel;
    }
    return $out;
}

function attach_photos(string $type, int $id, array $paths): void
{
    foreach ($paths as $p) q('INSERT INTO photos (owner_type, owner_id, path, created_at) VALUES (?,?,?,?)', [$type, $id, $p, now()]);
}
function photos_of(string $type, int $id): array { return all('SELECT * FROM photos WHERE owner_type = ? AND owner_id = ? ORDER BY id', [$type, $id]); }
function photo_url(string $path): string { return base_path() . '/uploads/' . $path; }
function delete_photos(string $type, int $id): void
{
    foreach (photos_of($type, $id) as $p) { @unlink(PUBLIC_DIR . '/uploads/' . $p['path']); }
    q('DELETE FROM photos WHERE owner_type = ? AND owner_id = ?', [$type, $id]);
}
function gallery(string $type, int $id): string
{
    $ph = photos_of($type, $id);
    if (!$ph) return '';
    $h = '<div class="gallery">';
    foreach ($ph as $p) $h .= '<a href="' . e(photo_url($p['path'])) . '" target="_blank" rel="noopener"><img src="' . e(photo_url($p['path'])) . '" alt="" loading="lazy"></a>';
    return $h . '</div>';
}
function photo_input(int $max): string
{
    return '<input type="file" name="photos[]" accept="image/jpeg,image/png,image/webp" multiple data-max="' . $max . '">'
        . '<div class="hint">' . e(sprintf(t('photos_hint'), $max)) . '</div>';
}

/** One PDF or image report (lab report, credential). PDFs are checked by their header and kept as-is; images are re-encoded. */
function save_document(string $field, array &$errors): string
{
    if (empty($_FILES[$field]) || !is_string($_FILES[$field]['name'] ?? null) || ($_FILES[$field]['error'] ?? 4) === UPLOAD_ERR_NO_FILE) return '';
    $f = $_FILES[$field];
    if ($f['error'] !== UPLOAD_ERR_OK || $f['size'] > MAX_UPLOAD_BYTES || !is_uploaded_file($f['tmp_name'])) { $errors[] = t('err_upload'); return ''; }
    $head = (string)@file_get_contents($f['tmp_name'], false, null, 0, 5);
    if ($head === '%PDF-') {
        $rel = date('Y/m') . '/' . bin2hex(random_bytes(12)) . '.pdf';
        $abs = PUBLIC_DIR . '/uploads/' . $rel;
        if (!is_dir(dirname($abs))) mkdir(dirname($abs), 0775, true);
        move_uploaded_file($f['tmp_name'], $abs);
        return $rel;
    }
    $_FILES['__doc'] = ['name' => [$f['name']], 'type' => [$f['type']], 'tmp_name' => [$f['tmp_name']], 'error' => [$f['error']], 'size' => [$f['size']]];
    $r = save_photos('__doc', 1, $errors);
    return $r[0] ?? '';
}
