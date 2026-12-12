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
$ambil_foto = mysqli_prepare($db, "SELECT foto FROM pengajar WHERE id = ?");
mysqli_stmt_bind_param($ambil_foto, "i", $_SESSION['id_pengajar']);
mysqli_stmt_execute($ambil_foto);
$dataPengajar  = mysqli_fetch_assoc(mysqli_stmt_get_result($ambil_foto));
$foto_pengajar = $dataPengajar['foto'] ?? "";

$cari = trim($_GET['cari'] ?? '');
$pola = "%$cari%";

$tampilkan_kelas = mysqli_prepare(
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
mysqli_stmt_bind_param($tampilkan_kelas, "isss", $_SESSION['id_pengajar'], $pola, $pola, $pola);
mysqli_stmt_execute($tampilkan_kelas);
$hasil = mysqli_stmt_get_result($tampilkan_kelas);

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
    <title>Kelas Saya | Classy</title>
    <?php include dirname(__DIR__,2).'/includes/classy_assets.php'; ?>
</head>

<body>
<?php include dirname(__DIR__,2).'/includes/classy_nav.php'; ?>
    <main class="container-xl halaman py-4 py-lg-5">
        <header class="page-hero mb-4 d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3">
            <div class="d-flex align-items-center gap-3">
            <?php if (!empty($foto_pengajar)): ?>
                <img class="foto-pengajar" src="<?= htmlspecialchars($folder_foto_pengajar . $foto_pengajar) ?>" alt="Foto pengajar">
            <?php else: ?>
                <div class="foto-pengajar-kosong"><?= htmlspecialchars(strtoupper(substr($_SESSION['username_pengajar'], 0, 1))) ?></div>
            <?php endif; ?>
                <div>
                    <div class="eyebrow">Kelas</div>
                    <h1>Kelas Saya</h1>
                    <p>Pengajar: <strong><?= htmlspecialchars($_SESSION['username_pengajar']) ?></strong>
                        (<?= htmlspecialchars($_SESSION['nomor_pengajar']) ?>)</p>
                </div>
            </div>
            <a class="btn btn-putih" href="buat_kelas.php"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg> Buat Kelas Baru</a>
        </header>

        <!-- Pesan hasil hapus kelas / keluarkan siswa -->
        <!-- [BARU] Tampilkan pesan hasil hapus kelas / keluarkan siswa (kalau ada) -->
        <?php if ($pesan): ?>
            <div class="alert alert-<?= $pesan['tipe'] === 'sukses' ? 'success' : 'danger' ?>" role="status"><?= htmlspecialchars($pesan['isi']) ?></div>
        <?php endif; ?>

        <form method="GET" class="card card-body mb-4 flex-row flex-wrap gap-2 align-items-center">
            <input class="form-control flex-grow-1 w-auto" style="min-width:220px" type="text" name="cari" placeholder="Cari siswa, nomor, atau kelas..." value="<?= htmlspecialchars($cari) ?>" aria-label="Cari">
            <button type="submit" class="btn btn-primary">Cari</button>
            <a class="btn btn-outline-primary" href="kelas_pengajar.php">Reset</a>
        </form>

        <?php if (empty($daftar)): ?>
            <div class="kosong-kotak">
                <div class="ikon-bulat"><svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="4" width="18" height="12" rx="2"/><path d="M8 20h8M12 16v4"/></svg></div>
                <p class="mb-2"><?= $cari !== '' ? 'Tidak ditemukan.' : 'Kamu belum membuat kelas.' ?></p><div><a class="btn btn-primary btn-sm" href="buat_kelas.php">Buat Kelas</a></div>
            </div>
        <?php endif; ?>

        <!-- Satu kartu untuk setiap kelas -->
        <?php foreach ($daftar as $kelas_id => $kelas): ?>
            <article class="card kelas-card sudah mb-4">
                <div class="card-body d-flex flex-column gap-3">

                    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
                        <h2 class="item-judul"><?= htmlspecialchars($kelas['nama_kelas']) ?></h2>
                        <span class="badge-ek badge-kelas"><?= count($kelas['siswa']) ?> siswa</span>
                    </div>

                    <?php if (empty($kelas['siswa'])): ?>
                        <p class="teks-redup fst-italic mb-0">Belum ada siswa yang bergabung.</p>
                    <?php else: ?>
                    <div class="tabel-wrap">
                        <table class="table tabel-ek">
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
                                                <img class="foto-kecil" src="<?= htmlspecialchars($folder_foto_siswa . $s['foto']) ?>" alt="Foto <?= htmlspecialchars($s['nama']) ?>">
                                            <?php else: ?>
                                                <div class="foto-kecil-kosong"><?= htmlspecialchars(strtoupper(substr($s['nama'], 0, 1))) ?></div>
                                            <?php endif; ?>
                                        </td>
                                        <td><?= htmlspecialchars($s['nomor_siswa']) ?></td>
                                        <td><?= htmlspecialchars($s['nama']) ?></td>
                                        <td><?= htmlspecialchars($s['username']) ?></td>
                                        <td>
                                            <form action="keluarkan_siswa.php" method="POST"
                                                onsubmit="return confirm(<?= htmlspecialchars(json_encode('Keluarkan ' . $s['username'] . ' dari kelas ini?'), ENT_QUOTES) ?>)">
                                                <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">
                                                <input type="hidden" name="kelas_id" value="<?= (int) $kelas_id ?>">
                                                <input type="hidden" name="siswa_id" value="<?= (int) $s['siswa_id'] ?>">
                                                <button type="submit" class="btn btn-outline-danger btn-sm">Keluarkan</button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <?php endif; ?>

                    <div class="baris-aksi">
                        <a class="btn btn-outline-primary btn-sm" href="lihat_kelas_pengajar.php?id=<?= (int) $kelas_id ?>">Lihat Kelas</a>

                        <?php
                        // Teks konfirmasi disusun di luar atribut HTML supaya tanda kutip tidak bermasalah
                        $pesan_hapus = 'Hapus kelas "' . $kelas['nama_kelas'] . '"?' . "\n\n" .
                            'Semua siswa akan dikeluarkan dari kelas ini dan kelas tidak bisa dikembalikan.';
                        ?>
                        <form action="hapus_kelas.php" method="POST"
                            onsubmit="return confirm(<?= htmlspecialchars(json_encode($pesan_hapus), ENT_QUOTES) ?>)">
                            <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">
                            <input type="hidden" name="kelas_id" value="<?= (int) $kelas_id ?>">
                            <button type="submit" class="btn btn-outline-danger btn-sm">Hapus Kelas</button>
                        </form>
                    </div>

                </div>
            </article>
        <?php endforeach; ?>

    </main>

    <?php include dirname(__DIR__,2).'/includes/classy_footer.php'; ?>
</body>

</html>
