<?php
session_start();

//lempar ke halaman login jika tidak ada id siswa
if (!isset($_SESSION['id_siswa'])) {
    header("Location: ../auth/login_siswa.php");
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
    //link untuk ke berbagai fitur
    
    <ul>
        <li><a href="../profil/profil_siswa.php">Profil Saya</a></li>
        <li><a href="../kelas/gabung_kelas.php">Gabung Kelas</a></li>
        <li><a href="../materi/materi_siswa.php">Materi</a></li>
        <li><a href="../tugas/tugas_siswa.php">Tugas</a></li>
        <li><a href="../auth/logout_siswa.php">Logout</a></li>

    </ul>
</body>

</html>