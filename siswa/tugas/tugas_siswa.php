<?php
session_start();
header("Cache-Control: no-store, no-cache, must-revalidate");
include "../../config/koneksi.php";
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
    $cek = mysqli_prepare(
        $db,
        "SELECT tugas.id, tugas.tenggat
         FROM tugas
         JOIN kelas_siswa ON kelas_siswa.kelas_id = tugas.kelas_id
         WHERE tugas.id = ? AND kelas_siswa.siswa_id = ?"
    );
    mysqli_stmt_bind_param($cek, "ii", $tugas_id, $id_siswa);
    mysqli_stmt_execute($cek);
    $tugas = mysqli_fetch_assoc(mysqli_stmt_get_result($cek));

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

    // Redirect supaya refresh tidak mengirim ulang form
    header("Location: tugas_siswa.php");
    exit;
}

// =====================================================
// [BARU] PROSES EDIT JAWABAN
// Siswa boleh mengubah jawaban selama tenggat belum lewat
// dan jawaban belum dinilai pengajar.
// =====================================================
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
    //    "pengumpulan.siswa_id = ?" (dari session, bukan dari form) memastikan
    //    siswa hanya bisa mengedit jawabannya SENDIRI, bukan milik siswa lain.
    $cek = mysqli_prepare(
        $db,
        "SELECT pengumpulan.id, pengumpulan.file, pengumpulan.nilai, tugas.tenggat
         FROM pengumpulan
         JOIN tugas ON tugas.id = pengumpulan.tugas_id
         WHERE pengumpulan.tugas_id = ? AND pengumpulan.siswa_id = ?"
    );
    mysqli_stmt_bind_param($cek, "ii", $tugas_id, $id_siswa);
    mysqli_stmt_execute($cek);
    $lama = mysqli_fetch_assoc(mysqli_stmt_get_result($cek));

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

    // Redirect supaya refresh tidak mengirim ulang form
    header("Location: tugas_siswa.php");
    exit;
}

$pesan = $_SESSION['pesan_tugas'] ?? "";
unset($_SESSION['pesan_tugas']);

// ---------- Daftar tugas dari kelas yang diikuti ----------
// [DIUBAH] Ditambah jawaban & file milik siswa (alias jawaban_saya, file_jawaban)
// supaya form edit bisa terisi jawaban lama. Alias dipakai karena kolom
// "file" juga ada di tabel tugas (lampiran dari pengajar).
$stmt = mysqli_prepare(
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
mysqli_stmt_bind_param($stmt, "ii", $id_siswa, $id_siswa);
mysqli_stmt_execute($stmt);
$tugasList = mysqli_fetch_all(mysqli_stmt_get_result($stmt), MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tugas Saya</title>
    <link rel="stylesheet" href="../../assets/css/siswa/tugas_siswa.css">
</head>

<body>
    <h1>Tugas</h1>

    <?php if ($pesan): ?>
        <p><b><?= htmlspecialchars($pesan) ?></b></p>
    <?php endif; ?>

    <?php if (empty($tugasList)): ?>
        <p>Belum ada tugas. Pastikan kamu sudah <a href="../kelas/gabung_kelas.php">bergabung ke kelas</a>.</p>
    <?php endif; ?>

    <?php foreach ($tugasList as $t): ?>
        <?php
        $lewat = $t['tenggat'] && strtotime($t['tenggat']) < time();
        // [BARU] Boleh edit kalau tenggat belum lewat DAN belum dinilai
        $bolehEdit = !$lewat && $t['nilai'] === null;
        ?>
        <div style="border:1px solid #999; padding:12px; margin-bottom:12px;">
            <h2><?= htmlspecialchars($t['judul']) ?></h2>
            <p><small>
                    Kelas: <?= htmlspecialchars($t['nama_kelas']) ?> |
                    Tenggat: <?= $t['tenggat'] ? htmlspecialchars($t['tenggat']) : "tidak ada" ?>
                </small></p>
            <p><?= nl2br(htmlspecialchars($t['deskripsi'] ?? '')) ?></p>
            <?php if ($t['file']): ?>
                <p><a href="../uploads/tugas/<?= htmlspecialchars($t['file']) ?>" target="_blank">Unduh lampiran tugas</a></p>
            <?php endif; ?>

            <?php if ($t['sudah_kirim']): ?>
                <p style="color:green;"><b>Sudah dikirim</b> pada <?= htmlspecialchars($t['waktu_kirim']) ?></p>

                <?php if ($t['nilai'] !== null): ?>
                    <p style="font-size:18px;">
                        Nilai: <b><?= (int) $t['nilai'] ?></b> / 100
                    </p>
                <?php else: ?>
                    <p style="color:#b26a00;"><i>Belum dinilai oleh pengajar.</i></p>
                <?php endif; ?>

                <!-- [BARU] Form edit jawaban.
                     <details> membuat form terlipat dan bisa dibuka tanpa JavaScript. -->
                <?php if ($bolehEdit): ?>
                    <details>
                        <summary style="cursor:pointer;"><b>Edit jawaban</b></summary>
                        <form action="" method="POST" enctype="multipart/form-data" style="margin-top:8px;">
                            <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">
                            <input type="hidden" name="tugas_id" value="<?= (int) $t['id'] ?>">

                            <label>Jawaban</label><br>
                            <!-- Isi textarea diambil dari jawaban lama (di-escape dengan htmlspecialchars) -->
                            <textarea name="jawaban" rows="4" cols="50"><?= htmlspecialchars($t['jawaban_saya'] ?? '') ?></textarea><br>

                            <?php if ($t['file_jawaban']): ?>
                                <p>File saat ini:
                                    <a href="../../uploads/tugas/<?= htmlspecialchars($t['file_jawaban']) ?>" target="_blank">Lihat file</a><br>
                                    <small>Pilih file baru untuk menggantinya, atau kosongkan untuk tetap memakai file lama.</small>
                                </p>
                            <?php else: ?>
                                <label>Lampiran (opsional, maks 5 MB)</label><br>
                            <?php endif; ?>
                            <input type="file" name="file"><br><br>

                            <button type="submit" name="edit">Simpan Perubahan</button>
                        </form>
                    </details>
                <?php else: ?>
                    <p><small><i>
                                <?= $t['nilai'] !== null
                                    ? "Jawaban sudah dinilai, tidak bisa diedit lagi."
                                    : "Tenggat sudah lewat, jawaban tidak bisa diedit lagi." ?>
                            </i></small></p>
                <?php endif; ?>

            <?php elseif ($lewat): ?>
                <p style="color:red;"><b>Tenggat sudah lewat.</b></p>
            <?php else: ?>
                <form action="" method="POST" enctype="multipart/form-data">
                    <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">
                    <input type="hidden" name="tugas_id" value="<?= (int) $t['id'] ?>">
                    <label>Jawaban</label><br>
                    <textarea name="jawaban" rows="4" cols="50"></textarea><br>
                    <label>Lampiran (opsional, maks 5 MB)</label><br>
                    <input type="file" name="file"><br><br>
                    <button type="submit" name="kirim">Kirim Jawaban</button>
                </form>
            <?php endif; ?>
        </div>
    <?php endforeach; ?>

    <p><a href="../dashboard/halaman_siswa.php">Kembali</a></p>
</body>

</html>