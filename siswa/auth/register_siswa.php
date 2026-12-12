<?php
//menambahkan file koneksi.php yang berisi koneksi ke database
include "../../config/koneksi.php";
global $db;
//mengaktifkan pelaporan error MySQLi
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$pesan = "";
$nomor_baru = "";

//lakukan jika tombol dengan name submit di tekan
if (isset($_POST['submit'])) {

    /*menyimpan inputan dengan name sesuai dengan 
    nama kolom di tabel database*/
    $nama       = trim($_POST['nama']);
    $username   = trim($_POST['username']);
    $email      = trim($_POST['email']);
    $password   = $_POST['password'];

    // ---------- VALIDASI SERVER ----------
    if ($nama === "" || strlen($nama) > 100) {
        $pesan = "Nama wajib diisi (maksimal 100 karakter).";
    } elseif (!preg_match('/^[A-Za-z0-9_.]{3,30}$/', $username)) {
        $pesan = "Username 3-30 karakter, hanya huruf, angka, _ dan .";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $pesan = "Format email tidak valid.";
    } elseif (strlen($password) < 8) {
        $pesan = "Password minimal 8 karakter.";
    } else {
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $sementara = "X" . bin2hex(random_bytes(3));

        try {
            mysqli_begin_transaction($db);

            //menyiapkan query sql
            $tambah_data = mysqli_prepare($db, "INSERT INTO siswa (nama, username, email, password, nomor_siswa) VALUES (?, ?, ?, ?, ?)");
            //memasukkan nilai variabel ke tanda ?
            mysqli_stmt_bind_param($tambah_data, "sssss", $nama, $username, $email, $hash, $sementara);
            //menjalankan query nya
            mysqli_stmt_execute($tambah_data);

            // Nomor siswa: SW + tahun + id, contoh SW26001
            $id = mysqli_insert_id($db);
            $nomor_siswa = "SW" . date("y") . str_pad($id, 3, "0", STR_PAD_LEFT);

            //mengganti nomor siswa sementara menjadi nomor baru
            $update_nomor = mysqli_prepare($db, "UPDATE siswa SET nomor_siswa = ? WHERE id = ?");
            mysqli_stmt_bind_param($update_nomor, "si", $nomor_siswa, $id);
            mysqli_stmt_execute($update_nomor);

            mysqli_commit($db);
            $nomor_baru = $nomor_siswa;
            //menangkap kesalahan lalu membatalkan register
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
    <title>Daftar Siswa | Classy</title>
    <?php include dirname(__DIR__,2).'/includes/classy_assets.php'; ?>
</head>

<body class="halaman-auth">
    <div class="auth-grid">
        <aside class="auth-samping">
            <div class="auth-logo-kotak"><img src="<?= $classyB ?>/assets/img/logo-gambar.png" alt=""></div>
            <h2>Belajar jadi lebih mudah dan teratur.</h2>
            <p>Gabung kelas, baca materi, dan kumpulkan tugas dalam satu tempat.</p>
            <ul class="auth-poin"><li><span class="centang"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12l5 5 9-10"/></svg></span>Gabung kelas dari pengajarmu</li><li><span class="centang"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12l5 5 9-10"/></svg></span>Baca materi dan diskusi lewat komentar</li><li><span class="centang"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12l5 5 9-10"/></svg></span>Kirim tugas dan lihat nilaimu</li></ul>
        </aside>
        <main class="auth-utama">
            <div class="auth-kartu lebar">
                <div class="logo-baris">
                    <img class="logo-gambar" src="<?= $classyB ?>/assets/img/logo-gambar.png" alt="">
                    <img class="logo-teks" src="<?= $classyB ?>/assets/img/logo-teks.png" alt="Classy">
                </div>
                <div class="text-center"><span class="label-peran siswa">Siswa</span></div>
                <?php if ($nomor_baru): ?>
                    <div class="kotak-hasil">
                        <div class="ikon-bulat hijau"><svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12l5 5 9-10"/></svg></div>
                        <h1>Pendaftaran berhasil!</h1>
                        <p class="sub mb-1">Nomor siswa kamu:</p>
                        <div class="nomor-besar"><?= htmlspecialchars($nomor_baru) ?></div>
                        <p class="sub">Simpan nomor ini, dibutuhkan saat login.</p>
                        <a class="btn btn-primary w-100" href="login_siswa.php">Lanjut ke login</a>
                    </div>

                <?php else: ?>
                    <h1>Buat akun siswa</h1>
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
                        <p class="form-text mb-0">Nomor siswa dibuat otomatis setelah daftar, contoh: SW26001.</p>
                        <button type="submit" name="submit" class="btn btn-primary w-100">Daftar</button>
                    </form>

                    <p class="tautan-bawah">Sudah punya akun? <a href="login_siswa.php">Masuk</a></p>
                    <p class="tautan-bawah mb-0"><a href="../../role/role.php">&larr; Ganti peran</a></p>
                <?php endif; ?>
            </div>
        </main>
    </div>

    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="../../assets/js/siswa/validasi_register.js"></script>

    <?php $tanpa_footer = true; ?>
    <?php include dirname(__DIR__,2).'/includes/classy_footer.php'; ?>
</body>

</html>
