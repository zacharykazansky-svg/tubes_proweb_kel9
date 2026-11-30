<?php
include "../halaman siswa/functions.php";

global $db;

// Membuat error database dilempar sebagai exception
// supaya bisa ditangkap oleh try-catch di bawah
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$pesan = "";
$nomor_baru = "";

if (isset($_POST['submit'])) {

    $nama       = trim($_POST['nama']);
    $username   = trim($_POST['username']);
    $email      = trim($_POST['email']);

    // Password di-hash, tidak disimpan mentah
    $password   = password_hash($_POST['password'], PASSWORD_DEFAULT);

    $pendidikan = $_POST['pendidikan'];

    $valid = ['D3', 'D4', 'S1', 'S2', 'S3'];

    // in_array(nilai, array, true) mengecek apakah nilai ada di dalam array.
    // Tanda ! di depan artinya "TIDAK" (kebalikan).
    // Jadi: "kalau $pendidikan TIDAK ada di daftar $valid".
    // Parameter true = pencocokan ketat (tipe data juga harus sama).
    //
    // Kenapa perlu dicek, padahal dropdown sudah membatasi pilihan?
    // Karena orang bisa mengubah form lewat Inspect Element atau tool lain
    // lalu mengirim nilai aneh. Validasi di server ini pengamannya.
    if (!in_array($pendidikan, $valid, true)) {

        $pesan = "Pendidikan tidak valid.";

    } else {
        // Nomor sementara (7 karakter): "X" + 6 karakter acak.
        // Dipakai agar kolom nomor_pengajar tidak kosong/duplikat
        // saat INSERT pertama (nomor asli butuh id dulu).
        $sementara = "X" . bin2hex(random_bytes(3));

        try {
            // Mulai transaksi: semua query dianggap satu kesatuan.
            // Kalau ada yang gagal, semua bisa dibatalkan (rollback).
            mysqli_begin_transaction($db);

            // ---------- LANGKAH 1: Simpan data pengajar ----------
            // Tanda ? adalah placeholder (diisi aman di baris berikutnya)
            // untuk mencegah SQL Injection. 
            $stmt = mysqli_prepare(
                $db,
                "INSERT INTO pengajar (nama, username, email, password, nomor_pengajar, pendidikan)
                 VALUES (?, ?, ?, ?, ?, ?)"
            );

            // "ssssss" = enam data, semuanya string.
            // Urutan variabel harus sama dengan urutan tanda ? di atas.
            mysqli_stmt_bind_param($stmt, "ssssss", $nama, $username, $email, $password, $sementara, $pendidikan);
            mysqli_stmt_execute($stmt);

            // ---------- LANGKAH 2: Buat nomor pengajar asli ----------
            // Ambil id yang baru dibuat otomatis oleh database
            $id             = mysqli_insert_id($db);

            // Format: "PG" + tahun 2 digit + id 3 digit.
            // str_pad() menambah angka 0 di depan sampai 3 digit
            // (id 1 jadi "001"). Contoh hasil: PG26001
            $nomor_pengajar = "PG" . date("y") . str_pad($id, 3, "0", STR_PAD_LEFT);

            // ---------- LANGKAH 3: Ganti nomor sementara ----------
            // "si" = parameter pertama string, kedua integer
            $stmt2 = mysqli_prepare($db, "UPDATE pengajar SET nomor_pengajar = ? WHERE id = ?");
            mysqli_stmt_bind_param($stmt2, "si", $nomor_pengajar, $id);
            mysqli_stmt_execute($stmt2);

            // Semua berhasil -> simpan permanen
            mysqli_commit($db);

            // Simpan nomor untuk ditampilkan di halaman sukses
            $nomor_baru = $nomor_pengajar;

        } catch (mysqli_sql_exception $e) {
            // Ada error (misalnya username/email sudah dipakai)
            // -> batalkan semua perubahan
            mysqli_rollback($db);
            $pesan = "Gagal mendaftar. Username atau email mungkin sudah dipakai.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar Pengajar</title>
    <link rel="stylesheet" href="register_pengajar.css">
</head>

<body>
    <div class="card-daftar">
        <div class="form-daftar">

            <?php if ($nomor_baru): ?>
                <!-- ===== TAMPILAN JIKA BERHASIL (muncul kalau $nomor_baru terisi) ===== -->
                <h1>Pendaftaran Berhasil!</h1>
                <p>Nomor pengajar kamu: <b><?= htmlspecialchars($nomor_baru) ?></b></p>
                <p><i>Simpan nomor ini, dibutuhkan saat login.</i></p>
                <a href="login_pengajar.php">Lanjut ke Login</a>

            <?php else: ?>
                <!-- ===== TAMPILAN FORM (halaman pertama dibuka / pendaftaran gagal) ===== -->
                <form action="" method="POST">
                    <h1>Daftar</h1>

                    <!-- Pesan error merah, hanya muncul kalau $pesan tidak kosong -->
                    <?php if ($pesan): ?>
                        <p style="color:red;"><?= htmlspecialchars($pesan) ?></p>
                    <?php endif; ?>

                    <label for="nama">Nama</label>
                    <input type="text" name="nama" id="nama" placeholder="masukkan nama" required><br>

                    <label for="username">Username</label>
                    <input type="text" name="username" id="username" placeholder="masukkan username" autocomplete="off" required><br>

                    <label for="email">Email </label>
                    <input type="email" name="email" id="email" placeholder="masukkan email" required><br>

                    <label for="password">Password </label>
                    <input type="password" name="password" id="password" placeholder="masukkan password" autocomplete="new-password" required><br>

                    <!-- Dropdown pilihan pendidikan.
                         name="pendidikan" -> dibaca PHP lewat $_POST['pendidikan']
                         value="D3" dst. -> nilai yang dikirim ke PHP
                         disabled selected -> opsi petunjuk, tampil di awal
                         tapi tidak bisa dipilih ulang -->
                    <label for="pendidikan">Pendidikan Terakhir</label>
                    <select name="pendidikan" id="pendidikan" required>
                        <option value="" disabled selected>-- Pilih Pendidikan --</option>
                        <option value="D3">D3</option>
                        <option value="D4">D4</option>
                        <option value="S1">S1</option>
                        <option value="S2">S2</option>
                        <option value="S3">S3</option>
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
</body>

</html>