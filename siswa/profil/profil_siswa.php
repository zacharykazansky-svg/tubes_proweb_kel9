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
    <title>Profil Siswa | Classy</title>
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
                        <?php if (!empty($siswa['foto'])): ?>
                            <img class="foto-profil" src="<?= htmlspecialchars($folder_foto_siswa . $siswa['foto']) ?>" alt="Foto profil">
                        <?php else: ?>
                            <div class="foto-kosong"><?= htmlspecialchars(strtoupper(substr($siswa['nama'], 0, 1))) ?></div>
                        <?php endif; ?>

                        <dl class="row mb-0 flex-grow-1">
                            <dt class="col-sm-4 teks-redup fw-semibold">Nama</dt>
                            <dd class="col-sm-8"><?= htmlspecialchars($siswa['nama']) ?></dd>
                            <dt class="col-sm-4 teks-redup fw-semibold">Username</dt>
                            <dd class="col-sm-8"><?= htmlspecialchars($siswa['username']) ?></dd>
                            <dt class="col-sm-4 teks-redup fw-semibold">Email</dt>
                            <dd class="col-sm-8"><?= htmlspecialchars($siswa['email']) ?></dd>
                            <dt class="col-sm-4 teks-redup fw-semibold">Nomor Siswa</dt>
                            <dd class="col-sm-8 mb-0"><span class="badge-ek badge-kelas"><?= htmlspecialchars($siswa['nomor_siswa']) ?></span></dd>
                        </dl>
                    </div>

                    <a class="btn btn-primary mt-4" href="profil_siswa.php?edit=1">Edit Profil</a>

                <?php else: ?>

                    <h2 class="h4 fw-bold mb-3">Edit Profil</h2>

                    <form action="profil_siswa.php" method="POST" enctype="multipart/form-data" class="d-flex flex-column gap-3">
                        <div>
                            <label class="form-label" for="nama">Nama</label>
                            <input class="form-control" type="text" name="nama" id="nama" maxlength="100" value="<?= htmlspecialchars($tampil_nama) ?>" required>
                        </div>

                        <div>
                            <label class="form-label" for="username">Username</label>
                            <input class="form-control" type="text" name="username" id="username" maxlength="30" value="<?= htmlspecialchars($tampil_username) ?>" required>
                        </div>

                        <div>
                            <label class="form-label" for="foto">Foto Profil (JPG/PNG/WEBP, maks 2 MB)</label>
                            <input class="form-control" type="file" name="foto" id="foto" accept="image/jpeg,image/png,image/webp">
                        </div>

                        <div class="d-flex flex-wrap gap-2 mt-2">
                            <button type="submit" name="simpan" class="btn btn-primary">Simpan</button>
                            <a class="btn btn-outline-primary" href="profil_siswa.php">Batal</a>
                        </div>
                    </form>

                <?php endif; ?>

            </div>
        </div>
        </main>

    <?php include dirname(__DIR__,2).'/includes/classy_footer.php'; ?>
</body>

</html>
