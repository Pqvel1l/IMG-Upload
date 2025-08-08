<?php
// view.php - просмотр фото по ID или выдача JSON последних фото

define('UPLOAD_DIR', __DIR__ . '/uploads/');

// Если запрос с параметром ?last=N - вернуть JSON последних N фото
if (isset($_GET['last'])) {
    $n = (int)$_GET['last'];
    $sessions = array_filter(scandir(UPLOAD_DIR), function($d) {
        return !in_array($d, ['.', '..']);
    });
    rsort($sessions);

    $result = [];
    foreach ($sessions as $session) {
        $metaPath = UPLOAD_DIR . $session . '/meta.json';
        if (!file_exists($metaPath)) continue;
        $meta = json_decode(file_get_contents($metaPath), true);
        foreach ($meta['files'] as $file) {
            $url = "uploads/$session/$file";
            $result[] = [
                'url' => $url,
                'uploaded_at' => $meta['uploaded_at']
            ];
            if (count($result) >= $n) break 2;
        }
    }
    header('Content-Type: application/json');
    echo json_encode($result);
    exit;
}

// Если запрос по ?id=ID - показать страницу просмотра фото
if (!isset($_GET['id'])) {
    http_response_code(400);
    echo "Не указан ID.";
    exit;
}
$id = preg_replace('/[^a-zA-Z0-9]/', '', $_GET['id']);
$sessionDir = UPLOAD_DIR . $id . '/';
$metaPath = $sessionDir . 'meta.json';
if (!file_exists($metaPath)) {
    http_response_code(404);
    echo "Файлы не найдены.";
    exit;
}

$meta = json_decode(file_get_contents($metaPath), true);
?>
<!DOCTYPE html>
<html lang="ru">
<head>
<meta charset="UTF-8" />
<meta name="viewport" content="width=device-width, initial-scale=1" />
<title>Просмотр фото — <?=htmlspecialchars($id)?></title>
<link rel="stylesheet" href="assets/css/style.css" />
<style>
  #view-controls {
    margin-bottom: 15px;
  }
  #image-list.list img {
    width: 400px;
    margin-bottom: 15px;
  }
  #image-list.grid {
    display: flex;
    flex-wrap: wrap;
    gap: 10px;
  }
  #image-list.grid img {
    width: 120px;
    height: 90px;
    object-fit: cover;
  }
</style>
</head>
<body>
<div class="container">
  <h1>Просмотр фото по ссылке: <?=htmlspecialchars($id)?></h1>
  <div id="view-controls">
    <button id="list-view-btn">Список</button>
    <button id="grid-view-btn">Сетка</button>
    <button id="zoom-in-btn">+</button>
    <button id="zoom-out-btn">−</button>
  </div>
  <div id="image-list" class="list">
    <?php foreach ($meta['files'] as $file): ?>
      <img src="uploads/<?=htmlspecialchars($id)?>/<?=htmlspecialchars($file)?>" alt="" />
    <?php endforeach; ?>
  </div>
</div>
<script>
  const listBtn = document.getElementById('list-view-btn');
  const gridBtn = document.getElementById('grid-view-btn');
  const zoomInBtn = document.getElementById('zoom-in-btn');
  const zoomOutBtn = document.getElementById('zoom-out-btn');
  const imageList = document.getElementById('image-list');
  let zoomLevel = 1;

  listBtn.addEventListener('click', () => {
    imageList.className = 'list';
    setZoom(zoomLevel);
  });
  gridBtn.addEventListener('click', () => {
    imageList.className = 'grid';
    setZoom(zoomLevel);
  });
  zoomInBtn.addEventListener('click', () => {
    if (zoomLevel < 3) zoomLevel += 0.2;
    setZoom(zoomLevel);
  });
  zoomOutBtn.addEventListener('click', () => {
    if (zoomLevel > 0.5) zoomLevel -= 0.2;
    setZoom(zoomLevel);
  });

  function setZoom(level) {
    Array.from(imageList.querySelectorAll('img')).forEach(img => {
      if (imageList.classList.contains('list')) {
        img.style.width = (400 * level) + 'px';
      } else {
        img.style.width = (120 * level) + 'px';
        img.style.height = (90 * level) + 'px';
      }
    });
  }
</script>
</body>
</html>
