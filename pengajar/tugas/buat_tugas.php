<?php
session_start();
//menambahkan file koneksi.php yang berisi koneksi ke database
include "../../config/koneksi.php";
//menambahkan file functions.php yang berisi fungsi-fungsi 
include "../../includes/functions.php";
global $db;

if (!isset($_SESSION['id_pengajar'])) {
    header("Location: ../auth/login_pengajar.php");
    exit;
}

$id_pengajar = $_SESSION['id_pengajar'];
$pesan = "";

// Token CSRF: memastikan permintaan hapus benar-benar dari halaman ini
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$csrf_token = $_SESSION['csrf_token'];

$cari_kelas = mysqli_prepare($db, "SELECT id, nama_kelas FROM kelas WHERE pengajar_id = ? ORDER BY nama_kelas");
mysqli_stmt_bind_param($cari_kelas, "i", $id_pengajar);
mysqli_stmt_execute($cari_kelas);
$kelas_list = mysqli_fetch_all(mysqli_stmt_get_result($cari_kelas), MYSQLI_ASSOC);

if (isset($_POST['simpan'])) {
    $kelas_id  = (int) $_POST['kelas_id'];
    $judul     = trim($_POST['judul']);
    $deskripsi = trim($_POST['deskripsi']);

    // datetime-local mengirim "2026-12-05T23:59", ubah jadi format MySQL
    $tenggat = trim($_POST['tenggat']);
    $tenggat = ($tenggat === "") ? null : str_replace("T", " ", $tenggat) . ":00";

    $cek_kelas = mysqli_prepare($db, "SELECT id FROM kelas WHERE id = ? AND pengajar_id = ?");
    mysqli_stmt_bind_param($cek_kelas, "ii", $kelas_id, $id_pengajar);
    mysqli_stmt_execute($cek_kelas);
    $kelas_valid = mysqli_fetch_assoc(mysqli_stmt_get_result($cek_kelas));

    if (!$kelas_valid) {
        $pesan = "Kelas tidak valid.";
    } elseif ($judul === "") {
        $pesan = "Judul tidak boleh kosong.";
    } else {
        $up = simpanFile('file', 'tugas');
        if (!$up['ok']) {
            $pesan = $up['pesan'];
        } else {
            $tambah_tugas = mysqli_prepare(
                $db,
                "INSERT INTO tugas (kelas_id, judul, deskripsi, file, tenggat) VALUES (?, ?, ?, ?, ?)"
            );
            mysqli_stmt_bind_param($tambah_tugas, "issss", $kelas_id, $judul, $deskripsi, $up['nama'], $tenggat);
            mysqli_stmt_execute($tambah_tugas);

            $_SESSION['pesan_tugas'] = "Tugas berhasil disimpan.";
            header("Location: buat_tugas.php");
            exit;
        }
    }
}
// PROSES HAPUS TUGAS

if (isset($_POST['hapus_tugas'])) {

    $kembali = function (string $kunci, string $isi) {
        $_SESSION[$kunci] = $isi;
        header("Location: buat_tugas.php");
        exit;
    };

    // 1) Cek token CSRF (hash_equals = perbandingan string yang aman)
    if (!hash_equals($csrf_token, $_POST['csrf_token'] ?? '')) {
        $kembali('pesan_gagal', 'Token keamanan tidak valid. Silakan muat ulang halaman.');
    }

    $tugas_id = (int) ($_POST['tugas_id'] ?? 0);

    // 2) CEK KEPEMILIKAN (penting!)
    //    Pastikan tugas ini ada di kelas milik pengajar yang login. Tanpa ini,
    //    pengajar lain bisa menghapus tugasmu dengan mengubah tugas_id di form.
    $cek_tugas = mysqli_prepare(
        $db,
        "SELECT tugas.id, tugas.judul, tugas.file
         FROM tugas
         JOIN kelas ON kelas.id = tugas.kelas_id
         WHERE tugas.id = ? AND kelas.pengajar_id = ?"
    );
    mysqli_stmt_bind_param($cek_tugas, "ii", $tugas_id, $id_pengajar);
    mysqli_stmt_execute($cek_tugas);
    $tugas_hapus = mysqli_fetch_assoc(mysqli_stmt_get_result($cek_tugas));

    if (!$tugas_hapus) {
        $kembali('pesan_gagal', 'Tugas tidak ditemukan atau bukan milik kamu.');
    }

    // 3) Catat dulu nama file jawaban siswa, supaya file fisiknya bisa dihapus
    //    setelah data di database berhasil dihapus.
    $catat_file = mysqli_prepare($db, "SELECT file FROM pengumpulan WHERE tugas_id = ? AND file IS NOT NULL");
    mysqli_stmt_bind_param($catat_file, "i", $tugas_id);
    mysqli_stmt_execute($catat_file);
    $file_jawaban = array_column(mysqli_fetch_all(mysqli_stmt_get_result($catat_file), MYSQLI_ASSOC), 'file');

    // 4) Hapus dengan TRANSAKSI: semua langkah berhasil bersama-sama atau dibatalkan semua
    mysqli_begin_transaction($db);
    try {
        // 4a) Hapus jawaban siswa dulu (tabel anak), baru tugasnya
        $hapus_jawaban = mysqli_prepare($db, "DELETE FROM pengumpulan WHERE tugas_id = ?");
        mysqli_stmt_bind_param($hapus_jawaban, "i", $tugas_id);
        if (!mysqli_stmt_execute($hapus_jawaban)) {
            throw new Exception(mysqli_error($db));
        }

        // 4b) Hapus tugas. Subquery "kelas milik pengajar" jadi pengaman kedua.
        $hapus_tugas = mysqli_prepare(
            $db,
            "DELETE FROM tugas
             WHERE id = ? AND kelas_id IN (SELECT id FROM kelas WHERE pengajar_id = ?)"
        );
        mysqli_stmt_bind_param($hapus_tugas, "ii", $tugas_id, $id_pengajar);
        if (!mysqli_stmt_execute($hapus_tugas)) {
            throw new Exception(mysqli_error($db));
        }

        mysqli_commit($db);
    } catch (Throwable $e) {
        mysqli_rollback($db);
        error_log("Gagal hapus tugas #$tugas_id: " . $e->getMessage()); // detail hanya di log server
        $kembali('pesan_gagal', 'Terjadi kesalahan saat menghapus tugas. Coba lagi.');
    }

    // 5) Database sudah bersih -> hapus file fisiknya (lampiran tugas + file jawaban siswa).
    //    basename() mencegah path aneh; is_file() memastikan file memang ada.
    $semua_file = $file_jawaban;
    if (!empty($tugas_hapus['file'])) {
        $semua_file[] = $tugas_hapus['file'];
    }
    foreach ($semua_file as $nama_file) {
        $path = __DIR__ . "/../uploads/tugas/" . basename($nama_file);
        if (is_file($path)) {
            @unlink($path);
        }
    }

    $kembali('pesan_tugas', 'Tugas "' . $tugas_hapus['judul'] . '" berhasil dihapus.');
}

// Pesan sukses (hijau) dan pesan gagal (merah) dari redirect
$pesan_sukses = $_SESSION['pesan_tugas'] ?? "";
unset($_SESSION['pesan_tugas']);

if ($pesan === "") {
    $pesan = $_SESSION['pesan_gagal'] ?? "";
}
unset($_SESSION['pesan_gagal']);

//Ditambah tugas.id supaya tombol hapus tahu tugas mana yang dihapus
$cek_tugas = mysqli_prepare(
    $db,
    "SELECT tugas.id, tugas.judul, tugas.file, tugas.tenggat, kelas.nama_kelas
     FROM tugas
     JOIN kelas ON kelas.id = tugas.kelas_id
     WHERE kelas.pengajar_id = ?
     ORDER BY tugas.dibuat_pada DESC"
);
mysqli_stmt_bind_param($cek_tugas, "i", $id_pengajar);
mysqli_stmt_execute($cek_tugas);
$daftar = mysqli_fetch_all(mysqli_stmt_get_result($cek_tugas), MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Buat Tugas | Classy</title>
    <?php include dirname(__DIR__,2).'/includes/classy_assets.php'; ?>
</head>

<body>
<?php include dirname(__DIR__,2).'/includes/classy_nav.php'; ?>
    <main class="container-xl halaman py-4 py-lg-5">
        <header class="page-hero mb-4 d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3">
            <div>
                <div class="eyebrow">Tugas</div>
                <h1>Buat Tugas</h1>
                <p>Susun tugas untuk kelasmu, lengkap dengan tenggat.</p>
            </div>
            <div class="baris-aksi"><a class="btn btn-putih" href="cek_jawaban.php"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12l5 5 9-10"/></svg> Cek Jawaban</a></div>
        </header>
        <?php if ($pesan_sukses): ?>
            <div class="alert alert-success" role="status"><?= htmlspecialchars($pesan_sukses) ?></div>
        <?php endif; ?>
        <?php if ($pesan): ?>
            <div class="alert alert-danger" role="alert"><?= htmlspecialchars($pesan) ?></div>
        <?php endif; ?>

        <?php if (empty($kelas_list)): ?>
            <div class="kosong-kotak">
                <div class="ikon-bulat"><svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="4" width="18" height="12" rx="2"/><path d="M8 20h8M12 16v4"/></svg></div>
                <p class="mb-2">Kamu belum punya kelas. Buat kelas dulu sebelum membuat tugas.</p><div><a class="btn btn-primary btn-sm" href="../kelas/buat_kelas.php">Buat Kelas</a></div>
            </div>
        <?php else: ?>
            <div class="card mb-5">
                <div class="card-body">
                    <h2 class="judul-bagian mb-3">Tugas baru</h2>
                    <form action="" method="POST" enctype="multipart/form-data" class="d-flex flex-column gap-3">
                        <div>
                            <label class="form-label" for="kelas_id">Kelas</label>
                            <select class="form-select" name="kelas_id" id="kelas_id" required>
                                <option value="" disabled selected>-- Pilih kelas --</option>
                                <?php foreach ($kelas_list as $k): ?>
                                    <option value="<?= (int) $k['id'] ?>"><?= htmlspecialchars($k['nama_kelas']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div>
                            <label class="form-label" for="judul">Judul</label>
                            <input class="form-control" type="text" name="judul" id="judul" required>
                        </div>
                        <div>
                            <label class="form-label" for="deskripsi">Deskripsi / perintah tugas</label>
                            <textarea class="form-control" name="deskripsi" id="deskripsi" rows="5"></textarea>
                        </div>
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label" for="tenggat">Tenggat (opsional)</label>
                                <input class="form-control" type="datetime-local" name="tenggat" id="tenggat">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="file">Lampiran (opsional, maks 5 MB)</label>
                                <input class="form-control" type="file" name="file" id="file">
                            </div>
                        </div>
                        <div>
                            <button type="submit" name="simpan" class="btn btn-primary">Simpan Tugas</button>
                        </div>
                    </form>
                </div>
            </div>
        <?php endif; ?>

        <h2 class="judul-bagian mb-3">Tugas yang sudah dibuat</h2>
        <?php if (empty($daftar)): ?>
            <div class="kosong-kotak">
                <div class="ikon-bulat"><svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="5" y="4" width="14" height="17" rx="2"/><path d="M9 4h6v3H9z"/><path d="M9 14l2 2 4-4"/></svg></div>
                <p class="mb-2">Belum ada tugas.</p>
            </div>
        <?php else: ?>
            <div class="tabel-wrap">
                <table class="table tabel-ek">
                    <thead>
                        <tr>
                            <th>Kelas</th>
                            <th>Judul</th>
                            <th>Tenggat</th>
                            <th>File</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($daftar as $t): ?>
                            <?php
                            // Teks konfirmasi disusun di luar atribut HTML supaya tanda kutip tidak bermasalah.
                            $pesan_hapus = 'Hapus tugas "' . $t['judul'] . '"?' . "\n\n" .
                                'Semua jawaban siswa untuk tugas ini juga akan terhapus dan tidak bisa dikembalikan.';
                            ?>
                            <tr>
                                <td><span class="badge-ek badge-kelas"><?= htmlspecialchars($t['nama_kelas']) ?></span></td>
                                <td class="fw-bold"><?= htmlspecialchars($t['judul']) ?></td>
                                <td><?= $t['tenggat'] ? htmlspecialchars($t['tenggat']) : "-" ?></td>
                                <td>
                                    <?php if ($t['file']): ?>
                                        <a href="../../uploads/tugas/<?= htmlspecialchars($t['file']) ?>" target="_blank">Unduh</a>
                                    <?php else: ?>-<?php endif; ?>
                                </td>
                                <td>
                                    <form action="" method="POST" class="m-0"
                                        onsubmit="return confirm(<?= htmlspecialchars(json_encode($pesan_hapus), ENT_QUOTES) ?>)">
                                        <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">
                                        <input type="hidden" name="tugas_id" value="<?= (int) $t['id'] ?>">
                                        <button type="submit" name="hapus_tugas" class="btn btn-outline-danger btn-sm">Hapus</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>

    </main>

    <?php include dirname(__DIR__,2).'/includes/classy_footer.php'; ?>
</body>

</html>
