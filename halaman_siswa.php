<?php
session_start();

if (!isset($_SESSION['id_siswa'])) {
    header("Location: login_siswa.php");
    exit;
}


?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Halaman Siswa</title>
</head>

<body>
    <h1>Selamat datang, <?= htmlspecialchars($_SESSION['username_siswa']); ?>!</h1>
    <p>Nomor siswa: <b><?= htmlspecialchars($_SESSION['nomor_siswa']); ?></b></p>

    <ul>
        <li><a href="profil_siswa.php">Profil Saya</a></li>
        <li><a href="gabung_kelas.php">Gabung Kelas</a></li>
        <li><a href="materi_saya.php">Materi</a></li>
        <li><a href="tugas_saya.php">Tugas</a></li>
        <li><a href="logout_siswa.php">Logout</a></li>

    </ul>
</body>

</html>