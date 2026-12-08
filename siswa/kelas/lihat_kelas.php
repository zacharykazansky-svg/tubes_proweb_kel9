<?php
session_start();
header("Cache-Control: no-store, no-cache, must-revalidate");

include "../../config/koneksi.php";
global $db;

if (!isset($_SESSION['id_siswa'])) {
    header("Location: ../auth/login_siswa.php");
    exit;
}

$id_siswa             = $_SESSION['id_siswa'];
$kelas_id             = (int) ($_GET['id'] ?? 0);
$folder_foto_siswa          = "../../uploads/profil/siswa/";
$folder_foto_pengajar = "../../uploads/profil/pengajar/";

// Ambil data kelas + pengajar (termasuk foto), sekaligus pastikan
// siswa ini memang anggota kelas.
$stmt = mysqli_prepare(
    $db,
    "SELECT kelas.id, kelas.nama_kelas,
            pengajar.nama AS nama_pengajar,
            pengajar.username AS username_pengajar,
            pengajar.nomor_pengajar,
            pengajar.pendidikan,
            pengajar.foto AS foto_pengajar
     FROM kelas
     JOIN pengajar ON kelas.pengajar_id = pengajar.id
     JOIN kelas_siswa ks ON ks.kelas_id = kelas.id AND ks.siswa_id = ?
     WHERE kelas.id = ?"
);
mysqli_stmt_bind_param($stmt, "ii", $id_siswa, $kelas_id);
mysqli_stmt_execute($stmt);
$kelas = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

if (!$kelas) {
    $_SESSION['pesan_gabung'] = "Kamu belum bergabung di kelas itu.";
    header("Location: gabung_kelas.php");
    exit;
}

// Daftar semua siswa di kelas ini
$stmt2 = mysqli_prepare(
    $db,
    "SELECT siswa.id AS siswa_id, siswa.nomor_siswa, siswa.nama, siswa.username, siswa.foto
     FROM kelas_siswa
     JOIN siswa ON siswa.id = kelas_siswa.siswa_id
     WHERE kelas_siswa.kelas_id = ?
     ORDER BY siswa.nama"
);
mysqli_stmt_bind_param($stmt2, "i", $kelas_id);
mysqli_stmt_execute($stmt2);
$siswaList = mysqli_fetch_all(mysqli_stmt_get_result($stmt2), MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($kelas['nama_kelas']) ?></title>
    <link rel="stylesheet"  href="../../assets/css/siswa/gabung_kelas.css">
</head>

<body>
    <h1><?= htmlspecialchars($kelas['nama_kelas']) ?></h1>

    <div class="kelas-card sudah">
        <div class="pengajar-baris">
            <?php if (!empty($kelas['foto_pengajar'])): ?>
                <img class="foto-pengajar"
                    src="<?= htmlspecialchars($folder_foto_pengajar . $kelas['foto_pengajar']) ?>"
                    alt="Foto pengajar">
            <?php else: ?>
                <div class="foto-pengajar-kosong">
                    <?= htmlspecialchars(strtoupper(substr($kelas['nama_pengajar'] ?: $kelas['username_pengajar'], 0, 1))) ?>
                </div>
            <?php endif; ?>

            <p class="pengajar">
                <b>Pengajar:</b>
                <?= htmlspecialchars($kelas['nama_pengajar'] ?: $kelas['username_pengajar']) ?>
                (<?= htmlspecialchars($kelas['nomor_pengajar']) ?>),
                pendidikan <?= htmlspecialchars($kelas['pendidikan']) ?>
            </p>
        </div>

        <p class="anggota-judul">Siswa bergabung (<?= count($siswaList) ?>):</p>

        <div class="tabel-scroll">
            <table>
                <thead>
                    <tr>
                        <th>No</th>
                        <th>Foto</th>
                        <th>No Siswa</th>
                        <th>Nama</th>
                        <th>Username</th>
                    </tr>
                </thead>
                <tbody>
                    <?php $i = 1; ?>
                    <?php foreach ($siswaList as $s): ?>
                        <tr class="<?= (int) $s['siswa_id'] === (int) $id_siswa ? 'saya' : '' ?>">
                            <td><?= $i++ ?></td>
                            <td>
                                <?php if (!empty($s['foto'])): ?>
                                    <img class="foto-kecil"
                                        src="<?= htmlspecialchars($folder_foto_siswa . $s['foto']) ?>"
                                        alt="Foto <?= htmlspecialchars($s['nama']) ?>">
                                <?php else: ?>
                                    <div class="foto-kecil-kosong">
                                        <?= htmlspecialchars(strtoupper(substr($s['nama'], 0, 1))) ?>
                                    </div>
                                <?php endif; ?>
                            </td>
                            <td><?= htmlspecialchars($s['nomor_siswa']) ?></td>
                            <td><?= htmlspecialchars($s['nama']) ?></td>
                            <td><?= htmlspecialchars($s['username']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <a class="kembali" href="gabung_kelas.php">Kembali</a>
</body>

</html>