<?php
// cleanup.php - удаляет файлы старше 30 дней

define('UPLOAD_DIR', __DIR__ . '/uploads/');
$maxAge = 30 * 24 * 3600; // 30 дней в секундах
$now = time();

$sessions = array_filter(scandir(UPLOAD_DIR), function($d) {
    return !in_array($d, ['.', '..']);
});

foreach ($sessions as $session) {
    $sessionDir = UPLOAD_DIR . $session . '/';
    $metaPath = $sessionDir . 'meta.json';
    if (!file_exists($metaPath)) continue;
    $meta = json_decode(file_get_contents($metaPath), true);
    $uploadedAt = strtotime($meta['uploaded_at']);
    if ($uploadedAt === false) continue;
    if (($now - $uploadedAt) > $maxAge) {
        // Удалить файлы и папку
        foreach (glob($sessionDir . '*') as $file) {
            unlink($file);
        }
        rmdir($sessionDir);
    }
}
