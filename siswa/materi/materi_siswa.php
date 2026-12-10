<?php
session_start();
//menambahkan file koneksi.php yang berisi koneksi ke database
include "../../config/koneksi.php";
global $db;

if (!isset($_SESSION['id_siswa'])) {
    header("Location: ../auth/login_siswa.php");
    exit;
}
$id_siswa = $_SESSION['id_siswa'];

// Kirim komentar
if (isset($_POST['kirim'])) {
    $materi_id = (int) $_POST['materi_id'];
    $isi = trim($_POST['isi']);

    if ($isi !== '') {
        // INSERT hanya terjadi kalau siswa memang anggota kelas materi itu
        $masukin_komentar = mysqli_prepare($db,
            "INSERT INTO komentar (materi_id, siswa_id, isi)
             SELECT materi.id, kelas_siswa.siswa_id, ?
             FROM materi
             JOIN kelas_siswa ON kelas_siswa.kelas_id = materi.kelas_id
             WHERE materi.id = ? AND kelas_siswa.siswa_id = ?");
        mysqli_stmt_bind_param($masukin_komentar, "sii", $isi, $materi_id, $id_siswa);
        mysqli_stmt_execute($masukin_komentar);
    }
    header("Location: materi_siswa.php");
    exit;
}

$ambil_materi = mysqli_prepare($db,
    "SELECT materi.id, materi.judul, materi.deskripsi, materi.file, materi.dibuat_pada, kelas.nama_kelas
     FROM materi
     JOIN kelas       ON kelas.id = materi.kelas_id
     JOIN kelas_siswa ON kelas_siswa.kelas_id = kelas.id
     WHERE kelas_siswa.siswa_id = ?
     ORDER BY kelas.nama_kelas, materi.dibuat_pada DESC");
mysqli_stmt_bind_param($ambil_materi, "i", $id_siswa);
mysqli_stmt_execute($ambil_materi);
$materi = mysqli_fetch_all(mysqli_stmt_get_result($ambil_materi), MYSQLI_ASSOC);

// Komentar yang sudah diterima, ditambah komentar milik sendiri
$q = mysqli_prepare($db,
    "SELECT komentar.*, siswa.nama
     FROM komentar
     JOIN siswa ON siswa.id = komentar.siswa_id
     WHERE komentar.materi_id = ? AND (komentar.status = 'diterima' OR komentar.siswa_id = ?)
     ORDER BY komentar.dibuat_pada");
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
        <p>Belum ada materi. Pastikan kamu sudah <a href="../kelas/gabung_kelas.php">bergabung ke kelas</a>.</p>
    <?php endif; ?>

    <?php foreach ($materi as $m): ?>
        <div style="border:1px solid #999; padding:12px; margin-bottom:12px;">
            <h2><?= htmlspecialchars($m['judul']) ?></h2>
            <p><small>Kelas: <?= htmlspecialchars($m['nama_kelas']) ?> | <?= htmlspecialchars($m['dibuat_pada']) ?></small></p>
            <p><?= nl2br(htmlspecialchars($m['deskripsi'] ?? '')) ?></p>
            <?php if ($m['file']): ?>
                <p><a href="../../uploads/materi/<?= htmlspecialchars($m['file']) ?>" target="_blank">Unduh lampiran</a></p>
            <?php endif; ?>

            <h3>Komentar</h3>
            <?php
            mysqli_stmt_bind_param($q, "ii", $m['id'], $id_siswa);
            mysqli_stmt_execute($q);
            foreach (mysqli_stmt_get_result($q) as $k):
            ?>
                <p>
                    <b><?= htmlspecialchars($k['nama']) ?>:</b> <?= htmlspecialchars($k['isi']) ?>
                    <?php if ($k['status'] !== 'diterima'): ?>
                        <i>(<?= $k['status'] ?>)</i>
                    <?php elseif ($k['balasan']): ?>
                        <br>↳ <b>Pengajar:</b> <?= htmlspecialchars($k['balasan']) ?>
                    <?php endif; ?>
                </p>
            <?php endforeach; ?>

            <form method="POST">
                <input type="hidden" name="materi_id" value="<?= $m['id'] ?>">
                <input type="text" name="isi" placeholder="Tulis komentar..." required>
                <button type="submit" name="kirim">Kirim</button>
            </form>
        </div>
    <?php endforeach; ?>

    <p><a href="../dashboard/halaman_siswa.php">Kembali</a></p>
</body>

</html>