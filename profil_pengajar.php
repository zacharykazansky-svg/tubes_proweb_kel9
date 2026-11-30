<?php
session_start();
include "../halaman siswa/functions.php";
global $db;

if (!isset($_SESSION['id_pengajar'])) {
    header("Location: login_pengajar.php");
    exit;
}

$stmt = mysqli_prepare(
    $db,
    "SELECT nama, username, email, nomor_pengajar, pendidikan
     FROM pengajar
     WHERE id = ?"
);
mysqli_stmt_bind_param($stmt, "i", $_SESSION['id_pengajar']);
mysqli_stmt_execute($stmt);
$pengajar = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

if (!$pengajar) {
    session_destroy();
    header("Location: login_pengajar.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profil Pengajar</title>
    <link rel="stylesheet" href="profil_pengajar.css">
</head>

<body>
    <h1>Identitas Pengajar</h1>
    <ul>
        <li>Nama : <?= htmlspecialchars($pengajar['nama']) ?></li>
        <li>Username : <?= htmlspecialchars($pengajar['username']) ?></li>
        <li>Email : <?= htmlspecialchars($pengajar['email']) ?></li>
        <li>Nomor Pengajar : <?= htmlspecialchars($pengajar['nomor_pengajar']) ?></li>
        <li>Pendidikan : <?= htmlspecialchars($pengajar['pendidikan']) ?></li>
    </ul>
    <a href="halaman_pengajar.php">Kembali</a>
    <a href="logout_pengajar.php">Logout</a>
</body>

</html>