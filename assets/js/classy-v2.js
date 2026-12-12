// classy-v2.js : bantuan kecil untuk semua halaman (tidak mengubah isi form)
(function () {
    'use strict';

    // 1) Cegah tombol dobel-klik saat form dikirim.
    //    Hanya aktif kalau pengiriman TIDAK dibatalkan (mis. oleh validasi jQuery).
    document.querySelectorAll('form').forEach(function (form) {
        form.addEventListener('submit', function (event) {
            var tombol = event.submitter;
            if (!tombol || tombol.dataset.tanpaKunci === 'true') return;
            setTimeout(function () {
                if (!event.defaultPrevented) tombol.disabled = true;
            }, 0);
        });
    });

    // Kalau pengguna menekan Back, tombol dibuka lagi
    window.addEventListener('pageshow', function (e) {
        if (e.persisted) {
            document.querySelectorAll('button[disabled][type=submit]').forEach(function (b) { b.disabled = false; });
        }
    });

    // 2) Konfirmasi sebelum keluar akun
    document.querySelectorAll('a[href*="logout_"]').forEach(function (link) {
        link.addEventListener('click', function (event) {
            if (!window.confirm('Keluar dari akun Classy sekarang?')) event.preventDefault();
        });
    });
})();
