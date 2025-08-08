<?php
// upload.php - обработчик загрузки файлов

define('UPLOAD_DIR', __DIR__ . '/uploads/');
define('MAX_FILE_SIZE', 50 * 1024 * 1024); // 50 MB
$allowedExtensions = ['jpg', 'jpeg', 'png', 'webp'];
$allowedMimeTypes = ['image/jpeg', 'image/png', 'image/webp'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_FILES['files'])) {
        http_response_code(400);
        echo "Нет файлов для загрузки.";
        exit;
    }

    $files = $_FILES['files'];
    $uploadedFiles = [];
    $linkId = generateRandomString(7);
    $uploadTime = date('Y-m-d H:i:s');

    // Создать папку для новой сессии
    $sessionDir = UPLOAD_DIR . $linkId . '/';
    if (!mkdir($sessionDir, 0755, true)) {
        http_response_code(500);
        echo "Ошибка создания папки.";
        exit;
    }

    // Обработать каждый файл
    for ($i = 0; $i < count($files['name']); $i++) {
        $name = $files['name'][$i];
        $tmpName = $files['tmp_name'][$i];
        $size = $files['size'][$i];
        $error = $files['error'][$i];

        if ($error !== UPLOAD_ERR_OK) {
            continue;
        }
        if ($size > MAX_FILE_SIZE) {
            continue;
        }
        $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
        if (!in_array($ext, $allowedExtensions)) {
            continue;
        }
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mimeType = finfo_file($finfo, $tmpName);
        finfo_close($finfo);
        if (!in_array($mimeType, $allowedMimeTypes)) {
            continue;
        }

        // Безопасное имя файла
        $safeName = preg_replace('/[^a-zA-Z0-9_\-\.]/', '_', $name);
        $targetPath = $sessionDir . $safeName;

        if (move_uploaded_file($tmpName, $targetPath)) {
            $uploadedFiles[] = $safeName;
        }
    }

    // Записать метаданные (JSON)
    $meta = [
        'id' => $linkId,
        'uploaded_at' => $uploadTime,
        'files' => $uploadedFiles
    ];
    file_put_contents($sessionDir . 'meta.json', json_encode($meta));

    if (count($uploadedFiles) === 0) {
        echo "Нет успешно загруженных файлов.";
        exit;
    }

    // Редирект на страницу просмотра
    header("Location: view.php?id=$linkId");
    exit;
}

function generateRandomString($length = 7) {
    $chars = '0123456789abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ';
    $str = '';
    for ($i = 0; $i < $length; $i++) {
        $str .= $chars[random_int(0, strlen($chars) - 1)];
    }
    return $str;
}
