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
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login Siswa</title>
    <link rel="stylesheet" href="../../assets/css/siswa/login_siswa.css">
</head>

<body>
    <div class="card-login">
        <div class="form-login">

            <form action="" method="POST">
                <h1>Login</h1>

                <label for="nomor_siswa">No Siswa </label>
                <input type="text" name="nomor_siswa" id="nomor_siswa" autocomplete="off" placeholder="masukkan nomor siswa" required><br>

                <label for="password">Password </label>
                <input type="password" name="password" id="password" autocomplete="new-password" placeholder="masukkan password" required><br>

                <?php if ($pesan): ?>
                    <p style="color:red;"><?= htmlspecialchars($pesan) ?></p>
                <?php endif; ?>

                <button type="submit" name="submit">Login</button>
                <p class="register-link"><a href="lupa_password_siswa.php">Lupa password?</a></p>
                <p class="register-link"> Don't have an account? <a href="register_siswa.php">Register</a></p>
            </form>
        </div>
    </div>
</body>

</html>