<?php
session_start();
include "../halaman siswa/functions.php";
global $db;

if (!isset($_SESSION['id_pengajar'])) {
    header("Location: login_pengajar.php");
    exit;
}

$id_pengajar = $_SESSION['id_pengajar'];
$pesan = "";

// Kelas milik pengajar ini (untuk dropdown)
$stmt = mysqli_prepare($db, "SELECT id, nama_kelas FROM kelas WHERE pengajar_id = ? ORDER BY nama_kelas");
mysqli_stmt_bind_param($stmt, "i", $id_pengajar);
mysqli_stmt_execute($stmt);
$kelasList = mysqli_fetch_all(mysqli_stmt_get_result($stmt), MYSQLI_ASSOC);

if (isset($_POST['simpan'])) {
    $kelas_id  = (int) $_POST['kelas_id'];
    $judul     = trim($_POST['judul']);
    $deskripsi = trim($_POST['deskripsi']);

    // Pastikan kelas itu benar-benar milik pengajar yang login
    $cek = mysqli_prepare($db, "SELECT id FROM kelas WHERE id = ? AND pengajar_id = ?");
    mysqli_stmt_bind_param($cek, "ii", $kelas_id, $id_pengajar);
    mysqli_stmt_execute($cek);
    $kelasValid = mysqli_fetch_assoc(mysqli_stmt_get_result($cek));

    if (!$kelasValid) {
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

$pesanSukses = $_SESSION['pesan_materi'] ?? "";
unset($_SESSION['pesan_materi']);

// Daftar materi yang sudah dibuat pengajar ini
$stmt2 = mysqli_prepare(
    $db,
    "SELECT materi.judul, materi.file, materi.dibuat_pada, kelas.nama_kelas
     FROM materi
     JOIN kelas ON kelas.id = materi.kelas_id
     WHERE kelas.pengajar_id = ?
     ORDER BY materi.dibuat_pada DESC"
);
mysqli_stmt_bind_param($stmt2, "i", $id_pengajar);
mysqli_stmt_execute($stmt2);
$daftar = mysqli_fetch_all(mysqli_stmt_get_result($stmt2), MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Buat Materi</title>
</head>

<body>
    <h1>Buat Materi</h1>

    <?php if ($pesanSukses): ?>
        <p style="color:green;"><?= htmlspecialchars($pesanSukses) ?></p>
    <?php endif; ?>
    <?php if ($pesan): ?>
        <p style="color:red;"><?= htmlspecialchars($pesan) ?></p>
    <?php endif; ?>

    <?php if (empty($kelasList)): ?>
        <p>Kamu belum punya kelas. <a href="buat_kelas.php">Buat kelas dulu</a>.</p>
    <?php else: ?>
        <form action="" method="POST" enctype="multipart/form-data">
            <label for="kelas_id">Kelas</label><br>
            <select name="kelas_id" id="kelas_id" required>
                <option value="" disabled selected>-- Pilih kelas --</option>
                <?php foreach ($kelasList as $k): ?>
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
            </tr>
            <?php foreach ($daftar as $m): ?>
                <tr>
                    <td><?= htmlspecialchars($m['nama_kelas']) ?></td>
                    <td><?= htmlspecialchars($m['judul']) ?></td>
                    <td>
                        <?php if ($m['file']): ?>
                            <a href="../uploads/materi/<?= htmlspecialchars($m['file']) ?>" target="_blank">Unduh</a>
                        <?php else: ?>-<?php endif; ?>
                    </td>
                    <td><?= htmlspecialchars($m['dibuat_pada']) ?></td>
                </tr>
            <?php endforeach; ?>
        </table>
    <?php endif; ?>

    <p><a href="halaman_pengajar.php">Kembali</a></p>
</body>

</html>