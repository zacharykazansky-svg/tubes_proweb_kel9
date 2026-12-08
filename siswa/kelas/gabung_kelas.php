<?php
// Mengaktifkan session agar kita tahu siswa mana yang sedang login
session_start();

// Header ini melarang browser menyimpan cache halaman,
// jadi daftar siswa yang bergabung selalu tampil terbaru.
header("Cache-Control: no-store, no-cache, must-revalidate");

// Memanggil file koneksi database ($db)
include "../../config/koneksi.php";
global $db;

// Kalau belum login, kembalikan ke halaman login
if (!isset($_SESSION['id_siswa'])) {
    header("Location: ../auth/login_siswa.php");
    exit;
}

$id_siswa = $_SESSION['id_siswa'];

// Folder tempat foto profil siswa disimpan.
// Harus sama dengan $folder_foto di profil_siswa.php.
// Di database hanya tersimpan NAMA FILE-nya.
$folder_foto_siswa = "../../uploads/profil/siswa/";
$folder_foto_pengajar = "../..//uploads/profil/pengajar/";

// ---------- Proses tombol Gabung ----------
if (isset($_POST['gabung'])) {

    // (int) memaksa nilai jadi angka, supaya aman dari input aneh
    $kelas_id = (int) $_POST['kelas_id'];

    // Pastikan kelasnya ada
    $cekKelas = mysqli_prepare($db, "SELECT id FROM kelas WHERE id = ?");
    mysqli_stmt_bind_param($cekKelas, "i", $kelas_id);
    mysqli_stmt_execute($cekKelas);
    $kelasAda = mysqli_fetch_assoc(mysqli_stmt_get_result($cekKelas));

    if (!$kelasAda) {
        $_SESSION['pesan_gabung'] = "Kelas tidak ditemukan.";
    } else {
        // Pastikan siswa ini belum bergabung di kelas tersebut
        $cek = mysqli_prepare($db, "SELECT id FROM kelas_siswa WHERE siswa_id = ? AND kelas_id = ?");
        mysqli_stmt_bind_param($cek, "ii", $id_siswa, $kelas_id);
        mysqli_stmt_execute($cek);
        $sudah = mysqli_fetch_assoc(mysqli_stmt_get_result($cek));

        if ($sudah) {
            $_SESSION['pesan_gabung'] = "Kamu sudah bergabung di kelas itu.";
        } else {
            // Catat keanggotaan baru di tabel penghubung kelas_siswa
            $ins = mysqli_prepare($db, "INSERT INTO kelas_siswa (siswa_id, kelas_id) VALUES (?, ?)");
            mysqli_stmt_bind_param($ins, "ii", $id_siswa, $kelas_id);
            mysqli_stmt_execute($ins);
            $_SESSION['pesan_gabung'] = "Berhasil bergabung ke kelas!";
        }
    }

    // Redirect supaya refresh tidak mengirim ulang POST
    header("Location: gabung_kelas.php");
    exit;
}

// Pesan ditampilkan sekali saja, lalu dihapus dari session
$pesan = $_SESSION['pesan_gabung'] ?? "";
unset($_SESSION['pesan_gabung']);

// ---------- Data untuk ditampilkan ----------

// 1. Semua kelas + pengajarnya + status apakah siswa ini sudah gabung.
//    Subquery (SELECT COUNT(*) ...) menghitung apakah ada baris keanggotaan
//    milik siswa ini di kelas tersebut (0 = belum, 1 = sudah).
$stmt = mysqli_prepare(
    $db,
    "SELECT kelas.id, kelas.nama_kelas,
            pengajar.nama           AS nama_pengajar,
            pengajar.username       AS username_pengajar,
            pengajar.nomor_pengajar,
            pengajar.pendidikan,
            pengajar.foto           AS foto_pengajar,
            (SELECT COUNT(*) FROM kelas_siswa ks
              WHERE ks.kelas_id = kelas.id AND ks.siswa_id = ?) AS sudah_gabung
     FROM kelas
     JOIN pengajar ON kelas.pengajar_id = pengajar.id
     ORDER BY kelas.nama_kelas"
);
mysqli_stmt_bind_param($stmt, "i", $id_siswa);
mysqli_stmt_execute($stmt);
$kelasList = mysqli_fetch_all(mysqli_stmt_get_result($stmt), MYSQLI_ASSOC);

// 2. Semua siswa yang sudah bergabung, dikelompokkan per kelas.
//    Kolom siswa.foto ditambahkan untuk ditampilkan di tabel.
$anggota = [];
$qSiswa = mysqli_query(
    $db,
    "SELECT kelas_siswa.kelas_id, siswa.nomor_siswa, siswa.nama, siswa.username, siswa.foto
     FROM kelas_siswa
     JOIN siswa ON siswa.id = kelas_siswa.siswa_id
     ORDER BY siswa.id"
);
while ($row = mysqli_fetch_assoc($qSiswa)) {
    // Dikelompokkan berdasarkan kelas_id, jadi nanti tinggal
    // memanggil $anggota[id_kelas] untuk mendapat siswa di kelas itu.
    $anggota[$row['kelas_id']][] = $row;
}
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gabung Kelas</title>
    <link rel="stylesheet" href="../../assets/css/siswa/gabung_kelas.css">
</head>

<body>
    <h1>Gabung Kelas</h1>

    <!-- Pesan hasil aksi gabung (muncul sekali saja) -->
    <?php if ($pesan): ?>
        <p class="pesan"><?= htmlspecialchars($pesan) ?></p>
    <?php endif; ?>

    <?php if (empty($kelasList)): ?>
        <p class="kosong">Belum ada kelas yang dibuat pengajar.</p>
    <?php endif; ?>

    <!-- Satu kartu untuk setiap kelas -->
    <?php foreach ($kelasList as $k): ?>
        <?php $siswaKelas = $anggota[$k['id']] ?? []; ?>

        <div class="kelas-card <?= $k['sudah_gabung'] > 0 ? 'sudah' : '' ?>">
            <h2><?= htmlspecialchars($k['nama_kelas']) ?></h2>

            <div class="pengajar-baris">
                <?php if (!empty($k['foto_pengajar'])): ?>
                    <img class="foto-pengajar"
                        src="<?= htmlspecialchars($folder_foto_pengajar . $k['foto_pengajar']) ?>"
                        alt="Foto pengajar">
                <?php else: ?>
                    <div class="foto-pengajar-kosong">
                        <?= htmlspecialchars(strtoupper(substr($k['nama_pengajar'] ?: $k['username_pengajar'], 0, 1))) ?>
                    </div>
                <?php endif; ?>

                <p class="pengajar">
                    <b>Pengajar:</b>
                    <?= htmlspecialchars($k['nama_pengajar'] ?: $k['username_pengajar']) ?>
                    (<?= htmlspecialchars($k['nomor_pengajar']) ?>),
                    pendidikan <?= htmlspecialchars($k['pendidikan']) ?>
                </p>
            </div>

            <p class="anggota-judul">Siswa bergabung (<?= count($siswaKelas) ?>):</p>
            <?php if (empty($siswaKelas)): ?>
                <p class="kosong">Belum ada siswa yang bergabung.</p>
            <?php else: ?>
                <div class="tabel-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>No</th>
                                <!-- Kolom baru: foto siswa -->
                                <th>Foto</th>
                                <th>No Siswa</th>
                                <th>Nama</th>
                                <th>Username</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php $i = 1; ?>
                            <?php foreach ($siswaKelas as $s): ?>
                                <tr>
                                    <td><?= $i++ ?></td>

                                    <!-- Sel foto: tampilkan gambar kalau siswa punya foto,
                                         kalau belum tampilkan huruf pertama namanya -->
                                    <td>
                                        <?php if (!empty($s['foto'])): ?>
                                            <img class="foto-kecil"
                                                src="<?= htmlspecialchars($folder_foto_siswa . $s['foto']) ?>"
                                                alt="Foto <?= htmlspecialchars($s['nama']) ?>">
                                        <?php else: ?>
                                            <div class="foto-kecil-kosong">
                                                <?= htmlspecialchars(strtoupper(substr($s['nama'], 0, 1))) ?>
                                            </div>
                                        <?php endif; ?>
                                    </td>

                                    <td><?= htmlspecialchars($s['nomor_siswa']) ?></td>
                                    <td><?= htmlspecialchars($s['nama']) ?></td>
                                    <td><?= htmlspecialchars($s['username']) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>

            <!-- Tombol Gabung, atau tulisan status kalau sudah bergabung -->
            <div class="aksi">
                <?php if ($k['sudah_gabung'] > 0): ?>
                    <span class="status">Kamu sudah bergabung</span>
                    <a class="btn-lihat" href="lihat_kelas.php?id=<?= (int) $k['id'] ?>">Lihat Kelas</a>
                <?php else: ?>
                    <form action="" method="POST">
                        <input type="hidden" name="kelas_id" value="<?= (int) $k['id'] ?>">
                        <button type="submit" name="gabung">Gabung</button>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    <?php endforeach; ?>

    <a class="kembali" href="../dashboard/halaman_siswa.php">Kembali</a>
</body>

</html>