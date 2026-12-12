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

$pengajar_id = (int) $_SESSION['id_pengajar'];

// Token CSRF: memastikan form nilai benar-benar dikirim dari halaman ini
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$csrf_token = $_SESSION['csrf_token'];

// Simpan pesan (flash message) lalu kembali ke halaman ini.
function kembali(string $tipe, string $isi, string $anchor = ''): void
{
    $_SESSION['pesan_nilai'] = ['tipe' => $tipe, 'isi' => $isi];
    header("Location: cek_jawaban.php" . $anchor);
    exit;
}

//PROSES SIMPAN NILAI
if (isset($_POST['simpan_nilai'])) {

    // 1) Cek token CSRF (hash_equals = perbandingan string yang aman)
    if (!hash_equals($csrf_token, $_POST['csrf_token'] ?? '')) {
        kembali('gagal', 'Token keamanan tidak valid. Silakan muat ulang halaman.');
    }

    $pengumpulan_id = (int) ($_POST['pengumpulan_id'] ?? 0);

    // 2) Validasi nilai: harus bilangan bulat 0 - 100.
    //    filter_var mengembalikan false kalau tidak valid. Nilai 0 itu valid
    //    tapi dianggap "falsy" di PHP, makanya dicek dengan === false.
    $nilai = filter_var(
        trim($_POST['nilai'] ?? ''),
        FILTER_VALIDATE_INT,
        ['options' => ['min_range' => 0, 'max_range' => 100]]
    );
    if ($nilai === false) {
        kembali('gagal', 'Nilai harus berupa bilangan bulat antara 0 sampai 100.');
    }

    // 3) CEK KEPEMILIKAN (penting!)
    //    Pastikan jawaban ini milik tugas dari kelas yang dibuat pengajar yang login.
    //    Tanpa ini, pengajar lain bisa memberi nilai ke siswa yang bukan di kelasnya
    //    dengan mengubah pengumpulan_id di form.
    $cek = mysqli_prepare(
        $db,
        "SELECT pengumpulan.id, tugas.id AS tugas_id
         FROM pengumpulan
         JOIN tugas ON tugas.id = pengumpulan.tugas_id
         JOIN kelas ON kelas.id = tugas.kelas_id
         WHERE pengumpulan.id = ? AND kelas.pengajar_id = ?"
    );
    mysqli_stmt_bind_param($cek, "ii", $pengumpulan_id, $pengajar_id);
    mysqli_stmt_execute($cek);
    $milik = mysqli_fetch_assoc(mysqli_stmt_get_result($cek));

    if (!$milik) {
        kembali('gagal', 'Jawaban tidak ditemukan atau bukan dari kelas kamu.');
    }

    // 4) Simpan nilai (prepared statement = aman dari SQL injection)
    $upd = mysqli_prepare($db, "UPDATE pengumpulan SET nilai = ? WHERE id = ?");
    mysqli_stmt_bind_param($upd, "ii", $nilai, $pengumpulan_id);

    if (mysqli_stmt_execute($upd)) {
        kembali('sukses', 'Nilai berhasil disimpan.', '#tugas-' . (int) $milik['tugas_id']);
    }
    kembali('gagal', 'Gagal menyimpan nilai. Coba lagi.');
}

// Ambil pesan flash (tampil sekali saja)
$pesan = $_SESSION['pesan_nilai'] ?? null;
unset($_SESSION['pesan_nilai']);

// [DIUBAH] Query sekarang juga mengambil pengumpulan.id dan pengumpulan.nilai
// supaya form nilai tahu jawaban mana yang dinilai.
$stmt = mysqli_prepare(
    $db,
    "SELECT tugas.id AS tugas_id, tugas.judul, tugas.tenggat, kelas.nama_kelas,
            siswa.nomor_siswa, siswa.nama, siswa.username,
            pengumpulan.id AS pengumpulan_id,
            pengumpulan.jawaban, pengumpulan.file, pengumpulan.waktu_kirim,
            pengumpulan.nilai
     FROM tugas
     JOIN kelas ON kelas.id = tugas.kelas_id
     LEFT JOIN pengumpulan ON pengumpulan.tugas_id = tugas.id
     LEFT JOIN siswa       ON siswa.id = pengumpulan.siswa_id
     WHERE kelas.pengajar_id = ?
     ORDER BY kelas.nama_kelas, tugas.id, pengumpulan.waktu_kirim"
);
mysqli_stmt_bind_param($stmt, "i", $pengajar_id);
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
    <title>Cek Jawaban | Classy</title>
    <?php include dirname(__DIR__,2).'/includes/classy_assets.php'; ?>
</head>

<body>
<?php include dirname(__DIR__,2).'/includes/classy_nav.php'; ?>
    <main class="container-xl halaman py-4 py-lg-5">
        <header class="page-hero mb-4 d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3">
            <div>
                <div class="eyebrow">Tugas</div>
                <h1>Cek Jawaban Siswa</h1>
                <p>Baca jawaban yang masuk, lalu beri nilai 0 sampai 100.</p>
            </div>
            <div class="baris-aksi"><a class="btn btn-putih" href="buat_tugas.php"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M19 12H5M11 18l-6-6 6-6"/></svg> Tugas</a></div>
        </header>

        <?php if ($pesan): ?>
            <div class="alert alert-<?= $pesan['tipe'] === 'sukses' ? 'success' : 'danger' ?>" role="status"><?= htmlspecialchars($pesan['isi']) ?></div>
        <?php endif; ?>

        <?php if (empty($daftar)): ?>
            <div class="kosong-kotak">
                <div class="ikon-bulat"><svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="5" y="4" width="14" height="17" rx="2"/><path d="M9 4h6v3H9z"/><path d="M9 14l2 2 4-4"/></svg></div>
                <p class="mb-2">Belum ada tugas.</p><div><a class="btn btn-primary btn-sm" href="buat_tugas.php">Buat Tugas</a></div>
            </div>
        <?php endif; ?>

        <?php foreach ($daftar as $tugas_id => $t): ?>
            <!-- id="tugas-.." dipakai sebagai anchor setelah simpan nilai -->
            <article class="card kelas-card sudah mb-4" id="tugas-<?= (int) $tugas_id ?>">
                <div class="card-body d-flex flex-column gap-3">
                    <div class="d-flex justify-content-between align-items-start flex-wrap gap-2">
                        <div>
                            <h2 class="item-judul"><?= htmlspecialchars($t['judul']) ?></h2>
                            <div class="item-meta mt-1">
                                <span class="badge-ek badge-kelas"><?= htmlspecialchars($t['nama_kelas']) ?></span>
                                <span class="d-inline-flex align-items-center gap-1"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg> Tenggat: <?= $t['tenggat'] ? htmlspecialchars($t['tenggat']) : "tidak ada" ?></span>
                            </div>
                        </div>
                        <span class="badge-ek badge-sukses"><?= count($t['jawaban']) ?> jawaban</span>
                    </div>

                    <?php if (empty($t['jawaban'])): ?>
                        <p class="teks-redup fst-italic mb-0">Belum ada siswa yang mengirim jawaban.</p>
                    <?php else: ?>
                        <div class="tabel-wrap">
                            <table class="table tabel-ek">
                                <thead>
                                    <tr>
                                        <th>No Siswa</th>
                                        <th>Nama</th>
                                        <th>Jawaban</th>
                                        <th>File</th>
                                        <th>Waktu kirim</th>
                                        <th>Nilai (0-100)</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($t['jawaban'] as $j): ?>
                                        <?php $telat = $t['tenggat'] && strtotime($j['waktu_kirim']) > strtotime($t['tenggat']); ?>
                                        <tr>
                                            <td><?= htmlspecialchars($j['nomor_siswa']) ?></td>
                                            <td><?= htmlspecialchars($j['nama'] ?: $j['username']) ?></td>
                                            <td style="min-width:220px"><?= nl2br(htmlspecialchars($j['jawaban'] ?? '')) ?></td>
                                            <td>
                                                <?php if ($j['file']): ?>
                                                    <a href="../../uploads/tugas/<?= htmlspecialchars($j['file']) ?>" target="_blank">Unduh</a>
                                                <?php else: ?>-<?php endif; ?>
                                            </td>
                                            <td>
                                                <?= htmlspecialchars($j['waktu_kirim']) ?>
                                                <?php if ($telat): ?><span class="badge-ek badge-bahaya ms-1">Terlambat</span><?php endif; ?>
                                            </td>
                                            <td style="min-width:190px">
                                                <!-- [BARU] Form input nilai per jawaban -->
                                                <form action="" method="POST" class="form-nilai">
                                                    <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">
                                                    <input type="hidden" name="pengumpulan_id" value="<?= (int) $j['pengumpulan_id'] ?>">
                                                    <!-- min/max/step hanya bantuan di browser; validasi sebenarnya ada di PHP -->
                                                    <input class="form-control" type="number" name="nilai" min="0" max="100" step="1" required aria-label="Nilai"
                                                        value="<?= $j['nilai'] !== null ? (int) $j['nilai'] : '' ?>">
                                                    <button type="submit" name="simpan_nilai" class="btn btn-primary btn-sm">Simpan</button>
                                                </form>
                                                <!-- !== null dipakai karena nilai 0 harus dianggap SUDAH dinilai -->
                                                <?php if ($j['nilai'] !== null): ?>
                                                    <span class="badge-ek badge-sukses mt-1">Sudah dinilai</span>
                                                <?php else: ?>
                                                    <span class="badge-ek badge-peringatan mt-1">Belum dinilai</span>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </article>
        <?php endforeach; ?>

    </main>

    <?php include dirname(__DIR__,2).'/includes/classy_footer.php'; ?>
</body>

</html>
