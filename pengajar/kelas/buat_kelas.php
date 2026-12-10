<?php
session_start();
//menambahkan file koneksi.php yang berisi koneksi ke database
include "../../config/koneksi.php";
global $db;

if (!isset($_SESSION['id_pengajar'])) {
    header("Location: ../auth/login_pengajar.php");
    exit;
}

$id_pengajar = $_SESSION['id_pengajar'];
$pesan = "";

if (isset($_POST['buat_kelas'])) {
    $nama_kelas = trim($_POST['nama_kelas']);

    if ($nama_kelas === "") {
        $pesan = "Nama kelas tidak boleh kosong.";
    } else {
        // Cegah nama kelas kembar milik pengajar yang sama
        $cek = mysqli_prepare($db, "SELECT id FROM kelas WHERE nama_kelas = ? AND pengajar_id = ?");
        mysqli_stmt_bind_param($cek, "si", $nama_kelas, $id_pengajar);
        mysqli_stmt_execute($cek);
        $ada = mysqli_fetch_assoc(mysqli_stmt_get_result($cek));

        if ($ada) {
            $pesan = "Kamu sudah punya kelas dengan nama itu.";
        } else {
            $tambah_kelas = mysqli_prepare($db, "INSERT INTO kelas (nama_kelas, pengajar_id) VALUES (?, ?)");
            mysqli_stmt_bind_param($tambah_kelas, "si", $nama_kelas, $id_pengajar);
            mysqli_stmt_execute($tambah_kelas);

            header("Location: kelas_pengajar.php");
            exit;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Buat Kelas</title>
</head>

<body>
    <h1>Buat Kelas</h1>

    <?php if ($pesan): ?>
        <p style="color:red;"><?= htmlspecialchars($pesan) ?></p>
    <?php endif; ?>

    <form action="" method="POST">
        <label for="nama_kelas">Nama Kelas</label>
        <input type="text" name="nama_kelas" id="nama_kelas" placeholder="contoh: dasar_pemrograman" required>
        <button type="submit" name="buat_kelas">Buat Kelas</button>
    </form>

    <a href="kelas_pengajar.php">Lihat Kelas Saya</a> |
    <a href="../dashboard/halaman_pengajar.php">Kembali</a>
</body>

</html>