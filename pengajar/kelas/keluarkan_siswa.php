<?php
session_start();
//menambahkan file koneksi.php yang berisi koneksi ke database
include "../../config/koneksi.php";
global $db;

if (!isset($_SESSION['id_pengajar']) || $_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: ../auth/login_pengajar.php");
    exit;
}

$id_pengajar = $_SESSION['id_pengajar'];
$kelas_id    = (int) $_POST['kelas_id'];
$siswa_id    = (int) $_POST['siswa_id'];

// Hapus hanya jika kelas itu milik pengajar yang sedang login
$hapus_kelas = mysqli_prepare(
    $db,
    "DELETE kelas_siswa FROM kelas_siswa
     JOIN kelas ON kelas.id = kelas_siswa.kelas_id
     WHERE kelas_siswa.kelas_id = ?
       AND kelas_siswa.siswa_id = ?
       AND kelas.pengajar_id = ?"
);
mysqli_stmt_bind_param($hapus_kelas, "iii", $kelas_id, $siswa_id, $id_pengajar);
mysqli_stmt_execute($hapus_kelas);

header("Location: kelas_pengajar.php");
exit;
