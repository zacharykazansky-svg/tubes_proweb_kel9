function salah(kolom, pesan) {
    $(kolom).after('<span class="error-js">' + pesan + '</span>');
}

$('#form-daftar').on('submit', function (e) {

    $('.error-js').remove();

    const nama = $('#nama').val().trim();
    const username = $('#username').val().trim();
    const email = $('#email').val().trim();
    const password = $('#password').val();

    if (nama === '') salah('#nama', 'Nama wajib diisi');
    if (username.length < 3) salah('#username', 'Username minimal 3 karakter');
    if (!email.includes('@')) salah('#email', 'Format email tidak valid');
    if (password.length < 8) salah('#password', 'Password minimal 8 karakter');

    // Hanya dicek kalau halamannya punya kolom pendidikan (pengajar)
    if ($('#pendidikan').length && !$('#pendidikan').val()) {
        salah('#pendidikan', 'Pilih pendidikan terakhir');
    }

    if ($('.error-js').length > 0) e.preventDefault();
});