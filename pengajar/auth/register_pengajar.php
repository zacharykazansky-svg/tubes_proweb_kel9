<?php
include "../../config/koneksi.php";
global $db;
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$pesan = "";
$nomor_baru = "";
$daftar_pendidikan = ['D3', 'D4', 'S1', 'S2', 'S3'];

if (isset($_POST['submit'])) {

    $nama       = trim($_POST['nama']);
    $username   = trim($_POST['username']);
    $email      = trim($_POST['email']);
    $password   = $_POST['password'];
    $pendidikan = $_POST['pendidikan'] ?? '';

    // ---------- VALIDASI SERVER ----------
    if ($nama === "" || strlen($nama) > 100) {
        $pesan = "Nama wajib diisi (maksimal 100 karakter).";
    } elseif (!preg_match('/^[A-Za-z0-9_.]{3,30}$/', $username)) {
        $pesan = "Username 3-30 karakter, hanya huruf, angka, _ dan .";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $pesan = "Format email tidak valid.";
    } elseif (strlen($password) < 8) {
        $pesan = "Password minimal 8 karakter.";
    } elseif (!in_array($pendidikan, $daftar_pendidikan, true)) {
        $pesan = "Pendidikan tidak valid.";
    } else {
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $sementara = "X" . bin2hex(random_bytes(3));

        try {
            mysqli_begin_transaction($db);

            $tambah_pengajar = mysqli_prepare($db, "INSERT INTO pengajar (nama, username, email, password, nomor_pengajar, pendidikan) VALUES (?, ?, ?, ?, ?, ?)");
            mysqli_stmt_bind_param($tambah_pengajar, "ssssss", $nama, $username, $email, $hash, $sementara, $pendidikan);
            mysqli_stmt_execute($tambah_pengajar);

            // Nomor pengajar: PG + tahun + id, contoh PG26001
            $id = mysqli_insert_id($db);
            $nomor_pengajar = "PG" . date("y") . str_pad($id, 3, "0", STR_PAD_LEFT);

            $update_nomor = mysqli_prepare($db, "UPDATE pengajar SET nomor_pengajar = ? WHERE id = ?");
            mysqli_stmt_bind_param($update_nomor, "si", $nomor_pengajar, $id);
            mysqli_stmt_execute($update_nomor);

            mysqli_commit($db);
            $nomor_baru = $nomor_pengajar;
        } catch (mysqli_sql_exception $e) {
            mysqli_rollback($db);
            $pesan = "Gagal mendaftar. Username atau email mungkin sudah dipakai.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar Pengajar | Classy</title>
    <?php include dirname(__DIR__,2).'/includes/classy_assets.php'; ?>
</head>

<body class="halaman-auth">
    <div class="auth-grid">
        <aside class="auth-samping">
            <div class="auth-logo-kotak"><img src="<?= $classyB ?>/assets/img/logo-gambar.png" alt=""></div>
            <h2>Kelola kelasmu dengan lebih rapi.</h2>
            <p>Buat kelas, bagikan materi, dan nilai tugas siswa dari satu tempat.</p>
            <ul class="auth-poin"><li><span class="centang"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12l5 5 9-10"/></svg></span>Buat kelas dan pantau siswa</li><li><span class="centang"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12l5 5 9-10"/></svg></span>Bagikan materi dan atur komentar</li><li><span class="centang"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12l5 5 9-10"/></svg></span>Beri nilai tugas dengan cepat</li></ul>
        </aside>
        <main class="auth-utama">
            <div class="auth-kartu lebar">
                <div class="logo-baris">
                    <img class="logo-gambar" src="<?= $classyB ?>/assets/img/logo-gambar.png" alt="">
                    <img class="logo-teks" src="<?= $classyB ?>/assets/img/logo-teks.png" alt="Classy">
                </div>
                <div class="text-center"><span class="label-peran pengajar">Pengajar</span></div>
                <?php if ($nomor_baru): ?>
                    <div class="kotak-hasil">
                        <div class="ikon-bulat hijau"><svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12l5 5 9-10"/></svg></div>
                        <h1>Pendaftaran berhasil!</h1>
                        <p class="sub mb-1">Nomor pengajar kamu:</p>
                        <div class="nomor-besar"><?= htmlspecialchars($nomor_baru) ?></div>
                        <p class="sub">Simpan nomor ini, dibutuhkan saat login.</p>
                        <a class="btn btn-primary w-100" href="login_pengajar.php">Lanjut ke login</a>
                    </div>

                <?php else: ?>
                    <h1>Buat akun pengajar</h1>
                    <p class="sub">Isi data di bawah untuk mulai memakai Classy.</p>

                    <?php if ($pesan): ?>
                    <div class="alert alert-danger" role="alert"><?= htmlspecialchars($pesan) ?></div>
                <?php endif; ?>

                    <!-- novalidate: matikan popup bawaan browser, diganti jQuery -->
                    <form action="" method="POST" id="form-daftar" class="d-flex flex-column gap-3" novalidate>
                        <div>
                            <label class="form-label" for="nama">Nama</label>
                            <input class="form-control" type="text" name="nama" id="nama" placeholder="Nama lengkap" value="<?= htmlspecialchars($_POST['nama'] ?? '') ?>">
                        </div>
                        <div>
                            <label class="form-label" for="username">Username</label>
                            <input class="form-control" type="text" name="username" id="username" autocomplete="off" placeholder="Minimal 3 karakter" value="<?= htmlspecialchars($_POST['username'] ?? '') ?>">
                        </div>
                        <div>
                            <label class="form-label" for="email">Email</label>
                            <input class="form-control" type="email" name="email" id="email" placeholder="nama@email.com" value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">
                        </div>
                        <div>
                            <label class="form-label" for="password">Password</label>
                            <input class="form-control" type="password" name="password" id="password" autocomplete="new-password" placeholder="Minimal 8 karakter">
                        </div>
                    <div>
                        <label class="form-label" for="pendidikan">Pendidikan terakhir</label>
                        <select class="form-select" name="pendidikan" id="pendidikan">
                            <option value="">-- Pilih pendidikan --</option>
                            <?php foreach ($daftar_pendidikan as $p): ?>
                                <option value="<?= $p ?>" <?= ($_POST['pendidikan'] ?? '') === $p ? 'selected' : '' ?>><?= $p ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                        <p class="form-text mb-0">Nomor pengajar dibuat otomatis setelah daftar, contoh: PG26001.</p>
                        <button type="submit" name="submit" class="btn btn-primary w-100">Daftar</button>
                    </form>

                    <p class="tautan-bawah">Sudah punya akun? <a href="login_pengajar.php">Masuk</a></p>
                    <p class="tautan-bawah mb-0"><a href="../../role/role.php">&larr; Ganti peran</a></p>
                <?php endif; ?>
            </div>
        </main>
    </div>

    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="../../assets/js/pengajar/validasi_register.js"></script>

    <?php $tanpa_footer = true; ?>
    <?php include dirname(__DIR__,2).'/includes/classy_footer.php'; ?>
</body>

</html>
