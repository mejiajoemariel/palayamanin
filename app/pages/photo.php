<?php
// Serves a field photo from storage/uploads only to the logged-in owner.
$id = get_int('id') ?? not_found();
$file = basename((string)(own_row('photos', $id)['file'] ?? ''));
$dir = config('upload_dir');
$path = isset($_GET['small']) && is_file("$dir/t_$file") ? "$dir/t_$file" : "$dir/$file";
if ($file === '' || !is_file($path)) not_found();
session_write_close(); // a gallery loads many of these at once
header('Content-Type: ' . (['jpg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp'][pathinfo($file, PATHINFO_EXTENSION)] ?? 'application/octet-stream'));
header('Content-Length: ' . filesize($path));
header('Cache-Control: private, max-age=604800');
header('Vary: Cookie'); // never reuse it for another login on the same device
readfile($path);
