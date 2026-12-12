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

if (isset($_POST['aksi'])) {
    $id      = (int) $_POST['id'];
    $status  = $_POST['aksi'] === 'terima' ? 'diterima' : 'ditolak';
    $balasan = trim($_POST['balasan']);

    // Hanya bisa mengubah komentar di kelas miliknya
    $cek_komentar = mysqli_prepare($db,
        "UPDATE komentar
         JOIN materi ON materi.id = komentar.materi_id
         JOIN kelas  ON kelas.id = materi.kelas_id
         SET komentar.status = ?, komentar.balasan = ?
         WHERE komentar.id = ? AND kelas.pengajar_id = ?");
    mysqli_stmt_bind_param($cek_komentar, "ssii", $status, $balasan, $id, $id_pengajar);
    mysqli_stmt_execute($cek_komentar);

    header("Location: moderasi_komentar.php");
    exit;
}

$status_komentar = mysqli_prepare($db,
    "SELECT komentar.*, siswa.nama, materi.judul
     FROM komentar
     JOIN siswa  ON siswa.id = komentar.siswa_id
     JOIN materi ON materi.id = komentar.materi_id
     JOIN kelas  ON kelas.id = materi.kelas_id
     WHERE kelas.pengajar_id = ?
     ORDER BY komentar.status = 'menunggu' DESC, komentar.dibuat_pada DESC");
mysqli_stmt_bind_param($status_komentar, "i", $id_pengajar);
mysqli_stmt_execute($status_komentar);
$daftar_komentar = mysqli_fetch_all(mysqli_stmt_get_result($status_komentar), MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Moderasi Komentar | Classy</title>
    <?php include dirname(__DIR__,2).'/includes/classy_assets.php'; ?>
</head>

<body>
<?php include dirname(__DIR__,2).'/includes/classy_nav.php'; ?>
    <main class="container-xl halaman-sempit py-4 py-lg-5">
        <header class="page-hero mb-4 d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3">
            <div>
                <div class="eyebrow">Materi</div>
                <h1>Moderasi Komentar</h1>
                <p>Terima, balas, atau tolak komentar siswa pada materimu.</p>
            </div>
            <div class="baris-aksi"><a class="btn btn-putih" href="buat_materi.php"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M19 12H5M11 18l-6-6 6-6"/></svg> Materi</a></div>
        </header>

        <?php if (!$daftar_komentar): ?>
            <div class="kosong-kotak">
                <div class="ikon-bulat"><svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 12a8 8 0 0 1-11.6 7.1L4 20l1-4.6A8 8 0 1 1 21 12z"/></svg></div>
                <p class="mb-2">Belum ada komentar dari siswa.</p>
            </div>
        <?php endif; ?>

        <?php foreach ($daftar_komentar as $k): ?>
            <form method="POST" class="card mb-3">
                <div class="card-body d-flex flex-column gap-2">
                    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
                        <span class="small fw-bold teks-redup"><?= htmlspecialchars($k['judul']) ?></span>
                        <span class="badge-ek <?= $k['status'] === 'diterima' ? 'badge-sukses' : ($k['status'] === 'ditolak' ? 'badge-bahaya' : 'badge-peringatan') ?>"><?= htmlspecialchars($k['status']) ?></span>
                    </div>
                    <p class="mb-1"><strong><?= htmlspecialchars($k['nama']) ?>:</strong> <?= htmlspecialchars($k['isi']) ?></p>
                    <input type="hidden" name="id" value="<?= $k['id'] ?>">
                    <label class="form-label visually-hidden" for="balasan-<?= (int) $k['id'] ?>">Balasan</label>
                    <textarea class="form-control" id="balasan-<?= (int) $k['id'] ?>" name="balasan" rows="2" placeholder="Balasan (opsional)"><?= htmlspecialchars($k['balasan'] ?? '') ?></textarea>
                    <div class="baris-aksi mt-1">
                        <button type="submit" name="aksi" value="terima" class="btn btn-primary btn-sm">Terima / Simpan balasan</button>
                        <button type="submit" name="aksi" value="tolak" class="btn btn-outline-danger btn-sm">Tolak</button>
                    </div>
                </div>
            </form>
        <?php endforeach; ?>

    </main>

    <?php include dirname(__DIR__,2).'/includes/classy_footer.php'; ?>
</body>

</html>
