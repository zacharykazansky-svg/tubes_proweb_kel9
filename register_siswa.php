<?php
include "functions.php";

global $db;

// Mengaktifkan mode error untuk mysqli supaya error database
// dilempar sebagai exception, sehingga bisa ditangkap dengan try-catch.
// Tanpa ini, error MySQL hanya jadi warning dan tidak masuk ke catch.
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$pesan = "";
$nomor_baru = "";

if (isset($_POST['submit'])) {

    // Ambil data dari form. trim() menghapus spasi di awal/akhir input.
    $nama     = trim($_POST['nama']);
    $username = trim($_POST['username']);
    $email    = trim($_POST['email']);

    // Password TIDAK disimpan mentah. password_hash() mengubahnya
    // menjadi hash yang aman (tidak bisa dibalik ke password asli).
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);

    // Nomor sementara (7 karakter): huruf "X" + 6 karakter acak (hex).
    // Dibutuhkan karena kolom nomor_siswa tidak boleh kosong/duplikat
    // saat INSERT pertama, padahal nomor asli baru bisa dibuat setelah
    // kita tahu id siswa-nya.
    $sementara = "X" . bin2hex(random_bytes(3));

    // try-catch: jalankan proses, kalau ada error database lompat ke catch
    try {
        // Mulai transaksi: semua query di bawah dianggap satu kesatuan.
        // Kalau salah satu gagal, semuanya bisa dibatalkan (rollback).
        mysqli_begin_transaction($db);

        // ---------- LANGKAH 1: Simpan data siswa ----------
        // Prepared statement: tanda "?" adalah placeholder yang diisi
        // belakangan. Ini mencegah SQL Injection.
        $stmt = mysqli_prepare(
            $db,
            "INSERT INTO siswa (nama, username, email, password, nomor_siswa)
             VALUES (?, ?, ?, ?, ?)"
        );

        // Mengisi 5 placeholder dengan variabel.
        // "sssss" = kelima data bertipe string (s = string).
        mysqli_stmt_bind_param($stmt, "sssss", $nama, $username, $email, $password, $sementara);

        // Jalankan query INSERT
        mysqli_stmt_execute($stmt);

        // ---------- LANGKAH 2: Buat nomor siswa asli ----------
        // Ambil id yang baru saja dibuat otomatis (AUTO_INCREMENT)
        $id = mysqli_insert_id($db);

        // Format: "SW" + tahun 2 digit + id 3 digit
        // date("y")  -> tahun 2 digit, contoh 26
        // str_pad()  -> menambah angka 0 di depan sampai 3 digit
        //               (id 1 jadi "001")
        // Hasil contoh: SW26001
        $nomor_siswa = "SW" . date("y") . str_pad($id, 3, "0", STR_PAD_LEFT);

        // ---------- LANGKAH 3: Ganti nomor sementara ----------
        // UPDATE nomor_siswa dari nomor sementara ke nomor yang asli
        $stmt2 = mysqli_prepare($db, "UPDATE siswa SET nomor_siswa = ? WHERE id = ?");

        // "si" = parameter pertama string (s), kedua integer (i)
        mysqli_stmt_bind_param($stmt2, "si", $nomor_siswa, $id);
        mysqli_stmt_execute($stmt2);

        // Semua query berhasil -> simpan permanen ke database
        mysqli_commit($db);

        // Simpan nomor siswa untuk ditampilkan di halaman sukses
        $nomor_baru = $nomor_siswa;

    } catch (mysqli_sql_exception $e) {
        // Ada error (misalnya username/email sudah dipakai karena
        // kolomnya UNIQUE) -> batalkan semua perubahan transaksi
        mysqli_rollback($db);

        // Pesan error yang ramah untuk pengguna
        $pesan = "Gagal mendaftar. Username atau email mungkin sudah dipakai.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar Siswa</title>
    <link rel="stylesheet" href="register_siswa.css">
</head>

<body>
    <div class="card-daftar">
        <div class="form-daftar">

            <?php if ($nomor_baru): ?>
                <h1>Pendaftaran Berhasil!</h1>

                <!-- htmlspecialchars() mengamankan output dari serangan XSS -->
                <p>Nomor siswa kamu: <b><?= htmlspecialchars($nomor_baru) ?></b></p>
                <p><i>Simpan nomor ini, dibutuhkan saat login.</i></p>
                <a href="login_siswa.php">Lanjut ke Login</a>

            <?php else: ?>
                <form action="" method="POST">
                    <h1>Daftar</h1>

                    <?php if ($pesan): ?>
                        <p style="color:red;"><?= htmlspecialchars($pesan) ?></p>
                    <?php endif; ?>

                    <label for="nama">Nama</label>
                    <input type="text" name="nama" id="nama" placeholder="masukkan nama" required><br>

                    <label for="username">Username</label>
                    <input type="text" name="username" id="username" autocomplete="off" placeholder="masukkan username" required><br>

                    <label for="email">Email </label>
                    <input type="email" name="email" id="email" placeholder="masukkan email" required><br>

                    <label for="password">Password </label>
                    <input type="password" name="password" id="password" autocomplete="new-password" placeholder="masukkan password" required><br>

                    <p><i>Nomor siswa akan dibuat otomatis setelah daftar, contoh: SW26001</i></p>

                    <button type="submit" name="submit">Daftar</button>

                    <div class="login-link">
                        <p>Already have an account?</p>
                        <a href="login_siswa.php">Login</a>
                    </div>
                </form>
            <?php endif; ?>

        </div>
    </div>
</body>

</html>