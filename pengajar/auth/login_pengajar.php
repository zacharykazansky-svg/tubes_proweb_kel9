<?php
session_start();

// Memanggil file functions.php yang berisi koneksi database ($db).
include "../../config/koneksi.php";
global $db;

$pesan = "";

if (isset($_POST['submit'])) {

    $password       = $_POST['password'];
    $nomor_pengajar = trim($_POST['nomor_pengajar']);

    // ---------- MENCARI PENGAJAR DI DATABASE ----------
    $cari_pengajar = mysqli_prepare(
        $db,
        "SELECT id, username, password, nomor_pengajar
         FROM pengajar
         WHERE nomor_pengajar = ?"
    );
    mysqli_stmt_bind_param($cari_pengajar, "s", $nomor_pengajar);
    mysqli_stmt_execute($cari_pengajar);
    $result = mysqli_stmt_get_result($cari_pengajar);
    $pengajar = mysqli_fetch_assoc($result);

    // ---------- MEMERIKSA PASSWORD ----------
    if ($pengajar && password_verify($password, $pengajar['password'])) {
        // Membuat ID session baru dan membuang yang lama.
        // Tujuannya keamanan: mencegah "session fixation"
        // (penyerang memakai ID session lama untuk membajak akun).
        // true = hapus file session lama.
        session_regenerate_id(true);

        $_SESSION['id_pengajar']       = $pengajar['id'];
        $_SESSION['username_pengajar'] = $pengajar['username'];
        $_SESSION['nomor_pengajar']    = $pengajar['nomor_pengajar'];

        header("Location: ../dashboard/halaman_pengajar.php");
        exit;
    } else {
        $pesan = "Nomor pengajar atau password salah.";
    }
}
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login Pengajar | Classy</title>
    <?php include dirname(__DIR__,2).'/includes/classy_assets.php'; ?>
</head>

<body class="halaman-auth">
    <div class="auth-grid">
        <aside class="auth-samping">
            <div class="auth-logo-kotak"><img src="<?= $classyB ?>/assets/img/logo-gambar.png" alt=""></div>
            <h2>Kelola kelasmu dengan lebih rapi.</h2>
            <p>Buat kelas, bagikan materi, dan nilai tugas siswa dari satu tempat.</p>
            <ul class="auth-poin"><li><span class="centang"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12l5 5 9-10"/></svg></span>Buat kelas dan pantau siswa</li><li><span class="centang"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12l5 5 9-10"/></svg></span>Bagikan materi dan atur komentar</li><li><span class="centang"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12l5 5 9-10"/></svg></span>Beri nilai tugas dengan cepat</li></ul>
        </aside>
        <main class="auth-utama">
            <div class="auth-kartu">
                <div class="logo-baris">
                    <img class="logo-gambar" src="<?= $classyB ?>/assets/img/logo-gambar.png" alt="">
                    <img class="logo-teks" src="<?= $classyB ?>/assets/img/logo-teks.png" alt="Classy">
                </div>
                <div class="text-center"><span class="label-peran pengajar">Pengajar</span></div>
                <h1>Masuk ke Classy</h1>
                <p class="sub">Gunakan nomor pengajar dan password kamu.</p>

                <?php if ($pesan): ?>
                    <div class="alert alert-danger" role="alert"><?= htmlspecialchars($pesan) ?></div>
                <?php endif; ?>

                <!-- action="" artinya data dikirim ke halaman ini sendiri -->
                <form action="" method="POST" class="d-flex flex-column gap-3">
                    <div>
                        <label class="form-label" for="nomor_pengajar">Nomor pengajar</label>
                        <input class="form-control" type="text" name="nomor_pengajar" id="nomor_pengajar" autocomplete="off" placeholder="Contoh: PG26001" required>
                    </div>
                    <div>
                        <div class="d-flex justify-content-between align-items-baseline">
                            <label class="form-label" for="password">Password</label>
                            <a class="small fw-bold" href="lupa_password_pengajar.php">Lupa password?</a>
                        </div>
                        <!-- new-password dipakai supaya browser tidak mengisi password otomatis -->
                        <input class="form-control" type="password" name="password" id="password" autocomplete="new-password" placeholder="Masukkan password" required>
                    </div>
                    <button type="submit" name="submit" class="btn btn-primary w-100">Masuk</button>
                </form>

                <p class="tautan-bawah">Belum punya akun? <a href="register_pengajar.php">Daftar sekarang</a></p>
                <p class="tautan-bawah mb-0"><a href="../../role/role.php">&larr; Ganti peran</a></p>
            </div>
        </main>
    </div>

    <?php $tanpa_footer = true; ?>
    <?php include dirname(__DIR__,2).'/includes/classy_footer.php'; ?>
</body>

</html>
