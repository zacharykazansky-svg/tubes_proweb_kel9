<?php
session_start();

// Header melarang browser menyimpan cache halaman,
header("Cache-Control: no-store, no-cache, must-revalidate");

//menambahkan file koneksi.php yang berisi koneksi ke database
include "../../config/koneksi.php";
global $db;

// Kalau belum login, kembalikan ke halaman login
if (!isset($_SESSION['id_siswa'])) {
    header("Location: ../auth/login_siswa.php");
    exit;
}

$id_siswa = $_SESSION['id_siswa'];

// Folder tempat foto profil siswa disimpan.
$folder_foto_siswa = "../../uploads/profil/siswa/";
$folder_foto_pengajar = "../..//uploads/profil/pengajar/";

// ---------- Proses tombol Gabung ----------
if (isset($_POST['gabung'])) {

    // (int) memaksa nilai jadi angka, supaya aman dari input aneh
    $kelas_id = (int) $_POST['kelas_id'];

    // Pastikan kelasnya ada
    $cek_kelas = mysqli_prepare($db, "SELECT id FROM kelas WHERE id = ?");
    mysqli_stmt_bind_param($cek_kelas, "i", $kelas_id);
    mysqli_stmt_execute($cek_kelas);
    $kelas_ada = mysqli_fetch_assoc(mysqli_stmt_get_result($cek_kelas));

    if (!$kelas_ada) {
        $_SESSION['pesan_gabung'] = "Kelas tidak ditemukan.";
    } else {
        // Pastikan siswa belum bergabung di kelas tersebut
        $cek_siswa = mysqli_prepare($db, "SELECT id FROM kelas_siswa WHERE siswa_id = ? AND kelas_id = ?");
        mysqli_stmt_bind_param($cek_siswa, "ii", $id_siswa, $kelas_id);
        mysqli_stmt_execute($cek_siswa);
        $sudah = mysqli_fetch_assoc(mysqli_stmt_get_result($cek_siswa));

        if ($sudah) {
            $_SESSION['pesan_gabung'] = "Kamu sudah bergabung di kelas itu.";
        } else {
            // Catat keanggotaan baru di tabel penghubung kelas_siswa
            $siswa_baru = mysqli_prepare($db, "INSERT INTO kelas_siswa (siswa_id, kelas_id) VALUES (?, ?)");
            mysqli_stmt_bind_param($siswa_baru, "ii", $id_siswa, $kelas_id);
            mysqli_stmt_execute($siswa_baru);
            $_SESSION['pesan_gabung'] = "Berhasil bergabung ke kelas!";
        }
    }
    // Redirect supaya refresh tidak mengirim ulang POST
    header("Location: gabung_kelas.php");
    exit;
}

// Pesan ditampilkan sekali saja, lalu dihapus dari session
$pesan = $_SESSION['pesan_gabung'] ?? "";
unset($_SESSION['pesan_gabung']);

// ---------- Data untuk ditampilkan ----------

// 1. Semua kelas + pengajarnya + status apakah siswa ini sudah gabung.
//    Subquery (SELECT COUNT(*) ...) menghitung apakah ada baris keanggotaan
//    milik siswa ini di kelas tersebut (0 = belum, 1 = sudah).
$cari_data = mysqli_prepare(
    $db,
    "SELECT kelas.id, kelas.nama_kelas,
            pengajar.nama           AS nama_pengajar,
            pengajar.username       AS username_pengajar,
            pengajar.nomor_pengajar,
            pengajar.pendidikan,
            pengajar.foto           AS foto_pengajar,
            (SELECT COUNT(*) FROM kelas_siswa ks
              WHERE ks.kelas_id = kelas.id AND ks.siswa_id = ?) AS sudah_gabung
     FROM kelas
     JOIN pengajar ON kelas.pengajar_id = pengajar.id
     ORDER BY kelas.nama_kelas"
);
mysqli_stmt_bind_param($cari_data, "i", $id_siswa);
mysqli_stmt_execute($cari_data);
$kelasList = mysqli_fetch_all(mysqli_stmt_get_result($cari_data), MYSQLI_ASSOC);

// 2. Semua siswa yang sudah bergabung, dikelompokkan per kelas.
$anggota = [];
$qSiswa = mysqli_query(
    $db,
    "SELECT kelas_siswa.kelas_id, siswa.nomor_siswa, siswa.nama, siswa.username, siswa.foto
     FROM kelas_siswa
     JOIN siswa ON siswa.id = kelas_siswa.siswa_id
     ORDER BY siswa.id"
);
while ($row = mysqli_fetch_assoc($qSiswa)) {
    // Dikelompokkan berdasarkan kelas_id
    $anggota[$row['kelas_id']][] = $row;
}
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gabung Kelas | Classy</title>
    <?php include dirname(__DIR__,2).'/includes/classy_assets.php'; ?>
</head>

<body>
<?php include dirname(__DIR__,2).'/includes/classy_nav.php'; ?>
    <main class="container-xl halaman-sempit py-4 py-lg-5">
        <header class="page-hero mb-4 d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3">
            <div>
                <div class="eyebrow">Kelas</div>
                <h1>Gabung Kelas</h1>
                <p>Pilih kelas dari pengajar, lalu tekan Gabung untuk ikut belajar.</p>
            </div>
        </header>


        <!-- Pesan hasil aksi gabung (muncul sekali saja) -->
        <?php if ($pesan): ?>
            <?php $jenis_pesan = (stripos($pesan, 'berhasil') !== false) ? 'success' : 'warning'; ?>
            <div class="alert alert-<?= $jenis_pesan ?>" role="status"><?= htmlspecialchars($pesan) ?></div>
        <?php endif; ?>

        <?php if (empty($kelasList)): ?>
            <div class="kosong-kotak">
                <div class="ikon-bulat"><svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="4" width="18" height="12" rx="2"/><path d="M8 20h8M12 16v4"/></svg></div>
                <p class="mb-2">Belum ada kelas yang dibuat pengajar. Coba lagi nanti ya.</p>
            </div>
        <?php endif; ?>

        <!-- Satu kartu untuk setiap kelas -->
        <?php foreach ($kelasList as $k): ?>
            <?php $siswaKelas = $anggota[$k['id']] ?? []; ?>

            <article class="card kelas-card <?= $k['sudah_gabung'] > 0 ? 'sudah' : '' ?> mb-4">
                <div class="card-body d-flex flex-column gap-3">

                    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
                        <h2 class="h4 fw-bold mb-0"><?= htmlspecialchars($k['nama_kelas']) ?></h2>
                        <?php if ($k['sudah_gabung'] > 0): ?>
                            <span class="badge-ek badge-sukses">Kamu sudah bergabung</span>
                        <?php endif; ?>
                    </div>

                    <div class="pengajar-baris">
                        <?php if (!empty($k['foto_pengajar'])): ?>
                            <img class="foto-pengajar"
                                src="<?= htmlspecialchars($folder_foto_pengajar . $k['foto_pengajar']) ?>"
                                alt="Foto pengajar">
                        <?php else: ?>
                            <div class="foto-pengajar-kosong">
                                <?= htmlspecialchars(strtoupper(substr($k['nama_pengajar'] ?: $k['username_pengajar'], 0, 1))) ?>
                            </div>
                        <?php endif; ?>

                        <p class="pengajar mb-0">
                            <strong>Pengajar:</strong>
                            <?= htmlspecialchars($k['nama_pengajar'] ?: $k['username_pengajar']) ?>
                            (<?= htmlspecialchars($k['nomor_pengajar']) ?>),
                            pendidikan <?= htmlspecialchars($k['pendidikan']) ?>
                        </p>
                    </div>

                    <div>
                        <p class="anggota-judul fw-bold mb-2">Siswa bergabung (<?= count($siswaKelas) ?>):</p>
                        <?php if (empty($siswaKelas)): ?>
                            <p class="kosong teks-redup fst-italic mb-0">Belum ada siswa yang bergabung.</p>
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
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php $i = 1; ?>
                                        <?php foreach ($siswaKelas as $s): ?>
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
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                    </div>

                    <div class="aksi">
                        <?php if ($k['sudah_gabung'] > 0): ?>
                            <a class="btn btn-outline-primary btn-lihat" href="lihat_kelas.php?id=<?= (int) $k['id'] ?>">Lihat Kelas</a>
                        <?php else: ?>
                            <form action="" method="POST">
                                <input type="hidden" name="kelas_id" value="<?= (int) $k['id'] ?>">
                                <button type="submit" name="gabung" class="btn btn-primary">Gabung</button>
                            </form>
                        <?php endif; ?>
                    </div>

                </div>
            </article>
        <?php endforeach; ?>
        </main>

    <?php include dirname(__DIR__,2).'/includes/classy_footer.php'; ?>
</body>

</html>
