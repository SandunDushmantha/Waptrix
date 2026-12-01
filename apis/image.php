<?php
/* apis/image.php - sends one uploaded gig image (upload/services/<file>).
   Used by the site as a backup when the browser cannot open the image file directly
   (for example when a host blocks the upload folder). Only image files inside upload/services are allowed. */
$file = basename((string) ($_GET['f'] ?? ''));
if (!preg_match('/^[A-Za-z0-9._-]+\.(jpe?g|png|gif|webp)$/i', $file)) {
    http_response_code(404);
    exit;
}
$path = dirname(__DIR__) . '/upload/services/' . $file;
if (!is_file($path) || !is_readable($path)) {
    http_response_code(404);
    exit;
}
$types = ['jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png', 'gif' => 'image/gif', 'webp' => 'image/webp'];
$ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));
header('Content-Type: ' . $types[$ext]);
header('Content-Length: ' . filesize($path));
header('Cache-Control: public, max-age=86400');
header('X-Content-Type-Options: nosniff');
readfile($path);
