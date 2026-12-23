/* Tombol salin (nominal / kode tagihan). Tanpa inline script agar sesuai CSP. */
(function () {
  document.addEventListener('click', function (e) {
    var b = e.target.closest('[data-copy]');
    if (!b) return;
    var teks = b.getAttribute('data-copy');
    var awal = b.getAttribute('data-label') || b.textContent;
    b.setAttribute('data-label', awal);
    function selesai() { b.textContent = 'Tersalin'; setTimeout(function () { b.textContent = awal; }, 1500); }
    if (navigator.clipboard && navigator.clipboard.writeText) {
      navigator.clipboard.writeText(teks).then(selesai, function () {});
    }
  });
})();

/* Halaman bayar QRIS: gambar QR, hitung mundur, dan cek status otomatis. */
(function () {
  // script defer berjalan saat readyState 'interactive' (sebelum qrcode.js dimuat), jadi tunggu DOMContentLoaded
  function ready(fn) { if (document.readyState === 'complete') fn(); else document.addEventListener('DOMContentLoaded', fn); }
  ready(function () {
    var card = document.getElementById('paycard');
    if (!card) return;

    var cv = document.getElementById('qrCanvas');
    if (cv && window.qrcode) {
      var qr = window.qrcode(0, 'M'); qr.addData(cv.getAttribute('data-qr')); qr.make();
      var n = qr.getModuleCount(), cell = Math.max(2, Math.floor(cv.width / (n + 4))), off = Math.floor((cv.width - cell * n) / 2);
      var ctx = cv.getContext('2d');
      ctx.fillStyle = '#fff'; ctx.fillRect(0, 0, cv.width, cv.height); ctx.fillStyle = '#000';
      for (var r = 0; r < n; r++) for (var c = 0; c < n; c++) if (qr.isDark(r, c)) ctx.fillRect(off + c * cell, off + r * cell, cell, cell);
    }

    if (card.getAttribute('data-status') !== 'menunggu') return;
    var url = card.getAttribute('data-url'), sisa = parseInt(card.getAttribute('data-sisa'), 10) || 0;
    var timer = document.getElementById('payTimer'), cek = document.getElementById('payCek'), busy = false;

    function tampil() {
      if (!timer) return;
      var m = Math.floor(sisa / 60), s = sisa % 60;
      timer.textContent = (m < 10 ? '0' : '') + m + ':' + (s < 10 ? '0' : '') + s;
    }
    function periksa(manual) {
      if (busy) return; busy = true;
      fetch(url, { headers: { 'Accept': 'application/json' }, credentials: 'same-origin' })
        .then(function (r) { return r.json(); })
        .then(function (d) {
          busy = false;
          if (d.status !== 'menunggu') { window.location.reload(); return; }
          sisa = d.sisa_detik; tampil();
          if (manual && cek) { var t = cek.textContent; cek.textContent = 'Belum ada pembayaran'; setTimeout(function () { cek.textContent = t; }, 1500); }
        })
        .catch(function () { busy = false; });
    }
    tampil();
    setInterval(function () { if (sisa > 0) { sisa--; tampil(); if (sisa === 0) periksa(false); } }, 1000);
    setInterval(function () { periksa(false); }, 4000);
    if (cek) cek.addEventListener('click', function () { periksa(true); });
  });
})();
