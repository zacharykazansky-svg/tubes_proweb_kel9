<?php
session_start();
header("Cache-Control: no-store, no-cache, must-revalidate");
//menambahkan file koneksi.php yang berisi koneksi ke database
include "../../config/koneksi.php";
global $db;

if (!isset($_SESSION['id_pengajar'])) {
    header("Location: ../auth/login_pengajar.php");
    exit;
}

$id_pengajar = $_SESSION['id_pengajar'];
$kelas_id    = (int) ($_GET['id'] ?? 0);

$folder_foto_siswa = "../..//uploads/profil/siswa/";
$folder_foto_pengajar = "../..//uploads/profil/pengajar/";

// Ambil foto pengajar yang sedang login
$ambil_foto = mysqli_prepare($db, "SELECT foto FROM pengajar WHERE id = ?");
mysqli_stmt_bind_param($ambil_foto, "i", $id_pengajar);
mysqli_stmt_execute($ambil_foto);
$dataPengajar  = mysqli_fetch_assoc(mysqli_stmt_get_result($ambil_foto));
$foto_pengajar = $dataPengajar['foto'] ?? "";

// Ambil kelas, sekaligus pastikan kelas ini milik pengajar yang login.
$tampilkan_kelas = mysqli_prepare(
    $db,
    "SELECT id, nama_kelas FROM kelas WHERE id = ? AND pengajar_id = ?"
);
mysqli_stmt_bind_param($tampilkan_kelas, "ii", $kelas_id, $id_pengajar);
mysqli_stmt_execute($tampilkan_kelas);
$kelas = mysqli_fetch_assoc(mysqli_stmt_get_result($tampilkan_kelas));

if (!$kelas) {
    header("Location: kelas_pengajar.php");
    exit;
}

// Daftar siswa di kelas ini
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
    <link rel="stylesheet" href="../../assets/css/pengajar/kelas_pengajar.css">
</head>

<body>
    <h1><?= htmlspecialchars($kelas['nama_kelas']) ?></h1>

    <div class="pengajar-baris">
        <?php if (!empty($foto_pengajar)): ?>
            <img class="foto-pengajar"
                src="<?= htmlspecialchars($folder_foto_pengajar . $foto_pengajar) ?>"
                alt="Foto pengajar">
        <?php else: ?>
            <div class="foto-pengajar-kosong">
                <?= htmlspecialchars(strtoupper(substr($_SESSION['username_pengajar'], 0, 1))) ?>
            </div>
        <?php endif; ?>

        <p class="info-pengajar">
            Pengajar: <b><?= htmlspecialchars($_SESSION['username_pengajar']) ?></b>
            (<?= htmlspecialchars($_SESSION['nomor_pengajar']) ?>)
        </p>
    </div>

    <div class="kelas-card">
        <h2>
            Daftar Siswa
            <span class="jumlah">(<?= count($list_siswa) ?> siswa)</span>
        </h2>

        <?php if (empty($list_siswa)): ?>
            <p class="kosong">Belum ada siswa yang bergabung.</p>
        <?php else: ?>
            <div class="tabel-scroll">
                <table>
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Foto</th>
                            <th>No Siswa</th>
                            <th>Nama</th>
                            <th>Username</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php $i = 1; ?>
                        <?php foreach ($list_siswa as $s): ?>
                            <tr>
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
                                <td>
                                    <form action="keluarkan_siswa.php" method="POST"
                                        onsubmit="return confirm('Keluarkan <?= htmlspecialchars($s['username'], ENT_QUOTES) ?> dari kelas ini?')">
                                        <input type="hidden" name="kelas_id" value="<?= (int) $kelas['id'] ?>">
                                        <input type="hidden" name="siswa_id" value="<?= (int) $s['siswa_id'] ?>">
                                        <button type="submit">Keluarkan</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>

    <div class="menu-bawah">
        <a class="sekunder" href="kelas_pengajar.php">Kembali</a>
    </div>
</body>

</html>