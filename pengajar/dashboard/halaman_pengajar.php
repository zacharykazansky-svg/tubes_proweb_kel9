<?php
session_start();

if (!isset($_SESSION['id_pengajar'])) {
    header("Location: ../auth/login_pengajar.php");
    exit;
}
?>
<?php
// Foto profil untuk kotak sambutan (hanya MEMBACA data, tidak mengubah apa pun)
$foto_hero = '';
try {
    //menambahkan file koneksi.php yang berisi koneksi ke database
    include dirname(__DIR__, 2) . '/config/koneksi.php';
    //menyiapkan query untuk mengambil nama file foto pengajar
    $ambil_foto = mysqli_prepare($db, "SELECT foto FROM pengajar WHERE id = ?");
    //memasukkan id pengajar yang sedang login ke tanda ?
    mysqli_stmt_bind_param($ambil_foto, "i", $_SESSION['id_pengajar']);
    // Menjalankan query yang sudah disiapkan
    mysqli_stmt_execute($ambil_foto);
    //mengambil satu baris dan mengubah jadi array asosiatif
    $data_foto = mysqli_fetch_assoc(mysqli_stmt_get_result($ambil_foto));
    //foto hanya dipakai kalau kolomnya terisi dan filenya benar-benar ada di folder uploads
    if (!empty($data_foto['foto']) && is_file(dirname(__DIR__, 2) . '/uploads/profil/pengajar/' . $data_foto['foto'])) {
        $foto_hero = '../../uploads/profil/pengajar/' . $data_foto['foto'];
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
    <title>Beranda Pengajar | Classy</title>
    <?php include dirname(__DIR__,2).'/includes/classy_assets.php'; ?>
</head>

<body>
<?php include dirname(__DIR__,2).'/includes/classy_nav.php'; ?>
    <main class="container-xl halaman py-4 py-lg-5">

        <section class="page-hero hero-beranda mb-5 d-flex flex-column flex-sm-row align-items-sm-center gap-4">
            <?php if ($foto_hero !== ''): ?>
                <img class="foto-hero" src="<?= htmlspecialchars($foto_hero) ?>" alt="Foto profil kamu">
            <?php else: ?>
                <div class="foto-hero-kosong" aria-hidden="true"><?= htmlspecialchars(strtoupper(substr($_SESSION['username_pengajar'], 0, 1))); ?></div>
            <?php endif; ?>

            <div class="flex-grow-1">
                <div class="eyebrow">Beranda pengajar</div>
                <h1>Halo, <?= htmlspecialchars($_SESSION['username_pengajar']); ?>!</h1>
                <p>Kelola kelas, materi, dan tugas siswamu dari satu tempat.</p>
                <div class="mt-2 d-flex align-items-center gap-2 small">
                    <span>Nomor pengajar</span>
                    <span class="badge-ek"><?= htmlspecialchars($_SESSION['nomor_pengajar']); ?></span>
                </div>
            </div>

            <a href="../kelas/buat_kelas.php" class="btn btn-putih btn-lg"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg> Buat Kelas</a>
        </section>

        <section class="mb-5">
            <h2 class="judul-bagian">Ruang kerja</h2>
            <p class="teks-redup mb-3">Fitur utama untuk mengelola kegiatan belajar</p>
            <div class="row g-4">
            <div class="col-12 col-sm-6 col-lg-3">
                <a href="../kelas/buat_kelas.php" class="kartu-menu v-hijau">
                    <span class="ikon-kotak"><svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg></span>
                    <span class="judul">Buat Kelas</span>
                    <span class="teks-redup small">Siapkan ruang belajar baru untuk siswa.</span>
                    <span class="buka">Buka <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg></span>
                </a>
            </div>
            <div class="col-12 col-sm-6 col-lg-3">
                <a href="../kelas/kelas_pengajar.php" class="kartu-menu v-biru">
                    <span class="ikon-kotak"><svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="4" width="18" height="12" rx="2"/><path d="M8 20h8M12 16v4"/></svg></span>
                    <span class="judul">Kelas Saya</span>
                    <span class="teks-redup small">Lihat kelas dan siswa yang sudah bergabung.</span>
                    <span class="buka">Buka <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg></span>
                </a>
            </div>
            <div class="col-12 col-sm-6 col-lg-3">
                <a href="../materi/buat_materi.php" class="kartu-menu v-teal">
                    <span class="ikon-kotak"><svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 6c-2-1.5-5-2-8-2v14c3 0 6 .5 8 2 2-1.5 5-2 8-2V4c-3 0-6 .5-8 2z"/><path d="M12 6v14"/></svg></span>
                    <span class="judul">Materi</span>
                    <span class="teks-redup small">Bagikan materi dan lampiran ke kelasmu.</span>
                    <span class="buka">Buka <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg></span>
                </a>
            </div>
            <div class="col-12 col-sm-6 col-lg-3">
                <a href="../tugas/buat_tugas.php" class="kartu-menu v-amber">
                    <span class="ikon-kotak"><svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="5" y="4" width="14" height="17" rx="2"/><path d="M9 4h6v3H9z"/><path d="M9 14l2 2 4-4"/></svg></span>
                    <span class="judul">Tugas</span>
                    <span class="teks-redup small">Buat tugas lengkap dengan tenggat waktu.</span>
                    <span class="buka">Buka <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg></span>
                </a>
            </div>
            </div>
        </section>

        <section>
            <h2 class="judul-bagian">Periksa &amp; tanggapi</h2>
            <p class="teks-redup mb-3">Tindak lanjut dari aktivitas siswa</p>
            <div class="row g-4">
            <div class="col-12 col-sm-6 col-lg-4">
                <a href="../tugas/cek_jawaban.php" class="kartu-menu v-amber">
                    <span class="ikon-kotak"><svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12l5 5 9-10"/></svg></span>
                    <span class="judul">Cek Jawaban</span>
                    <span class="teks-redup small">Lihat jawaban siswa dan beri nilai.</span>
                    <span class="buka">Buka <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg></span>
                </a>
            </div>
            <div class="col-12 col-sm-6 col-lg-4">
                <a href="../materi/moderasi_komentar.php" class="kartu-menu v-teal">
                    <span class="ikon-kotak"><svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 12a8 8 0 0 1-11.6 7.1L4 20l1-4.6A8 8 0 1 1 21 12z"/></svg></span>
                    <span class="judul">Moderasi Komentar</span>
                    <span class="teks-redup small">Terima, balas, atau tolak komentar siswa.</span>
                    <span class="buka">Buka <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg></span>
                </a>
            </div>
            <div class="col-12 col-sm-6 col-lg-4">
                <a href="../profil/profil_pengajar.php" class="kartu-menu v-biru">
                    <span class="ikon-kotak"><svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="8" r="4"/><path d="M4 20c0-4 3.6-6 8-6s8 2 8 6"/></svg></span>
                    <span class="judul">Profil Saya</span>
                    <span class="teks-redup small">Perbarui data diri dan foto profilmu.</span>
                    <span class="buka">Buka <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg></span>
                </a>
            </div>
            </div>
        </section>

    </main>

    <?php include dirname(__DIR__,2).'/includes/classy_footer.php'; ?>
</body>

</html>
