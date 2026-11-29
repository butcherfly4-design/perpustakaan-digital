/* Splash screen — hide when page is ready, once per browser tab. No dependencies. */
(function () {
  'use strict';

  var KEY = 'perpustakaan_splash_seen';
  var root = document.documentElement;
  var splash = document.getElementById('appSplash');
  if (!splash || !root.classList.contains('splash-pending')) return;

  var reduce = !!(window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches);
  var minVisible = 7000;
  var exitMs = reduce ? 0 : 400;
  var started = Date.now();
  var finished = false;
  var scheduled = false;

  function remember() {
    try { if (window.sessionStorage) sessionStorage.setItem(KEY, '1'); } catch (e) {}
  }

  function finish() {
    if (finished) return;
    finished = true;
    remember();
    splash.classList.add('is-leaving');
    window.setTimeout(function () {
      if (splash.parentNode) splash.parentNode.removeChild(splash);
      root.classList.remove('splash-pending');
    }, exitMs);
  }

  function hideWhenReady() {
    if (scheduled || finished) return;
    scheduled = true;
    window.setTimeout(finish, Math.max(0, minVisible - (Date.now() - started)));
  }

  if (document.readyState === 'complete') {
    hideWhenReady();
  } else {
    window.addEventListener('load', hideWhenReady, { once: true });
    window.setTimeout(hideWhenReady, 9000);
  }
  window.addEventListener('pageshow', function (e) { if (e.persisted) finish(); });
})();
