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
$folder_foto_pengajar = "../../uploads/profil/pengajar/";
// Harus sama dengan ENUM di database dan register_pengajar.php
$daftar_pendidikan = ['D3', 'D4', 'S1', 'S2', 'S3'];
$error = "";

// ---------- PROSES SIMPAN PERUBAHAN ----------
if (isset($_POST['simpan'])) {

    $nama       = trim($_POST['nama']);
    $username   = trim($_POST['username']);
    $pendidikan = $_POST['pendidikan'] ?? '';
    $nama_foto_baru = null;

    // Validasi
    if ($nama === "" || strlen($nama) > 100) {
        $error = "Nama wajib diisi (maksimal 100 karakter).";
    } elseif (!preg_match('/^[A-Za-z0-9_.]{3,30}$/', $username)) {
        $error = "Username 3-30 karakter, hanya huruf, angka, _ dan .";
    } elseif (!in_array($pendidikan, $daftar_pendidikan, true)) {
        $error = "Pendidikan tidak valid.";
    } else {
        $cek = mysqli_prepare($db, "SELECT id FROM pengajar WHERE username = ? AND id != ?");
        mysqli_stmt_bind_param($cek, "si", $username, $id_pengajar);
        mysqli_stmt_execute($cek);
        if (mysqli_fetch_assoc(mysqli_stmt_get_result($cek))) {
            $error = "Username sudah dipakai, pilih yang lain.";
        }
    }

    // Upload foto (opsional), true = khusus gambar
    if ($error === "") {
        $hasil = simpanFile('foto', 'profil/pengajar', true);

        if ($hasil['ok']) {
            $nama_foto_baru = $hasil['nama'];
        } else {
            $error = $hasil['pesan'];
        }
    }

    // Simpan ke database
    if ($error === "") {

        if ($nama_foto_baru !== null) {
            $q = mysqli_prepare($db, "SELECT foto FROM pengajar WHERE id = ?");
            mysqli_stmt_bind_param($q, "i", $id_pengajar);
            mysqli_stmt_execute($q);
            $lama = mysqli_fetch_assoc(mysqli_stmt_get_result($q));

            $update_data = mysqli_prepare($db, "UPDATE pengajar SET nama = ?, username = ?, pendidikan = ?, foto = ? WHERE id = ?");
            mysqli_stmt_bind_param($update_data, "ssssi", $nama, $username, $pendidikan, $nama_foto_baru, $id_pengajar);
            mysqli_stmt_execute($update_data);

            // Hapus foto lama
            if (!empty($lama['foto']) && is_file($folder_foto_pengajar . $lama['foto'])) {
                unlink($folder_foto_pengajar . $lama['foto']);
            }
        } else {
            $foto_lama = mysqli_prepare($db, "UPDATE pengajar SET nama = ?, username = ?, pendidikan = ? WHERE id = ?");
            mysqli_stmt_bind_param($foto_lama, "sssi", $nama, $username, $pendidikan, $id_pengajar);
            mysqli_stmt_execute($foto_lama);
        }

        $_SESSION['username_pengajar'] = $username;
        header("Location: profil_pengajar.php?ok=1");
        exit;
    }
}

// ---------- AMBIL DATA UNTUK DITAMPILKAN ----------
$ambil_data = mysqli_prepare($db, "SELECT nama, username, email, nomor_pengajar, pendidikan, foto FROM pengajar WHERE id = ?");
mysqli_stmt_bind_param($ambil_data, "i", $id_pengajar);
mysqli_stmt_execute($ambil_data);
$pengajar = mysqli_fetch_assoc(mysqli_stmt_get_result($ambil_data));

$tampil_nama       = ($error !== "") ? $_POST['nama']     : $pengajar['nama'];
$tampil_username   = ($error !== "") ? $_POST['username'] : $pengajar['username'];
$tampil_pendidikan = ($error !== "") ? $pendidikan        : $pengajar['pendidikan'];

$mode_edit = isset($_GET['edit']) || $error !== "";
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profil Pengajar | Classy</title>
    <?php include dirname(__DIR__,2).'/includes/classy_assets.php'; ?>
</head>

<body>
<?php include dirname(__DIR__,2).'/includes/classy_nav.php'; ?>
    <main class="container-xl halaman-sempit py-4 py-lg-5">
        <header class="page-hero mb-4 d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3">
            <div>
                <div class="eyebrow">Akun</div>
                <h1>Profil Saya</h1>
                <p>Data diri dan foto akunmu.</p>
            </div>
        </header>

        <?php if (isset($_GET['ok'])): ?>
            <div class="alert alert-success" role="status">Profil berhasil diperbarui.</div>
        <?php endif; ?>
        <?php if ($error !== ""): ?>
            <div class="alert alert-danger" role="alert"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <div class="card">
            <div class="card-body p-4">

                <?php if (!$mode_edit): ?>

                    <div class="d-flex flex-column flex-sm-row align-items-sm-center gap-4">
                        <?php if (!empty($pengajar['foto'])): ?>
                            <img class="foto-profil" src="<?= htmlspecialchars($folder_foto_pengajar . $pengajar['foto']) ?>" alt="Foto profil">
                        <?php else: ?>
                            <div class="foto-kosong"><?= htmlspecialchars(strtoupper(substr($pengajar['nama'], 0, 1))) ?></div>
                        <?php endif; ?>

                        <dl class="daftar-profil flex-grow-1">
                            <dt>Nama</dt><dd><?= htmlspecialchars($pengajar['nama']) ?></dd>
                            <dt>Username</dt><dd><?= htmlspecialchars($pengajar['username']) ?></dd>
                            <dt>Email</dt><dd><?= htmlspecialchars($pengajar['email']) ?></dd>
                            <dt>Nomor Pengajar</dt><dd><span class="badge-ek badge-sukses"><?= htmlspecialchars($pengajar['nomor_pengajar']) ?></span></dd>
                            <dt>Pendidikan</dt><dd><?= htmlspecialchars($pengajar['pendidikan']) ?></dd>
                        </dl>
                    </div>

                    <a class="btn btn-primary mt-4" href="profil_pengajar.php?edit=1">Edit Profil</a>

                <?php else: ?>

                    <h2 class="judul-bagian mb-3">Edit Profil</h2>

                    <form action="profil_pengajar.php" method="POST" enctype="multipart/form-data" class="d-flex flex-column gap-3">
                        <div>
                            <label class="form-label" for="nama">Nama</label>
                            <input class="form-control" type="text" name="nama" id="nama" maxlength="100" value="<?= htmlspecialchars($tampil_nama) ?>" required>
                        </div>
                        <div>
                            <label class="form-label" for="username">Username</label>
                            <input class="form-control" type="text" name="username" id="username" maxlength="30" value="<?= htmlspecialchars($tampil_username) ?>" required>
                        </div>
                        <div>
                            <label class="form-label" for="pendidikan">Pendidikan Terakhir</label>
                            <select class="form-select" name="pendidikan" id="pendidikan" required>
                                <?php foreach ($daftar_pendidikan as $p): ?>
                                    <option value="<?= htmlspecialchars($p) ?>" <?= ($tampil_pendidikan === $p) ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($p) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div>
                            <label class="form-label" for="foto">Foto Profil (JPG/PNG/WEBP, maks 2 MB)</label>
                            <input class="form-control" type="file" name="foto" id="foto" accept="image/jpeg,image/png,image/webp">
                        </div>
                        <div class="d-flex flex-wrap gap-2 mt-2">
                            <button type="submit" name="simpan" class="btn btn-primary">Simpan</button>
                            <a class="btn btn-outline-primary" href="profil_pengajar.php">Batal</a>
                        </div>
                    </form>

                <?php endif; ?>

            </div>
        </div>

    </main>

    <?php include dirname(__DIR__,2).'/includes/classy_footer.php'; ?>
</body>

</html>
