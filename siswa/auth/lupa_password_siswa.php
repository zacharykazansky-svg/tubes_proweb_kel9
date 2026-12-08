<?php
include "../../config/koneksi.php";

global $db;

$pesan = "";
$link  = "";

if (isset($_POST['submit'])) {

    $nomor_siswa = trim($_POST['nomor_siswa']);

    // Cari siswa berdasarkan nomor siswa (prepared statement anti SQL Injection)
    $stmt = mysqli_prepare($db, "SELECT id FROM siswa WHERE nomor_siswa = ?");
    mysqli_stmt_bind_param($stmt, "s", $nomor_siswa);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $siswa  = mysqli_fetch_assoc($result);

    if ($siswa) {
        $id = $siswa['id'];

        // Hapus token lama milik siswa ini, supaya hanya ada satu token aktif
        $hapus = mysqli_prepare($db, "DELETE FROM password_reset_siswa WHERE siswa_id = ?");
        mysqli_stmt_bind_param($hapus, "i", $id);
        mysqli_stmt_execute($hapus);

        // Token acak 64 karakter hex. Token ASLI hanya ada di link;
        // yang disimpan di database adalah HASH-nya (sha256 = 64 karakter,
        // pas dengan kolom CHAR(64)). Jadi kalau database bocor,
        // token tidak bisa dipakai.
        $token       = bin2hex(random_bytes(32));
        $token_hash  = hash('sha256', $token);

        // Berlaku 30 menit dari sekarang
        $kedaluwarsa = date("Y-m-d H:i:s", time() + 1800);

        $simpan = mysqli_prepare(
            $db,
            "INSERT INTO password_reset_siswa (siswa_id, token_hash, kedaluwarsa) VALUES (?, ?, ?)"
        );
        mysqli_stmt_bind_param($simpan, "iss", $id, $token_hash, $kedaluwarsa);
        mysqli_stmt_execute($simpan);

        // SIMULASI: link ditampilkan di layar.
        // Di sistem asli, link ini DIKIRIM lewat email, bukan ditampilkan.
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
    <title>Lupa Password Siswa</title>
    <link rel="stylesheet" href="../../assets/css/siswa/login_siswa.css">
</head>

<body>
    <div class="card-login">
        <div class="form-login">

            <?php if ($link): ?>
                <h1>Link Reset Dibuat</h1>
                <p><i>(Mode simulasi: di sistem asli link ini dikirim ke email.)</i></p>
                <p>Link berlaku 30 menit:</p>
                <a href="<?= htmlspecialchars($link) ?>">Klik di sini untuk reset password</a>

            <?php else: ?>
                <form action="" method="POST">
                    <h1>Lupa Password</h1>

                    <?php if ($pesan): ?>
                        <p style="color:red;"><?= htmlspecialchars($pesan) ?></p>
                    <?php endif; ?>

                    <label for="nomor_siswa">No Siswa</label>
                    <input type="text" name="nomor_siswa" id="nomor_siswa" autocomplete="off" placeholder="contoh: SW26001" required><br>

                    <button type="submit" name="submit">Buat Link Reset</button>
                    <p class="register-link"><a href="login_siswa.php">Kembali ke Login</a></p>
                </form>
            <?php endif; ?>

        </div>
    </div>
</body>

</html>