<?php
$host = "localhost";
$user = "root";
$pass = "";
$db   = "absensi_iot";

$koneksi = mysqli_connect($host, $user, $pass, $db);
if (!$koneksi) {
    die("Koneksi gagal: " . mysqli_connect_error());
}

$conn = $koneksi;
date_default_timezone_set('Asia/Jakarta');
?>