<?php
include "../../config/koneksi.php";

global $db;

$pesan = "";
$link  = "";

if (isset($_POST['submit'])) {

    $nomor_pengajar = trim($_POST['nomor_pengajar']);

    // Cari pengajar berdasarkan nomor pengajar (prepared statement anti SQL Injection)
    $cari_pengajar = mysqli_prepare($db, "SELECT id FROM pengajar WHERE nomor_pengajar = ?");
    mysqli_stmt_bind_param($cari_pengajar, "s", $nomor_pengajar);
    mysqli_stmt_execute($cari_pengajar);
    $result = mysqli_stmt_get_result($cari_pengajar);
    $pengajar  = mysqli_fetch_assoc($result);

    if ($pengajar) {
        $id = $pengajar['id'];

        // Hapus token lama milik pengajar ini, supaya hanya ada satu token aktif
        $hapus = mysqli_prepare($db, "DELETE FROM password_reset_pengajar WHERE pengajar_id = ?");
        mysqli_stmt_bind_param($hapus, "i", $id);
        mysqli_stmt_execute($hapus);

        $token       = bin2hex(random_bytes(32));
        $token_hash  = hash('sha256', $token);

        $kedaluwarsa = date("Y-m-d H:i:s", time() + 1800);

        $simpan = mysqli_prepare(
            $db,
            "INSERT INTO password_reset_pengajar (pengajar_id, token_hash, kedaluwarsa) VALUES (?, ?, ?)"
        );
        mysqli_stmt_bind_param($simpan, "iss", $id, $token_hash, $kedaluwarsa);
        mysqli_stmt_execute($simpan);

        $link = "reset_password_pengajar.php?token=" . $token;
    } else {
        $pesan = "Nomor pengajar tidak ditemukan.";
    }
}
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lupa Password Pengajar | Classy</title>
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
                <?php if ($link): ?>
                    <div class="kotak-hasil">
                        <div class="ikon-bulat hijau"><svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12l5 5 9-10"/></svg></div>
                        <h1>Link reset dibuat</h1>
                        <p class="sub mb-3">Mode simulasi: di sistem asli, link ini dikirim ke email. Link berlaku 30 menit.</p>
                        <a class="btn btn-primary w-100" href="<?= htmlspecialchars($link) ?>">Reset password sekarang</a>
                    </div>

                <?php else: ?>
                    <h1>Lupa password?</h1>
                    <p class="sub">Masukkan nomor pengajar untuk membuat link reset.</p>

                    <?php if ($pesan): ?>
                    <div class="alert alert-danger" role="alert"><?= htmlspecialchars($pesan) ?></div>
                <?php endif; ?>

                    <form action="" method="POST" class="d-flex flex-column gap-3">
                        <div>
                            <label class="form-label" for="nomor_pengajar">Nomor pengajar</label>
                            <input class="form-control" type="text" name="nomor_pengajar" id="nomor_pengajar" autocomplete="off" placeholder="Contoh: PG26001" required>
                        </div>
                        <button type="submit" name="submit" class="btn btn-primary w-100">Buat Link Reset</button>
                    </form>
                    <p class="tautan-bawah mb-0"><a href="login_pengajar.php">&larr; Kembali ke login</a></p>
                <?php endif; ?>
            </div>
        </main>
    </div>

    <?php $tanpa_footer = true; ?>
    <?php include dirname(__DIR__,2).'/includes/classy_footer.php'; ?>
</body>

</html>
