<?php
include "koneksi.php";

date_default_timezone_set("Asia/Jakarta");

// 1. Ambil Parameter
$id  = isset($_GET['id']) ? $_GET['id'] : '';         // Jalur Fingerprint
$nis = isset($_GET['nis']) ? $_GET['nis'] : '';       // Jalur Web (Sakit/Izin/Alpha)
$ket = isset($_GET['ket']) ? $_GET['ket'] : '';       // Keterangan dari Web

$tanggal = date("Y-m-d");
$waktu   = date("H:i:s");

// ============================================================
// FUNGSI PENCEGAH DOUBLE ABSEN (CEK APAKAH SUDAH ADA HARI INI)
// ============================================================
function sudahAbsen($koneksi, $identitas, $tanggal, $tipe) {
    if ($tipe == 'finger') {
        $q = mysqli_query($koneksi, "SELECT * FROM absensi WHERE id_finger='$identitas' AND tanggal='$tanggal'");
    } else {
        $q = mysqli_query($koneksi, "SELECT * FROM absensi WHERE nis='$identitas' AND tanggal='$tanggal'");
    }
    return (mysqli_num_rows($q) > 0);
}

// ============================================================
// JALUR 1: FINGERPRINT (ALAT)
// ============================================================
if ($id != '') {
    // Cek apakah sudah absen hari ini
    if (sudahAbsen($koneksi, $id, $tanggal, 'finger')) {
        echo "SUDAH ABSEN|HARI INI"; 
        exit();
    }

    $qSiswa = mysqli_query($koneksi, "SELECT * FROM users WHERE finger_id='$id'");
    $s = mysqli_fetch_array($qSiswa);

    if ($s) {
        $v_nis   = $s['nis'];
        $v_nama  = $s['nama'];
        $v_kelas = $s['kelas'];
        $status_jam = ($waktu <= "06:45:00") ? "Tepat Waktu" : "Terlambat";

        $query = "INSERT INTO absensi (nis, id_finger, nama, kelas, tanggal, waktu, status, keterangan) 
                  VALUES ('$v_nis', '$id', '$v_nama', '$v_kelas', '$tanggal', '$waktu', 'Hadir', '$status_jam')";
        
        if(mysqli_query($koneksi, $query)) {
            $pecah = explode(" ", $v_nama);
            $nama_lcd = (count($pecah) >= 2) ? $pecah[0]." ".$pecah[1] : $v_nama;
            echo strtoupper($nama_lcd) . "|" . strtoupper($status_jam);
        }
    } else {
        echo "ID TIDAK|DIKENAL";
    }
} 

// ============================================================
// JALUR 2: WEB (SAKIT, IZIN, ALPHA)
// ============================================================
else if ($nis != '' && $ket != '') {
    // Cek apakah sudah absen hari ini
    if (sudahAbsen($koneksi, $nis, $tanggal, 'web')) {
        echo "<script>alert('Siswa ini sudah memiliki data absensi hari ini!'); window.history.back();</script>";
        exit();
    }

    $qSiswa = mysqli_query($koneksi, "SELECT * FROM users WHERE nis='$nis'");
    $s = mysqli_fetch_array($qSiswa);

    if ($s) {
        $v_nama  = $s['nama'];
        $v_kelas = $s['kelas'];
        $v_id_f  = $s['finger_id'];

        $query = "INSERT INTO absensi (nis, id_finger, nama, kelas, tanggal, waktu, status, keterangan) 
                  VALUES ('$nis', '$v_id_f', '$v_nama', '$v_kelas', '$tanggal', '$waktu', '$ket', '$ket')";
        
        if(mysqli_query($koneksi, $query)) {
            // Berhasil simpan, langsung balik ke halaman rekap
            header("Location: " . $_SERVER['HTTP_REFERER']);
            exit();
        } else {
            echo "GAGAL: " . mysqli_error($koneksi);
        }
    } else {
        echo "ERROR: NIS tidak ditemukan";
    }
}
?>