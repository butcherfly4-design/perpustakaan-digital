<?php /** Splash screen — head: stylesheet + early visibility gate (sebelum paint). */ ?>
<link rel="stylesheet" href="<?= asset('css/splash.css') ?>">
<script>
(function () {
  'use strict';
  var seen = false;
  try { seen = !!window.sessionStorage && sessionStorage.getItem('perpustakaan_splash_seen') === '1'; } catch (e) {}
  if (seen) return;
  var root = document.documentElement;
  root.classList.add('splash-pending');
  window.setTimeout(function () { root.classList.remove('splash-pending'); }, 10000);
})();
</script>
