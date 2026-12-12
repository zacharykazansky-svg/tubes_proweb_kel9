<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pilih Peran | Classy</title>
    <?php include __DIR__ . '/../includes/classy_assets.php'; ?>
</head>

<body>
    <main class="role-halaman">
        <div class="role-isi">
            <div class="logo-baris">
                <img class="logo-gambar" src="<?= $classyB ?>/assets/img/logo-gambar.png" alt="">
                <img class="logo-teks" src="<?= $classyB ?>/assets/img/logo-teks.png" alt="Classy">
            </div>
            <h1>Selamat datang di Classy</h1>
            <p class="sub">Pilih peranmu untuk mulai belajar atau mengajar.</p>

            <div class="row g-4">
            <div class="col-md-6">
                <div class="role-kartu v-hijau">
                    <span class="ikon-kotak"><svg width="34" height="34" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="4" width="18" height="12" rx="2"/><path d="M8 20h8M12 16v4"/></svg></span>
                    <h2>Pengajar</h2>
                    <p>Buat kelas, bagikan materi, dan nilai tugas siswa.</p>
                    <a href="../pengajar/auth/login_pengajar.php" class="btn btn-primary">Masuk sebagai Pengajar</a>
                </div>
            </div>
            <div class="col-md-6">
                <div class="role-kartu v-biru">
                    <span class="ikon-kotak"><svg width="34" height="34" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 6c-2-1.5-5-2-8-2v14c3 0 6 .5 8 2 2-1.5 5-2 8-2V4c-3 0-6 .5-8 2z"/><path d="M12 6v14"/></svg></span>
                    <h2>Siswa</h2>
                    <p>Gabung kelas, baca materi, dan kumpulkan tugas.</p>
                    <a href="../siswa/auth/login_siswa.php" class="btn btn-primary">Masuk sebagai Siswa</a>
                </div>
            </div>
            </div>
        </div>
    </main>

    <?php $tanpa_footer = true; include __DIR__ . '/../includes/classy_footer.php'; ?>
</body>

</html>
