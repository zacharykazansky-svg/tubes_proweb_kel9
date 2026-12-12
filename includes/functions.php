<?php
date_default_timezone_set("Asia/Jakarta");


// Simpan file upload (opsional). Mengembalikan ['ok', 'nama', 'pesan']
function simpanFile($field, $folder, $hanyaGambar = false)
{
    $gagal = fn($pesan) => ['ok' => false, 'nama' => null, 'pesan' => $pesan];

    if (!isset($_FILES[$field]) || $_FILES[$field]['error'] === UPLOAD_ERR_NO_FILE) {
        return ['ok' => true, 'nama' => null, 'pesan' => ''];
    }

    $f = $_FILES[$field];
    $maksMB = $hanyaGambar ? 2 : 5;

    if ($f['error'] !== UPLOAD_ERR_OK) return $gagal('Upload file gagal.');
    if ($f['size'] > $maksMB * 1024 * 1024) return $gagal("Ukuran file maksimal $maksMB MB.");

    $ext   = strtolower(pathinfo($f['name'], PATHINFO_EXTENSION));
    $boleh = $hanyaGambar
        ? ['jpg', 'jpeg', 'png', 'webp']
        : ['pdf', 'doc', 'docx', 'ppt', 'pptx', 'xls', 'xlsx', 'jpg', 'jpeg', 'png', 'txt', 'zip'];

    if (!in_array($ext, $boleh, true)) return $gagal('Tipe file tidak diizinkan.');

    // Pastikan isinya benar-benar gambar, bukan cuma ekstensinya
    if ($hanyaGambar) {
        $info = getimagesize($f['tmp_name']);
        if ($info === false || !in_array($info['mime'], ['image/jpeg', 'image/png', 'image/webp'], true)) {
            return $gagal('File bukan gambar yang valid.');
        }
    }

    $tujuan = __DIR__ . "/../uploads/" . $folder . "/";
    if (!is_dir($tujuan)) mkdir($tujuan, 0755, true);

    $nama = bin2hex(random_bytes(8)) . "." . $ext;
    if (!move_uploaded_file($f['tmp_name'], $tujuan . $nama)) return $gagal('File gagal disimpan.');

    return ['ok' => true, 'nama' => $nama, 'pesan' => ''];
}


// Menyimpan pesan (flash message) ke session lalu kembali ke halaman kelas_pengajar.php.
// Dipakai oleh pengajar/kelas/hapus_kelas.php.
// (Dipindah ke luar fungsi simpanFile supaya bisa dipanggil langsung.)
function kembali(string $tipe, string $isi): void
{
    $_SESSION['pesan'] = ['tipe' => $tipe, 'isi' => $isi];
    header("Location: kelas_pengajar.php");
    exit;
}
