/* KasirKu — skrip halaman masuk/daftar (tanpa inline script agar lolos CSP) */
(function () {
  'use strict';

  // tampilkan / sembunyikan kata sandi
  Array.prototype.slice.call(document.querySelectorAll('[data-toggle-pass]')).forEach(function (btn) {
    btn.addEventListener('click', function () {
      var input = document.getElementById(btn.getAttribute('data-toggle-pass'));
      if (!input) return;
      var show = input.type === 'password';
      input.type = show ? 'text' : 'password';
      btn.textContent = show ? 'Sembunyi' : 'Lihat';
      btn.setAttribute('aria-pressed', show ? 'true' : 'false');
    });
  });

  // tombol kembali (bfcache) tidak boleh meninggalkan tombol dalam keadaan nonaktif
  window.addEventListener('pageshow', function () {
    Array.prototype.slice.call(document.querySelectorAll('form[data-once] button[type=submit]')).forEach(function (b) { b.disabled = false; });
  });

  // cegah klik ganda saat kirim
  Array.prototype.slice.call(document.querySelectorAll('form[data-once]')).forEach(function (f) {
    f.addEventListener('submit', function () {
      Array.prototype.slice.call(f.querySelectorAll('button[type=submit]')).forEach(function (b) { b.disabled = true; });
    });
  });
})();
