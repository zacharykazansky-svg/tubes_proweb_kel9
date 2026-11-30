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
    "SELECT tugas.id AS tugas_id, tugas.judul, tugas.tenggat, kelas.nama_kelas,
            siswa.nomor_siswa, siswa.nama, siswa.username,
            pengumpulan.jawaban, pengumpulan.file, pengumpulan.waktu_kirim
     FROM tugas
     JOIN kelas ON kelas.id = tugas.kelas_id
     LEFT JOIN pengumpulan ON pengumpulan.tugas_id = tugas.id
     LEFT JOIN siswa       ON siswa.id = pengumpulan.siswa_id
     WHERE kelas.pengajar_id = ?
     ORDER BY kelas.nama_kelas, tugas.id, pengumpulan.waktu_kirim"
);
mysqli_stmt_bind_param($stmt, "i", $_SESSION['id_pengajar']);
mysqli_stmt_execute($stmt);
$hasil = mysqli_stmt_get_result($stmt);

// Kelompokkan jawaban per tugas
$daftar = [];
while ($row = mysqli_fetch_assoc($hasil)) {
    $id = $row['tugas_id'];
    if (!isset($daftar[$id])) {
        $daftar[$id] = [
            'judul'      => $row['judul'],
            'nama_kelas' => $row['nama_kelas'],
            'tenggat'    => $row['tenggat'],
            'jawaban'    => [],
        ];
    }
    if ($row['nomor_siswa'] !== null) {
        $daftar[$id]['jawaban'][] = $row;
    }
}
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cek Jawaban</title>
</head>

<body>
    <h1>Cek Jawaban Siswa</h1>

    <?php if (empty($daftar)): ?>
        <p>Belum ada tugas. <a href="buat_tugas.php">Buat tugas</a>.</p>
    <?php endif; ?>

    <?php foreach ($daftar as $t): ?>
        <h2><?= htmlspecialchars($t['judul']) ?>
            <small>(<?= htmlspecialchars($t['nama_kelas']) ?>, <?= count($t['jawaban']) ?> jawaban)</small>
        </h2>
        <p>Tenggat: <?= $t['tenggat'] ? htmlspecialchars($t['tenggat']) : "tidak ada" ?></p>

        <?php if (empty($t['jawaban'])): ?>
            <p><i>Belum ada siswa yang mengirim jawaban.</i></p>
        <?php else: ?>
            <table border="1" cellpadding="8">
                <tr>
                    <th>No Siswa</th>
                    <th>Nama</th>
                    <th>Jawaban</th>
                    <th>File</th>
                    <th>Waktu kirim</th>
                </tr>
                <?php foreach ($t['jawaban'] as $j): ?>
                    <?php $telat = $t['tenggat'] && strtotime($j['waktu_kirim']) > strtotime($t['tenggat']); ?>
                    <tr>
                        <td><?= htmlspecialchars($j['nomor_siswa']) ?></td>
                        <td><?= htmlspecialchars($j['nama'] ?: $j['username']) ?></td>
                        <td><?= nl2br(htmlspecialchars($j['jawaban'] ?? '')) ?></td>
                        <td>
                            <?php if ($j['file']): ?>
                                <a href="../uploads/tugas/<?= htmlspecialchars($j['file']) ?>" target="_blank">Unduh</a>
                            <?php else: ?>-<?php endif; ?>
                        </td>
                        <td>
                            <?= htmlspecialchars($j['waktu_kirim']) ?>
                            <?php if ($telat): ?><b style="color:red;">(terlambat)</b><?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </table>
        <?php endif; ?>
    <?php endforeach; ?>

    <p><a href="halaman_pengajar.php">Kembali</a></p>
</body>

</html>