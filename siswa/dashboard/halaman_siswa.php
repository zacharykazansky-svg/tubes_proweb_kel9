<?php
session_start();

//lempar ke halaman login jika tidak ada id siswa
if (!isset($_SESSION['id_siswa'])) {
    header("Location: ../auth/login_siswa.php");
    exit;
}
?>
<?php
// Foto profil untuk kotak sambutan (hanya MEMBACA data, tidak mengubah apa pun)
$foto_hero = '';
try {
    //menambahkan file koneksi.php yang berisi koneksi ke database
    include dirname(__DIR__, 2) . '/config/koneksi.php';
    //menyiapkan query untuk mengambil nama file foto siswa
    $ambil_foto = mysqli_prepare($db, "SELECT foto FROM siswa WHERE id = ?");
    //memasukkan id siswa yang sedang login ke tanda ?
    mysqli_stmt_bind_param($ambil_foto, "i", $_SESSION['id_siswa']);
    // Menjalankan query yang sudah disiapkan
    mysqli_stmt_execute($ambil_foto);
    //mengambil satu baris dan mengubah jadi array asosiatif
    $data_foto = mysqli_fetch_assoc(mysqli_stmt_get_result($ambil_foto));
    //foto hanya dipakai kalau kolomnya terisi dan filenya benar-benar ada di folder uploads
    if (!empty($data_foto['foto']) && is_file(dirname(__DIR__, 2) . '/uploads/profil/siswa/' . $data_foto['foto'])) {
        $foto_hero = '../../uploads/profil/siswa/' . $data_foto['foto'];
    }
} catch (Throwable $e) {
    //kalau terjadi error, kotak sambutan memakai huruf awal username saja
    $foto_hero = '';
}
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Beranda Siswa | Classy</title>
    <?php include dirname(__DIR__,2).'/includes/classy_assets.php'; ?>
</head>

<body>
<?php include dirname(__DIR__,2).'/includes/classy_nav.php'; ?>
    <main class="container-xl halaman py-4 py-lg-5">

        <!-- Kotak sambutan (gradasi) dengan foto profil -->
        <section class="page-hero hero-beranda mb-5 d-flex flex-column flex-sm-row align-items-sm-center gap-4">
            <?php if ($foto_hero !== ''): ?>
                <img class="foto-hero" src="<?= htmlspecialchars($foto_hero) ?>" alt="Foto profil kamu">
            <?php else: ?>
                <div class="foto-hero-kosong" aria-hidden="true"><?= htmlspecialchars(strtoupper(substr($_SESSION['username_siswa'], 0, 1))); ?></div>
            <?php endif; ?>

            <div class="flex-grow-1">
                <div class="eyebrow">Beranda siswa</div>
                <h1>Halo, <?= htmlspecialchars($_SESSION['username_siswa']); ?>!</h1>
                <p>Siap belajar hari ini? Gabung kelas, baca materi, dan kirim tugasmu dari sini.</p>
                <div class="mt-2 d-flex align-items-center gap-2 small">
                    <span>Nomor siswa</span>
                    <span class="badge-ek"><?= htmlspecialchars($_SESSION['nomor_siswa']); ?></span>
                </div>
            </div>

            <a href="../kelas/gabung_kelas.php" class="btn btn-putih btn-lg">Gabung Kelas <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg></a>
        </section>

        <!-- Menu utama: link untuk ke berbagai fitur -->
        <section class="mb-5">
            <h2 class="judul-bagian">Menu belajar</h2>
            <p class="teks-redup mb-3">Pilih yang ingin kamu buka</p>

            <div class="row g-4">
            <div class="col-12 col-sm-6 col-lg-3">
                <a href="../kelas/gabung_kelas.php" class="kartu-menu v-hijau">
                    <span class="ikon-kotak"><svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="9" cy="8" r="4"/><path d="M2 20c0-3.5 3-5.5 7-5.5s7 2 7 5.5"/><path d="M19 8v6M16 11h6"/></svg></span>
                    <span class="judul">Gabung Kelas</span>
                    <span class="teks-redup small">Temukan kelas dari pengajar lalu bergabung.</span>
                    <span class="buka">Buka <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg></span>
                </a>
            </div>
            <div class="col-12 col-sm-6 col-lg-3">
                <a href="../materi/materi_siswa.php" class="kartu-menu v-teal">
                    <span class="ikon-kotak"><svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 6c-2-1.5-5-2-8-2v14c3 0 6 .5 8 2 2-1.5 5-2 8-2V4c-3 0-6 .5-8 2z"/><path d="M12 6v14"/></svg></span>
                    <span class="judul">Materi</span>
                    <span class="teks-redup small">Baca materi, unduh lampiran, dan berdiskusi lewat komentar.</span>
                    <span class="buka">Buka <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg></span>
                </a>
            </div>
            <div class="col-12 col-sm-6 col-lg-3">
                <a href="../tugas/tugas_siswa.php" class="kartu-menu v-amber">
                    <span class="ikon-kotak"><svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="5" y="4" width="14" height="17" rx="2"/><path d="M9 4h6v3H9z"/><path d="M9 14l2 2 4-4"/></svg></span>
                    <span class="judul">Tugas</span>
                    <span class="teks-redup small">Kirim jawaban, ubah sebelum tenggat, dan lihat nilaimu.</span>
                    <span class="buka">Buka <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg></span>
                </a>
            </div>
            <div class="col-12 col-sm-6 col-lg-3">
                <a href="../profil/profil_siswa.php" class="kartu-menu v-biru">
                    <span class="ikon-kotak"><svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="8" r="4"/><path d="M4 20c0-4 3.6-6 8-6s8 2 8 6"/></svg></span>
                    <span class="judul">Profil Saya</span>
                    <span class="teks-redup small">Perbarui nama, username, dan foto profilmu.</span>
                    <span class="buka">Buka <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg></span>
                </a>
            </div>
            </div>
        </section>

        <!-- Langkah singkat -->
        <section>
            <h2 class="judul-bagian mb-3">Mulai dari sini</h2>
            <div class="card">
                <div class="card-body">
                    <div class="row g-4">
                <div class="col-md-4 d-flex align-items-center gap-3">
                    <span class="langkah-nomor">1</span>
                    <div><div class="fw-bold">Gabung kelas</div><div class="teks-redup small">Pilih kelas yang dibuat pengajarmu.</div></div>
                </div>
                <div class="col-md-4 d-flex align-items-center gap-3">
                    <span class="langkah-nomor">2</span>
                    <div><div class="fw-bold">Baca materi</div><div class="teks-redup small">Unduh lampiran dan tulis komentar.</div></div>
                </div>
                <div class="col-md-4 d-flex align-items-center gap-3">
                    <span class="langkah-nomor">3</span>
                    <div><div class="fw-bold">Kirim tugas</div><div class="teks-redup small">Isi jawaban sebelum tenggat berakhir.</div></div>
                </div>
                    </div>
                </div>
            </div>
        </section>

    </main>

    <?php include dirname(__DIR__,2).'/includes/classy_footer.php'; ?>
</body>

</html>
