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
    $konfirmasi = $_POST['konfirmasi'];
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
    } elseif ($password !== $konfirmasi) {
        $pesan = "Konfirmasi password tidak sama.";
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
    <title>Daftar Pengajar</title>
    <link rel="stylesheet" href="../../assets/css/pengajar/register_pengajar.css">
    <style>
        .error-js { color: red; font-size: 13px; display: block; }
    </style>
</head>

<body>
    <div class="card-daftar">
        <div class="form-daftar">

            <?php if ($nomor_baru): ?>
                <h1>Pendaftaran Berhasil!</h1>
                <p>Nomor pengajar kamu: <b><?= htmlspecialchars($nomor_baru) ?></b></p>
                <p><i>Simpan nomor ini, dibutuhkan saat login.</i></p>
                <a href="login_pengajar.php">Lanjut ke Login</a>

            <?php else: ?>
                <form action="" method="POST" id="form-daftar" novalidate>
                    <h1>Daftar</h1>

                    <?php if ($pesan): ?>
                        <p style="color:red;"><?= htmlspecialchars($pesan) ?></p>
                    <?php endif; ?>

                    <label for="nama">Nama</label>
                    <input type="text" name="nama" id="nama" placeholder="masukkan nama" value="<?= htmlspecialchars($_POST['nama'] ?? '') ?>"><br>

                    <label for="username">Username</label>
                    <input type="text" name="username" id="username" autocomplete="off" placeholder="masukkan username" value="<?= htmlspecialchars($_POST['username'] ?? '') ?>"><br>

                    <label for="email">Email</label>
                    <input type="email" name="email" id="email" placeholder="masukkan email" value="<?= htmlspecialchars($_POST['email'] ?? '') ?>"><br>

                    <label for="password">Password</label>
                    <input type="password" name="password" id="password" autocomplete="new-password" placeholder="minimal 8 karakter"><br>

                    <label for="pendidikan">Pendidikan Terakhir</label>
                    <select name="pendidikan" id="pendidikan">
                        <option value="">-- Pilih Pendidikan --</option>
                        <?php foreach ($daftar_pendidikan as $p): ?>
                            <option value="<?= $p ?>" <?= ($_POST['pendidikan'] ?? '') === $p ? 'selected' : '' ?>><?= $p ?></option>
                        <?php endforeach; ?>
                    </select>

                    <p><i>Nomor pengajar akan dibuat otomatis setelah daftar, contoh: PG26001</i></p>
                    <button type="submit" name="submit">Daftar</button>

                    <div class="login-link">
                        <p>Already have an account?</p>
                        <a href="login_pengajar.php">Login</a>
                    </div>
                </form>
            <?php endif; ?>

        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="../../assets/js/pengajar/validasi_register.js"></script>
</body>

</html>