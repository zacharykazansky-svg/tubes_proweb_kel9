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

// Token CSRF untuk aksi hapus
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Kelas milik pengajar ini (untuk dropdown)
$pilih_kelas = mysqli_prepare($db, "SELECT id, nama_kelas FROM kelas WHERE pengajar_id = ? ORDER BY nama_kelas");
mysqli_stmt_bind_param($pilih_kelas, "i", $id_pengajar);
mysqli_stmt_execute($pilih_kelas);
$kelas_list = mysqli_fetch_all(mysqli_stmt_get_result($pilih_kelas), MYSQLI_ASSOC);

// Hapus materi
if (isset($_POST['hapus'])) {
    $materi_id = (int) ($_POST['materi_id'] ?? 0);

    if (!hash_equals($_SESSION['csrf_token'], (string) ($_POST['csrf_token'] ?? ''))) {
        $pesan = "Permintaan tidak valid, silakan coba lagi.";
    } else {
        // Pastikan materi ada di kelas milik pengajar yang login
        $cek_materi = mysqli_prepare(
            $db,
            "SELECT materi.file FROM materi
             JOIN kelas ON kelas.id = materi.kelas_id
             WHERE materi.id = ? AND kelas.pengajar_id = ?"
        );
        mysqli_stmt_bind_param($cek_materi, "ii", $materi_id, $id_pengajar);
        mysqli_stmt_execute($cek_materi);
        $materi = mysqli_fetch_assoc(mysqli_stmt_get_result($cek_materi));

        if (!$materi) {
            $pesan = "Materi tidak ditemukan.";
        } else {
            $del = mysqli_prepare($db, "DELETE FROM materi WHERE id = ?");
            mysqli_stmt_bind_param($del, "i", $materi_id);

            if (mysqli_stmt_execute($del)) {
                // Hapus file lampiran setelah data berhasil dihapus
                if (!empty($materi['file'])) {
                    $path = __DIR__ . "/../../uploads/materi/" . basename($materi['file']);
                    if (is_file($path)) {
                        unlink($path);
                    }
                }

                $_SESSION['pesan_materi'] = "Materi berhasil dihapus.";
                header("Location: buat_materi.php");
                exit;
            }
            $pesan = "Gagal menghapus materi.";
        }
    }
}

if (isset($_POST['simpan'])) {
    $kelas_id  = (int) $_POST['kelas_id'];
    $judul     = trim($_POST['judul']);
    $deskripsi = trim($_POST['deskripsi']);

    // Pastikan kelas itu benar-benar milik pengajar yang login
    $cek_kelas = mysqli_prepare($db, "SELECT id FROM kelas WHERE id = ? AND pengajar_id = ?");
    mysqli_stmt_bind_param($cek_kelas, "ii", $kelas_id, $id_pengajar);
    mysqli_stmt_execute($cek_kelas);
    $kelas_valid = mysqli_fetch_assoc(mysqli_stmt_get_result($cek_kelas));

    if (!$kelas_valid) {
        $pesan = "Kelas tidak valid.";
    } elseif ($judul === "") {
        $pesan = "Judul tidak boleh kosong.";
    } else {
        $up = simpanFile('file', 'materi');
        if (!$up['ok']) {
            $pesan = $up['pesan'];
        } else {
            $ins = mysqli_prepare($db, "INSERT INTO materi (kelas_id, judul, deskripsi, file) VALUES (?, ?, ?, ?)");
            mysqli_stmt_bind_param($ins, "isss", $kelas_id, $judul, $deskripsi, $up['nama']);
            mysqli_stmt_execute($ins);

            $_SESSION['pesan_materi'] = "Materi berhasil disimpan.";
            header("Location: buat_materi.php");
            exit;
        }
    }
}

$pesan_sukses = $_SESSION['pesan_materi'] ?? "";
unset($_SESSION['pesan_materi']);

// Daftar materi yang sudah dibuat pengajar ini
$daftar_materi = mysqli_prepare(
    $db,
    "SELECT materi.id, materi.judul, materi.file, materi.dibuat_pada, kelas.nama_kelas
     FROM materi
     JOIN kelas ON kelas.id = materi.kelas_id
     WHERE kelas.pengajar_id = ?
     ORDER BY materi.dibuat_pada DESC"
);
mysqli_stmt_bind_param($daftar_materi, "i", $id_pengajar);
mysqli_stmt_execute($daftar_materi);
$daftar = mysqli_fetch_all(mysqli_stmt_get_result($daftar_materi), MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Buat Materi</title>
    <Link rel="stylesheet" href="../../assets/css/pengajar/buat_materi.css">
</head>

<body>
    <h1>Buat Materi</h1>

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

            <label for="deskripsi">Deskripsi</label><br>
            <textarea name="deskripsi" id="deskripsi" rows="5" cols="50"></textarea><br><br>

            <label for="file">Lampiran (opsional, maks 5 MB)</label><br>
            <input type="file" name="file" id="file"><br><br>

            <button type="submit" name="simpan">Simpan Materi</button>
        </form>
    <?php endif; ?>

    <h2>Materi yang sudah dibuat</h2>
    <?php if (empty($daftar)): ?>
        <p><i>Belum ada materi.</i></p>
    <?php else: ?>
        <table border="1" cellpadding="8">
            <tr>
                <th>Kelas</th>
                <th>Judul</th>
                <th>File</th>
                <th>Dibuat</th>
                <th>Aksi</th>
            </tr>
            <?php foreach ($daftar as $m): ?>
                <tr>
                    <td><?= htmlspecialchars($m['nama_kelas']) ?></td>
                    <td><?= htmlspecialchars($m['judul']) ?></td>
                    <td>
                        <?php if ($m['file']): ?>
                            <a href="../../uploads/materi/<?= htmlspecialchars($m['file']) ?>" target="_blank">Unduh</a>
                            <?php else: ?>-<?php endif; ?>
                    </td>
                    <td><?= htmlspecialchars($m['dibuat_pada']) ?></td>
                    <td>
                        <form action="" method="POST" onsubmit="return confirm('Yakin ingin menghapus materi ini?');">
                            <input type="hidden" name="materi_id" value="<?= (int) $m['id'] ?>">
                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">
                            <button type="submit" class="btn-hapus" name="hapus">Hapus</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
        </table>
    <?php endif; ?>

    <p><a href="../dashboard/halaman_pengajar.php">Kembali</a></p>
</body>

</html>