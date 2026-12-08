<?php

// session_start() WAJIB dipanggil paling atas (sebelum ada output HTML).
// Fungsinya mengaktifkan "session", yaitu penyimpanan data sementara
// di server yang mengingat pengguna selama dia berpindah halaman.
// Contoh: setelah login, halaman lain bisa tahu "ini pengajar si A".
session_start();

// Memanggil file functions.php yang berisi koneksi database ($db).
include "../../config/koneksi.php";
// Memakai variabel koneksi $db yang dibuat di functions.php
global $db;

// Variabel untuk menyimpan pesan error. Kosong = belum ada error.
$pesan = "";

// Blok ini hanya jalan kalau tombol Login (name="submit") sudah ditekan.
if (isset($_POST['submit'])) {

    // Mengambil data dari form.
    // trim() membuang spasi di awal/akhir supaya tidak salah cocok.
    // Password sengaja tidak di-trim karena spasi bisa jadi bagian password.
    $password       = $_POST['password'];
    $nomor_pengajar = trim($_POST['nomor_pengajar']);

    // ---------- MENCARI PENGAJAR DI DATABASE ----------

    // mysqli_prepare() menyiapkan query SQL dengan "placeholder" (?).
    // Tanda ? adalah tempat kosong yang diisi nanti dengan data aman.
    // Cara ini mencegah SQL Injection (serangan lewat input form).
    // Query ini artinya: ambil data pengajar yang nomor_pengajar-nya cocok.
    $stmt = mysqli_prepare(
        $db,
        "SELECT id, username, password, nomor_pengajar
         FROM pengajar
         WHERE nomor_pengajar = ?"
    );

    // mysqli_stmt_bind_param() mengisi tanda ? dengan variabel.
    // "s" = satu parameter bertipe string.
    // Jumlah huruf tipe HARUS sama dengan jumlah tanda ? di query.
    mysqli_stmt_bind_param($stmt, "s", $nomor_pengajar);

    // Menjalankan query yang sudah disiapkan
    mysqli_stmt_execute($stmt);

    // Mengambil hasil query dalam bentuk "result set" (tabel hasil)
    $result = mysqli_stmt_get_result($stmt);

    // mysqli_fetch_assoc() mengambil SATU baris hasil dan mengubahnya
    // jadi array asosiatif, yaitu array yang kuncinya berupa nama kolom.
    // Contoh hasil: $pengajar['username'], $pengajar['password'], dst.
    // Kalau data tidak ditemukan, hasilnya NULL (dianggap false).
    $pengajar = mysqli_fetch_assoc($result);

    // ---------- MEMERIKSA PASSWORD ----------

    // Kondisi ini punya dua syarat yang digabung dengan && (DAN):
    //   1. $pengajar         -> data pengajar ketemu (bukan NULL)
    //   2. password_verify() -> mencocokkan password yang diketik
    //      dengan hash di database. Ini pasangan dari password_hash()
    //      yang dipakai saat register. Kita tidak bisa membandingkan
    //      pakai == karena password di database sudah di-hash.
    // Karena pakai &&, kalau $pengajar kosong maka password_verify
    // tidak dijalankan sama sekali (menghindari error).
    if ($pengajar && password_verify($password, $pengajar['password'])) {

        // Membuat ID session baru dan membuang yang lama.
        // Tujuannya keamanan: mencegah "session fixation"
        // (penyerang memakai ID session lama untuk membajak akun).
        // true = hapus file session lama.
        session_regenerate_id(true);

        // Menyimpan data secukupnya ke session (TANPA password).
        // Data ini bisa dibaca di halaman lain lewat $_SESSION[...]
        $_SESSION['id_pengajar']       = $pengajar['id'];
        $_SESSION['username_pengajar'] = $pengajar['username'];
        $_SESSION['nomor_pengajar']    = $pengajar['nomor_pengajar'];

        // Mengarahkan (redirect) pengguna ke halaman pengajar
        header("Location: ../dashboard/halaman_pengajar.php");

        // exit WAJIB setelah header Location supaya script berhenti
        // dan tidak menjalankan kode di bawahnya.
        exit;
    } else {
        // Pesan sengaja dibuat umum agar tidak membocorkan
        // mana yang salah (nomor pengajar atau password).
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

                <!-- Menampilkan pesan error hanya kalau $pesan tidak kosong.
                     htmlspecialchars() mengamankan teks dari serangan XSS. -->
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