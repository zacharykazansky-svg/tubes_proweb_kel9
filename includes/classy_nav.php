<?php
// =====================================================
// Navbar bersama untuk halaman SISWA dan PENGAJAR.
// Dipasang tepat setelah <body>:
//     include dirname(__DIR__,2).'/includes/classy_nav.php';
// Menu aktif ditentukan otomatis dari nama folder halaman
// (dashboard / kelas / materi / tugas / profil).
// Butuh $classyBase dari classy_assets.php.
// =====================================================
$classyB   = htmlspecialchars($classyBase ?? '', ENT_QUOTES);
$skrip     = $_SERVER['SCRIPT_NAME'] ?? '';
$guru      = strpos($skrip, '/pengajar/') !== false;
$peran     = $guru ? 'pengajar' : 'siswa';
$nama_nav  = $guru ? ($_SESSION['username_pengajar'] ?? '') : ($_SESSION['username_siswa'] ?? '');
$inisial   = strtoupper(substr($nama_nav !== '' ? $nama_nav : 'C', 0, 1));

$menu = $guru ? [
    ['Beranda',    'dashboard', '/pengajar/dashboard/halaman_pengajar.php'],
    ['Kelas Saya', 'kelas',     '/pengajar/kelas/kelas_pengajar.php'],
    ['Materi',     'materi',    '/pengajar/materi/buat_materi.php'],
    ['Tugas',      'tugas',     '/pengajar/tugas/buat_tugas.php'],
] : [
    ['Beranda',      'dashboard', '/siswa/dashboard/halaman_siswa.php'],
    ['Gabung Kelas', 'kelas',     '/siswa/kelas/gabung_kelas.php'],
    ['Materi',       'materi',    '/siswa/materi/materi_siswa.php'],
    ['Tugas',        'tugas',     '/siswa/tugas/tugas_siswa.php'],
];
$beranda = $classyB . $menu[0][2];
?>
<nav class="navbar navbar-expand-lg navbar-classy" aria-label="Navigasi utama">
    <div class="container-xl">

        <a class="navbar-brand" href="<?= $beranda ?>" aria-label="Classy, ke beranda">
            <img class="logo-gambar" src="<?= $classyB ?>/assets/img/logo-gambar.png" alt="">
            <img class="logo-teks" src="<?= $classyB ?>/assets/img/logo-teks.png" alt="Classy">
        </a>

        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#menuClassy"
            aria-controls="menuClassy" aria-expanded="false" aria-label="Buka menu">
            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true"><path d="M4 7h16M4 12h16M4 17h16"/></svg>
        </button>

        <div class="collapse navbar-collapse" id="menuClassy">
            <ul class="navbar-nav me-auto mb-3 mb-lg-0 gap-lg-1">
                <?php foreach ($menu as $m): $aktif = strpos($skrip, '/' . $m[1] . '/') !== false; ?>
                    <li class="nav-item">
                        <a class="nav-link<?= $aktif ? ' active' : '' ?>" href="<?= $classyB . $m[2] ?>"<?= $aktif ? ' aria-current="page"' : '' ?>><?= $m[0] ?></a>
                    </li>
                <?php endforeach; ?>
            </ul>

            <div class="dropdown">
                <button class="btn-akun" type="button" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Menu akun">
                    <span class="avatar-kecil"><?= htmlspecialchars($inisial) ?></span>
                    <span class="text-truncate" style="max-width:160px"><?= htmlspecialchars($nama_nav) ?></span>
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 9l6 6 6-6"/></svg>
                </button>
                <ul class="dropdown-menu dropdown-menu-lg-end">
                    <li><a class="dropdown-item<?= strpos($skrip, '/profil/') !== false ? ' active' : '' ?>" href="<?= $classyB ?>/<?= $peran ?>/profil/profil_<?= $peran ?>.php">Profil Saya</a></li>
                    <li><hr class="dropdown-divider"></li>
                    <li><a class="dropdown-item logout" href="<?= $classyB ?>/<?= $peran ?>/auth/logout_<?= $peran ?>.php">Keluar</a></li>
                </ul>
            </div>
        </div>

    </div>
</nav>
