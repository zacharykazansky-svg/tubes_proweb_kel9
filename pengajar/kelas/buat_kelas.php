<?php
session_start();
//menambahkan file koneksi.php yang berisi koneksi ke database
include "../../config/koneksi.php";
global $db;

if (!isset($_SESSION['id_pengajar'])) {
    header("Location: ../auth/login_pengajar.php");
    exit;
}

$id_pengajar = $_SESSION['id_pengajar'];
$pesan = "";

if (isset($_POST['buat_kelas'])) {
    $nama_kelas = trim($_POST['nama_kelas']);

    if ($nama_kelas === "") {
        $pesan = "Nama kelas tidak boleh kosong.";
    } else {
        // Cegah nama kelas kembar milik pengajar yang sama
        $cek = mysqli_prepare($db, "SELECT id FROM kelas WHERE nama_kelas = ? AND pengajar_id = ?");
        mysqli_stmt_bind_param($cek, "si", $nama_kelas, $id_pengajar);
        mysqli_stmt_execute($cek);
        $ada = mysqli_fetch_assoc(mysqli_stmt_get_result($cek));

        if ($ada) {
            $pesan = "Kamu sudah punya kelas dengan nama itu.";
        } else {
            $tambah_kelas = mysqli_prepare($db, "INSERT INTO kelas (nama_kelas, pengajar_id) VALUES (?, ?)");
            mysqli_stmt_bind_param($tambah_kelas, "si", $nama_kelas, $id_pengajar);
            mysqli_stmt_execute($tambah_kelas);

            header("Location: kelas_pengajar.php");
            exit;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Buat Kelas | Classy</title>
    <?php include dirname(__DIR__,2).'/includes/classy_assets.php'; ?>
</head>

<body>
<?php include dirname(__DIR__,2).'/includes/classy_nav.php'; ?>
    <main class="container-xl halaman-form py-4 py-lg-5">
        <header class="page-hero mb-4 d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3">
            <div>
                <div class="eyebrow">Kelas</div>
                <h1>Buat Kelas</h1>
                <p>Beri nama kelas, lalu siswa bisa langsung bergabung.</p>
            </div>
            <div class="baris-aksi"><a class="btn btn-putih" href="kelas_pengajar.php">Kelas Saya</a></div>
        </header>

        <?php if ($pesan): ?>
            <div class="alert alert-danger" role="alert"><?= htmlspecialchars($pesan) ?></div>
        <?php endif; ?>

        <div class="card">
            <div class="card-body">
                <form action="" method="POST" class="d-flex flex-column gap-3">
                    <div>
                        <label class="form-label" for="nama_kelas">Nama kelas</label>
                        <input class="form-control" type="text" name="nama_kelas" id="nama_kelas" placeholder="Contoh: Dasar Pemrograman" required>
                        <div class="form-text">Pakai nama yang mudah dikenali siswa.</div>
                    </div>
                    <div class="d-flex flex-wrap gap-2">
                        <button type="submit" name="buat_kelas" class="btn btn-primary"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg> Buat Kelas</button>
                        <a class="btn btn-outline-primary" href="../dashboard/halaman_pengajar.php">Kembali</a>
                    </div>
                </form>
            </div>
        </div>
    </main>

    <?php include dirname(__DIR__,2).'/includes/classy_footer.php'; ?>
</body>

</html>
