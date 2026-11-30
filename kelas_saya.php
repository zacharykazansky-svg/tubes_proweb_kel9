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
    "SELECT kelas.id AS kelas_id, kelas.nama_kelas,
            siswa.id AS siswa_id,
            siswa.nomor_siswa, siswa.nama, siswa.username
     FROM kelas
     LEFT JOIN kelas_siswa ON kelas_siswa.kelas_id = kelas.id
     LEFT JOIN siswa       ON siswa.id = kelas_siswa.siswa_id
     WHERE kelas.pengajar_id = ?
     ORDER BY kelas.nama_kelas, siswa.id"
);
mysqli_stmt_bind_param($stmt, "i", $_SESSION['id_pengajar']);
mysqli_stmt_execute($stmt);
$hasil = mysqli_stmt_get_result($stmt);

// Kelompokkan siswa per kelas
$daftar = [];
while ($row = mysqli_fetch_assoc($hasil)) {
    $id = $row['kelas_id'];
    if (!isset($daftar[$id])) {
        $daftar[$id] = ['nama_kelas' => $row['nama_kelas'], 'siswa' => []];
    }
    if ($row['nomor_siswa'] !== null) {
        $daftar[$id]['siswa'][] = $row;
    }
}
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelas Saya</title>
    <link rel="stylesheet" href="kelas_saya.css">
</head>

<body>
    <h1>Kelas Saya</h1>
<p class="info-pengajar">
    Pengajar: <b><?= htmlspecialchars($_SESSION['username_pengajar']) ?></b>
    (<?= htmlspecialchars($_SESSION['nomor_pengajar']) ?>)
</p>

<?php if (empty($daftar)): ?>
    <p class="kosong">Kamu belum membuat kelas.</p>
<?php endif; ?>

<?php foreach ($daftar as $kelas_id => $kelas): ?>
    <div class="kelas-card">
        <h2>
            <?= htmlspecialchars($kelas['nama_kelas']) ?>
            <span class="jumlah">(<?= count($kelas['siswa']) ?> siswa)</span>
        </h2>

        <?php if (empty($kelas['siswa'])): ?>
            <p class="kosong">Belum ada siswa yang bergabung.</p>
        <?php else: ?>
            <div class="tabel-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>No Siswa</th>
                            <th>Nama</th>
                            <th>Username</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php $i = 1; ?>
                        <?php foreach ($kelas['siswa'] as $s): ?>
                            <tr>
                                <td><?= $i++ ?></td>
                                <td><?= htmlspecialchars($s['nomor_siswa']) ?></td>
                                <td><?= htmlspecialchars($s['nama']) ?></td>
                                <td><?= htmlspecialchars($s['username']) ?></td>
                                <td>
                                    <form action="keluarkan_siswa.php" method="POST"
                                          onsubmit="return confirm('Keluarkan <?= htmlspecialchars($s['username'], ENT_QUOTES) ?> dari kelas ini?')">
                                        <input type="hidden" name="kelas_id" value="<?= (int) $kelas_id ?>">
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
<?php endforeach; ?>

<div class="menu-bawah">
    <a href="buat_kelas.php">Buat Kelas Baru</a>
    <a class="sekunder" href="halaman_pengajar.php">Kembali</a>
</div>
</body>

</html>