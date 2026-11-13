/* Badge jumlah notifikasi belum dibaca di menu sidebar. */
(function () {
  var el = document.querySelector('[data-badge-notif]');
  if (!el) return;
  fetch(window.APP.base + '/api/notifikasi/badge', { headers: { Accept: 'application/json' } })
    .then(function (r) { return r.json(); })
    .then(function (d) {
      if (d.belum > 0) {
        var b = document.createElement('span');
        b.className = 'md-badge';
        b.textContent = d.belum > 99 ? '99+' : String(d.belum);
        el.appendChild(b);
      }
    })
    .catch(function () {});
})();