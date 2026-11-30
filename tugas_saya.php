<?php
session_start();
header("Cache-Control: no-store, no-cache, must-revalidate");
include "functions.php";
global $db;

if (!isset($_SESSION['id_siswa'])) {
    header("Location: login_siswa.php");
    exit;
}

$id_siswa = $_SESSION['id_siswa'];

// ---------- Proses kirim jawaban ----------
if (isset($_POST['kirim'])) {
    $tugas_id = (int) $_POST['tugas_id'];
    $jawaban  = trim($_POST['jawaban']);

    // Tugas harus berasal dari kelas yang diikuti siswa ini
    $cek = mysqli_prepare(
        $db,
        "SELECT tugas.id, tugas.tenggat
         FROM tugas
         JOIN kelas_siswa ON kelas_siswa.kelas_id = tugas.kelas_id
         WHERE tugas.id = ? AND kelas_siswa.siswa_id = ?"
    );
    mysqli_stmt_bind_param($cek, "ii", $tugas_id, $id_siswa);
    mysqli_stmt_execute($cek);
    $tugas = mysqli_fetch_assoc(mysqli_stmt_get_result($cek));

    if (!$tugas) {
        $_SESSION['pesan_tugas'] = "Tugas tidak ditemukan.";
    } elseif ($tugas['tenggat'] && strtotime($tugas['tenggat']) < time()) {
        $_SESSION['pesan_tugas'] = "Tenggat sudah lewat, jawaban tidak bisa dikirim.";
    } else {
        $sudah = mysqli_prepare($db, "SELECT id FROM pengumpulan WHERE tugas_id = ? AND siswa_id = ?");
        mysqli_stmt_bind_param($sudah, "ii", $tugas_id, $id_siswa);
        mysqli_stmt_execute($sudah);

        if (mysqli_fetch_assoc(mysqli_stmt_get_result($sudah))) {
            $_SESSION['pesan_tugas'] = "Kamu sudah mengirim jawaban untuk tugas ini.";
        } else {
            $up = simpanFile('file', 'tugas');
            if (!$up['ok']) {
                $_SESSION['pesan_tugas'] = $up['pesan'];
            } elseif ($jawaban === "" && $up['nama'] === null) {
                $_SESSION['pesan_tugas'] = "Isi jawaban atau lampirkan file.";
            } else {
                $ins = mysqli_prepare(
                    $db,
                    "INSERT INTO pengumpulan (tugas_id, siswa_id, jawaban, file) VALUES (?, ?, ?, ?)"
                );
                mysqli_stmt_bind_param($ins, "iiss", $tugas_id, $id_siswa, $jawaban, $up['nama']);
                mysqli_stmt_execute($ins);
                $_SESSION['pesan_tugas'] = "Jawaban berhasil dikirim!";
            }
        }
    }

    // Redirect supaya refresh tidak mengirim ulang form
    header("Location: tugas_saya.php");
    exit;
}

$pesan = $_SESSION['pesan_tugas'] ?? "";
unset($_SESSION['pesan_tugas']);

// ---------- Daftar tugas dari kelas yang diikuti ----------
$stmt = mysqli_prepare(
    $db,
    "SELECT tugas.id, tugas.judul, tugas.deskripsi, tugas.file, tugas.tenggat,
            kelas.nama_kelas,
            pengumpulan.id AS sudah_kirim, pengumpulan.waktu_kirim
     FROM tugas
     JOIN kelas       ON kelas.id = tugas.kelas_id
     JOIN kelas_siswa ON kelas_siswa.kelas_id = kelas.id AND kelas_siswa.siswa_id = ?
     LEFT JOIN pengumpulan ON pengumpulan.tugas_id = tugas.id AND pengumpulan.siswa_id = ?
     ORDER BY tugas.dibuat_pada DESC"
);
mysqli_stmt_bind_param($stmt, "ii", $id_siswa, $id_siswa);
mysqli_stmt_execute($stmt);
$tugasList = mysqli_fetch_all(mysqli_stmt_get_result($stmt), MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tugas Saya</title>
</head>

<body>
    <h1>Tugas</h1>

    <?php if ($pesan): ?>
        <p><b><?= htmlspecialchars($pesan) ?></b></p>
    <?php endif; ?>

    <?php if (empty($tugasList)): ?>
        <p>Belum ada tugas. Pastikan kamu sudah <a href="gabung_kelas.php">bergabung ke kelas</a>.</p>
    <?php endif; ?>

    <?php foreach ($tugasList as $t): ?>
        <?php $lewat = $t['tenggat'] && strtotime($t['tenggat']) < time(); ?>
        <div style="border:1px solid #999; padding:12px; margin-bottom:12px;">
            <h2><?= htmlspecialchars($t['judul']) ?></h2>
            <p><small>
                Kelas: <?= htmlspecialchars($t['nama_kelas']) ?> |
                Tenggat: <?= $t['tenggat'] ? htmlspecialchars($t['tenggat']) : "tidak ada" ?>
            </small></p>
            <p><?= nl2br(htmlspecialchars($t['deskripsi'] ?? '')) ?></p>
            <?php if ($t['file']): ?>
                <p><a href="../uploads/tugas/<?= htmlspecialchars($t['file']) ?>" target="_blank">Unduh lampiran tugas</a></p>
            <?php endif; ?>

            <?php if ($t['sudah_kirim']): ?>
                <p style="color:green;"><b>Sudah dikirim</b> pada <?= htmlspecialchars($t['waktu_kirim']) ?></p>
            <?php elseif ($lewat): ?>
                <p style="color:red;"><b>Tenggat sudah lewat.</b></p>
            <?php else: ?>
                <form action="" method="POST" enctype="multipart/form-data">
                    <input type="hidden" name="tugas_id" value="<?= (int) $t['id'] ?>">
                    <label>Jawaban</label><br>
                    <textarea name="jawaban" rows="4" cols="50"></textarea><br>
                    <label>Lampiran (opsional, maks 5 MB)</label><br>
                    <input type="file" name="file"><br><br>
                    <button type="submit" name="kirim">Kirim Jawaban</button>
                </form>
            <?php endif; ?>
        </div>
    <?php endforeach; ?>

    <p><a href="halaman_siswa.php">Kembali</a></p>
</body>

</html>