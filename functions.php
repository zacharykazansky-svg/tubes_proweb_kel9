<?php
date_default_timezone_set("Asia/Jakarta");
$db = mysqli_connect("localhost", "root", "", "tubes");

// Simpan file upload (opsional). Mengembalikan ['ok', 'nama', 'pesan']
function simpanFile($field, $folder)
{
    // Tidak ada file yang dipilih = tidak apa-apa
    if (!isset($_FILES[$field]) || $_FILES[$field]['error'] === UPLOAD_ERR_NO_FILE) {
        return ['ok' => true, 'nama' => null, 'pesan' => ''];
    }

    $f = $_FILES[$field];

    if ($f['error'] !== UPLOAD_ERR_OK) {
        return ['ok' => false, 'nama' => null, 'pesan' => 'Upload file gagal.'];
    }
    if ($f['size'] > 5 * 1024 * 1024) {
        return ['ok' => false, 'nama' => null, 'pesan' => 'Ukuran file maksimal 5 MB.'];
    }

    $ext   = strtolower(pathinfo($f['name'], PATHINFO_EXTENSION));
    $boleh = ['pdf', 'doc', 'docx', 'ppt', 'pptx', 'xls', 'xlsx', 'jpg', 'jpeg', 'png', 'txt', 'zip'];
    if (!in_array($ext, $boleh, true)) {
        return ['ok' => false, 'nama' => null, 'pesan' => 'Tipe file tidak diizinkan.'];
    }

    $tujuan = __DIR__ . "/../uploads/" . $folder . "/";
    if (!is_dir($tujuan)) {
        mkdir($tujuan, 0777, true);
    }

    $nama = bin2hex(random_bytes(8)) . "." . $ext;
    if (!move_uploaded_file($f['tmp_name'], $tujuan . $nama)) {
        return ['ok' => false, 'nama' => null, 'pesan' => 'File gagal disimpan.'];
    }

    return ['ok' => true, 'nama' => $nama, 'pesan' => ''];
}