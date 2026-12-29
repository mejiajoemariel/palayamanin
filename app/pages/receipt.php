<?php
// Serves a receipt from storage/uploads (outside the public folder) only to the logged-in owner.
$id = get_int('id') ?? not_found();
$file = own_row('expenses', $id)['receipt_file'] ?? null;
if (!$file) not_found();
$path = config('upload_dir') . '/' . basename((string)$file);
if (!is_file($path)) not_found();
$types = ['jpg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp', 'pdf' => 'application/pdf'];
$ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
header('Content-Type: ' . ($types[$ext] ?? 'application/octet-stream'));
header('Content-Length: ' . filesize($path));
header('Content-Disposition: inline; filename="receipt-' . $id . '.' . $ext . '"');
header('Cache-Control: private, max-age=3600');
header('Vary: Cookie'); // never reuse it for another login on the same device
readfile($path);
