<?php
//menambahkan file koneksi.php yang berisi koneksi ke database
include "../../config/koneksi.php";

global $db;

$pesan  = "";
$sukses = false;

// Token dibaca dari link (GET) saat halaman dibuka,
// atau dari input hidden (POST) saat form dikirim.
$token = $_POST['token'] ?? $_GET['token'] ?? '';

// menyimpan token di database dalam bentuk hash
$token_hash = hash('sha256', $token);
$sekarang   = date("Y-m-d H:i:s");

// Token valid kalau: hash cocok DAN belum kedaluwarsa.
$cek_token = mysqli_prepare(
    $db,
    "SELECT siswa_id FROM password_reset_siswa WHERE token_hash = ? AND kedaluwarsa > ?"
);
mysqli_stmt_bind_param($cek_token, "ss", $token_hash, $sekarang);
mysqli_stmt_execute($cek_token);
$result = mysqli_stmt_get_result($cek_token);
$data   = mysqli_fetch_assoc($result);

$valid = (bool) $data;

if ($valid && isset($_POST['ganti'])) {

    $password_baru = $_POST['password_baru'];
    $konfirmasi    = $_POST['konfirmasi'];

    if (strlen($password_baru) < 6) {
        $pesan = "Password minimal 6 karakter.";
    } elseif ($password_baru !== $konfirmasi) {
        $pesan = "Konfirmasi password tidak sama.";
    } else {
        $hash = password_hash($password_baru, PASSWORD_DEFAULT);
        $id   = $data['siswa_id'];

        $update_password = mysqli_prepare($db, "UPDATE siswa SET password = ? WHERE id = ?");
        mysqli_stmt_bind_param($update_password, "si", $hash, $id);
        mysqli_stmt_execute($update_password);

        // Token dihapus supaya link tidak bisa dipakai dua kali
        $hapus_token = mysqli_prepare($db, "DELETE FROM password_reset_siswa WHERE siswa_id = ?");
        mysqli_stmt_bind_param($hapus_token, "i", $id);
        mysqli_stmt_execute($hapus_token);

        $sukses = true;
    }
}
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Password Siswa | Classy</title>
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
                <?php if ($sukses): ?>
                    <div class="kotak-hasil">
                        <div class="ikon-bulat hijau"><svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12l5 5 9-10"/></svg></div>
                        <h1>Password diganti!</h1>
                        <p class="sub mb-3">Silakan login dengan password barumu.</p>
                        <a class="btn btn-primary w-100" href="login_siswa.php">Ke halaman login</a>
                    </div>

                <?php elseif (!$valid): ?>
                    <div class="kotak-hasil">
                        <div class="ikon-bulat merah"><svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg></div>
                        <h1>Link tidak valid</h1>
                        <p class="sub mb-3">Link salah, sudah dipakai, atau sudah kedaluwarsa.</p>
                        <a class="btn btn-primary w-100" href="lupa_password_siswa.php">Buat link baru</a>
                    </div>

                <?php else: ?>
                    <h1>Buat password baru</h1>
                    <p class="sub">Pilih password yang mudah kamu ingat.</p>

                    <?php if ($pesan): ?>
                    <div class="alert alert-danger" role="alert"><?= htmlspecialchars($pesan) ?></div>
                <?php endif; ?>

                    <form action="" method="POST" class="d-flex flex-column gap-3">
                        <!-- Token dibawa lagi lewat input hidden -->
                        <input type="hidden" name="token" value="<?= htmlspecialchars($token) ?>">
                        <div>
                            <label class="form-label" for="password_baru">Password baru</label>
                            <input class="form-control" type="password" name="password_baru" id="password_baru" autocomplete="new-password" placeholder="Minimal 6 karakter" required>
                        </div>
                        <div>
                            <label class="form-label" for="konfirmasi">Ulangi password</label>
                            <input class="form-control" type="password" name="konfirmasi" id="konfirmasi" autocomplete="new-password" placeholder="Ulangi password baru" required>
                        </div>
                        <button type="submit" name="ganti" class="btn btn-primary w-100">Ganti Password</button>
                    </form>
                <?php endif; ?>
            </div>
        </main>
    </div>

    <?php $tanpa_footer = true; ?>
    <?php include dirname(__DIR__,2).'/includes/classy_footer.php'; ?>
</body>

</html>
