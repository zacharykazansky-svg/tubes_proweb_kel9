<?php
session_start();
header("Cache-Control: no-store, no-cache, must-revalidate");
//menambahkan file koneksi.php yang berisi koneksi ke database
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

// Ambil data kelas + pengajar 
$ambil_data = mysqli_prepare(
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
mysqli_stmt_bind_param($ambil_data, "ii", $id_siswa, $kelas_id);
mysqli_stmt_execute($ambil_data);
$kelas = mysqli_fetch_assoc(mysqli_stmt_get_result($ambil_data));

// Daftar semua siswa di kelas ini
$daftar_siswa = mysqli_prepare(
    $db,
    "SELECT siswa.id AS siswa_id, siswa.nomor_siswa, siswa.nama, siswa.username, siswa.foto
     FROM kelas_siswa
     JOIN siswa ON siswa.id = kelas_siswa.siswa_id
     WHERE kelas_siswa.kelas_id = ?
     ORDER BY siswa.nama"
);
mysqli_stmt_bind_param($daftar_siswa, "i", $kelas_id);
mysqli_stmt_execute($daftar_siswa);
$list_siswa = mysqli_fetch_all(mysqli_stmt_get_result($daftar_siswa), MYSQLI_ASSOC);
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

        <p class="anggota-judul">Siswa bergabung (<?= count($list_siswa) ?>):</p>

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
                    <?php foreach ($list_siswa as $s): ?>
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