<?php
session_start();
include "../halaman siswa/functions.php";
global $db;

$pesan = "";

if (isset($_POST['submit'])) {
    $email          = trim($_POST['email']);
    $password       = $_POST['password'];
    $nomor_pengajar = trim($_POST['nomor_pengajar']);

    $stmt = mysqli_prepare(
        $db,
        "SELECT id, username, password, nomor_pengajar
         FROM pengajar
         WHERE email = ? AND nomor_pengajar = ?"
    );
    mysqli_stmt_bind_param($stmt, "ss", $email, $nomor_pengajar);
    mysqli_stmt_execute($stmt);
    $pengajar = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

    if ($pengajar && password_verify($password, $pengajar['password'])) {
        session_regenerate_id(true);

        // Simpan secukupnya (TANPA password)
        $_SESSION['id_pengajar']       = $pengajar['id'];
        $_SESSION['username_pengajar'] = $pengajar['username'];
        $_SESSION['nomor_pengajar']    = $pengajar['nomor_pengajar'];

        header("Location: halaman_pengajar.php");
        exit;
    } else {
        $pesan = "Email, password, atau nomor pengajar salah.";
    }
}
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login Pengajar</title>
    <link rel="stylesheet" href="login_pengajar.css">
</head>

<body>

    <div class="card-login">
        <div class="form-login">

            <form action="" method="POST">

                <h1>Login</h1>

                <?php if ($pesan): ?>
                    <p style="color:red;"><?= htmlspecialchars($pesan) ?></p>
                <?php endif; ?>

                <label for="email">Email</label>
                <input type="email" name="email" id="email" autocomplete="off" placeholder="Masukkan email" required>

                <label for="password">Password</label>
                <input type="password" name="password" id="password" autocomplete="new-password" placeholder="Masukkan password" required>

                <label for="nomor_pengajar">No Pengajar</label>
                <input type="text" name="nomor_pengajar" id="nomor_pengajar" placeholder="Masukkan nomor pengajar" required><br>
                <button type="submit" name="submit">Login</button>
                <p class="register-link">
                    Don't have an account?
                    <a href="register_pengajar.php">Register</a>
                </p>

            </form>

        </div>
    </div>

</body>

</html>