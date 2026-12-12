<?php
// =====================================================
// Dipasang di <head> SEMUA halaman:
//     include dirname(__DIR__,2).'/includes/classy_assets.php';
// Isinya: Bootstrap, classy-v2.css, dan ikon tab browser.
// Alamat dibuat dari folder proyek, jadi tetap benar walau
// proyek ada di dalam subfolder htdocs.
// =====================================================
$classyBase = preg_replace('#/(siswa|pengajar|role)/.*$#', '', $_SERVER['SCRIPT_NAME'] ?? '');
if ($classyBase === null) { $classyBase = ''; }
$classyB = htmlspecialchars($classyBase, ENT_QUOTES);
?>
<link rel="icon" type="image/png" href="<?= $classyB ?>/assets/img/favicon.png">
<link rel="stylesheet" href="<?= $classyB ?>/assets/bootstrap/css/bootstrap.min.css">
<link rel="stylesheet" href="<?= $classyB ?>/assets/css/classy-v2.css">
