/* Widget bintang form ulasan + validasi rating wajib. */
(function () {
  var form = document.getElementById('md-star-form');
  if (!form) return;
  var input = document.getElementById('md-rating');
  var stars = form.querySelectorAll('.md-star');
  function paint(n) {
    stars.forEach(function (s) { s.classList.toggle('on', Number(s.dataset.rating) <= n); });
  }
  stars.forEach(function (s) {
    s.addEventListener('click', function () {
      input.value = s.dataset.rating;
      paint(Number(s.dataset.rating));
    });
  });
  form.addEventListener('submit', function (ev) {
    if (Number(input.value) < 1) {
      ev.preventDefault();
      alert('Pilih rating 1-5 bintang terlebih dahulu.');
    }
  });
})();