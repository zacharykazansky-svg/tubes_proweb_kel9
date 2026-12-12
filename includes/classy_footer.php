<?php
// =====================================================
// Dipasang di akhir <body>:
//     include dirname(__DIR__,2).'/includes/classy_footer.php';
// Memuat Bootstrap JS dan classy-v2.js.
// $classyBase sudah dibuat oleh classy_assets.php.
// =====================================================
$classyB = htmlspecialchars($classyBase ?? '', ENT_QUOTES);
?>
<?php if (empty($tanpa_footer)): ?>
<footer class="footer-ek">© <?= date('Y') ?> Classy · Platform belajar Kelompok 9, Universitas Sumatera Utara</footer>
<?php endif; ?>
<script src="<?= $classyB ?>/assets/bootstrap/js/bootstrap.bundle.min.js"></script>
<script src="<?= $classyB ?>/assets/js/classy-v2.js"></script>
