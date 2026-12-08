<?php
// ============================================================
// hapus_kelas.php
// Memproses penghapusan satu kelas milik pengajar yang login.
// File ini hanya memproses data lalu redirect, tidak menampilkan halaman.
// ============================================================
session_start();

include "../../config/koneksi.php";
global $db;

// Fungsi kecil untuk menyimpan pesan (flash message) lalu kembali ke halaman kelas
function kembali(string $tipe, string $isi): void
{
    $_SESSION['pesan'] = ['tipe' => $tipe, 'isi' => $isi];
    header("Location: kelas_pengajar.php");
    exit;
}

// 1) WAJIB LOGIN sebagai pengajar
if (!isset($_SESSION['id_pengajar'])) {
    header("Location: ../auth/login_pengajar.php");
    exit;
}

// 2) HANYA TERIMA METHOD POST
//    Kalau file ini dibuka langsung lewat URL (GET), tolak.
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    kembali('gagal', 'Permintaan tidak valid.');
}

// 3) CEK TOKEN CSRF
//    hash_equals() membandingkan dua string dengan aman (tahan timing attack).
//    Token dari form harus sama dengan token yang tersimpan di session.
$token_form    = $_POST['csrf_token'] ?? '';
$token_session = $_SESSION['csrf_token'] ?? '';
if ($token_session === '' || !hash_equals($token_session, $token_form)) {
    kembali('gagal', 'Token keamanan tidak valid. Silakan muat ulang halaman.');
}

// 4) AMBIL & BERSIHKAN INPUT
//    (int) memastikan id hanya berupa angka.
$kelas_id    = (int) ($_POST['kelas_id'] ?? 0);
$pengajar_id = (int) $_SESSION['id_pengajar'];

if ($kelas_id <= 0) {
    kembali('gagal', 'Kelas tidak ditemukan.');
}

// 5) CEK KEPEMILIKAN KELAS  (INI YANG PALING PENTING)
//    Tanpa pengecekan ini, pengajar A bisa menghapus kelas pengajar B
//    hanya dengan mengubah kelas_id di form lewat inspect element.
//    Kondisi "pengajar_id = ?" memastikan kelas itu memang miliknya.
$cek = mysqli_prepare($db, "SELECT nama_kelas FROM kelas WHERE id = ? AND pengajar_id = ?");
mysqli_stmt_bind_param($cek, "ii", $kelas_id, $pengajar_id);
mysqli_stmt_execute($cek);
$kelas = mysqli_fetch_assoc(mysqli_stmt_get_result($cek));

if (!$kelas) {
    kembali('gagal', 'Kelas tidak ditemukan atau bukan milik kamu.');
}

// 6) HAPUS DENGAN TRANSAKSI
//    Transaksi = semua langkah hapus berhasil bersama-sama, atau dibatalkan semua
//    (rollback). Jadi tidak akan ada data setengah terhapus kalau terjadi error.
mysqli_begin_transaction($db);

try {
    // 6a) Hapus dulu relasi siswa-kelas (tabel anak).
    //     Harus lebih dulu dari tabel kelas agar tidak melanggar foreign key.
    $hapusSiswa = mysqli_prepare($db, "DELETE FROM kelas_siswa WHERE kelas_id = ?");
    mysqli_stmt_bind_param($hapusSiswa, "i", $kelas_id);
    if (!mysqli_stmt_execute($hapusSiswa)) {
        throw new Exception(mysqli_error($db));
    }

    // TODO: kalau kelas punya tabel lain (materi, tugas, nilai, dll.),
    // hapus datanya di sini dengan pola yang sama, SEBELUM menghapus kelas.
    // Contoh:
    //   DELETE FROM tugas WHERE kelas_id = ?

    // 6b) Hapus kelas itu sendiri.
    //     "AND pengajar_id = ?" dipasang lagi sebagai pengaman ganda.
    $hapusKelas = mysqli_prepare($db, "DELETE FROM kelas WHERE id = ? AND pengajar_id = ?");
    mysqli_stmt_bind_param($hapusKelas, "ii", $kelas_id, $pengajar_id);
    if (!mysqli_stmt_execute($hapusKelas)) {
        throw new Exception(mysqli_error($db));
    }

    // Semua berhasil -> simpan permanen
    mysqli_commit($db);
    kembali('sukses', 'Kelas "' . $kelas['nama_kelas'] . '" berhasil dihapus.');
} catch (Throwable $e) {
    // Ada yang gagal -> batalkan semua perubahan
    mysqli_rollback($db);

    // Detail error cukup dicatat di log server, jangan ditampilkan ke pengguna
    error_log("Gagal hapus kelas #$kelas_id: " . $e->getMessage());
    kembali('gagal', 'Terjadi kesalahan saat menghapus kelas. Coba lagi.');
}
