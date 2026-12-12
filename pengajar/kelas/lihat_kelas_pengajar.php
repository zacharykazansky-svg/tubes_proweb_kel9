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
    <title><?= htmlspecialchars($kelas['nama_kelas']) ?> | Classy</title>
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
                    <div class="eyebrow">Detail kelas</div>
                    <h1><?= htmlspecialchars($kelas['nama_kelas']) ?></h1>
                    <p>Pengajar: <strong><?= htmlspecialchars($_SESSION['username_pengajar']) ?></strong>
                        (<?= htmlspecialchars($_SESSION['nomor_pengajar']) ?>)</p>
                </div>
            </div>
            <a class="btn btn-putih" href="kelas_pengajar.php"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M19 12H5M11 18l-6-6 6-6"/></svg> Kelas Saya</a>
        </header>

        <article class="card kelas-card sudah">
            <div class="card-body d-flex flex-column gap-3">
                <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
                    <h2 class="item-judul">Daftar siswa</h2>
                    <span class="badge-ek badge-kelas"><?= count($list_siswa) ?> siswa</span>
                </div>

                <?php if (empty($list_siswa)): ?>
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
                                <?php foreach ($list_siswa as $s): ?>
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
                                                onsubmit="return confirm('Keluarkan <?= htmlspecialchars($s['username'], ENT_QUOTES) ?> dari kelas ini?')">
                                                <input type="hidden" name="kelas_id" value="<?= (int) $kelas['id'] ?>">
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
            </div>
        </article>

    </main>

    <?php include dirname(__DIR__,2).'/includes/classy_footer.php'; ?>
</body>

</html>
