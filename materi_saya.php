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
    "SELECT materi.judul, materi.deskripsi, materi.file, materi.dibuat_pada, kelas.nama_kelas
     FROM materi
     JOIN kelas       ON kelas.id = materi.kelas_id
     JOIN kelas_siswa ON kelas_siswa.kelas_id = kelas.id
     WHERE kelas_siswa.siswa_id = ?
     ORDER BY kelas.nama_kelas, materi.dibuat_pada DESC"
);
mysqli_stmt_bind_param($stmt, "i", $_SESSION['id_siswa']);
mysqli_stmt_execute($stmt);
$materi = mysqli_fetch_all(mysqli_stmt_get_result($stmt), MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Materi Saya</title>
</head>

<body>
    <h1>Materi</h1>

    <?php if (empty($materi)): ?>
        <p>Belum ada materi. Pastikan kamu sudah <a href="gabung_kelas.php">bergabung ke kelas</a>.</p>
    <?php endif; ?>

    <?php foreach ($materi as $m): ?>
        <div style="border:1px solid #999; padding:12px; margin-bottom:12px;">
            <h2><?= htmlspecialchars($m['judul']) ?></h2>
            <p><small>Kelas: <?= htmlspecialchars($m['nama_kelas']) ?> | <?= htmlspecialchars($m['dibuat_pada']) ?></small></p>
            <p><?= nl2br(htmlspecialchars($m['deskripsi'] ?? '')) ?></p>
            <?php if ($m['file']): ?>
                <p><a href="../uploads/materi/<?= htmlspecialchars($m['file']) ?>" target="_blank">Unduh lampiran</a></p>
            <?php endif; ?>
        </div>
    <?php endforeach; ?>

    <p><a href="halaman_siswa.php">Kembali</a></p>
</body>

</html>