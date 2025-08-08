document.addEventListener('DOMContentLoaded', function() {
  // Загрузить последние 5 фото через AJAX
  fetch('view.php?last=5')
    .then(response => response.json())
    .then(data => {
      const gallery = document.getElementById('gallery');
      gallery.innerHTML = '';
      if (data.length === 0) {
        gallery.textContent = 'Нет загруженных файлов.';
        return;
      }
      data.forEach(item => {
        const img = document.createElement('img');
        img.src = item.url;
        img.title = 'Загружено: ' + item.uploaded_at;
        gallery.appendChild(img);
      });
    })
    .catch(console.error);
});
