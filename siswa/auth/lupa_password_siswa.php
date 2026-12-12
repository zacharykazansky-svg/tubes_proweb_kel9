<?php
//menambahkan file koneksi.php yang berisi koneksi ke database
include "../../config/koneksi.php";

global $db;

$pesan = "";
$link  = "";

//lakukan jika tombol dengan name submit di tekan
if (isset($_POST['submit'])) {

    $nomor_siswa = trim($_POST['nomor_siswa']);

    // Cari siswa berdasarkan nomor siswa 
    $cari_siswa = mysqli_prepare($db, "SELECT id FROM siswa WHERE nomor_siswa = ?");
    mysqli_stmt_bind_param($cari_siswa, "s", $nomor_siswa);
    mysqli_stmt_execute($cari_siswa);
    // Mengambil hasil query dalam bentuk "result set" (tabel hasil)
    $result = mysqli_stmt_get_result($cari_siswa);
    //mengambil satu baris dan mengubah jadi array asosiatif
    $siswa  = mysqli_fetch_assoc($result);

    if ($siswa) {
        $id = $siswa['id'];

        // menghapus token lama 
        $hapus_token = mysqli_prepare($db, "DELETE FROM password_reset_siswa WHERE siswa_id = ?");
        mysqli_stmt_bind_param($hapus_token, "i", $id);
        mysqli_stmt_execute($hapus_token);

        // Token acak 64 karakter hex. Token ASLI hanya ada di link;
        // yang disimpan di database adalah HASH-nya (sha256 = 64 karakter,
        // pas dengan kolom CHAR(64)). Jadi kalau database bocor,
        // token tidak bisa dipakai.
        $token       = bin2hex(random_bytes(32));
        $token_hash  = hash('sha256', $token);

        // Berlaku 30 menit dari sekarang
        $kedaluwarsa = date("Y-m-d H:i:s", time() + 1800);

        //simpan ke database
        $simpan_token = mysqli_prepare(
            $db,
            "INSERT INTO password_reset_siswa (siswa_id, token_hash, kedaluwarsa) VALUES (?, ?, ?)"
        );
        mysqli_stmt_bind_param($simpan_token, "iss", $id, $token_hash, $kedaluwarsa);
        mysqli_stmt_execute($simpan_token);

        //buat link reset password
        $link = "reset_password_siswa.php?token=" . $token;
    } else {
        $pesan = "Nomor siswa tidak ditemukan.";
    }
}
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lupa Password Siswa | Classy</title>
    <?php include dirname(__DIR__,2).'/includes/classy_assets.php'; ?>
</head>

<body class="halaman-auth">
    <div class="auth-grid">
        <aside class="auth-samping">
            <div class="auth-logo-kotak"><img src="<?= $classyB ?>/assets/img/logo-gambar.png" alt=""></div>
            <h2>Belajar jadi lebih mudah dan teratur.</h2>
            <p>Gabung kelas, baca materi, dan kumpulkan tugas dalam satu tempat.</p>
            <ul class="auth-poin"><li><span class="centang"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12l5 5 9-10"/></svg></span>Gabung kelas dari pengajarmu</li><li><span class="centang"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12l5 5 9-10"/></svg></span>Baca materi dan diskusi lewat komentar</li><li><span class="centang"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12l5 5 9-10"/></svg></span>Kirim tugas dan lihat nilaimu</li></ul>
        </aside>
        <main class="auth-utama">
            <div class="auth-kartu">
                <div class="logo-baris">
                    <img class="logo-gambar" src="<?= $classyB ?>/assets/img/logo-gambar.png" alt="">
                    <img class="logo-teks" src="<?= $classyB ?>/assets/img/logo-teks.png" alt="Classy">
                </div>
                <div class="text-center"><span class="label-peran siswa">Siswa</span></div>
                <?php if ($link): ?>
                    <div class="kotak-hasil">
                        <div class="ikon-bulat hijau"><svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12l5 5 9-10"/></svg></div>
                        <h1>Link reset dibuat</h1>
                        <p class="sub mb-3">Mode simulasi: di sistem asli, link ini dikirim ke email. Link berlaku 30 menit.</p>
                        <a class="btn btn-primary w-100" href="<?= htmlspecialchars($link) ?>">Reset password sekarang</a>
                    </div>

                <?php else: ?>
                    <h1>Lupa password?</h1>
                    <p class="sub">Masukkan nomor siswa untuk membuat link reset.</p>

                    <?php if ($pesan): ?>
                    <div class="alert alert-danger" role="alert"><?= htmlspecialchars($pesan) ?></div>
                <?php endif; ?>

                    <form action="" method="POST" class="d-flex flex-column gap-3">
                        <div>
                            <label class="form-label" for="nomor_siswa">Nomor siswa</label>
                            <input class="form-control" type="text" name="nomor_siswa" id="nomor_siswa" autocomplete="off" placeholder="Contoh: SW26001" required>
                        </div>
                        <button type="submit" name="submit" class="btn btn-primary w-100">Buat Link Reset</button>
                    </form>
                    <p class="tautan-bawah mb-0"><a href="login_siswa.php">&larr; Kembali ke login</a></p>
                <?php endif; ?>
            </div>
        </main>
    </div>

    <?php $tanpa_footer = true; ?>
    <?php include dirname(__DIR__,2).'/includes/classy_footer.php'; ?>
</body>

</html>
