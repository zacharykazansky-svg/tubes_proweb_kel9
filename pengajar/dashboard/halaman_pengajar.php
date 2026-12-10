<?php
session_start();

if (!isset($_SESSION['id_pengajar'])) {
    header("Location: ../auth/login_pengajar.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Halaman Pengajar</title>
</head>

<body>
    <h1>Selamat datang, <?= htmlspecialchars($_SESSION['username_pengajar']); ?>!</h1>
    <p>Nomor pengajar: <b><?= htmlspecialchars($_SESSION['nomor_pengajar']); ?></b></p>

    <ul>
        <li><a href="../profil/profil_pengajar.php">Profil Saya</a></li>
        <li><a href="../kelas/buat_kelas.php">Buat Kelas</a></li>
        <li><a href="../kelas/kelas_pengajar.php">Kelas Saya</a></li>
        <li><a href="../materi/buat_materi.php">Buat Materi</a></li>
        <li><a href="../materi/moderasi_komentar.php">Moderasi Komentar</a></li>
        <li><a href="../tugas/buat_tugas.php">Buat Tugas</a></li>
        <li><a href="../tugas/cek_jawaban.php">Cek Jawaban</a></li>
        <li><a href="../auth/logout_pengajar.php">Logout</a></li>
    </ul>
</body>

</html>