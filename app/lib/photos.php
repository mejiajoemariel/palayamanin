<?php
declare(strict_types=1);

/** Saves the photos of one form field. Returns [number saved, problems]. */
function save_photos(string $field, int $cycleId, ?int $diaryId, string $date, ?string $caption): array {
    $f = $_FILES[$field] ?? null;
    if (!$f || !is_array($f['name'])) return [0, []];
    $types = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    $dir = config('upload_dir'); $saved = 0; $problems = [];
    if (!is_dir($dir)) mkdir($dir, 0750, true);
    foreach ($f['name'] as $i => $name) {
        if ($name === '' || $f['error'][$i] === UPLOAD_ERR_NO_FILE) continue;
        if ($full ??= storage_full() ?? '') { $problems[] = $full; break; }
        $tmp = $f['tmp_name'][$i];
        if ($f['error'][$i] !== UPLOAD_ERR_OK) { $problems[] = "$name did not upload. Try a smaller photo."; continue; }
        if ($f['size'][$i] > config('max_upload_mb') * 1048576) { $problems[] = "$name is bigger than " . config('max_upload_mb') . ' MB.'; continue; }
        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($tmp);
        if (!isset($types[$mime])) { $problems[] = "$name is not a JPG, PNG or WebP photo."; continue; }
        $file = bin2hex(random_bytes(16)) . '.' . $types[$mime];
        if (!move_uploaded_file($tmp, "$dir/$file")) { $problems[] = "$name could not be saved. Check that storage/uploads is writable."; continue; }
        make_thumb("$dir/$file", "$dir/t_$file", $mime);
        q('INSERT INTO photos (cycle_id, diary_id, taken_on, caption, file) VALUES (?,?,?,?,?)', [$cycleId, $diaryId, $date, $caption, $file]);
        $saved++;
    }
    return [$saved, $problems];
}

/** Small copy for the gallery. Without the GD extension the full photo is used instead. */
function make_thumb(string $from, string $to, string $mime): void {
    if (!function_exists('imagecreatefromstring')) return;
    $size = @getimagesize($from);
    if (!$size || $size[0] * $size[1] > 25_000_000) return; // too big for shared hosting memory
    $img = @imagecreatefromstring((string)file_get_contents($from));
    if (!$img) return;
    if ($mime === 'image/jpeg' && function_exists('exif_read_data')) {
        $turn = [3 => 180, 6 => -90, 8 => 90][(@exif_read_data($from) ?: [])['Orientation'] ?? 0] ?? 0;
        if ($turn) $img = imagerotate($img, $turn, 0);
    }
    $w = imagesx($img); $h = imagesy($img); $k = min(1, 480 / min($w, $h));
    $t = imagescale($img, max(1, (int)round($w * $k)), max(1, (int)round($h * $k)));
    if (!$t) return;
    if ($mime === 'image/png') imagepng($t, $to); elseif ($mime === 'image/webp') imagewebp($t, $to, 78); else imagejpeg($t, $to, 78);
}

function photo_files(string $where, array $params): array { return array_column(all("SELECT file FROM photos WHERE $where", $params), 'file'); }
function unlink_photos(array $files): void {
    foreach ($files as $f) { $f = basename((string)$f); @unlink(config('upload_dir') . "/$f"); @unlink(config('upload_dir') . "/t_$f"); }
}

function photos_list(string $where, array $params): array {
    return all("SELECT ph.*, " . crop_col() . ", c.season, c.year, c.variety, c.planting_method, c.planting_date, c.sowing_date, c.maturity_days, p.name AS parcel_name, d.problem
        FROM photos ph JOIN crop_cycles c ON c.id = ph.cycle_id JOIN parcels p ON p.id = c.parcel_id JOIN farms f ON f.id = p.farm_id LEFT JOIN diary_entries d ON d.id = ph.diary_id
        WHERE f.user_id = ? AND ($where) ORDER BY ph.taken_on DESC, ph.id DESC LIMIT 300", [uid(), ...$params]);
}
