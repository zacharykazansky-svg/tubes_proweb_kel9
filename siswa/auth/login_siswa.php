<?php
session_start();
//menambahkan file koneksi.php yang berisi koneksi ke database
include "../../config/koneksi.php";

global $db;

$pesan = "";
//lakukan jika tombol dengan name submit di tekan
if (isset($_POST['submit'])) {

    $password    = $_POST['password'];
    $nomor_siswa = trim($_POST['nomor_siswa']);

    // ---------- MENCARI SISWA DI DATABASE ----------
    //menyiapkan query sql
    $cari_siswa = mysqli_prepare(
        $db,
        "SELECT id, nama, username, email, password, nomor_siswa
         FROM siswa
         WHERE nomor_siswa = ?"
    );
    //memasukkan nilai variabel ke tanda ?
    mysqli_stmt_bind_param($cari_siswa, "s", $nomor_siswa);
    // Menjalankan query yang sudah disiapkan
    mysqli_stmt_execute($cari_siswa);
    // Mengambil hasil query dalam bentuk "result set" (tabel hasil)
    $result = mysqli_stmt_get_result($cari_siswa);
    //mengambil satu baris dan mengubah jadi array asosiatif
    $siswa = mysqli_fetch_assoc($result);

    // ---------- MEMERIKSA PASSWORD ----------
    //   1. $siswa            -> data siswa ketemu (bukan NULL)
    //   2. password_verify() -> mencocokkan password yang diketik dengan hash di database.  
   
    if ($siswa && password_verify($password, $siswa['password'])) {

        session_regenerate_id(true);

        $_SESSION['id_siswa']       = $siswa['id'];
        $_SESSION['username_siswa'] = $siswa['username'];
        $_SESSION['nomor_siswa']    = $siswa['nomor_siswa'];
        header("Location: ../dashboard/halaman_siswa.php");
        exit;
    } else {
        $pesan = "Nomor siswa atau password salah.";
    }
}
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login Siswa | Classy</title>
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
                <h1>Masuk ke Classy</h1>
                <p class="sub">Gunakan nomor siswa dan password kamu.</p>

                <?php if ($pesan): ?>
                    <div class="alert alert-danger" role="alert"><?= htmlspecialchars($pesan) ?></div>
                <?php endif; ?>

                <form action="" method="POST" class="d-flex flex-column gap-3">
                    <div>
                        <label class="form-label" for="nomor_siswa">Nomor siswa</label>
                        <input class="form-control" type="text" name="nomor_siswa" id="nomor_siswa" autocomplete="off" placeholder="Contoh: SW26001" required>
                    </div>
                    <div>
                        <div class="d-flex justify-content-between align-items-baseline">
                            <label class="form-label" for="password">Password</label>
                            <a class="small fw-bold" href="lupa_password_siswa.php">Lupa password?</a>
                        </div>
                        <!-- new-password dipakai supaya browser tidak mengisi password otomatis -->
                        <input class="form-control" type="password" name="password" id="password" autocomplete="new-password" placeholder="Masukkan password" required>
                    </div>
                    <button type="submit" name="submit" class="btn btn-primary w-100">Masuk</button>
                </form>

                <p class="tautan-bawah">Belum punya akun? <a href="register_siswa.php">Daftar sekarang</a></p>
                <p class="tautan-bawah mb-0"><a href="../../role/role.php">&larr; Ganti peran</a></p>
            </div>
        </main>
    </div>

    <?php $tanpa_footer = true; ?>
    <?php include dirname(__DIR__,2).'/includes/classy_footer.php'; ?>
</body>

</html>
