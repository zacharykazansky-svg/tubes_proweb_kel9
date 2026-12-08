// Menampilkan teks merah di bawah sebuah kolom
function salah(kolom, pesan) {
    $(kolom).after('<span class="error-js">' + pesan + '</span>');
}

$('#form-daftar').on('submit', function (e) {

    $('.error-js').remove();    // bersihkan pesan lama

    const nama = $('#nama').val().trim();
    const username = $('#username').val().trim();
    const email = $('#email').val().trim();
    const password = $('#password').val();

    if (nama === '') {
        salah('#nama', 'Nama wajib diisi');
    }
    if (username.length < 3) {
        salah('#username', 'Username minimal 3 karakter');
    }
    if (!email.includes('@')) {
        salah('#email', 'Format email tidak valid');
    }
    if (password.length < 8) {
        salah('#password', 'Password minimal 8 karakter');
    }

    // Kalau ada pesan merah, batalkan pengiriman
    if ($('.error-js').length > 0) {
        e.preventDefault();
    }
});