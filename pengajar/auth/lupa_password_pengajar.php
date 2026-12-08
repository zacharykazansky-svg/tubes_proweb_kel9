<?php
include "../../config/koneksi.php";

global $db;

$pesan = "";
$link  = "";

if (isset($_POST['submit'])) {

    $nomor_pengajar = trim($_POST['nomor_pengajar']);

    // Cari pengajar berdasarkan nomor pengajar (prepared statement anti SQL Injection)
    $stmt = mysqli_prepare($db, "SELECT id FROM pengajar WHERE nomor_pengajar = ?");
    mysqli_stmt_bind_param($stmt, "s", $nomor_pengajar);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $pengajar  = mysqli_fetch_assoc($result);

    if ($pengajar) {
        $id = $pengajar['id'];

        // Hapus token lama milik pengajar ini, supaya hanya ada satu token aktif
        $hapus = mysqli_prepare($db, "DELETE FROM password_reset_pengajar WHERE pengajar_id = ?");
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
            "INSERT INTO password_reset_pengajar (pengajar_id, token_hash, kedaluwarsa) VALUES (?, ?, ?)"
        );
        mysqli_stmt_bind_param($simpan, "iss", $id, $token_hash, $kedaluwarsa);
        mysqli_stmt_execute($simpan);

        // SIMULASI: link ditampilkan di layar.
        // Di sistem asli, link ini DIKIRIM lewat email, bukan ditampilkan.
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
    <title>Lupa Password Pengajar</title>
    <link rel="stylesheet"  href="../../assets/css/pengajar/login_pengajar.css">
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

                    <label for="nomor_pengajar">No Pengajar</label>
                    <input type="text" name="nomor_pengajar" id="nomor_pengajar" autocomplete="off" placeholder="contoh: PG26001" required><br>

                    <button type="submit" name="submit">Buat Link Reset</button>
                    <p class="register-link"><a href="login_pengajar.php">Kembali ke Login</a></p>
                </form>
            <?php endif; ?>

        </div>
    </div>
</body>

</html>