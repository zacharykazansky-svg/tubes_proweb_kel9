<?php
session_start();
include "../../config/koneksi.php";
global $db;

if (!isset($_SESSION['id_pengajar'])) {
    header("Location: ../auth/login_pengajar.php");
    exit;
}
$id_pengajar = $_SESSION['id_pengajar'];

if (isset($_POST['aksi'])) {
    $id      = (int) $_POST['id'];
    $status  = $_POST['aksi'] === 'terima' ? 'diterima' : 'ditolak';
    $balasan = trim($_POST['balasan']);

    // Hanya bisa mengubah komentar di kelas miliknya
    $stmt = mysqli_prepare($db,
        "UPDATE komentar
         JOIN materi ON materi.id = komentar.materi_id
         JOIN kelas  ON kelas.id = materi.kelas_id
         SET komentar.status = ?, komentar.balasan = ?
         WHERE komentar.id = ? AND kelas.pengajar_id = ?");
    mysqli_stmt_bind_param($stmt, "ssii", $status, $balasan, $id, $id_pengajar);
    mysqli_stmt_execute($stmt);

    header("Location: moderasi_komentar.php");
    exit;
}

$stmt = mysqli_prepare($db,
    "SELECT komentar.*, siswa.nama, materi.judul
     FROM komentar
     JOIN siswa  ON siswa.id = komentar.siswa_id
     JOIN materi ON materi.id = komentar.materi_id
     JOIN kelas  ON kelas.id = materi.kelas_id
     WHERE kelas.pengajar_id = ?
     ORDER BY komentar.status = 'menunggu' DESC, komentar.dibuat_pada DESC");
mysqli_stmt_bind_param($stmt, "i", $id_pengajar);
mysqli_stmt_execute($stmt);
$daftar = mysqli_fetch_all(mysqli_stmt_get_result($stmt), MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <title>Moderasi Komentar</title>
</head>

<body>
    <h1>Moderasi Komentar</h1>

    <?php if (!$daftar): ?>
        <p>Belum ada komentar.</p>
    <?php endif; ?>

    <?php foreach ($daftar as $k): ?>
        <form method="POST" style="border:1px solid #999; padding:12px; margin-bottom:12px;">
            <p><small><?= htmlspecialchars($k['judul']) ?> | <?= $k['status'] ?></small></p>
            <p><b><?= htmlspecialchars($k['nama']) ?>:</b> <?= htmlspecialchars($k['isi']) ?></p>
            <input type="hidden" name="id" value="<?= $k['id'] ?>">
            <textarea name="balasan" placeholder="Balasan (opsional)"><?= htmlspecialchars($k['balasan'] ?? '') ?></textarea><br>
            <button type="submit" name="aksi" value="terima">Terima / Simpan balasan</button>
            <button type="submit" name="aksi" value="tolak">Tolak</button>
        </form>
    <?php endforeach; ?>

    <p><a href="../dashboard/halaman_pengajar.php">Kembali</a></p>
</body>

</html>