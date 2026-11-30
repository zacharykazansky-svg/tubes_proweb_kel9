<?php

// session_start() WAJIB dipanggil paling atas (sebelum ada output HTML).
// Fungsinya mengaktifkan "session", yaitu penyimpanan data sementara
// di server yang mengingat pengguna selama dia berpindah halaman.
// Contoh: setelah login, halaman lain bisa tahu "ini siswa si A".
session_start();

include "functions.php";

global $db;

$pesan = "";

if (isset($_POST['submit'])) {

    $email       = trim($_POST['email']);

    $password    = $_POST['password'];
    $nomor_siswa = trim($_POST['nomor_siswa']);

    // ---------- MENCARI SISWA DI DATABASE ----------

    // mysqli_prepare() menyiapkan query SQL dengan "placeholder" (?).
    // Tanda ? adalah tempat kosong yang diisi nanti dengan data aman.
    // Cara ini mencegah SQL Injection (serangan lewat input form).
    // Query ini artinya: ambil data siswa yang email DAN nomor_siswa-nya cocok.
    $stmt = mysqli_prepare(
        $db,
        "SELECT id, nama, username, email, password, nomor_siswa
         FROM siswa
         WHERE email = ? AND nomor_siswa = ?"
    );

    // mysqli_stmt_bind_param() mengisi tanda ? dengan variabel.
    // "ss" = dua-duanya bertipe string (s = string).
    // Urutan variabel sesuai urutan tanda ? :
    //   ? pertama  -> $email
    //   ? kedua    -> $nomor_siswa
    mysqli_stmt_bind_param($stmt, "ss", $email, $nomor_siswa);

    // Menjalankan query yang sudah disiapkan
    mysqli_stmt_execute($stmt);

    // Mengambil hasil query dalam bentuk "result set" (tabel hasil)
    $result = mysqli_stmt_get_result($stmt);

    // mysqli_fetch_assoc() mengambil SATU baris hasil dan mengubahnya
    // jadi array asosiatif, yaitu array yang kuncinya berupa nama kolom.
    // Contoh hasil: $siswa['nama'], $siswa['email'], dst.
    // Kalau data tidak ditemukan, hasilnya NULL (dianggap false).
    $siswa  = mysqli_fetch_assoc($result);

    // ---------- MEMERIKSA PASSWORD ----------

    // Kondisi ini punya dua syarat yang digabung dengan && (DAN):
    //   1. $siswa        -> data siswa ketemu (bukan NULL)
    //   2. password_verify() -> mencocokkan password yang diketik
    //      dengan hash di database. Ini pasangan dari password_hash()
    //      yang dipakai saat register. Kita tidak bisa membandingkan
    //      pakai == karena password di database sudah di-hash.
    // Karena pakai &&, kalau $siswa kosong maka password_verify
    // tidak dijalankan sama sekali (menghindari error).
    if ($siswa && password_verify($password, $siswa['password'])) {

        // Membuat ID session baru dan membuang yang lama.
        // Tujuannya keamanan: mencegah "session fixation"
        // (penyerang memakai ID session lama untuk membajak akun).
        // true = hapus file session lama.
        session_regenerate_id(true);

        $_SESSION['id_siswa']       = $siswa['id'];
        $_SESSION['username_siswa'] = $siswa['username'];
        $_SESSION['nomor_siswa']    = $siswa['nomor_siswa'];

        header("Location: halaman_siswa.php");

        exit;

    } else {
        $pesan = "Email, password, atau nomor siswa salah.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login Siswa</title>
    <link rel="stylesheet" href="login_siswa.css">
</head>

<body>
    <div class="card-login">
        <div class="form-login">
            
            <form action="" method="POST">
                <h1>Login</h1>

                <label for="email">Email </label>
                <input type="email" name="email" id="email" autocomplete="off" placeholder="masukkan email" required><br>

                <label for="password">Password </label>
                <input type="password" name="password" id="password" autocomplete="new-password" placeholder="masukkan password" required><br>

                <label for="nomor_siswa">No Siswa </label>
                <input type="text" name="nomor_siswa" id="nomor_siswa" placeholder="masukkan nomor siswa" required><br>

                <?php if ($pesan): ?>
        
                    <p style="color:red;"><?= htmlspecialchars($pesan) ?></p>
                <?php endif; ?>

                <button type="submit" name="submit">Login</button>
                <p class="register-link"> Don't have an account? <a href="register_siswa.php">Register</a></p>
            </form>
        </div>
    </div>
</body>

</html>