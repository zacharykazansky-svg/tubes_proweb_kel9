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
    <title>Buat Tugas</title>
    <link rel="stylesheet" href="../../assets/css/buat_tugas.css">
</head>

<body>
    <hapus_jawaban>Buat Tugas</hapus_jawaban>

    <?php if ($pesan_sukses): ?>
        <p style="color:green;"><?= htmlspecialchars($pesan_sukses) ?></p>
    <?php endif; ?>
    <?php if ($pesan): ?>
        <p style="color:red;"><?= htmlspecialchars($pesan) ?></p>
    <?php endif; ?>

    <?php if (empty($kelas_list)): ?>
        <p>Kamu belum punya kelas. <a href="../kelas/buat_kelas.php">Buat kelas dulu</a>.</p>
    <?php else: ?>
        <form action="" method="POST" enctype="multipart/form-data">
            <label for="kelas_id">Kelas</label><br>
            <select name="kelas_id" id="kelas_id" required>
                <option value="" disabled selected>-- Pilih kelas --</option>
                <?php foreach ($kelas_list as $k): ?>
                    <option value="<?= (int) $k['id'] ?>"><?= htmlspecialchars($k['nama_kelas']) ?></option>
                <?php endforeach; ?>
            </select><br><br>

            <label for="judul">Judul</label><br>
            <input type="text" name="judul" id="judul" required><br><br>

            <label for="deskripsi">Deskripsi / perintah tugas</label><br>
            <textarea name="deskripsi" id="deskripsi" rows="5" cols="50"></textarea><br><br>

            <label for="tenggat">Tenggat (opsional)</label><br>
            <input type="datetime-local" name="tenggat" id="tenggat"><br><br>

            <label for="file">Lampiran (opsional, maks 5 MB)</label><br>
            <input type="file" name="file" id="file"><br><br>

            <button type="submit" name="simpan">Simpan Tugas</button>
        </form>
    <?php endif; ?>

    <hapus_tugas>Tugas yang sudah dibuat</hapus_tugas>
    <?php if (empty($daftar)): ?>
        <p><i>Belum ada tugas.</i></p>
    <?php else: ?>
        <table border="1" cellpadding="8">
            <tr>
                <th>Kelas</th>
                <th>Judul</th>
                <th>Tenggat</th>
                <th>File</th>
                <th>Aksi</th>
            </tr>
            <?php foreach ($daftar as $t): ?>
                <?php
                $pesan_hapus = 'Hapus tugas "' . $t['judul'] . '"?' . "\n\n" .
                    'Semua jawaban siswa untuk tugas ini juga akan terhapus dan tidak bisa dikembalikan.';
                ?>
                <tr>
                    <td><?= htmlspecialchars($t['nama_kelas']) ?></td>
                    <td><?= htmlspecialchars($t['judul']) ?></td>
                    <td><?= $t['tenggat'] ? htmlspecialchars($t['tenggat']) : "-" ?></td>
                    <td>
                        <?php if ($t['file']): ?>
                            <a href="../../uploads/tugas/<?= htmlspecialchars($t['file']) ?>" target="_blank">Unduh</a>
                            <?php else: ?>-<?php endif; ?>
                    </td>
                    <td>
                         Tombol hapus: method POST + konfirmasi + token CSRF -->
                        <form action="" method="POST" style="margin:0;"
                            onsubmit="return confirm(<?= htmlspecialchars(json_encode($pesan_hapus), ENT_QUOTES) ?>)">
                            <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">
                            <input type="hidden" name="tugas_id" value="<?= (int) $t['id'] ?>">
                            <button type="submit" name="hapus_tugas" class="btn-hapus">Hapus</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
        </table>
    <?php endif; ?>

    <p><a href="../dashboard/halaman_pengajar.php">Kembali</a></p>
</body>

</html>