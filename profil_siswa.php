<?php
session_start();
include "functions.php";
global $db;

if (!isset($_SESSION['id_siswa'])) {
    header("Location: login_siswa.php");
    exit;
}

$stmt = mysqli_prepare(
    $db,
    "SELECT nama, username, email, nomor_siswa FROM siswa WHERE id = ?"
);
mysqli_stmt_bind_param($stmt, "i", $_SESSION['id_siswa']);
mysqli_stmt_execute($stmt);
$siswa = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profil Siswa</title>
</head>

<body>
    <h1>Identitas Siswa</h1>
    <ul>
        <li>Nama : <?= htmlspecialchars($siswa['nama']); ?></li>
        <li>Username : <?= htmlspecialchars($siswa['username']); ?></li>
        <li>Email : <?= htmlspecialchars($siswa['email']); ?></li>
        <li>Nomor Siswa : <?= htmlspecialchars($siswa['nomor_siswa']); ?></li>
    </ul>
    <a href="halaman_siswa.php">Kembali</a>
</body>

</html>