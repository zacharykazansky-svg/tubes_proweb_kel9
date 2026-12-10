<?php
session_start();
//menambahkan file koneksi.php yang berisi koneksi ke database
include "../../config/koneksi.php";
//menambahkan file functions.php yang berisi fungsi-fungsi 
include "../../includes/functions.php";
global $db;

if (!isset($_SESSION['id_siswa'])) {
    header("Location: ../auth/login_siswa.php");
    exit;
}

$id_siswa = $_SESSION['id_siswa'];
$folder_foto_siswa = "../../uploads/profil/siswa/";
$error = "";

// ---------- PROSES SIMPAN PERUBAHAN ----------
if (isset($_POST['simpan'])) {

    $nama     = trim($_POST['nama']);
    $username = trim($_POST['username']);
    $nama_foto_baru = null;

    // Validasi nama & username
    if ($nama === "" || strlen($nama) > 100) {
        $error = "Nama wajib diisi (maksimal 100 karakter).";
    } elseif (!preg_match('/^[A-Za-z0-9_.]{3,30}$/', $username)) {
        $error = "Username 3-30 karakter, hanya huruf, angka, _ dan .";
    } else {
        $cek = mysqli_prepare($db, "SELECT id FROM siswa WHERE username = ? AND id != ?");
        mysqli_stmt_bind_param($cek, "si", $username, $id_siswa);
        mysqli_stmt_execute($cek);
        if (mysqli_fetch_assoc(mysqli_stmt_get_result($cek))) {
            $error = "Username sudah dipakai, pilih yang lain.";
        }
    }

    // Upload foto (opsional), true = khusus gambar
    if ($error === "") {
        $hasil = simpanFile('foto', 'profil/siswa', true);

        if ($hasil['ok']) {
            $nama_foto_baru = $hasil['nama'];
        } else {
            $error = $hasil['pesan'];
        }
    }

    // Simpan ke database
    if ($error === "") {

        if ($nama_foto_baru !== null) {
            $q = mysqli_prepare($db, "SELECT foto FROM siswa WHERE id = ?");
            mysqli_stmt_bind_param($q, "i", $id_siswa);
            mysqli_stmt_execute($q);
            $lama = mysqli_fetch_assoc(mysqli_stmt_get_result($q));

            $udate_siswa = mysqli_prepare($db, "UPDATE siswa SET nama = ?, username = ?, foto = ? WHERE id = ?");
            mysqli_stmt_bind_param($udate_siswa, "sssi", $nama, $username, $nama_foto_baru, $id_siswa);
            mysqli_stmt_execute($udate_siswa);

            // Hapus foto lama
            if (!empty($lama['foto']) && is_file($folder_foto_siswa . $lama['foto'])) {
                unlink($folder_foto_siswa . $lama['foto']);
            }
        } else {
            $update = mysqli_prepare($db, "UPDATE siswa SET nama = ?, username = ? WHERE id = ?");
            mysqli_stmt_bind_param($update, "ssi", $nama, $username, $id_siswa);
            mysqli_stmt_execute($update);
        }

        $_SESSION['username_siswa'] = $username;
        header("Location: profil_siswa.php?ok=1");
        exit;
    }
}

// ---------- AMBIL DATA UNTUK DITAMPILKAN ----------
$ambil_siswa = mysqli_prepare($db, "SELECT nama, username, email, nomor_siswa, foto FROM siswa WHERE id = ?");
mysqli_stmt_bind_param($ambil_siswa, "i", $id_siswa);
mysqli_stmt_execute($ambil_siswa);
$siswa = mysqli_fetch_assoc(mysqli_stmt_get_result($ambil_siswa));

$tampil_nama     = ($error !== "") ? $_POST['nama']     : $siswa['nama'];
$tampil_username = ($error !== "") ? $_POST['username'] : $siswa['username'];

$mode_edit = isset($_GET['edit']) || $error !== "";
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profil Siswa</title>
    <link rel="stylesheet" href="../../assets/css/siswa/profil_siswa.css">
</head>

<body>
    <h1>Identitas Siswa</h1>

    <?php if (isset($_GET['ok'])): ?>
        <p class="sukses">Profil berhasil diperbarui.</p>
    <?php endif; ?>
    <?php if ($error !== ""): ?>
        <p class="error"><?= htmlspecialchars($error) ?></p>
    <?php endif; ?>

    <?php if (!$mode_edit): ?>

        <?php if (!empty($siswa['foto'])): ?>
            <img class="foto-profil" src="<?= htmlspecialchars($folder_foto_siswa . $siswa['foto']) ?>" alt="Foto profil">
        <?php else: ?>
            <div class="foto-kosong"><?= htmlspecialchars(strtoupper(substr($siswa['nama'], 0, 1))) ?></div>
        <?php endif; ?>

        <ul>
            <li>Nama : <?= htmlspecialchars($siswa['nama']) ?></li>
            <li>Username : <?= htmlspecialchars($siswa['username']) ?></li>
            <li>Email : <?= htmlspecialchars($siswa['email']) ?></li>
            <li>Nomor Siswa : <?= htmlspecialchars($siswa['nomor_siswa']) ?></li>
        </ul>

        <a href="profil_siswa.php?edit=1">Edit Profil</a>

    <?php else: ?>

        <h2>Edit Profil</h2>

        <form action="profil_siswa.php" method="POST" enctype="multipart/form-data">
            <label for="nama">Nama</label>
            <input type="text" name="nama" id="nama" maxlength="100" value="<?= htmlspecialchars($tampil_nama) ?>" required>

            <label for="username">Username</label>
            <input type="text" name="username" id="username" maxlength="30" value="<?= htmlspecialchars($tampil_username) ?>" required>

            <label for="foto">Foto Profil (JPG/PNG/WEBP, maks 2 MB)</label>
            <input type="file" name="foto" id="foto" accept="image/jpeg,image/png,image/webp">

            <br><br>
            <button type="submit" name="simpan">Simpan</button>
            <a href="profil_siswa.php">Batal</a>
        </form>

    <?php endif; ?>

    <br>
    <a href="../dashboard/halaman_siswa.php">Kembali</a>
</body>

</html>