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
    <title>Reset Password Siswa</title>
    <link rel="stylesheet" href="../../assets/css/siswa/login_siswa.css">
</head>

<body>
    <div class="card-login">
        <div class="form-login">

            <?php if ($sukses): ?>
                <h1>Password Diganti!</h1>
                <p>Silakan login dengan password barumu.</p>
                <a href="login_siswa.php">Ke Halaman Login</a>

            <?php elseif (!$valid): ?>
                <h1>Link Tidak Valid</h1>
                <p>Link salah, sudah dipakai, atau sudah kedaluwarsa.</p>
                <a href="lupa_password_siswa.php">Buat link baru</a>

            <?php else: ?>
                <form action="" method="POST">
                    <h1>Password Baru</h1>

                    <?php if ($pesan): ?>
                        <p style="color:red;"><?= htmlspecialchars($pesan) ?></p>
                    <?php endif; ?>

                    <!-- Token dibawa lagi lewat input hidden -->
                    <input type="hidden" name="token" value="<?= htmlspecialchars($token) ?>">

                    <label for="password_baru">Password Baru</label>
                    <input type="password" name="password_baru" id="password_baru" autocomplete="new-password" placeholder="minimal 6 karakter" required><br>

                    <label for="konfirmasi">Ulangi Password</label>
                    <input type="password" name="konfirmasi" id="konfirmasi" autocomplete="new-password" placeholder="ulangi password baru" required><br>

                    <button type="submit" name="ganti">Ganti Password</button>
                </form>
            <?php endif; ?>

        </div>
    </div>
</body>

</html>