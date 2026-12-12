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
    <title>Buat Materi | Classy</title>
    <?php include dirname(__DIR__,2).'/includes/classy_assets.php'; ?>
</head>

<body>
<?php include dirname(__DIR__,2).'/includes/classy_nav.php'; ?>
    <main class="container-xl halaman py-4 py-lg-5">
        <header class="page-hero mb-4 d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3">
            <div>
                <div class="eyebrow">Materi</div>
                <h1>Buat Materi</h1>
                <p>Bagikan bahan belajar ke kelas yang kamu ajar.</p>
            </div>
            <div class="baris-aksi"><a class="btn btn-putih" href="moderasi_komentar.php"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 12a8 8 0 0 1-11.6 7.1L4 20l1-4.6A8 8 0 1 1 21 12z"/></svg> Moderasi Komentar</a></div>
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
                <p class="mb-2">Kamu belum punya kelas. Buat kelas dulu sebelum membagikan materi.</p><div><a class="btn btn-primary btn-sm" href="../kelas/buat_kelas.php">Buat Kelas</a></div>
            </div>
        <?php else: ?>
            <div class="card mb-5">
                <div class="card-body">
                    <h2 class="judul-bagian mb-3">Materi baru</h2>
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
                            <label class="form-label" for="deskripsi">Deskripsi</label>
                            <textarea class="form-control" name="deskripsi" id="deskripsi" rows="5"></textarea>
                        </div>
                        <div>
                            <label class="form-label" for="file">Lampiran (opsional, maks 5 MB)</label>
                            <input class="form-control" type="file" name="file" id="file">
                        </div>
                        <div>
                            <button type="submit" name="simpan" class="btn btn-primary">Simpan Materi</button>
                        </div>
                    </form>
                </div>
            </div>
        <?php endif; ?>

        <h2 class="judul-bagian mb-3">Materi yang sudah dibuat</h2>
        <?php if (empty($daftar)): ?>
            <div class="kosong-kotak">
                <div class="ikon-bulat"><svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 6c-2-1.5-5-2-8-2v14c3 0 6 .5 8 2 2-1.5 5-2 8-2V4c-3 0-6 .5-8 2z"/><path d="M12 6v14"/></svg></div>
                <p class="mb-2">Belum ada materi.</p>
            </div>
        <?php else: ?>
            <div class="tabel-wrap">
                <table class="table tabel-ek">
                    <thead>
                        <tr>
                            <th>Kelas</th>
                            <th>Judul</th>
                            <th>File</th>
                            <th>Dibuat</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($daftar as $m): ?>
                            <tr>
                                <td><span class="badge-ek badge-kelas"><?= htmlspecialchars($m['nama_kelas']) ?></span></td>
                                <td class="fw-bold"><?= htmlspecialchars($m['judul']) ?></td>
                                <td>
                                    <?php if ($m['file']): ?>
                                        <a href="../../uploads/materi/<?= htmlspecialchars($m['file']) ?>" target="_blank">Unduh</a>
                                    <?php else: ?>-<?php endif; ?>
                                </td>
                                <td><?= htmlspecialchars($m['dibuat_pada']) ?></td>
                                <td>
                                    <!-- Tombol hapus materi: dikirim ke halaman ini sendiri (isset($_POST['hapus'])) -->
                                    <form action="" method="POST" class="m-0" onsubmit="return confirm('Yakin ingin menghapus materi ini?');">
                                        <input type="hidden" name="materi_id" value="<?= (int) $m['id'] ?>">
                                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">
                                        <button type="submit" name="hapus" class="btn btn-outline-danger btn-sm">Hapus</button>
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
