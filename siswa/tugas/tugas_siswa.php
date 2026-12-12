<?php
session_start();
header("Cache-Control: no-store, no-cache, must-revalidate");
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

// Token CSRF: memastikan form kirim/edit benar-benar berasal dari halaman ini
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$csrf_token = $_SESSION['csrf_token'];

// ---------- Proses kirim jawaban ----------
if (isset($_POST['kirim'])) {
    // Cek token CSRF (hash_equals = perbandingan string yang aman)
    if (!hash_equals($csrf_token, $_POST['csrf_token'] ?? '')) {
        $_SESSION['pesan_tugas'] = "Token keamanan tidak valid. Silakan muat ulang halaman.";
        header("Location: tugas_siswa.php");
        exit;
    }

    $tugas_id = (int) $_POST['tugas_id'];
    $jawaban  = trim($_POST['jawaban']);

    // Tugas harus berasal dari kelas yang diikuti siswa ini
    $cek_tugas = mysqli_prepare(
        $db,
        "SELECT tugas.id, tugas.tenggat
         FROM tugas
         JOIN kelas_siswa ON kelas_siswa.kelas_id = tugas.kelas_id
         WHERE tugas.id = ? AND kelas_siswa.siswa_id = ?"
    );
    mysqli_stmt_bind_param($cek_tugas, "ii", $tugas_id, $id_siswa);
    mysqli_stmt_execute($cek_tugas);
    $tugas = mysqli_fetch_assoc(mysqli_stmt_get_result($cek_tugas));

    if (!$tugas) {
        $_SESSION['pesan_tugas'] = "Tugas tidak ditemukan.";
    } elseif ($tugas['tenggat'] && strtotime($tugas['tenggat']) < time()) {
        $_SESSION['pesan_tugas'] = "Tenggat sudah lewat, jawaban tidak bisa dikirim.";
    } else {
        $sudah = mysqli_prepare($db, "SELECT id FROM pengumpulan WHERE tugas_id = ? AND siswa_id = ?");
        mysqli_stmt_bind_param($sudah, "ii", $tugas_id, $id_siswa);
        mysqli_stmt_execute($sudah);

        if (mysqli_fetch_assoc(mysqli_stmt_get_result($sudah))) {
            $_SESSION['pesan_tugas'] = "Kamu sudah mengirim jawaban untuk tugas ini.";
        } else {
            $up = simpanFile('file', 'tugas');
            if (!$up['ok']) {
                $_SESSION['pesan_tugas'] = $up['pesan'];
            } elseif ($jawaban === "" && $up['nama'] === null) {
                $_SESSION['pesan_tugas'] = "Isi jawaban atau lampirkan file.";
            } else {
                $ins = mysqli_prepare(
                    $db,
                    "INSERT INTO pengumpulan (tugas_id, siswa_id, jawaban, file) VALUES (?, ?, ?, ?)"
                );
                mysqli_stmt_bind_param($ins, "iiss", $tugas_id, $id_siswa, $jawaban, $up['nama']);
                mysqli_stmt_execute($ins);
                $_SESSION['pesan_tugas'] = "Jawaban berhasil dikirim!";
            }
        }
    }
    header("Location: tugas_siswa.php");
    exit;
}

// PROSES EDIT JAWABAN
if (isset($_POST['edit'])) {
    // 1) Cek token CSRF
    if (!hash_equals($csrf_token, $_POST['csrf_token'] ?? '')) {
        $_SESSION['pesan_tugas'] = "Token keamanan tidak valid. Silakan muat ulang halaman.";
        header("Location: tugas_siswa.php");
        exit;
    }

    $tugas_id = (int) $_POST['tugas_id'];
    $jawaban  = trim($_POST['jawaban']);

    // 2) Ambil jawaban lama + tenggat tugasnya.
    $cek_tugas = mysqli_prepare(
        $db,
        "SELECT pengumpulan.id, pengumpulan.file, pengumpulan.nilai, tugas.tenggat
         FROM pengumpulan
         JOIN tugas ON tugas.id = pengumpulan.tugas_id
         WHERE pengumpulan.tugas_id = ? AND pengumpulan.siswa_id = ?"
    );
    mysqli_stmt_bind_param($cek_tugas, "ii", $tugas_id, $id_siswa);
    mysqli_stmt_execute($cek_tugas);
    $lama = mysqli_fetch_assoc(mysqli_stmt_get_result($cek_tugas));

    if (!$lama) {
        $_SESSION['pesan_tugas'] = "Jawaban tidak ditemukan.";

        // 3) Cek tenggat DI SERVER. Menyembunyikan tombol di tampilan saja tidak cukup,
        //    karena form bisa dikirim manual setelah tenggat lewat.
    } elseif ($lama['tenggat'] && strtotime($lama['tenggat']) < time()) {
        $_SESSION['pesan_tugas'] = "Tenggat sudah lewat, jawaban tidak bisa diedit.";

        // 4) Jawaban yang sudah dinilai dikunci (!== null karena nilai 0 tetap dianggap dinilai)
    } elseif ($lama['nilai'] !== null) {
        $_SESSION['pesan_tugas'] = "Jawaban sudah dinilai, tidak bisa diedit lagi.";
    } else {
        $up = simpanFile('file', 'tugas');

        if (!$up['ok']) {
            $_SESSION['pesan_tugas'] = $up['pesan'];
        } else {
            // Kalau siswa memilih file baru, pakai file baru.
            // Kalau tidak, tetap pakai file lama ($up['nama'] bernilai null).
            $file_baru = $up['nama'] ?? $lama['file'];

            if ($jawaban === "" && $file_baru === null) {
                $_SESSION['pesan_tugas'] = "Isi jawaban atau lampirkan file.";
            } else {
                $upd = mysqli_prepare($db, "UPDATE pengumpulan SET jawaban = ?, file = ? WHERE id = ?");
                mysqli_stmt_bind_param($upd, "ssi", $jawaban, $file_baru, $lama['id']);

                if (mysqli_stmt_execute($upd)) {
                    // Kalau file diganti, hapus file lama dari server supaya tidak menumpuk.
                    // basename() mencegah path aneh seperti "../../" pada nama file.
                    if ($up['nama'] !== null && !empty($lama['file'])) {
                        $path_lama = __DIR__ . "/../uploads/tugas/" . basename($lama['file']);
                        if (is_file($path_lama)) {
                            @unlink($path_lama);
                        }
                    }
                    $_SESSION['pesan_tugas'] = "Jawaban berhasil diperbarui!";
                } else {
                    $_SESSION['pesan_tugas'] = "Gagal memperbarui jawaban. Coba lagi.";
                }
            }
        }
    }
    header("Location: tugas_siswa.php");
    exit;
}

$pesan = $_SESSION['pesan_tugas'] ?? "";
unset($_SESSION['pesan_tugas']);

// ---------- Daftar tugas dari kelas yang diikuti ----------
$cari_tugas = mysqli_prepare(
    $db,
    "SELECT tugas.id, tugas.judul, tugas.deskripsi, tugas.file, tugas.tenggat,
            kelas.nama_kelas,
            pengumpulan.id AS sudah_kirim, pengumpulan.waktu_kirim,
            pengumpulan.nilai,
            pengumpulan.jawaban AS jawaban_saya,
            pengumpulan.file    AS file_jawaban
     FROM tugas
     JOIN kelas       ON kelas.id = tugas.kelas_id
     JOIN kelas_siswa ON kelas_siswa.kelas_id = kelas.id AND kelas_siswa.siswa_id = ?
     LEFT JOIN pengumpulan ON pengumpulan.tugas_id = tugas.id AND pengumpulan.siswa_id = ?
     ORDER BY tugas.dibuat_pada DESC"
);
mysqli_stmt_bind_param($cari_tugas, "ii", $id_siswa, $id_siswa);
mysqli_stmt_execute($cari_tugas);
$tugasList = mysqli_fetch_all(mysqli_stmt_get_result($cari_tugas), MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tugas | Classy</title>
    <?php include dirname(__DIR__,2).'/includes/classy_assets.php'; ?>
</head>

<body>
<?php include dirname(__DIR__,2).'/includes/classy_nav.php'; ?>
    <main class="container-xl halaman-sempit py-4 py-lg-5">
        <header class="page-hero mb-4 d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3">
            <div>
                <div class="eyebrow">Belajar</div>
                <h1>Tugas</h1>
                <p>Kerjakan, kirim, dan pantau nilai tugas dari kelasmu.</p>
            </div>
        </header>


        <!-- Pesan hasil aksi (hijau kalau berhasil, merah kalau gagal) -->
        <?php if ($pesan): ?>
            <?php $jenis_pesan = (stripos($pesan, 'berhasil') !== false) ? 'success' : 'danger'; ?>
            <div class="alert alert-<?= $jenis_pesan ?>" role="status"><?= htmlspecialchars($pesan) ?></div>
        <?php endif; ?>

        <?php if (empty($tugasList)): ?>
            <div class="kosong-kotak">
                <div class="ikon-bulat"><svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="5" y="4" width="14" height="17" rx="2"/><path d="M9 4h6v3H9z"/><path d="M9 14l2 2 4-4"/></svg></div>
                <p class="mb-2">Belum ada tugas. Pastikan kamu sudah bergabung ke sebuah kelas.</p><div><a class="btn btn-primary btn-sm" href="../kelas/gabung_kelas.php">Gabung Kelas</a></div>
            </div>
        <?php endif; ?>

        <!-- Satu kartu untuk setiap tugas -->
        <?php foreach ($tugasList as $t): ?>
            <?php
            $lewat = $t['tenggat'] && strtotime($t['tenggat']) < time();
            // [BARU] Boleh edit kalau tenggat belum lewat DAN belum dinilai
            $bolehEdit = !$lewat && $t['nilai'] === null;
            ?>
            <article class="card mb-4">
                <div class="card-body d-flex flex-column gap-3">

                    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
                        <h2 class="h4 fw-bold mb-0"><?= htmlspecialchars($t['judul']) ?></h2>
                        <span class="badge-ek badge-kelas"><?= htmlspecialchars($t['nama_kelas']) ?></span>
                    </div>

                    <div class="d-flex align-items-center flex-wrap gap-3 small teks-redup">
                        <span class="d-flex align-items-center gap-1">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>
                            Tenggat: <?= $t['tenggat'] ? htmlspecialchars($t['tenggat']) : "tidak ada" ?>
                        </span>
                        <?php if ($t['sudah_kirim']): ?>
                            <span class="badge-ek badge-sukses">Sudah dikirim</span>
                        <?php elseif ($lewat): ?>
                            <span class="badge-ek badge-bahaya">Tenggat sudah lewat</span>
                        <?php else: ?>
                            <span class="badge-ek badge-peringatan">Belum dikirim</span>
                        <?php endif; ?>
                    </div>

                    <p class="mb-0"><?= nl2br(htmlspecialchars($t['deskripsi'] ?? '')) ?></p>

                    <?php if ($t['file']): ?>
                        <a class="fw-bold text-decoration-none d-inline-flex align-items-center gap-1 align-self-start" href="../../uploads/tugas/<?= htmlspecialchars($t['file']) ?>" target="_blank">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 11l-8.5 8.5a5 5 0 0 1-7-7L14 4a3.3 3.3 0 0 1 4.7 4.7l-8.5 8.5a1.7 1.7 0 0 1-2.4-2.4L15 7"/></svg>
                            Unduh lampiran tugas
                        </a>
                    <?php endif; ?>

                    <?php if ($t['sudah_kirim']): ?>

                        <div class="border-top pt-3 d-flex flex-column gap-3">
                            <div class="small teks-redup">Dikirim pada <?= htmlspecialchars($t['waktu_kirim']) ?></div>

                            <?php if ($t['nilai'] !== null): ?>
                                <div class="kotak-nilai align-self-start">
                                    <span class="small fw-semibold">Nilai</span>
                                    <span class="angka"><?= (int) $t['nilai'] ?></span>
                                    <span class="teks-redup">/ 100</span>
                                </div>
                            <?php else: ?>
                                <div><span class="badge-ek badge-peringatan">Belum dinilai oleh pengajar</span></div>
                            <?php endif; ?>

                            <!-- [BARU] Form edit jawaban -->
                            <?php if ($bolehEdit): ?>
                                <!-- details = bagian yang bisa dibuka-tutup tanpa JavaScript -->
                                <details class="detail-edit">
                                    <summary>
                                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 6l6 6-6 6"/></svg>
                                        Edit jawaban
                                    </summary>
                                    <form action="" method="POST" enctype="multipart/form-data" class="d-flex flex-column gap-2">
                                        <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">
                                        <input type="hidden" name="tugas_id" value="<?= (int) $t['id'] ?>">

                                        <label class="form-label mb-0" for="jawaban-edit-<?= (int) $t['id'] ?>">Jawaban</label>
                                        <!-- Isi textarea diambil dari jawaban lama (di-escape dengan htmlspecialchars) -->
                                        <textarea class="form-control" id="jawaban-edit-<?= (int) $t['id'] ?>" name="jawaban" rows="4"><?= htmlspecialchars($t['jawaban_saya'] ?? '') ?></textarea>

                                        <?php if ($t['file_jawaban']): ?>
                                            <p class="small mb-0">File saat ini:
                                                <a href="../../uploads/tugas/<?= htmlspecialchars($t['file_jawaban']) ?>" target="_blank">Lihat file</a><br>
                                                <span class="teks-redup">Pilih file baru untuk menggantinya, atau kosongkan untuk tetap memakai file lama.</span>
                                            </p>
                                        <?php else: ?>
                                            <label class="form-label mb-0" for="file-edit-<?= (int) $t['id'] ?>">Lampiran (opsional, maks 5 MB)</label>
                                        <?php endif; ?>
                                        <input class="form-control" type="file" name="file" id="file-edit-<?= (int) $t['id'] ?>">

                                        <button type="submit" name="edit" class="btn btn-primary align-self-start mt-2">Simpan Perubahan</button>
                                    </form>
                                </details>
                            <?php else: ?>
                                <p class="small teks-redup mb-0">
                                    <?= $t['nilai'] !== null
                                        ? "Jawaban sudah dinilai, tidak bisa diedit lagi."
                                        : "Tenggat sudah lewat, jawaban tidak bisa diedit lagi." ?>
                                </p>
                            <?php endif; ?>
                        </div>

                    <?php elseif ($lewat): ?>
                        <p class="small teks-redup mb-0">Jawaban tidak bisa dikirim lagi setelah tenggat.</p>
                    <?php else: ?>
                        <form action="" method="POST" enctype="multipart/form-data" class="border-top pt-3 d-flex flex-column gap-2">
                            <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">
                            <input type="hidden" name="tugas_id" value="<?= (int) $t['id'] ?>">

                            <label class="form-label mb-0" for="jawaban-<?= (int) $t['id'] ?>">Jawaban</label>
                            <textarea class="form-control" id="jawaban-<?= (int) $t['id'] ?>" name="jawaban" rows="4" placeholder="Tulis jawabanmu di sini"></textarea>

                            <label class="form-label mb-0 mt-2" for="file-<?= (int) $t['id'] ?>">Lampiran (opsional, maks 5 MB)</label>
                            <input class="form-control" type="file" name="file" id="file-<?= (int) $t['id'] ?>">

                            <button type="submit" name="kirim" class="btn btn-primary align-self-start mt-2">Kirim Jawaban</button>
                        </form>
                    <?php endif; ?>

                </div>
            </article>
        <?php endforeach; ?>
        </main>

    <?php include dirname(__DIR__,2).'/includes/classy_footer.php'; ?>
</body>

</html>
