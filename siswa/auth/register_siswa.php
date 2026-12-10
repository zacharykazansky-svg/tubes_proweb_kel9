<?php
//menambahkan file koneksi.php yang berisi koneksi ke database
include "../../config/koneksi.php";
global $db;
//mengaktifkan pelaporan error MySQLi
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$pesan = "";
$nomor_baru = "";

//lakukan jika tombol dengan name submit di tekan
if (isset($_POST['submit'])) {

    /*menyimpan inputan dengan name sesuai dengan 
    nama kolom di tabel database*/
    $nama       = trim($_POST['nama']);
    $username   = trim($_POST['username']);
    $email      = trim($_POST['email']);
    $password   = $_POST['password'];

    // ---------- VALIDASI SERVER ----------
    if ($nama === "" || strlen($nama) > 100) {
        $pesan = "Nama wajib diisi (maksimal 100 karakter).";
    } elseif (!preg_match('/^[A-Za-z0-9_.]{3,30}$/', $username)) {
        $pesan = "Username 3-30 karakter, hanya huruf, angka, _ dan .";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $pesan = "Format email tidak valid.";
    } elseif (strlen($password) < 8) {
        $pesan = "Password minimal 8 karakter.";
    } else {
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $sementara = "X" . bin2hex(random_bytes(3));

        try {
            mysqli_begin_transaction($db);

            //menyiapkan query sql
            $tambah_data = mysqli_prepare($db, "INSERT INTO siswa (nama, username, email, password, nomor_siswa) VALUES (?, ?, ?, ?, ?)");
            //memasukkan nilai variabel ke tanda ?
            mysqli_stmt_bind_param($tambah_data, "sssss", $nama, $username, $email, $hash, $sementara);
            //menjalankan query nya
            mysqli_stmt_execute($tambah_data);

            // Nomor siswa: SW + tahun + id, contoh SW26001
            $id = mysqli_insert_id($db);
            $nomor_siswa = "SW" . date("y") . str_pad($id, 3, "0", STR_PAD_LEFT);

            //mengganti nomor siswa sementara menjadi nomor baru
            $update_nomor = mysqli_prepare($db, "UPDATE siswa SET nomor_siswa = ? WHERE id = ?");
            mysqli_stmt_bind_param($update_nomor, "si", $nomor_siswa, $id);
            mysqli_stmt_execute($update_nomor);

            mysqli_commit($db);
            $nomor_baru = $nomor_siswa;
            //menangkap kesalahan lalu membatalkan register
        } catch (mysqli_sql_exception $e) {
            mysqli_rollback($db);
            $pesan = "Gagal mendaftar. Username atau email mungkin sudah dipakai.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar Siswa</title>
    <link rel="stylesheet" href="../../assets/css/siswa/register_siswa.css">
    <style>
        .error-js {
            color: red;
            font-size: 13px;
            display: block;
        }
    </style>
</head>

<body>
    <div class="card-daftar">
        <div class="form-daftar">

            <?php if ($nomor_baru): ?>
                <h1>Pendaftaran Berhasil!</h1>
                <p>Nomor siswa kamu: <b><?= htmlspecialchars($nomor_baru) ?></b></p>
                <p><i>Simpan nomor ini, dibutuhkan saat login.</i></p>
                <a href="login_siswa.php">Lanjut ke Login</a>

            <?php else: ?>
                <!-- novalidate: matikan popup bawaan browser, diganti jQuery -->
                <form action="" method="POST" id="form-daftar" novalidate>
                    <h1>Daftar</h1>

                    <?php if ($pesan): ?>
                        <p style="color:red;"><?= htmlspecialchars($pesan) ?></p>
                    <?php endif; ?>

                    <label for="nama">Nama</label>
                    <input type="text" name="nama" id="nama" placeholder="masukkan nama" value="<?= htmlspecialchars($_POST['nama'] ?? '') ?>"><br>

                    <label for="username">Username</label>
                    <input type="text" name="username" id="username" autocomplete="off" placeholder="masukkan username" value="<?= htmlspecialchars($_POST['username'] ?? '') ?>"><br>

                    <label for="email">Email</label>
                    <input type="email" name="email" id="email" placeholder="masukkan email" value="<?= htmlspecialchars($_POST['email'] ?? '') ?>"><br>

                    <label for="password">Password</label>
                    <input type="password" name="password" id="password" autocomplete="new-password" placeholder="minimal 8 karakter"><br>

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
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="../../assets/js/siswa/validasi_register.js"></script>
</body>

</html>