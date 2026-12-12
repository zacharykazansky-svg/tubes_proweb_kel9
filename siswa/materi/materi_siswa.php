<?php
session_start();
//menambahkan file koneksi.php yang berisi koneksi ke database
include "../../config/koneksi.php";
global $db;

if (!isset($_SESSION['id_siswa'])) {
    header("Location: ../auth/login_siswa.php");
    exit;
}
$id_siswa = $_SESSION['id_siswa'];

// Kirim komentar
if (isset($_POST['kirim'])) {
    $materi_id = (int) $_POST['materi_id'];
    $isi = trim($_POST['isi']);

    if ($isi !== '') {
        // INSERT hanya terjadi kalau siswa memang anggota kelas materi itu
        $masukin_komentar = mysqli_prepare($db,
            "INSERT INTO komentar (materi_id, siswa_id, isi)
             SELECT materi.id, kelas_siswa.siswa_id, ?
             FROM materi
             JOIN kelas_siswa ON kelas_siswa.kelas_id = materi.kelas_id
             WHERE materi.id = ? AND kelas_siswa.siswa_id = ?");
        mysqli_stmt_bind_param($masukin_komentar, "sii", $isi, $materi_id, $id_siswa);
        mysqli_stmt_execute($masukin_komentar);
    }
    header("Location: materi_siswa.php");
    exit;
}

$ambil_materi = mysqli_prepare($db,
    "SELECT materi.id, materi.judul, materi.deskripsi, materi.file, materi.dibuat_pada, kelas.nama_kelas
     FROM materi
     JOIN kelas       ON kelas.id = materi.kelas_id
     JOIN kelas_siswa ON kelas_siswa.kelas_id = kelas.id
     WHERE kelas_siswa.siswa_id = ?
     ORDER BY kelas.nama_kelas, materi.dibuat_pada DESC");
mysqli_stmt_bind_param($ambil_materi, "i", $id_siswa);
mysqli_stmt_execute($ambil_materi);
$materi = mysqli_fetch_all(mysqli_stmt_get_result($ambil_materi), MYSQLI_ASSOC);

// Komentar yang sudah diterima, ditambah komentar milik sendiri
$q = mysqli_prepare($db,
    "SELECT komentar.*, siswa.nama
     FROM komentar
     JOIN siswa ON siswa.id = komentar.siswa_id
     WHERE komentar.materi_id = ? AND (komentar.status = 'diterima' OR komentar.siswa_id = ?)
     ORDER BY komentar.dibuat_pada");
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Materi | Classy</title>
    <?php include dirname(__DIR__,2).'/includes/classy_assets.php'; ?>
</head>

<body>
<?php include dirname(__DIR__,2).'/includes/classy_nav.php'; ?>
    <main class="container-xl halaman-sempit py-4 py-lg-5">
        <header class="page-hero mb-4 d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3">
            <div>
                <div class="eyebrow">Belajar</div>
                <h1>Materi</h1>
                <p>Semua materi dari kelas yang kamu ikuti, lengkap dengan ruang komentar.</p>
            </div>
        </header>


        <?php if (empty($materi)): ?>
            <div class="kosong-kotak">
                <div class="ikon-bulat"><svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 6c-2-1.5-5-2-8-2v14c3 0 6 .5 8 2 2-1.5 5-2 8-2V4c-3 0-6 .5-8 2z"/><path d="M12 6v14"/></svg></div>
                <p class="mb-2">Belum ada materi. Pastikan kamu sudah bergabung ke sebuah kelas.</p><div><a class="btn btn-primary btn-sm" href="../kelas/gabung_kelas.php">Gabung Kelas</a></div>
            </div>
        <?php endif; ?>

        <!-- Satu kartu untuk setiap materi -->
        <?php foreach ($materi as $m): ?>
            <article class="card mb-4">
                <div class="card-body d-flex flex-column gap-3">

                    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
                        <h2 class="h4 fw-bold mb-0"><?= htmlspecialchars($m['judul']) ?></h2>
                        <span class="badge-ek badge-kelas"><?= htmlspecialchars($m['nama_kelas']) ?></span>
                    </div>

                    <div class="small teks-redup"><?= htmlspecialchars($m['dibuat_pada']) ?></div>

                    <p class="mb-0"><?= nl2br(htmlspecialchars($m['deskripsi'] ?? '')) ?></p>

                    <?php if ($m['file']): ?>
                        <a class="fw-bold text-decoration-none d-inline-flex align-items-center gap-1 align-self-start" href="../../uploads/materi/<?= htmlspecialchars($m['file']) ?>" target="_blank">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 11l-8.5 8.5a5 5 0 0 1-7-7L14 4a3.3 3.3 0 0 1 4.7 4.7l-8.5 8.5a1.7 1.7 0 0 1-2.4-2.4L15 7"/></svg>
                            Unduh lampiran
                        </a>
                    <?php endif; ?>

                    <!-- Komentar -->
                    <div class="border-top pt-3 d-flex flex-column gap-2">
                        <h3 class="h6 fw-bold mb-1">Diskusi &amp; komentar</h3>

                        <?php
                        mysqli_stmt_bind_param($q, "ii", $m['id'], $id_siswa);
                        mysqli_stmt_execute($q);
                        foreach (mysqli_stmt_get_result($q) as $k):
                        ?>
                            <div class="komentar">
                                <strong><?= htmlspecialchars($k['nama']) ?>:</strong> <?= htmlspecialchars($k['isi']) ?>
                                <?php if ($k['status'] !== 'diterima'): ?>
                                    <span class="badge-ek badge-peringatan ms-1"><?= htmlspecialchars($k['status']) ?></span>
                                <?php elseif ($k['balasan']): ?>
                                    <div class="balasan"><strong>Pengajar:</strong> <?= htmlspecialchars($k['balasan']) ?></div>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>

                        <form method="POST" class="d-flex gap-2 mt-2">
                            <input type="hidden" name="materi_id" value="<?= $m['id'] ?>">
                            <input type="text" name="isi" class="form-control" placeholder="Tulis komentar atau pertanyaanmu..." aria-label="Tulis komentar" required>
                            <button type="submit" name="kirim" class="btn btn-primary">Kirim</button>
                        </form>
                    </div>

                </div>
            </article>
        <?php endforeach; ?>
        </main>

    <?php include dirname(__DIR__,2).'/includes/classy_footer.php'; ?>
</body>

</html>
