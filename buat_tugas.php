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

$stmt = mysqli_prepare($db, "SELECT id, nama_kelas FROM kelas WHERE pengajar_id = ? ORDER BY nama_kelas");
mysqli_stmt_bind_param($stmt, "i", $id_pengajar);
mysqli_stmt_execute($stmt);
$kelasList = mysqli_fetch_all(mysqli_stmt_get_result($stmt), MYSQLI_ASSOC);

if (isset($_POST['simpan'])) {
    $kelas_id  = (int) $_POST['kelas_id'];
    $judul     = trim($_POST['judul']);
    $deskripsi = trim($_POST['deskripsi']);

    // datetime-local mengirim "2026-12-05T23:59", ubah jadi format MySQL
    $tenggat = trim($_POST['tenggat']);
    $tenggat = ($tenggat === "") ? null : str_replace("T", " ", $tenggat) . ":00";

    $cek = mysqli_prepare($db, "SELECT id FROM kelas WHERE id = ? AND pengajar_id = ?");
    mysqli_stmt_bind_param($cek, "ii", $kelas_id, $id_pengajar);
    mysqli_stmt_execute($cek);
    $kelasValid = mysqli_fetch_assoc(mysqli_stmt_get_result($cek));

    if (!$kelasValid) {
        $pesan = "Kelas tidak valid.";
    } elseif ($judul === "") {
        $pesan = "Judul tidak boleh kosong.";
    } else {
        $up = simpanFile('file', 'tugas');
        if (!$up['ok']) {
            $pesan = $up['pesan'];
        } else {
            $ins = mysqli_prepare(
                $db,
                "INSERT INTO tugas (kelas_id, judul, deskripsi, file, tenggat) VALUES (?, ?, ?, ?, ?)"
            );
            mysqli_stmt_bind_param($ins, "issss", $kelas_id, $judul, $deskripsi, $up['nama'], $tenggat);
            mysqli_stmt_execute($ins);

            $_SESSION['pesan_tugas'] = "Tugas berhasil disimpan.";
            header("Location: buat_tugas.php");
            exit;
        }
    }
}

$pesanSukses = $_SESSION['pesan_tugas'] ?? "";
unset($_SESSION['pesan_tugas']);

$stmt2 = mysqli_prepare(
    $db,
    "SELECT tugas.judul, tugas.file, tugas.tenggat, kelas.nama_kelas
     FROM tugas
     JOIN kelas ON kelas.id = tugas.kelas_id
     WHERE kelas.pengajar_id = ?
     ORDER BY tugas.dibuat_pada DESC"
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
    <title>Buat Tugas</title>
</head>

<body>
    <h1>Buat Tugas</h1>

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

            <label for="deskripsi">Deskripsi / perintah tugas</label><br>
            <textarea name="deskripsi" id="deskripsi" rows="5" cols="50"></textarea><br><br>

            <label for="tenggat">Tenggat (opsional)</label><br>
            <input type="datetime-local" name="tenggat" id="tenggat"><br><br>

            <label for="file">Lampiran (opsional, maks 5 MB)</label><br>
            <input type="file" name="file" id="file"><br><br>

            <button type="submit" name="simpan">Simpan Tugas</button>
        </form>
    <?php endif; ?>

    <h2>Tugas yang sudah dibuat</h2>
    <?php if (empty($daftar)): ?>
        <p><i>Belum ada tugas.</i></p>
    <?php else: ?>
        <table border="1" cellpadding="8">
            <tr>
                <th>Kelas</th>
                <th>Judul</th>
                <th>Tenggat</th>
                <th>File</th>
            </tr>
            <?php foreach ($daftar as $t): ?>
                <tr>
                    <td><?= htmlspecialchars($t['nama_kelas']) ?></td>
                    <td><?= htmlspecialchars($t['judul']) ?></td>
                    <td><?= $t['tenggat'] ? htmlspecialchars($t['tenggat']) : "-" ?></td>
                    <td>
                        <?php if ($t['file']): ?>
                            <a href="../uploads/tugas/<?= htmlspecialchars($t['file']) ?>" target="_blank">Unduh</a>
                        <?php else: ?>-<?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
        </table>
    <?php endif; ?>

    <p><a href="halaman_pengajar.php">Kembali</a></p>
</body>

</html>