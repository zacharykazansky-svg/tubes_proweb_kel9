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
    <title>Login Pengajar</title>
    <link rel="stylesheet" href="../../assets/css/pengajar/login_pengajar.css">
</head>

<body>

    <div class="card-login">
        <div class="form-login">

            <!-- action="" artinya data dikirim ke halaman ini sendiri -->
            <form action="" method="POST">

                <h1>Login</h1>
                <?php if ($pesan): ?>
                    <p style="color:red;"><?= htmlspecialchars($pesan) ?></p>
                <?php endif; ?>

                <label for="nomor_pengajar">No Pengajar</label>
                <input type="text" name="nomor_pengajar" id="nomor_pengajar" autocomplete="off" placeholder="Masukkan nomor pengajar" required>

                <!-- new-password dipakai supaya browser tidak mengisi password otomatis -->
                <label for="password">Password</label>
                <input type="password" name="password" id="password" autocomplete="new-password" placeholder="Masukkan password" required><br>

                <button type="submit" name="submit">Login</button>
                <p class="register-link"><a href="lupa_password_pengajar.php">Lupa password?</a></p>
                <p class="register-link">
                    Don't have an account?
                    <a href="register_pengajar.php">Register</a>
                </p>

            </form>

        </div>
    </div>

</body>

</html>