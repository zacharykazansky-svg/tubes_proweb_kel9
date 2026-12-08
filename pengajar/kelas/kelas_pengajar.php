<?php
// Mengaktifkan session agar kita tahu pengajar mana yang sedang login
session_start();
header("Cache-Control: no-store, no-cache, must-revalidate");

// Memanggil file koneksi database ($db) yang ada di folder halaman siswa
include "../../config/koneksi.php";
global $db;

// Kalau belum login sebagai pengajar, kembalikan ke halaman login
if (!isset($_SESSION['id_pengajar'])) {
    header("Location: ../auth/login_pengajar.php");
    exit;
}

// ============================================================
// [BARU] TOKEN CSRF
// Token acak yang disimpan di session dan ikut dikirim lewat form.
// Tujuannya: memastikan permintaan hapus benar-benar datang dari
// halaman ini, bukan dari situs lain yang menipu pengajar
// (serangan CSRF). Token dibuat sekali per sesi login.
// ============================================================
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$csrf_token = $_SESSION['csrf_token'];

// [BARU] Ambil pesan sukses/gagal dari hapus_kelas.php (flash message),
// lalu langsung dihapus dari session supaya hanya tampil sekali.
$pesan = $_SESSION['pesan'] ?? null;
unset($_SESSION['pesan']);


$folder_foto_siswa = "../..//uploads/profil/siswa/";
$folder_foto_pengajar = "../..//uploads/profil/pengajar/";

// Ambil foto pengajar yang sedang login dari database
// (prepared statement = aman dari SQL injection)
$qp = mysqli_prepare($db, "SELECT foto FROM pengajar WHERE id = ?");
mysqli_stmt_bind_param($qp, "i", $_SESSION['id_pengajar']);
mysqli_stmt_execute($qp);
$dataPengajar  = mysqli_fetch_assoc(mysqli_stmt_get_result($qp));
$foto_pengajar = $dataPengajar['foto'] ?? "";

$cari = trim($_GET['cari'] ?? '');
$pola = "%$cari%";

$stmt = mysqli_prepare(
    $db,
    "SELECT kelas.id AS kelas_id, kelas.nama_kelas,
            siswa.id AS siswa_id,
            siswa.nomor_siswa, siswa.nama, siswa.username, siswa.foto
     FROM kelas
     LEFT JOIN kelas_siswa ON kelas_siswa.kelas_id = kelas.id
     LEFT JOIN siswa       ON siswa.id = kelas_siswa.siswa_id
     WHERE kelas.pengajar_id = ?
       AND (kelas.nama_kelas LIKE ? OR siswa.nama LIKE ? OR siswa.nomor_siswa LIKE ?)
     ORDER BY kelas.nama_kelas, siswa.id"
);
mysqli_stmt_bind_param($stmt, "isss", $_SESSION['id_pengajar'], $pola, $pola, $pola);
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
    <link rel="stylesheet" href="../../assets/css/pengajar/kelas_pengajar.css">
</head>

<body>
    <h1>Kelas Saya</h1>

    <!-- Identitas pengajar yang sedang login, lengkap dengan foto -->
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

    <!-- [BARU] Tampilkan pesan hasil hapus kelas / keluarkan siswa (kalau ada) -->
    <?php if ($pesan): ?>
        <div class="pesan <?= $pesan['tipe'] === 'sukses' ? 'sukses' : 'gagal' ?>">
            <?= htmlspecialchars($pesan['isi']) ?>
        </div>
    <?php endif; ?>
    
    <form method="GET" class="form-cari">
        <input type="text" name="cari" placeholder="Cari siswa, nomor, atau kelas..." value="<?= htmlspecialchars($cari) ?>">
        <button type="submit">Cari</button>
        <a href="kelas_pengajar.php">Reset</a>
    </form>
    <?php if (empty($daftar)): ?>
        <p class="kosong"><?= $cari !== '' ? 'Tidak ditemukan.' : 'Kamu belum membuat kelas.' ?></p>
    <?php endif; ?>

    <!-- Satu kartu untuk setiap kelas -->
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
                                <th>Foto</th>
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
                                        <!--
                                            [DIPERBAIKI] Teks confirm() sekarang dibuat dengan json_encode().
                                            Cara lama (htmlspecialchars saja) bisa rusak kalau username
                                            mengandung tanda kutip. json_encode membuat string JavaScript
                                            yang valid, lalu htmlspecialchars mengamankannya di atribut HTML.
                                        -->
                                        <form action="keluarkan_siswa.php" method="POST"
                                            onsubmit="return confirm(<?= htmlspecialchars(json_encode('Keluarkan ' . $s['username'] . ' dari kelas ini?'), ENT_QUOTES) ?>)">
                                            <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">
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

            <div class="aksi">
                <a class="btn-lihat" href="lihat_kelas_pengajar.php?id=<?= (int) $kelas_id ?>">Lihat Kelas</a>

                <!--
                    [BARU] TOMBOL HAPUS KELAS
                    - Memakai method POST (bukan link GET) supaya kelas tidak bisa
                      terhapus hanya karena sebuah URL dibuka / di-prefetch browser.
                    - confirm() meminta konfirmasi dulu sebelum form dikirim.
                    - (int) pada kelas_id memastikan nilainya hanya angka.
                -->
                <?php
                // Susun teks konfirmasi di luar atribut HTML supaya tanda kutip tidak membingungkan editor
                $pesan_hapus = 'Hapus kelas "' . $kelas['nama_kelas'] . '"?' . "\n\n" .
                    'Semua siswa akan dikeluarkan dari kelas ini dan kelas tidak bisa dikembalikan.';
                ?>
                <form action="hapus_kelas.php" method="POST"
                    onsubmit="return confirm(<?= htmlspecialchars(json_encode($pesan_hapus), ENT_QUOTES) ?>)">
                    <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">
                    <input type="hidden" name="kelas_id" value="<?= (int) $kelas_id ?>">
                    <button type="submit" class="btn-hapus">Hapus Kelas</button>
                </form>
            </div>
        </div>
    <?php endforeach; ?>

    <div class="menu-bawah">
        <a href="buat_kelas.php">Buat Kelas Baru</a>
        <a class="sekunder" href="../dashboard/halaman_pengajar.php">Kembali</a>
    </div>
</body>

</html>