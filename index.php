<?php
session_start();
include "koneksi.php";

$admins = ["smkn2ykabsensi" => "admin123"];
$pesan_error = "";
$show_modal = false;

if($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['identifier'])){
    $identifier = $_POST['identifier'];
    $password   = $_POST['password'];
    if(array_key_exists($identifier, $admins) && $admins[$identifier] === $password){
        $_SESSION['admin'] = $identifier;
        header("Location: dashboard.php"); exit;
    } else {
        $pesan_error = "Email/Username atau Password tidak valid!";
        $show_modal  = true;
    }
}
if(isset($_GET['logout'])){ session_destroy(); header("Location: index.php"); exit; }

$tgl_hari_ini = date("Y-m-d");

$query_live  = mysqli_query($koneksi,"SELECT a.waktu,u.nama,u.kelas,a.keterangan FROM absensi a JOIN users u ON a.id_finger=u.finger_id WHERE a.tanggal='$tgl_hari_ini' ORDER BY a.waktu DESC LIMIT 5");
$query_absen = mysqli_query($koneksi,"SELECT u.nama,u.kelas FROM users u WHERE u.finger_id NOT IN (SELECT id_finger FROM absensi WHERE tanggal='$tgl_hari_ini') ORDER BY u.kelas ASC,u.nama ASC LIMIT 5");

$stat_q = mysqli_query($koneksi,"SELECT COUNT(*) as total,SUM(CASE WHEN keterangan='Tepat Waktu' THEN 1 ELSE 0 END) as tepat,SUM(CASE WHEN keterangan='Terlambat' THEN 1 ELSE 0 END) as terlambat,SUM(CASE WHEN keterangan='Sakit' THEN 1 ELSE 0 END) as sakit,SUM(CASE WHEN keterangan='Izin' THEN 1 ELSE 0 END) as izin,SUM(CASE WHEN keterangan='Alfa' THEN 1 ELSE 0 END) as alfa FROM absensi WHERE tanggal='$tgl_hari_ini'");
$stat        = mysqli_fetch_array($stat_q);
$total_absen = $stat['total']??0; $jml_tepat=$stat['tepat']??0; $jml_telat=$stat['terlambat']??0;
$jml_sakit   = $stat['sakit']??0; $jml_izin=$stat['izin']??0;   $jml_alfa=$stat['alfa']??0;

$tsr = mysqli_query($koneksi,"SELECT COUNT(*) as t FROM users"); $tsrow=mysqli_fetch_array($tsr);
$total_siswa = $tsrow['t']??0;
$jml_hadir   = $jml_tepat+$jml_telat+$jml_sakit+$jml_izin;
$persen_hadir = $total_siswa>0 ? round(($jml_hadir/$total_siswa)*100) : 0;

$latest_scan = null;
$ql = mysqli_query($koneksi,"SELECT u.nama,u.kelas,a.keterangan,a.waktu FROM absensi a JOIN users u ON a.id_finger=u.finger_id WHERE a.tanggal='$tgl_hari_ini' ORDER BY a.waktu DESC LIMIT 1");
if(mysqli_num_rows($ql)>0) $latest_scan=mysqli_fetch_assoc($ql);

$qac = mysqli_query($koneksi,"SELECT nis,nama,kelas FROM users ORDER BY nama ASC");
$siswa_list=[];
while($r=mysqli_fetch_assoc($qac)) $siswa_list[]=$r;

$bulan_ini=$search_result=null; $search_error=$search_query_val=""; $bulan_ini=date("Y-m");
if(isset($_GET['keyword_siswa']) && trim($_GET['keyword_siswa']) !== ''){
    $keyword=trim($_GET['keyword_siswa']); $search_query_val=$keyword;
    $ks=mysqli_real_escape_string($koneksi,$keyword);
    $qu=mysqli_query($koneksi,"SELECT * FROM users WHERE nama LIKE '%$ks%' OR nis LIKE '%$ks%' OR finger_id LIKE '%$ks%' LIMIT 1");
    if($qu&&mysqli_num_rows($qu)>0){
        $siswa=mysqli_fetch_assoc($qu); $fid=$siswa['finger_id'];
        $qsb=mysqli_query($koneksi,"SELECT COUNT(*) as total,SUM(CASE WHEN keterangan='Tepat Waktu' THEN 1 ELSE 0 END) as tepat,SUM(CASE WHEN keterangan='Terlambat' THEN 1 ELSE 0 END) as terlambat,SUM(CASE WHEN keterangan='Sakit' THEN 1 ELSE 0 END) as sakit,SUM(CASE WHEN keterangan='Izin' THEN 1 ELSE 0 END) as izin,SUM(CASE WHEN keterangan='Alfa' THEN 1 ELSE 0 END) as alfa FROM absensi WHERE id_finger='$fid' AND DATE_FORMAT(tanggal,'%Y-%m')='$bulan_ini'");
        $stat_bulan=mysqli_fetch_assoc($qsb);
        $qsa=mysqli_query($koneksi,"SELECT COUNT(*) as total,SUM(CASE WHEN keterangan='Tepat Waktu' THEN 1 ELSE 0 END) as tepat,SUM(CASE WHEN keterangan='Terlambat' THEN 1 ELSE 0 END) as terlambat,SUM(CASE WHEN keterangan='Sakit' THEN 1 ELSE 0 END) as sakit,SUM(CASE WHEN keterangan='Izin' THEN 1 ELSE 0 END) as izin,SUM(CASE WHEN keterangan='Alfa' THEN 1 ELSE 0 END) as alfa FROM absensi WHERE id_finger='$fid'");
        $stat_all=mysqli_fetch_assoc($qsa);
        $qrw=mysqli_query($koneksi,"SELECT tanggal,waktu,keterangan FROM absensi WHERE id_finger='$fid' AND DATE_FORMAT(tanggal,'%Y-%m')='$bulan_ini' ORDER BY tanggal DESC,waktu DESC LIMIT 6");
        $search_result=['siswa'=>$siswa,'stat_bulan'=>$stat_bulan,'stat_all'=>$stat_all,'riwayat'=>$qrw,'nama_bulan'=>date("F Y")];
    } else { $search_error="Siswa dengan NIS atau nama \"$keyword\" tidak ditemukan."; }
}

$h=(int)date('H');
$greeting_icon = ''; $greeting_bg = ''; 
if($h<10){$sapaan="Selamat Pagi"; $greeting_icon = svgSun(24,'icon-orange',2); $greeting_bg = 'rgba(245,158,11,.2)';}
elseif($h<15){$sapaan="Selamat Siang"; $greeting_icon = svgSun(24,'icon-orange',2); $greeting_bg = 'rgba(245,158,11,.2)';}
elseif($h<18){$sapaan="Selamat Sore"; $greeting_icon = svgSun(24,'icon-sky',2); $greeting_bg = 'rgba(14,165,233,.2)';}
else{$sapaan="Selamat Malam"; $greeting_icon = svgMoon(24,'icon-purple',2); $greeting_bg = 'rgba(168,85,247,.2)';}
$mnt=(int)date('i');
$warning_bel=($h==6&&$mnt>=45)||($h==7&&$mnt<15);
$badge_text = $total_absen > 0
    ? "{$total_absen} Scan &bull; " . date('d M')
    : "Menunggu Scan Pertama";

$nav_chip = $latest_scan
    ? "Scan terakhir: {$latest_scan['waktu']}"
    : date('d M Y, H:i');

$hari_en = date('N');
$jadwal_seragam = [
    1 => ['label'=>'Putih Abu Panjang','color'=>'#94a3b8','bg'=>'rgba(148,163,184,.15)','hint'=>'Seragam putih abu-abu lengan panjang'],
    2 => ['label'=>'Pramuka','color'=>'#a16207','bg'=>'rgba(161,98,7,.18)','hint'=>'Seragam Pramuka lengkap'],
    3 => ['label'=>'Batik SMKN 2','color'=>'#f59e0b','bg'=>'rgba(245,158,11,.15)','hint'=>'Batik khas SMKN 2 Yogyakarta'],
    4 => ['label'=>'Putih Abu OSIS','color'=>'#60a5fa','bg'=>'rgba(96,165,250,.15)','hint'=>'Seragam putih abu-abu + atribut OSIS'],
    5 => ['label'=>'Batik Yogyakarta','color'=>'#c084fc','bg'=>'rgba(192,132,252,.15)','hint'=>'Batik bebas khas Yogyakarta'],
    6 => ['label'=>'Sabtu','color'=>'#64748b','bg'=>'rgba(100,116,139,.12)','hint'=>'Hari Sabtu'],
    7 => ['label'=>'Libur','color'=>'#64748b','bg'=>'rgba(100,116,139,.12)','hint'=>'Hari Minggu'],
];
$seragam = $jadwal_seragam[$hari_en] ?? $jadwal_seragam[1];

$pengumuman = [
    "Pelaksanaan UAS dimulai Senin, 12 Mei 2026 — harap membawa kartu ujian.",
    "Upacara Bendera hari Senin wajib menggunakan topi dan dasi lengkap.",
    "Pengumpulan tugas PKL paling lambat Jumat, 9 Mei 2026 ke BKK.",
    "Pendaftaran wisuda gelombang II dibuka hingga 15 Mei 2026.",
    "Kegiatan ekstrakurikuler diliburkan selama pekan ujian.",
];
$pengumuman_str = implode("   &bull;   ", $pengumuman);
?>
<!DOCTYPE html>
<html lang="id" data-theme="dark">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Sistem Absensi Fingerprint — SMKN 2 Yogyakarta</title>
<link rel="icon" type="image/png" href="Gambar1.png">
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<style>
/* ======================== THEME VARIABLES ======================== */
:root {
  --primary:#3b82f6; --primary-h:#2563eb;
  --green:#10b981; --red:#ef4444; --sky:#0ea5e9; --orange:#f59e0b; --purple:#a855f7;
  --glass-bg:  rgba(30,41,59,.82);
  --glass-bg2: rgba(30,41,59,.65);
  --glass-border: rgba(255,255,255,.09);
  --glass-border2: rgba(255,255,255,.06);
  --nav-bg:    rgba(15,23,42,.55);
  --nav-bg-scrolled: rgba(8,15,28,.95);
  --overlay-color: rgba(15,23,42,.86),rgba(15,23,42,.96);
  --text:      #ffffff;
  --text-soft: #cbd5e1;
  --text-muted:#94a3b8;
  --text-dim:  #64748b;
  --text-darker:#475569;
  --stat-num:  #ffffff;
  --input-bg:  rgba(255,255,255,.05);
  --input-border: rgba(255,255,255,.12);
  --ticker-bg: rgba(15,23,42,.6);
  --panel-empty:#475569;
  --bar-label: #64748b;
  --footer-text:#475569;
  --footer-info:#334155;
  --skeleton-a: rgba(255,255,255,.04);
  --skeleton-b: rgba(255,255,255,.09);
  --ac-bg: rgba(15,23,42,.97);
  --chip-bg: rgba(255,255,255,.07);
  --chip-border: rgba(255,255,255,.1);
  --modal-bg: rgba(15,23,42,.92);
  --modal-border: rgba(255,255,255,.12);
  --modal-text: #ffffff;
  --modal-sub: #94a3b8;
  --modal-label: #cbd5e1;
  --result-prof-bg: rgba(59,130,246,.08);
  --result-prof-border: rgba(59,130,246,.18);
  --history-bg: rgba(15,23,42,.35);
  --history-border: rgba(255,255,255,.05);
  --alltime-bg: rgba(255,255,255,.03);
  --alltime-border: rgba(255,255,255,.06);
  --progress-bg: rgba(15,23,42,.4);
  --progress-border: rgba(255,255,255,.07);
  --rs-bg: rgba(15,23,42,.5);
  --rs-border: rgba(255,255,255,.07);
  --icon-stroke: rgba(255,255,255,.85);
  --icon-stroke-muted: rgba(255,255,255,.45);
  --icon-fill-primary: rgba(59,130,246,.18);
}

[data-theme="light"] {
  --glass-bg:  rgba(255,255,255,.88);
  --glass-bg2: rgba(255,255,255,.75);
  --glass-border: rgba(0,0,0,.08);
  --glass-border2: rgba(0,0,0,.05);
  --nav-bg:    rgba(255,255,255,.75);
  --nav-bg-scrolled: rgba(255,255,255,.96);
  --overlay-color: rgba(248,250,252,.82),rgba(241,245,249,.9);
  --text:      #1e293b;
  --text-soft: #334155;
  --text-muted:#475569;
  --text-dim:  #64748b;
  --text-darker:#94a3b8;
  --stat-num:  #1e293b;
  --input-bg:  rgba(15,23,42,.04);
  --input-border: rgba(0,0,0,.12);
  --ticker-bg: rgba(0,0,0,.06);
  --panel-empty:#94a3b8;
  --bar-label: #94a3b8;
  --footer-text:#64748b;
  --footer-info:#94a3b8;
  --skeleton-a: rgba(0,0,0,.04);
  --skeleton-b: rgba(0,0,0,.09);
  --ac-bg: rgba(255,255,255,.98);
  --chip-bg: rgba(0,0,0,.05);
  --chip-border: rgba(0,0,0,.1);
  --modal-bg: rgba(255,255,255,.98);
  --modal-border: rgba(0,0,0,.08);
  --modal-text: #1e293b;
  --modal-sub: #64748b;
  --modal-label: #334155;
  --result-prof-bg: rgba(59,130,246,.06);
  --result-prof-border: rgba(59,130,246,.2);
  --history-bg: rgba(0,0,0,.03);
  --history-border: rgba(0,0,0,.06);
  --alltime-bg: rgba(0,0,0,.03);
  --alltime-border: rgba(0,0,0,.07);
  --progress-bg: rgba(0,0,0,.04);
  --progress-border: rgba(0,0,0,.07);
  --rs-bg: rgba(0,0,0,.04);
  --rs-border: rgba(0,0,0,.07);
  --icon-stroke: rgba(15,23,42,.8);
  --icon-stroke-muted: rgba(15,23,42,.4);
  --icon-fill-primary: rgba(59,130,246,.12);
}

*,*::before,*::after{margin:0;padding:0;box-sizing:border-box;font-family:'Poppins',sans-serif;}

/* ======================== SVG ICON SYSTEM ======================== */
.svg-icon {
  display:inline-flex;
  align-items:center;
  justify-content:center;
  flex-shrink:0;
}
.svg-icon svg {
  display:block;
}

/* Stroke icons — adapts to theme automatically */
.icon-stroke { stroke:var(--icon-stroke); fill:none; stroke-linecap:round; stroke-linejoin:round; }
.icon-stroke-muted { stroke:var(--icon-stroke-muted); fill:none; stroke-linecap:round; stroke-linejoin:round; }
.icon-primary { stroke:var(--primary); fill:none; stroke-linecap:round; stroke-linejoin:round; }
.icon-green   { stroke:var(--green);   fill:none; stroke-linecap:round; stroke-linejoin:round; }
.icon-red     { stroke:var(--red);     fill:none; stroke-linecap:round; stroke-linejoin:round; }
.icon-sky     { stroke:var(--sky);     fill:none; stroke-linecap:round; stroke-linejoin:round; }
.icon-orange  { stroke:var(--orange);  fill:none; stroke-linecap:round; stroke-linejoin:round; }
.icon-purple  { stroke:var(--purple);  fill:none; stroke-linecap:round; stroke-linejoin:round; }
.icon-white   { stroke:#fff;           fill:none; stroke-linecap:round; stroke-linejoin:round; }

/* ======================== PAGE TRANSITION ======================== */
#page-transition{position:fixed;inset:0;z-index:9999;background:rgba(15,23,42,1);pointer-events:none;animation:pageReveal .55s cubic-bezier(.77,0,.18,1) forwards;}
@keyframes pageReveal{from{opacity:1}to{opacity:0;pointer-events:none}}

body{min-height:100vh;display:flex;flex-direction:column;color:var(--text);transition:color .3s;}
.bg-layer{position:fixed;inset:0;z-index:-1;background:url('sekolah.jpg') center/cover no-repeat;}
.bg-layer::after{content:'';position:absolute;inset:0;background:linear-gradient(var(--overlay-color));transition:background .4s;}
@supports(-webkit-touch-callout:none){.bg-layer{background-attachment:scroll;}}

/* ======================== NAVBAR ======================== */
.header{
  background:var(--nav-bg);backdrop-filter:blur(20px);-webkit-backdrop-filter:blur(20px);
  border-bottom:1px solid var(--glass-border);
  display:flex;justify-content:space-between;align-items:center;
  padding:14px 48px;position:fixed;top:0;width:100%;z-index:1000;transition:background .3s;
}
.header.scrolled{background:var(--nav-bg-scrolled);}
.logo-area{display:flex;align-items:center;gap:12px;}
.logo-area img{width:38px;height:38px;border-radius:8px;}
.logo{color:var(--text);font-size:18px;font-weight:700;transition:color .3s;}
.logo-sub{font-size:10px;color:var(--text-dim);font-weight:400;display:block;}

.nav-chip{
  display:flex;align-items:center;gap:7px;
  background:var(--chip-bg);border:1px solid var(--chip-border);
  padding:6px 14px;border-radius:50px;
  font-size:11px;font-weight:600;color:var(--text-muted);
  transition:all .3s;
}
.nav-chip .chip-dot{width:6px;height:6px;border-radius:50%;background:var(--green);animation:chipPulse 2s ease-in-out infinite;}
@keyframes chipPulse{0%,100%{opacity:.6}50%{opacity:1}}

.theme-toggle{
  background:var(--chip-bg);border:1px solid var(--chip-border);
  color:var(--text-muted);width:36px;height:36px;border-radius:10px;
  cursor:pointer;display:flex;align-items:center;justify-content:center;
  transition:all .2s;flex-shrink:0;
}
.theme-toggle:hover{background:rgba(59,130,246,.15);border-color:rgba(59,130,246,.3);color:var(--primary);}
.theme-toggle svg{transition:transform .3s;}
.theme-toggle:hover svg{transform:rotate(20deg);}

.btn-nav-group{display:flex;gap:8px;align-items:center;}
.login-btn{
  background:var(--primary);color:#fff;padding:9px 22px;
  border-radius:50px;text-decoration:none;font-weight:500;
  font-size:13px;transition:all .25s;border:none;cursor:pointer;
  display:inline-flex;align-items:center;gap:7px;
}
.login-btn:hover{background:var(--primary-h);transform:translateY(-1px);box-shadow:0 6px 16px rgba(59,130,246,.45);}
.login-btn svg{flex-shrink:0;}
.logout-btn{background:rgba(239,68,68,.15);border:1px solid rgba(239,68,68,.35);color:#f87171;}
.logout-btn:hover{background:rgba(239,68,68,.3);box-shadow:none;}
.dashboard-btn{background:var(--green);}
.dashboard-btn:hover{background:#059669;box-shadow:0 6px 16px rgba(16,185,129,.4);}

/* ======================== MAIN ======================== */
.main-container{flex:1;padding:100px 20px 60px;display:flex;flex-direction:column;align-items:center;}

/* ======================== ANNOUNCEMENT BAR ======================== */
.announce-bar{
  width:100%;max-width:950px;
  background:var(--glass-bg2);border:1px solid var(--glass-border);
  border-radius:12px;display:flex;align-items:stretch;
  overflow:hidden;margin-bottom:14px;min-height:38px;
}
.announce-tag{
  background:linear-gradient(135deg,var(--primary),#6366f1);
  color:#fff;font-size:10px;font-weight:800;
  padding:0 16px;display:flex;align-items:center;gap:6px;
  white-space:nowrap;letter-spacing:.8px;flex-shrink:0;
  text-transform:uppercase;
}
.announce-track{overflow:hidden;flex:1;display:flex;align-items:center;padding:0 4px;}
.announce-inner{display:flex;white-space:nowrap;animation:announceTick 38s linear infinite;}
.announce-inner:hover{animation-play-state:paused;cursor:default;}
.announce-text{font-size:12px;color:var(--text-soft);padding:0 28px;display:inline-flex;align-items:center;gap:6px;}
@keyframes announceTick{from{transform:translateX(0)}to{transform:translateX(-50%)}}

/* ======================== SERAGAM CHIP ======================== */
.seragam-chip{
  display:flex;align-items:center;gap:8px;
  padding:7px 13px;border-radius:50px;border:1px solid;
  font-size:12px;font-weight:600;white-space:nowrap;flex-shrink:0;
  transition:all .3s;cursor:default;position:relative;
}
.seragam-label{display:flex;flex-direction:column;gap:1px;}
.seragam-main{font-size:11px;font-weight:700;line-height:1.2;}
.seragam-sub{font-size:10px;opacity:.7;font-weight:400;}
.seragam-tooltip{
  position:fixed;
  background:rgba(15,23,42,.97);border:1px solid rgba(59,130,246,.3);
  color:#cbd5e1;font-size:11px;font-weight:500;
  padding:8px 14px;border-radius:10px;white-space:nowrap;
  opacity:0;pointer-events:none;
  box-shadow:0 8px 24px rgba(0,0,0,.4);
  z-index:9999;
  transition:opacity .22s,transform .22s;
  transform:translateY(6px);
}
.seragam-chip:hover .seragam-tooltip{opacity:1;transform:translateY(0);}

/* ======================== GREETING BAR ======================== */
.greeting-bar{width:100%;max-width:950px;margin-bottom:14px;display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;}
.greeting-left{display:flex;align-items:center;gap:10px;}
.greeting-icon-wrap{
  width:42px;height:42px;border-radius:12px;
  background:var(--icon-fill-primary);
  display:flex;align-items:center;justify-content:center;
  flex-shrink:0;
}
.greeting-text{font-size:14px;font-weight:600;color:var(--text-soft);}
.greeting-text span{color:var(--text);}
.greeting-sub{font-size:12px;color:var(--text-darker);margin-top:1px;}
.bel-warning{
  display:flex;align-items:center;gap:8px;
  background:rgba(245,158,11,.12);border:1px solid rgba(245,158,11,.35);
  padding:7px 14px;border-radius:50px;font-size:12px;font-weight:600;color:#fbbf24;
  animation:bellShake .5s ease-in-out infinite, bellPulse 2s infinite;
}
@keyframes bellShake{0%,100%{transform:translateX(0)}25%{transform:translateX(-2px)}75%{transform:translateX(2px)}}
@keyframes bellPulse{0%{box-shadow:0 0 0 0 rgba(245,158,11,0.4)}70%{box-shadow:0 0 0 10px rgba(245,158,11,0)}100%{box-shadow:0 0 0 0 rgba(245,158,11,0)}}
.bel-dot{width:7px;height:7px;border-radius:50%;background:#f59e0b;animation:chipPulse 1s infinite;}

/* ======================== WELCOME BOX ======================== */
.welcome-box{background:var(--glass-bg);backdrop-filter:blur(18px);-webkit-backdrop-filter:blur(18px);border:1px solid var(--glass-border);padding:40px;border-radius:24px;width:100%;max-width:950px;text-align:center;box-shadow:0 25px 60px rgba(0,0,0,.3);position:relative;transition:background .3s,border-color .3s;}
.status-badge{position:absolute;top:-14px;right:28px;background:var(--primary);color:#fff;padding:5px 16px;border-radius:20px;font-size:11px;font-weight:600;display:flex;align-items:center;gap:6px;box-shadow:0 4px 12px rgba(59,130,246,.35);}
.fp-wrap{position:relative;width:80px;height:80px;margin:0 auto 14px;display:flex;align-items:center;justify-content:center;}
.fp-ring{position:absolute;inset:-8px;border-radius:50%;border:1.5px solid rgba(59,130,246,.25);animation:fpRing 3s ease-in-out infinite;}
.fp-ring-2{inset:-16px;border-color:rgba(59,130,246,.12);animation-delay:-.8s;}
.fp-ring-3{inset:-24px;border-color:rgba(59,130,246,.06);animation-delay:-1.6s;}
@keyframes fpRing{0%,100%{transform:scale(1);opacity:.8}50%{transform:scale(1.06);opacity:1}}
.fp-icon-wrap{
  width:70px;height:70px;
  background:rgba(59,130,246,.12);
  border:1.5px solid rgba(59,130,246,.25);
  border-radius:50%;
  display:flex;align-items:center;justify-content:center;
  animation:floatingGlow 3s ease-in-out infinite;
  position:relative;z-index:1;
}
@keyframes floatingGlow{0%,100%{transform:translateY(0);box-shadow:0 0 0 rgba(59,130,246,0)}50%{transform:translateY(-8px);box-shadow:0 15px 28px rgba(59,130,246,.35)}}
.clock-display{color:var(--primary);font-size:40px;font-weight:700;line-height:1;font-variant-numeric:tabular-nums;}
.date-display{color:var(--text-muted);font-size:13px;margin-bottom:18px;font-weight:400;margin-top:4px;}
.welcome-box h1{color:var(--text);font-size:26px;font-weight:700;margin-bottom:22px;}
.content-grid{display:grid;grid-template-columns:1fr 1fr;gap:24px;text-align:left;}
.highlight-container{display:flex;gap:8px;margin-bottom:14px;flex-wrap:wrap;}
.highlight-badge{
  background:rgba(59,130,246,.18);color:#60a5fa;
  border:1px solid rgba(59,130,246,.28);
  padding:5px 12px;border-radius:50px;font-size:11px;font-weight:600;
  display:inline-flex;align-items:center;gap:5px;
}
.desc-text{color:var(--text-soft);line-height:1.65;font-size:13.5px;margin-bottom:16px;}
.info-box{background:rgba(255,255,255,.03);border:1px solid var(--glass-border2);border-radius:14px;padding:18px;height:100%;}
[data-theme="light"] .info-box{background:rgba(0,0,0,.03);}
.info-box h4{color:var(--text);font-size:13px;margin-bottom:11px;display:flex;align-items:center;gap:8px;}
.instruction-list{list-style:none;}
.instruction-list li{font-size:12.5px;color:var(--text-muted);margin-bottom:9px;display:flex;align-items:flex-start;gap:9px;line-height:1.5;}
.instr-check{flex-shrink:0;margin-top:1px;}

/* ======================== RATE BAR ======================== */
.rate-bar-wrap{width:100%;max-width:950px;margin-top:20px;background:var(--glass-bg);border:1px solid var(--glass-border);border-radius:16px;padding:18px 24px;display:flex;align-items:center;gap:20px;transition:background .3s;}
.rate-label{font-size:12px;color:var(--text-muted);white-space:nowrap;}
.rate-label strong{display:block;font-size:22px;font-weight:700;color:var(--green);line-height:1;}
.rate-track{flex:1;height:8px;background:var(--chip-bg);border-radius:10px;overflow:hidden;}
.rate-fill{height:100%;border-radius:10px;background:linear-gradient(90deg,var(--green),#34d399);width:0;transition:width 1.4s cubic-bezier(.4,0,.2,1);}
.rate-segments{display:flex;gap:10px;flex-wrap:wrap;}
.rate-seg{display:flex;align-items:center;gap:5px;font-size:11px;color:var(--text-muted);}
.rate-dot{width:8px;height:8px;border-radius:50%;}

/* ======================== STATS ======================== */
.stats-grid{display:grid;grid-template-columns:repeat(4,1fr);gap:14px;width:100%;max-width:950px;margin-top:14px;}
.stat-card{background:var(--glass-bg2);backdrop-filter:blur(10px);border:1px solid var(--glass-border);border-radius:14px;padding:18px 16px;position:relative;overflow:hidden;cursor:default;transition:transform .2s,box-shadow .2s,background .3s;}
.stat-card:hover{transform:translateY(-3px);box-shadow:0 12px 30px rgba(0,0,0,.2);}
.stat-card::before{content:'';position:absolute;left:0;top:0;height:100%;width:3px;}
.card-total::before{background:var(--primary);}
.card-hadir::before{background:var(--green);}
.card-izin::before{background:var(--sky);}
.card-alfa::before{background:var(--red);}
.stat-card h3{font-size:11px;color:var(--text-dim);font-weight:500;margin-bottom:7px;text-transform:uppercase;letter-spacing:.4px;}
.stat-card h2{font-size:24px;font-weight:700;color:var(--stat-num);margin:0;}
.stat-icon-wrap{position:absolute;right:14px;top:14px;width:36px;height:36px;border-radius:10px;display:flex;align-items:center;justify-content:center;opacity:.85;}
.ripple{position:absolute;border-radius:50%;background:rgba(255,255,255,.15);transform:scale(0);animation:rippleAnim .55s linear;pointer-events:none;}
@keyframes rippleAnim{to{transform:scale(4);opacity:0}}

/* ======================== SKELETON ======================== */
.skeleton{background:linear-gradient(90deg,var(--skeleton-a) 25%,var(--skeleton-b) 50%,var(--skeleton-a) 75%);background-size:200% 100%;animation:shimmer 1.6s infinite;border-radius:6px;}
@keyframes shimmer{0%{background-position:200% 0}100%{background-position:-200% 0}}
.skeleton-row{display:flex;gap:12px;padding:10px 8px;border-top:1px solid var(--glass-border2);}
.skeleton-circle{width:28px;height:28px;border-radius:8px;flex-shrink:0;}
.skeleton-line{height:12px;border-radius:4px;}
.skeleton-badge{height:22px;width:70px;border-radius:5px;}

/* ======================== PANELS ======================== */
.dashboard-panels{display:grid;grid-template-columns:1.2fr 1fr;gap:18px;width:100%;max-width:950px;margin-top:14px;text-align:left;}
.panel-box{background:var(--glass-bg2);backdrop-filter:blur(10px);border:1px solid var(--glass-border);border-radius:18px;padding:20px;box-shadow:0 10px 30px rgba(0,0,0,.1);transition:background .3s;}
.panel-head{display:flex;align-items:center;justify-content:space-between;margin-bottom:14px;padding-bottom:12px;border-bottom:1px solid var(--glass-border2);}
.panel-head h3{color:var(--text);font-size:14px;font-weight:600;}
.live-indicator{font-size:10px;background:rgba(239,68,68,.18);color:#f87171;padding:3px 9px;border-radius:10px;display:flex;align-items:center;gap:5px;}
.live-dot{width:5px;height:5px;background:var(--red);border-radius:50%;animation:chipPulse 1s infinite;}
.table-wrapper{width:100%;overflow-x:auto;-webkit-overflow-scrolling:touch;}
.table-wrapper::-webkit-scrollbar{height:4px;}
.table-wrapper::-webkit-scrollbar-track{background:var(--chip-bg);border-radius:4px;}
.table-wrapper::-webkit-scrollbar-thumb{background:var(--input-border);border-radius:4px;}
.table-dark{width:100%;border-collapse:collapse;min-width:340px;}
.table-dark th{color:var(--text-dim);font-size:10px;font-weight:600;padding:7px 8px;text-transform:uppercase;letter-spacing:.5px;white-space:nowrap;}
.table-dark td{color:var(--text-soft);font-size:12.5px;padding:10px 8px;border-top:1px solid var(--glass-border2);vertical-align:middle;}
.table-dark tr:hover td{background:rgba(59,130,246,.04);}
.table-dark tbody tr{animation:rowSlide .4s ease both;}
@keyframes rowSlide{from{opacity:0;transform:translateY(-8px)}to{opacity:1;transform:none}}
.table-dark tbody tr:nth-child(1){animation-delay:.05s}
.table-dark tbody tr:nth-child(2){animation-delay:.1s}
.table-dark tbody tr:nth-child(3){animation-delay:.15s}
.table-dark tbody tr:nth-child(4){animation-delay:.2s}
.table-dark tbody tr:nth-child(5){animation-delay:.25s}
.row-newest td{animation:rowSlide .4s ease both, newHighlight 2.5s ease forwards!important;}
@keyframes newHighlight{0%,30%{background:rgba(16,185,129,.15)}100%{background:transparent}}
@media(max-width:500px){
  .table-dark thead{display:none;}
  .table-dark tbody tr{display:block;border:1px solid var(--glass-border);border-radius:12px;margin-bottom:10px;padding:10px 12px;}
  .table-dark td{display:flex;justify-content:space-between;align-items:center;border:none;padding:5px 0;font-size:12px;}
  .table-dark td::before{content:attr(data-label);font-size:10px;color:var(--text-dim);font-weight:600;text-transform:uppercase;flex-shrink:0;margin-right:8px;}
  .td-name{justify-content:flex-end;}
}
.empty-state{text-align:center;color:var(--panel-empty);font-size:12.5px;padding:32px 0;}
.empty-state-icon{margin-bottom:10px;display:flex;justify-content:center;animation:emptyFloat 2.5s ease-in-out infinite;}
@keyframes emptyFloat{0%,100%{transform:translateY(0)}50%{transform:translateY(-8px)}}
.empty-state-text{font-size:13px;color:var(--panel-empty);line-height:1.6;}
.text-bold{color:var(--text);font-weight:500;}
.badge-tepat{background:rgba(16,185,129,.18);color:#34d399;padding:3px 8px;border-radius:5px;font-size:10.5px;font-weight:600;}
.badge-telat{background:rgba(245,158,11,.18);color:#fbbf24;padding:3px 8px;border-radius:5px;font-size:10.5px;font-weight:600;}
.badge-sakit{background:rgba(56,189,248,.18);color:#38bdf8;padding:3px 8px;border-radius:5px;font-size:10.5px;font-weight:600;}
.badge-izin{background:rgba(168,85,247,.18);color:#c084fc;padding:3px 8px;border-radius:5px;font-size:10.5px;font-weight:600;}
.badge-alfa{background:rgba(239,68,68,.18);color:#f87171;padding:3px 8px;border-radius:5px;font-size:10.5px;font-weight:600;}
.avatar{width:28px;height:28px;border-radius:8px;display:inline-flex;align-items:center;justify-content:center;font-size:11px;font-weight:700;color:#fff;flex-shrink:0;margin-right:6px;vertical-align:middle;}
.td-name{display:flex;align-items:center;}
.panel-tabs{display:none;margin-bottom:10px;}
.tab-btn{flex:1;padding:8px;border:none;border-radius:8px;font-family:inherit;font-size:12px;font-weight:600;cursor:pointer;background:var(--chip-bg);color:var(--text-muted);transition:all .2s;}
.tab-btn.active{background:var(--primary);color:#fff;}

/* ======================== STUDENT SEARCH ======================== */
.search-section{width:100%;max-width:950px;margin-top:18px;background:var(--glass-bg2);backdrop-filter:blur(10px);border:1px solid var(--glass-border);border-radius:20px;padding:24px;box-shadow:0 10px 40px rgba(0,0,0,.1);transition:background .3s;}
.search-header{display:flex;align-items:center;justify-content:space-between;margin-bottom:18px;flex-wrap:wrap;gap:10px;}
.search-header-left{display:flex;align-items:center;gap:14px;}
.search-icon-wrap{width:48px;height:48px;border-radius:12px;background:rgba(59,130,246,.15);display:flex;align-items:center;justify-content:center;flex-shrink:0;}
.search-header h3{color:var(--text);font-size:15px;font-weight:700;margin-bottom:2px;}
.search-header p{color:var(--text-dim);font-size:12px;}
.search-badge-month{background:rgba(59,130,246,.15);border:1px solid rgba(59,130,246,.25);color:#60a5fa;font-size:11px;font-weight:600;padding:5px 12px;border-radius:20px;}
.search-form-wrap{display:flex;flex-direction:column;gap:8px;position:relative;}
.search-input-group{display:flex;align-items:center;background:var(--input-bg);border:1.5px solid var(--input-border);border-radius:12px;overflow:visible;transition:border-color .2s;position:relative;}
.search-input-group:focus-within{border-color:var(--primary);box-shadow:0 0 0 3px rgba(59,130,246,.12);}
.search-prefix-icon{padding:0 14px;display:flex;align-items:center;opacity:.6;flex-shrink:0;}
.autocomplete-wrap{position:relative;flex:1;display:flex;align-items:center;}
.search-input{flex:1;background:none;border:none;outline:none;color:var(--text);font-size:14px;font-family:'Poppins',sans-serif;padding:13px 8px;}
.search-input::placeholder{color:var(--text-darker);}
.search-btn{background:var(--primary);color:#fff;border:none;padding:13px 22px;font-size:13px;font-weight:600;cursor:pointer;font-family:'Poppins',sans-serif;transition:all .2s;white-space:nowrap;border-radius:0 10px 10px 0;display:flex;align-items:center;justify-content:center;gap:8px;position:relative;overflow:hidden;min-width:100px;}
.search-btn:hover:not(.loading){background:var(--primary-h);}
.search-btn.loading{cursor:not-allowed;opacity:.8;}
.search-btn .btn-text{transition:opacity .2s;display:flex;align-items:center;gap:6px;}
.search-btn.loading .btn-text{opacity:0;}
.search-btn .btn-spinner{position:absolute;width:16px;height:16px;border:2px solid rgba(255,255,255,.3);border-top-color:#fff;border-radius:50%;animation:spin .7s linear infinite;display:none;}
.search-btn.loading .btn-spinner{display:block;}
@keyframes spin{to{transform:rotate(360deg)}}
.search-hint{font-size:11.5px;color:var(--text-darker);}
.search-hint strong{color:var(--text-dim);}
.ac-dropdown{position:absolute;top:calc(100% + 6px);left:0;right:0;background:var(--ac-bg);border:1px solid rgba(59,130,246,.3);border-radius:12px;z-index:100;max-height:220px;overflow-y:auto;box-shadow:0 12px 32px rgba(0,0,0,.4);display:none;}
.ac-dropdown.open{display:block;}
.ac-item{padding:10px 16px;font-size:13px;cursor:pointer;color:var(--text-soft);display:flex;align-items:center;gap:10px;transition:background .15s;}
.ac-item:hover,.ac-item.active{background:rgba(59,130,246,.12);}
.ac-name{font-weight:600;color:var(--text);}
.ac-meta{font-size:11px;color:var(--text-dim);}
.ac-avatar{width:26px;height:26px;border-radius:7px;display:flex;align-items:center;justify-content:center;font-size:10px;font-weight:700;color:#fff;flex-shrink:0;}
.search-error-box{margin-top:16px;background:rgba(239,68,68,.1);border:1px solid rgba(239,68,68,.25);color:#f87171;padding:12px 16px;border-radius:10px;font-size:13px;display:flex;gap:10px;align-items:center;}
.search-result-wrap{margin-top:22px;display:flex;flex-direction:column;gap:16px;}
.result-profile-card{background:var(--result-prof-bg);border:1px solid var(--result-prof-border);border-radius:14px;padding:16px 18px;display:flex;align-items:center;gap:16px;flex-wrap:wrap;}
.result-avatar{width:48px;height:48px;border-radius:50%;background:linear-gradient(135deg,#3b82f6,#6366f1);display:flex;align-items:center;justify-content:center;font-size:20px;font-weight:700;color:#fff;flex-shrink:0;}
.result-profile-info{flex:1;}
.result-name{color:var(--text);font-size:15px;font-weight:700;margin-bottom:6px;}
.result-meta{display:flex;gap:7px;flex-wrap:wrap;}
.result-chip{background:var(--chip-bg);border:1px solid var(--chip-border);color:var(--text-muted);font-size:11px;padding:3px 10px;border-radius:20px;}
.chip-good{background:rgba(16,185,129,.15)!important;border-color:rgba(16,185,129,.3)!important;color:#34d399!important;}
.chip-warn{background:rgba(245,158,11,.15)!important;border-color:rgba(245,158,11,.3)!important;color:#fbbf24!important;}
.chip-bad{background:rgba(239,68,68,.15)!important;border-color:rgba(239,68,68,.3)!important;color:#f87171!important;}
.result-period{text-align:right;}
.period-label{display:block;font-size:10px;color:var(--text-dim);text-transform:uppercase;letter-spacing:.5px;}
.period-val{font-size:12px;font-weight:600;color:#60a5fa;}
.result-stat-label,.result-history-label{font-size:12px;font-weight:600;color:var(--text-dim);text-transform:uppercase;letter-spacing:.5px;}
.result-stats-grid{display:grid;grid-template-columns:repeat(4,1fr);gap:10px;}
.rs-card{background:var(--rs-bg);border:1px solid var(--rs-border);border-radius:12px;padding:14px 12px;text-align:center;transition:transform .18s;}
.rs-card:hover{transform:translateY(-2px);}
.rs-icon{display:flex;justify-content:center;margin-bottom:6px;}
.rs-val{font-size:22px;font-weight:700;color:var(--text);line-height:1;}
.rs-label{font-size:11px;font-weight:600;color:var(--text-muted);margin:4px 0 3px;}
.rs-sub{font-size:10px;color:var(--text-dim);}
.rs-hadir{border-left:3px solid #10b981;}
.rs-alfa{border-left:3px solid #ef4444;}
.rs-sakit{border-left:3px solid #0ea5e9;}
.rs-izin{border-left:3px solid #a855f7;}
.result-progress-wrap{background:var(--progress-bg);border:1px solid var(--progress-border);border-radius:12px;padding:16px;}
.rp-label{display:flex;justify-content:space-between;align-items:center;font-size:12.5px;color:var(--text-muted);margin-bottom:10px;font-weight:500;}
.rp-pct{font-size:20px;font-weight:700;}
.rp-track{height:10px;background:var(--chip-bg);border-radius:10px;overflow:hidden;margin-bottom:8px;}
.rp-fill{height:100%;border-radius:10px;transition:width 1.2s cubic-bezier(.4,0,.2,1);}
.rp-legend{display:flex;justify-content:space-between;font-size:11px;color:var(--text-dim);flex-wrap:wrap;gap:4px;}
.result-history-list{display:flex;flex-direction:column;gap:6px;}
.history-item{display:flex;align-items:center;gap:12px;background:var(--history-bg);border:1px solid var(--history-border);border-radius:10px;padding:10px 14px;transition:background .15s;}
.history-item:hover{background:rgba(59,130,246,.05);}
.hi-date{display:flex;flex-direction:column;width:62px;flex-shrink:0;}
.hi-day{font-size:10px;color:var(--text-dim);font-weight:500;}
.hi-tgl{font-size:12.5px;color:var(--text);font-weight:600;}
.hi-time{font-size:12px;color:var(--text-dim);flex:1;}
.hi-badge{margin-left:auto;}
.result-alltime{background:var(--alltime-bg);border:1px solid var(--alltime-border);border-radius:10px;padding:12px 16px;display:flex;align-items:center;gap:16px;flex-wrap:wrap;}
.alltime-label{font-size:11px;font-weight:600;color:var(--text-dim);margin-right:4px;}
.alltime-item{font-size:12px;font-weight:600;display:flex;align-items:center;gap:5px;}

/* ======================== CHART ======================== */
.chart-section{width:100%;max-width:950px;margin-top:14px;background:var(--glass-bg2);backdrop-filter:blur(10px);border:1px solid var(--glass-border);border-radius:18px;padding:20px 24px;transition:background .3s;}
.chart-header{display:flex;align-items:center;justify-content:space-between;margin-bottom:16px;}
.chart-header-left{display:flex;align-items:center;gap:10px;}
.chart-header h3{color:var(--text);font-size:14px;font-weight:600;}
.chart-meta{font-size:11px;color:var(--text-dim);}
.bar-chart{display:flex;align-items:flex-end;gap:12px;height:80px;}
.bar-item{flex:1;display:flex;flex-direction:column;align-items:center;gap:5px;}
.bar-fill{width:100%;border-radius:5px 5px 0 0;transition:height 1.2s cubic-bezier(.4,0,.2,1);min-height:3px;position:relative;cursor:default;}
.bar-fill:hover{filter:brightness(1.15);}
.bar-fill .bar-tip{position:absolute;top:-22px;left:50%;transform:translateX(-50%);font-size:10px;font-weight:600;color:#fff;background:rgba(0,0,0,.6);padding:2px 6px;border-radius:4px;white-space:nowrap;opacity:0;transition:opacity .2s;}
.bar-fill:hover .bar-tip{opacity:1;}
.bar-label{font-size:10px;color:var(--bar-label);text-align:center;}
.bar-val{font-size:11px;font-weight:600;color:var(--text-muted);}

/* ======================== TICKER ======================== */
.ticker-wrap{width:100%;max-width:950px;margin-top:14px;background:var(--ticker-bg);border:1px solid var(--glass-border);border-radius:10px;overflow:hidden;display:flex;align-items:stretch;transition:background .3s;}
.ticker-label{background:var(--primary);color:#fff;font-size:10px;font-weight:700;padding:0 14px;display:flex;align-items:center;gap:6px;white-space:nowrap;letter-spacing:.5px;flex-shrink:0;border-radius:10px 0 0 10px;}
.ticker-track{overflow:hidden;flex:1;height:36px;display:flex;align-items:center;}
.ticker-inner{display:flex;animation:ticker 18s linear infinite;white-space:nowrap;}
.ticker-inner:hover{animation-play-state:paused;}
.ticker-item{padding:0 30px;font-size:12px;color:var(--text-muted);display:flex;align-items:center;gap:8px;}
.ticker-item strong{color:var(--text);}
.ticker-sep{color:var(--glass-border2);}
@keyframes ticker{from{transform:translateX(0)}to{transform:translateX(-50%)}}

/* ======================== FEATURES ======================== */
.features{display:grid;grid-template-columns:repeat(3,1fr);gap:14px;margin-top:14px;width:100%;max-width:950px;}
.feature-card{background:var(--glass-bg2);backdrop-filter:blur(10px);border:1px solid var(--glass-border);padding:22px 18px;border-radius:16px;display:flex;align-items:flex-start;gap:14px;transition:transform .2s,border-color .2s,background .3s;}
.feature-card:hover{transform:translateY(-4px);border-color:rgba(59,130,246,.3);}
.feat-icon-wrap{width:44px;height:44px;border-radius:12px;display:flex;align-items:center;justify-content:center;flex-shrink:0;}
.feature-card h3{font-size:13.5px;margin-bottom:5px;color:var(--text);}
.feature-card p{font-size:12px;color:var(--text-muted);line-height:1.55;}

/* ======================== LOGIN MODAL ======================== */
.modal-overlay{position:fixed;inset:0;background:rgba(0,0,0,.6);backdrop-filter:blur(8px);display:flex;align-items:center;justify-content:center;opacity:0;visibility:hidden;transition:all .3s ease;z-index:2000;padding:20px;}
.modal-overlay.active{opacity:1;visibility:visible;}
.modal-box{
  background:var(--modal-bg);
  border:1px solid var(--modal-border);
  width:100%;max-width:440px;
  border-radius:28px;
  position:relative;
  transform:translateY(24px) scale(.96);
  transition:all .35s cubic-bezier(.34,1.56,.64,1);
  box-shadow:0 32px 64px -12px rgba(0,0,0,.5);
  color:var(--modal-text);
  overflow:hidden;
}
.modal-overlay.active .modal-box{
  transform:none;
  animation:modalSpring .45s cubic-bezier(.34,1.56,.64,1) forwards;
}
@keyframes modalSpring{
  from{transform:translateY(32px) scale(.93);opacity:0;}
  to{transform:none;opacity:1;}
}
.modal-box::before{
  content:'';position:absolute;top:0;left:0;right:0;height:3px;
  background:linear-gradient(90deg,var(--primary),#6366f1,var(--green),var(--primary));
  background-size:200% 100%;
  animation:gradientShift 3s linear infinite;
}
@keyframes gradientShift{
  0%{background-position:0% 0}
  100%{background-position:200% 0}
}
.modal-hero{
  padding:40px 36px 28px;
  text-align:center;
  background:linear-gradient(180deg,rgba(59,130,246,.08) 0%,transparent 100%);
  border-bottom:1px solid var(--glass-border);
}
.modal-fp-anim{
  position:relative;width:72px;height:72px;margin:0 auto 18px;
  display:flex;align-items:center;justify-content:center;
}
.modal-fp-ring{position:absolute;inset:-6px;border-radius:50%;border:1.5px solid rgba(59,130,246,.2);animation:fpRing 2.5s ease-in-out infinite;}
.modal-fp-ring-2{inset:-13px;border-color:rgba(59,130,246,.1);animation-delay:-.6s;}
.modal-fp-icon{
  width:72px;height:72px;
  background:linear-gradient(135deg,rgba(59,130,246,.2),rgba(99,102,241,.2));
  border:1px solid rgba(59,130,246,.3);
  border-radius:20px;display:flex;align-items:center;justify-content:center;
  animation:floatingGlow 3s ease-in-out infinite;
  position:relative;z-index:1;
  transition:transform .3s;
}
.modal-box h2{font-size:22px;font-weight:800;margin-bottom:6px;color:var(--modal-text);letter-spacing:-.3px;}
.modal-box p.subtitle{color:var(--modal-sub);font-size:13px;line-height:1.5;}
.modal-body{padding:24px 36px 32px;}
.alert{background:rgba(239,68,68,.1);color:#f87171;border:1px solid rgba(239,68,68,.2);padding:11px 14px;border-radius:12px;font-size:13px;margin-bottom:18px;text-align:left;display:flex;align-items:center;gap:10px;animation:alertSlide .4s ease both;}
@keyframes alertSlide{from{opacity:0;transform:translateY(-8px)}to{opacity:1;transform:none}}
.input-group{margin-bottom:16px;text-align:left;}
.input-group label{display:block;font-size:11px;font-weight:700;margin-bottom:7px;color:var(--modal-label);text-transform:uppercase;letter-spacing:.6px;}
.input-wrap{position:relative;}
.input-icon{position:absolute;left:14px;top:50%;transform:translateY(-50%);display:flex;align-items:center;pointer-events:none;transition:opacity .2s;opacity:.45;}
.input-group input:focus ~ .input-icon,
.input-wrap:focus-within .input-icon{opacity:.9;}
.input-group input{
  width:100%;padding:13px 14px 13px 44px;
  background:var(--input-bg);border:1.5px solid var(--input-border);
  border-radius:12px;color:var(--modal-text);font-size:14px;font-family:inherit;outline:none;
  transition:all .25s;
  caret-color:var(--primary);
}
.input-group input:focus{
  border-color:var(--primary);
  background:rgba(59,130,246,.05);
  animation:inputBreathe 2s ease-in-out infinite;
}
@keyframes inputBreathe{
  0%,100%{box-shadow:0 0 0 3px rgba(59,130,246,.12);}
  50%{box-shadow:0 0 0 5px rgba(59,130,246,.2),0 0 18px rgba(59,130,246,.12);}
}
.input-group input::placeholder{color:var(--text-darker);}
.input-wrap.state-success input{border-color:#10b981!important;box-shadow:0 0 0 3px rgba(16,185,129,.12)!important;animation:none!important;}
.input-wrap.state-error input{border-color:#ef4444!important;box-shadow:0 0 0 3px rgba(239,68,68,.12)!important;animation:inputShake .4s ease both!important;}
@keyframes inputShake{
  0%,100%{transform:translateX(0);}
  20%{transform:translateX(-6px);}
  40%{transform:translateX(6px);}
  60%{transform:translateX(-4px);}
  80%{transform:translateX(4px);}
}
.input-state-icon{
  position:absolute;right:42px;top:50%;transform:translateY(-50%);
  opacity:0;transition:opacity .25s;pointer-events:none;display:flex;align-items:center;
}
.input-wrap.state-success .input-state-icon{opacity:1;}
.input-wrap.state-error .input-state-icon{opacity:1;}
.pwd-toggle{position:absolute;right:14px;top:50%;transform:translateY(-50%);background:none;border:none;color:var(--text-dim);cursor:pointer;padding:4px;border-radius:6px;transition:.2s;display:flex;align-items:center;}
.pwd-toggle:hover{color:var(--primary);}
.btn-submit{
  width:100%;padding:14px;border:none;
  background:linear-gradient(135deg,var(--primary),#6366f1);
  color:white;border-radius:12px;cursor:pointer;font-weight:700;font-size:15px;
  margin-top:8px;transition:all .3s;font-family:inherit;
  box-shadow:0 4px 16px rgba(59,130,246,.35);
  display:flex;align-items:center;justify-content:center;gap:8px;
  letter-spacing:.2px;position:relative;overflow:hidden;
}
.btn-submit::after{
  content:'';position:absolute;inset:0;
  background:linear-gradient(135deg,rgba(255,255,255,.18),transparent 60%);
  transform:translateX(-110%);transition:transform .45s ease;
}
.btn-submit:hover::after{transform:translateX(0);}
.btn-submit:hover{transform:translateY(-2px);box-shadow:0 8px 28px rgba(59,130,246,.5);}
.btn-submit:active{transform:scale(.97);}
.modal-box.do-shake{animation:modalShake .5s cubic-bezier(.36,.07,.19,.97) both;}
@keyframes modalShake{10%,90%{transform:translateX(-3px);}20%,80%{transform:translateX(4px);}30%,50%,70%{transform:translateX(-5px);}40%,60%{transform:translateX(5px);}}
.modal-particles{position:absolute;top:0;left:0;width:100%;height:100%;pointer-events:none;overflow:hidden;border-radius:28px;z-index:0;}
.particle{position:absolute;border-radius:50%;animation:particleFly .9s ease-out forwards;opacity:0;}
@keyframes particleFly{0%{opacity:1;transform:scale(1) translate(0,0);}100%{opacity:0;transform:scale(0) translate(var(--tx),var(--ty));}}
.modal-fp-icon.do-bounce{animation:lockBounce .6s cubic-bezier(.68,-.55,.27,1.55) both;}
@keyframes lockBounce{0%{transform:scale(.6) rotate(-10deg);}60%{transform:scale(1.15) rotate(5deg);}80%{transform:scale(.95) rotate(-2deg);}100%{transform:scale(1) rotate(0);}}
.modal-footer-note{text-align:center;font-size:11px;color:var(--text-dim);margin-top:14px;}
.close-btn{
  position:absolute;top:16px;right:16px;
  color:var(--text-muted);cursor:pointer;
  background:var(--chip-bg);border:1px solid var(--chip-border);
  width:32px;height:32px;display:flex;align-items:center;justify-content:center;
  border-radius:9px;transition:all .2s;z-index:2;
}
.close-btn:hover{background:rgba(239,68,68,.15);color:#f87171;border-color:rgba(239,68,68,.3);}

/* ======================== TOAST ======================== */
.toast{position:fixed;bottom:28px;left:50%;transform:translateX(-50%) translateY(10px);background:var(--glass-bg);backdrop-filter:blur(12px);color:var(--text);border:1px solid var(--glass-border);padding:11px 20px;border-radius:12px;font-size:13px;z-index:3000;opacity:0;pointer-events:none;transition:all .35s cubic-bezier(.34,1.3,.64,1);white-space:nowrap;box-shadow:0 10px 30px rgba(0,0,0,.3);display:flex;align-items:center;gap:10px;}
.toast.show{opacity:1;transform:translateX(-50%) translateY(0);}
.toast-avatar{width:28px;height:28px;border-radius:8px;display:flex;align-items:center;justify-content:center;font-size:11px;font-weight:700;color:#fff;flex-shrink:0;}

/* ======================== FOOTER ======================== */
.footer{text-align:center;padding:24px 20px 20px;color:var(--footer-text);font-size:12px;border-top:1px solid var(--glass-border);margin-top:auto;transition:color .3s;}
.footer-links{display:flex;justify-content:center;gap:20px;margin-bottom:10px;flex-wrap:wrap;}
.footer-links a{color:var(--footer-text);text-decoration:none;font-size:12px;transition:color .2s;}
.footer-links a:hover{color:var(--primary);}
.footer-sep{color:var(--glass-border2);}
.footer-info{font-size:11px;color:var(--footer-info);margin-top:6px;}

/* ======================== SCROLL TOP & FAB ======================== */
.scroll-top{position:fixed;bottom:24px;right:20px;z-index:500;width:40px;height:40px;border-radius:10px;background:rgba(59,130,246,.2);border:1px solid rgba(59,130,246,.35);color:var(--primary);cursor:pointer;display:none;align-items:center;justify-content:center;transition:all .25s;backdrop-filter:blur(10px);}
.scroll-top.visible{display:flex;}
.scroll-top:hover{background:rgba(59,130,246,.4);transform:translateY(-2px);}
.fab-login{display:none;position:fixed;bottom:20px;right:20px;z-index:500;width:52px;height:52px;border-radius:50%;background:var(--primary);color:#fff;border:none;cursor:pointer;box-shadow:0 4px 18px rgba(59,130,246,.45);align-items:center;justify-content:center;transition:all .2s;}
.fab-login:hover{transform:scale(1.08);}

/* ======================== FADE IN ======================== */
.fade-in{opacity:0;transform:translateY(22px);transition:opacity .55s ease,transform .55s ease;}
.fade-in.visible{opacity:1;transform:none;}

/* ======================== SIDE DECORATIONS ======================== */
.side-deco{position:fixed;top:0;bottom:0;width:calc((100vw - 990px)/2);pointer-events:none;z-index:0;overflow:hidden;}
.side-left{left:0;}.side-right{right:0;}
@media(max-width:1200px){.side-deco{display:none;}}
.ring{position:absolute;border-radius:50%;border:1px solid rgba(59,130,246,.18);animation:ringFloat linear infinite;}
@keyframes ringFloat{0%{transform:translateY(0) scale(1);opacity:0}15%{opacity:1}85%{opacity:1}100%{transform:translateY(-100vh) scale(1.1);opacity:0}}
.scan-line{position:absolute;left:50%;width:1px;background:linear-gradient(to bottom,transparent,rgba(59,130,246,.5),rgba(16,185,129,.3),transparent);animation:scanMove 4s ease-in-out infinite;transform:translateX(-50%);}
@keyframes scanMove{0%,100%{top:10%;height:25%;opacity:.4}50%{top:60%;height:30%;opacity:.9}}
.fdot{position:absolute;border-radius:50%;background:rgba(59,130,246,.35);animation:dotBlink ease-in-out infinite;}
@keyframes dotBlink{0%,100%{opacity:.15;transform:scale(1)}50%{opacity:.7;transform:scale(1.4)}}
.side-label{position:absolute;bottom:30%;left:50%;transform:translateX(-50%) rotate(-90deg);font-size:10px;font-weight:700;letter-spacing:3px;color:rgba(255,255,255,.1);white-space:nowrap;text-transform:uppercase;}
.side-grid{position:absolute;inset:0;background-image:linear-gradient(rgba(59,130,246,.04) 1px,transparent 1px),linear-gradient(90deg,rgba(59,130,246,.04) 1px,transparent 1px);background-size:30px 30px;mask-image:radial-gradient(ellipse 80% 80% at 50% 50%,black 0%,transparent 100%);}
.side-status{position:absolute;top:30%;left:50%;transform:translateX(-50%);display:flex;flex-direction:column;align-items:center;gap:12px;}
.side-status-item{display:flex;flex-direction:column;align-items:center;gap:4px;}
.side-status-dot{width:8px;height:8px;border-radius:50%;animation:chipPulse 2s ease-in-out infinite;}
.side-status-label{font-size:9px;font-weight:600;letter-spacing:1px;text-transform:uppercase;writing-mode:vertical-rl;color:rgba(255,255,255,.25);}
.side-orb{position:absolute;border-radius:50%;filter:blur(40px);animation:orbDrift ease-in-out infinite;}
@keyframes orbDrift{0%,100%{transform:translateY(0) scale(1)}50%{transform:translateY(-30px) scale(1.08)}}
.corner-tl,.corner-br{position:absolute;width:30px;height:30px;}
.corner-tl{top:80px;left:12px;border-top:1px solid rgba(59,130,246,.3);border-left:1px solid rgba(59,130,246,.3);}
.corner-br{bottom:60px;right:12px;border-bottom:1px solid rgba(59,130,246,.3);border-right:1px solid rgba(59,130,246,.3);}
.data-stream{position:absolute;right:18px;top:80px;bottom:60px;width:1px;background:linear-gradient(to bottom,transparent,rgba(59,130,246,.12),transparent);}
.stream-particle{position:absolute;width:3px;height:3px;border-radius:50%;background:var(--primary);right:-1px;animation:streamFall linear infinite;}
@keyframes streamFall{from{top:0;opacity:0}10%{opacity:1}90%{opacity:1}to{top:100%;opacity:0}}

/* ======================== RESPONSIVE ======================== */
@media(max-width:768px){
  .header{padding:12px 16px;}
  .logo-sub,.nav-chip{display:none;}
  .login-btn span{display:none;}
  .main-container{padding:80px 12px 60px;}
  .welcome-box{padding:28px 18px;}
  .content-grid{grid-template-columns:1fr;}
  .stats-grid{grid-template-columns:1fr 1fr;gap:10px;}
  .stat-card h2{font-size:20px;}
  .rate-bar-wrap{flex-direction:column;align-items:flex-start;gap:10px;}
  .dashboard-panels{grid-template-columns:1fr;}
  .panel-tabs{display:flex;gap:8px;}
  .panel-box.hidden-mobile{display:none;}
  .chart-section{padding:16px;}
  .bar-chart{gap:8px;}
  .features{grid-template-columns:1fr;}
  .feature-card{padding:16px 14px;}
  .fab-login{display:flex;}
  .scroll-top{bottom:80px;}
  .ticker-item{padding:0 20px;}
  .result-stats-grid{grid-template-columns:1fr 1fr;}
  .result-profile-card{flex-direction:column;align-items:flex-start;}
  .result-period{text-align:left;}
  .result-alltime{flex-direction:column;align-items:flex-start;gap:8px;}
  .search-btn{padding:13px 14px;min-width:80px;}
  .search-section{padding:18px 14px;}
  .greeting-bar{flex-direction:column;align-items:flex-start;}
  .footer-links{gap:12px;}
  .modal-hero{padding:32px 24px 22px;}
  .modal-body{padding:20px 24px 28px;}
  .seragam-sub{display:none;}
}
@media(max-width:400px){
  .clock-display{font-size:32px;}
  .stats-grid{grid-template-columns:1fr 1fr;}
  .result-stats-grid{grid-template-columns:1fr 1fr;gap:8px;}
  .bar-chart{gap:6px;}
  .bar-label{font-size:9px;}
}
</style>
</head>
<body>

<?php
/* ======================== SVG ICON DEFINITIONS ========================
   Reusable inline SVG icons — clean, crisp, adapts to both themes via CSS
   stroke: var(--icon-stroke) — works in dark & light mode automatically
*/

/* Fingerprint icon */
function svgFingerprint($size=36,$class='icon-primary',$sw=1.5) {
  return '<svg width="'.$size.'" height="'.$size.'" viewBox="0 0 24 24" fill="none" stroke-width="'.$sw.'" stroke-linecap="round" stroke-linejoin="round" class="'.$class.'">
    <path d="M12 10a2 2 0 0 0-2 2v1"/>
    <path d="M10.5 14.5c.5.7 1 1.3 1.5 1.7"/>
    <path d="M9 12a3 3 0 0 0 3 3"/>
    <path d="M8 12a4 4 0 0 0 4 4"/>
    <path d="M7 12a5 5 0 0 0 4.5 5"/>
    <path d="M6 12a6 6 0 0 0 6 6"/>
    <path d="M12 2C8.5 2 5.5 3.8 3.8 6.5"/>
    <path d="M12 2c3.5 0 6.5 1.8 8.2 4.5"/>
    <path d="M3 12a9 9 0 0 0 2 5.6"/>
    <path d="M21 12a9 9 0 0 0-1.5-5"/>
    <path d="M12 8a4 4 0 0 0-4 4"/>
  </svg>';
}

/* Lock icon */
function svgLock($size=28,$class='icon-white',$sw=1.6) {
  return '<svg width="'.$size.'" height="'.$size.'" viewBox="0 0 24 24" fill="none" stroke-width="'.$sw.'" stroke-linecap="round" stroke-linejoin="round" class="'.$class.'">
    <rect x="3" y="11" width="18" height="11" rx="2"/>
    <path d="M7 11V7a5 5 0 0 1 10 0v4"/>
    <circle cx="12" cy="16" r="1" fill="currentColor" stroke="none"/>
  </svg>';
}

/* Dashboard / Chart icon */
function svgDashboard($size=18,$class='icon-white',$sw=1.6) {
  return '<svg width="'.$size.'" height="'.$size.'" viewBox="0 0 24 24" fill="none" stroke-width="'.$sw.'" stroke-linecap="round" stroke-linejoin="round" class="'.$class.'">
    <rect x="3" y="3" width="7" height="8" rx="1.5"/>
    <rect x="14" y="3" width="7" height="5" rx="1.5"/>
    <rect x="14" y="12" width="7" height="9" rx="1.5"/>
    <rect x="3" y="15" width="7" height="6" rx="1.5"/>
  </svg>';
}

/* Logout / Arrow left icon */
function svgLogout($size=18,$class='icon-white',$sw=1.6) {
  return '<svg width="'.$size.'" height="'.$size.'" viewBox="0 0 24 24" fill="none" stroke-width="'.$sw.'" stroke-linecap="round" stroke-linejoin="round" class="'.$class.'">
    <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/>
    <polyline points="16 17 21 12 16 7"/>
    <line x1="21" y1="12" x2="9" y2="12"/>
  </svg>';
}

/* Sun icon */
function svgSun($size=18,$class='icon-stroke',$sw=1.6) {
  return '<svg width="'.$size.'" height="'.$size.'" viewBox="0 0 24 24" fill="none" stroke-width="'.$sw.'" stroke-linecap="round" stroke-linejoin="round" class="'.$class.'">
    <circle cx="12" cy="12" r="5"/>
    <line x1="12" y1="1" x2="12" y2="3"/>
    <line x1="12" y1="21" x2="12" y2="23"/>
    <line x1="4.22" y1="4.22" x2="5.64" y2="5.64"/>
    <line x1="18.36" y1="18.36" x2="19.78" y2="19.78"/>
    <line x1="1" y1="12" x2="3" y2="12"/>
    <line x1="21" y1="12" x2="23" y2="12"/>
    <line x1="4.22" y1="19.78" x2="5.64" y2="18.36"/>
    <line x1="18.36" y1="5.64" x2="19.78" y2="4.22"/>
  </svg>';
}

/* Moon icon */
function svgMoon($size=18,$class='icon-stroke',$sw=1.6) {
  return '<svg width="'.$size.'" height="'.$size.'" viewBox="0 0 24 24" fill="none" stroke-width="'.$sw.'" stroke-linecap="round" stroke-linejoin="round" class="'.$class.'">
    <path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"/>
  </svg>';
}

/* Broadcast / Radio icon (for announce) */
function svgBroadcast($size=14,$class='icon-white',$sw=1.6) {
  return '<svg width="'.$size.'" height="'.$size.'" viewBox="0 0 24 24" fill="none" stroke-width="'.$sw.'" stroke-linecap="round" stroke-linejoin="round" class="'.$class.'">
    <path d="M2 16.1A5 5 0 0 1 5.9 20M2 12.05A9 9 0 0 1 9.95 20"/>
    <path d="M2 8A13 13 0 0 1 13.93 20"/>
    <circle cx="2" cy="20" r="1" fill="currentColor" stroke="none"/>
    <line x1="22" y1="2" x2="22" y2="22"/>
    <line x1="18" y1="6" x2="18" y2="22"/>
    <line x1="14" y1="10" x2="14" y2="22"/>
  </svg>';
}

/* Bell / Warning icon */
function svgBell($size=14,$class='icon-orange',$sw=1.6) {
  return '<svg width="'.$size.'" height="'.$size.'" viewBox="0 0 24 24" fill="none" stroke-width="'.$sw.'" stroke-linecap="round" stroke-linejoin="round" class="'.$class.'">
    <path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/>
    <path d="M13.73 21a2 2 0 0 1-3.46 0"/>
  </svg>';
}

/* Shirt / Uniform icon */
function svgShirt($size=15,$class='icon-stroke',$sw=1.6) {
  return '<svg width="'.$size.'" height="'.$size.'" viewBox="0 0 24 24" fill="none" stroke-width="'.$sw.'" stroke-linecap="round" stroke-linejoin="round" class="'.$class.'">
    <path d="M20.38 3.46 16 2a4 4 0 0 1-8 0L3.62 3.46a2 2 0 0 0-1.34 2.23l.58 3.57a1 1 0 0 0 .99.84H6v10c0 1.1.9 2 2 2h8a2 2 0 0 0 2-2V10h2.15a1 1 0 0 0 .99-.84l.58-3.57a2 2 0 0 0-1.34-2.23z"/>
  </svg>';
}

/* Lightning / Fast icon */
function svgLightning($size=20,$class='icon-orange',$sw=1.6) {
  return '<svg width="'.$size.'" height="'.$size.'" viewBox="0 0 24 24" fill="none" stroke-width="'.$sw.'" stroke-linecap="round" stroke-linejoin="round" class="'.$class.'">
    <polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2"/>
  </svg>';
}

/* Accuracy / Target icon */
function svgTarget($size=20,$class='icon-green',$sw=1.6) {
  return '<svg width="'.$size.'" height="'.$size.'" viewBox="0 0 24 24" fill="none" stroke-width="'.$sw.'" stroke-linecap="round" stroke-linejoin="round" class="'.$class.'">
    <circle cx="12" cy="12" r="10"/>
    <circle cx="12" cy="12" r="6"/>
    <circle cx="12" cy="12" r="2"/>
  </svg>';
}

/* Shield / Security icon */
function svgShield($size=20,$class='icon-primary',$sw=1.6) {
  return '<svg width="'.$size.'" height="'.$size.'" viewBox="0 0 24 24" fill="none" stroke-width="'.$sw.'" stroke-linecap="round" stroke-linejoin="round" class="'.$class.'">
    <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/>
    <polyline points="9 12 11 14 15 10"/>
  </svg>';
}

/* Info circle icon */
function svgInfo($size=16,$class='icon-primary',$sw=1.6) {
  return '<svg width="'.$size.'" height="'.$size.'" viewBox="0 0 24 24" fill="none" stroke-width="'.$sw.'" stroke-linecap="round" stroke-linejoin="round" class="'.$class.'">
    <circle cx="12" cy="12" r="10"/>
    <line x1="12" y1="16" x2="12" y2="12"/>
    <line x1="12" y1="8" x2="12.01" y2="8"/>
  </svg>';
}

/* Check icon */
function svgCheck($size=13,$class='icon-green',$sw=2) {
  return '<svg width="'.$size.'" height="'.$size.'" viewBox="0 0 24 24" fill="none" stroke-width="'.$sw.'" stroke-linecap="round" stroke-linejoin="round" class="'.$class.'">
    <polyline points="20 6 9 17 4 12"/>
  </svg>';
}

/* User icon */
function svgUser($size=16,$class='icon-stroke',$sw=1.6) {
  return '<svg width="'.$size.'" height="'.$size.'" viewBox="0 0 24 24" fill="none" stroke-width="'.$sw.'" stroke-linecap="round" stroke-linejoin="round" class="'.$class.'">
    <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/>
    <circle cx="12" cy="7" r="4"/>
  </svg>';
}

/* Key icon */
function svgKey($size=16,$class='icon-stroke',$sw=1.6) {
  return '<svg width="'.$size.'" height="'.$size.'" viewBox="0 0 24 24" fill="none" stroke-width="'.$sw.'" stroke-linecap="round" stroke-linejoin="round" class="'.$class.'">
    <circle cx="7.5" cy="15.5" r="5.5"/>
    <path d="M21 2l-9.6 9.6"/>
    <path d="M15.5 7.5l3 3L22 7l-3-3"/>
  </svg>';
}

/* Eye icon */
function svgEye($size=16,$class='icon-stroke-muted',$sw=1.6) {
  return '<svg width="'.$size.'" height="'.$size.'" viewBox="0 0 24 24" fill="none" stroke-width="'.$sw.'" stroke-linecap="round" stroke-linejoin="round" class="'.$class.'">
    <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/>
    <circle cx="12" cy="12" r="3"/>
  </svg>';
}

/* Eye-off icon */
function svgEyeOff($size=16,$class='icon-stroke-muted',$sw=1.6) {
  return '<svg width="'.$size.'" height="'.$size.'" viewBox="0 0 24 24" fill="none" stroke-width="'.$sw.'" stroke-linecap="round" stroke-linejoin="round" class="'.$class.'">
    <path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94"/>
    <path d="M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19"/>
    <line x1="1" y1="1" x2="23" y2="23"/>
  </svg>';
}

/* Search icon */
function svgSearch($size=16,$class='icon-stroke',$sw=1.6) {
  return '<svg width="'.$size.'" height="'.$size.'" viewBox="0 0 24 24" fill="none" stroke-width="'.$sw.'" stroke-linecap="round" stroke-linejoin="round" class="'.$class.'">
    <circle cx="11" cy="11" r="8"/>
    <line x1="21" y1="21" x2="16.65" y2="16.65"/>
  </svg>';
}

/* Arrow right icon */
function svgArrowRight($size=14,$class='icon-white',$sw=2) {
  return '<svg width="'.$size.'" height="'.$size.'" viewBox="0 0 24 24" fill="none" stroke-width="'.$sw.'" stroke-linecap="round" stroke-linejoin="round" class="'.$class.'">
    <line x1="5" y1="12" x2="19" y2="12"/>
    <polyline points="12 5 19 12 12 19"/>
  </svg>';
}

/* Chart bar icon */
function svgBarChart($size=16,$class='icon-primary',$sw=1.6) {
  return '<svg width="'.$size.'" height="'.$size.'" viewBox="0 0 24 24" fill="none" stroke-width="'.$sw.'" stroke-linecap="round" stroke-linejoin="round" class="'.$class.'">
    <line x1="12" y1="20" x2="12" y2="10"/>
    <line x1="18" y1="20" x2="18" y2="4"/>
    <line x1="6" y1="20" x2="6" y2="16"/>
  </svg>';
}

/* Clipboard / Record icon */
function svgClipboard($size=20,$class='icon-primary',$sw=1.6) {
  return '<svg width="'.$size.'" height="'.$size.'" viewBox="0 0 24 24" fill="none" stroke-width="'.$sw.'" stroke-linecap="round" stroke-linejoin="round" class="'.$class.'">
    <path d="M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2"/>
    <rect x="8" y="2" width="8" height="4" rx="1"/>
    <line x1="9" y1="12" x2="15" y2="12"/>
    <line x1="9" y1="16" x2="13" y2="16"/>
  </svg>';
}

/* User check / Hadir icon */
function svgUserCheck($size=20,$class='icon-green',$sw=1.6) {
  return '<svg width="'.$size.'" height="'.$size.'" viewBox="0 0 24 24" fill="none" stroke-width="'.$sw.'" stroke-linecap="round" stroke-linejoin="round" class="'.$class.'">
    <path d="M16 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/>
    <circle cx="8.5" cy="7" r="4"/>
    <polyline points="17 11 19 13 23 9"/>
  </svg>';
}

/* Hospital / Sakit icon */
function svgHospital($size=20,$class='icon-sky',$sw=1.6) {
  return '<svg width="'.$size.'" height="'.$size.'" viewBox="0 0 24 24" fill="none" stroke-width="'.$sw.'" stroke-linecap="round" stroke-linejoin="round" class="'.$class.'">
    <path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/>
    <path d="M12 8v8M8 12h8"/>
  </svg>';
}

/* Alert triangle / Alfa icon */
function svgAlertTriangle($size=20,$class='icon-red',$sw=1.6) {
  return '<svg width="'.$size.'" height="'.$size.'" viewBox="0 0 24 24" fill="none" stroke-width="'.$sw.'" stroke-linecap="round" stroke-linejoin="round" class="'.$class.'">
    <path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/>
    <line x1="12" y1="9" x2="12" y2="13"/>
    <line x1="12" y1="17" x2="12.01" y2="17"/>
  </svg>';
}

/* Wifi / IoT icon */
function svgWifi($size=24,$class='icon-primary',$sw=1.6) {
  return '<svg width="'.$size.'" height="'.$size.'" viewBox="0 0 24 24" fill="none" stroke-width="'.$sw.'" stroke-linecap="round" stroke-linejoin="round" class="'.$class.'">
    <path d="M5 12.55a11 11 0 0 1 14.08 0"/>
    <path d="M1.42 9a16 16 0 0 1 21.16 0"/>
    <path d="M8.53 16.11a6 6 0 0 1 6.95 0"/>
    <circle cx="12" cy="20" r="1" fill="currentColor" stroke="none"/>
  </svg>';
}

/* X / Close icon */
function svgX($size=14,$class='icon-stroke',$sw=2) {
  return '<svg width="'.$size.'" height="'.$size.'" viewBox="0 0 24 24" fill="none" stroke-width="'.$sw.'" stroke-linecap="round" stroke-linejoin="round" class="'.$class.'">
    <line x1="18" y1="6" x2="6" y2="18"/>
    <line x1="6" y1="6" x2="18" y2="18"/>
  </svg>';
}

/* Arrow up / Scroll top */
function svgArrowUp($size=18,$class='icon-primary',$sw=2) {
  return '<svg width="'.$size.'" height="'.$size.'" viewBox="0 0 24 24" fill="none" stroke-width="'.$sw.'" stroke-linecap="round" stroke-linejoin="round" class="'.$class.'">
    <line x1="12" y1="19" x2="12" y2="5"/>
    <polyline points="5 12 12 5 19 12"/>
  </svg>';
}

/* Live / Activity icon */
function svgActivity($size=14,$class='icon-red',$sw=1.8) {
  return '<svg width="'.$size.'" height="'.$size.'" viewBox="0 0 24 24" fill="none" stroke-width="'.$sw.'" stroke-linecap="round" stroke-linejoin="round" class="'.$class.'">
    <polyline points="22 12 18 12 15 21 9 3 6 12 2 12"/>
  </svg>';
}

/* Empty box icon */
function svgEmptyBox($size=38,$class='icon-stroke-muted',$sw=1.3) {
  return '<svg width="'.$size.'" height="'.$size.'" viewBox="0 0 24 24" fill="none" stroke-width="'.$sw.'" stroke-linecap="round" stroke-linejoin="round" class="'.$class.'">
    <path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"/>
    <polyline points="3.27 6.96 12 12.01 20.73 6.96"/>
    <line x1="12" y1="22.08" x2="12" y2="12"/>
  </svg>';
}

/* Party / Celebration icon */
function svgParty($size=38,$class='icon-green',$sw=1.3) {
  return '<svg width="'.$size.'" height="'.$size.'" viewBox="0 0 24 24" fill="none" stroke-width="'.$sw.'" stroke-linecap="round" stroke-linejoin="round" class="'.$class.'">
    <path d="M5.8 11.3 2 22l10.7-3.79"/>
    <path d="M4 3h.01"/>
    <path d="M22 8h.01"/>
    <path d="M15 2h.01"/>
    <path d="M22 20h.01"/>
    <path d="m22 2-2.24.75a2.9 2.9 0 0 0-1.96 3.12 2.9 2.9 0 0 1-2.44 3.16L9 9.5l4.02 4.02 4.56-6.56A2.9 2.9 0 0 1 21 4.5a2.9 2.9 0 0 0 3.12-1.96L22 2z"/>
    <path d="m13.04 12.96-2.55 2.55a2 2 0 0 1-2.92-.08 2 2 0 0 0-2.92-.08L2 22"/>
  </svg>';
}

/* Warning icon for alert */
function svgWarning($size=18,$class='icon-red',$sw=1.6) {
  return svgAlertTriangle($size,$class,$sw);
}

/* Scan / Fingerprint small */
function svgFingerprintSmall($size=22,$class='icon-primary',$sw=1.4) {
  return svgFingerprint($size,$class,$sw);
}

/* Stats/Trending icon */
function svgTrending($size=16,$class='icon-green',$sw=1.6) {
  return '<svg width="'.$size.'" height="'.$size.'" viewBox="0 0 24 24" fill="none" stroke-width="'.$sw.'" stroke-linecap="round" stroke-linejoin="round" class="'.$class.'">
    <polyline points="23 6 13.5 15.5 8.5 10.5 1 18"/>
    <polyline points="17 6 23 6 23 12"/>
  </svg>';
}

/* Calendar icon */
function svgCalendar($size=16,$class='icon-primary',$sw=1.6) {
  return '<svg width="'.$size.'" height="'.$size.'" viewBox="0 0 24 24" fill="none" stroke-width="'.$sw.'" stroke-linecap="round" stroke-linejoin="round" class="'.$class.'">
    <rect x="3" y="4" width="18" height="18" rx="2"/>
    <line x1="16" y1="2" x2="16" y2="6"/>
    <line x1="8" y1="2" x2="8" y2="6"/>
    <line x1="3" y1="10" x2="21" y2="10"/>
  </svg>';
}

/* Clock icon */
function svgClock($size=16,$class='icon-stroke-muted',$sw=1.6) {
  return '<svg width="'.$size.'" height="'.$size.'" viewBox="0 0 24 24" fill="none" stroke-width="'.$sw.'" stroke-linecap="round" stroke-linejoin="round" class="'.$class.'">
    <circle cx="12" cy="12" r="10"/>
    <polyline points="12 6 12 12 16 14"/>
  </svg>';
}

/* Check circle icon */
function svgCheckCircle($size=16,$class='icon-green',$sw=1.6) {
  return '<svg width="'.$size.'" height="'.$size.'" viewBox="0 0 24 24" fill="none" stroke-width="'.$sw.'" stroke-linecap="round" stroke-linejoin="round" class="'.$class.'">
    <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/>
    <polyline points="22 4 12 14.01 9 11.01"/>
  </svg>';
}

/* X Circle icon */
function svgXCircle($size=16,$class='icon-red',$sw=1.6) {
  return '<svg width="'.$size.'" height="'.$size.'" viewBox="0 0 24 24" fill="none" stroke-width="'.$sw.'" stroke-linecap="round" stroke-linejoin="round" class="'.$class.'">
    <circle cx="12" cy="12" r="10"/>
    <line x1="15" y1="9" x2="9" y2="15"/>
    <line x1="9" y1="9" x2="15" y2="15"/>
  </svg>';
}
?>

<div id="page-transition"></div>
<div class="bg-layer"></div>

<!-- SIDE DECORATIONS -->
<div class="side-deco side-left">
  <div class="side-grid"></div>
  <div class="side-orb" style="width:180px;height:180px;background:rgba(59,130,246,.07);top:20%;left:-40px;animation-duration:8s;"></div>
  <div class="side-orb" style="width:120px;height:120px;background:rgba(16,185,129,.05);top:60%;left:10px;animation-duration:12s;animation-delay:-4s;"></div>
  <div class="ring" style="width:60px;height:60px;left:15%;bottom:-60px;animation-duration:14s;"></div>
  <div class="ring" style="width:40px;height:40px;left:55%;bottom:-60px;animation-duration:18s;animation-delay:-5s;border-color:rgba(16,185,129,.2)"></div>
  <div class="ring" style="width:80px;height:80px;left:30%;bottom:-80px;animation-duration:20s;animation-delay:-10s;border-color:rgba(59,130,246,.12)"></div>
  <div class="fdot" style="width:5px;height:5px;top:25%;left:20%;animation-duration:3s;"></div>
  <div class="fdot" style="width:4px;height:4px;top:45%;left:70%;animation-duration:4s;animation-delay:-1s;background:rgba(16,185,129,.5)"></div>
  <div class="fdot" style="width:6px;height:6px;top:65%;left:35%;animation-duration:3.5s;animation-delay:-2s;"></div>
  <div class="scan-line" style="left:40%;animation-delay:-1s;"></div>
  <div class="corner-tl"></div><div class="corner-br"></div>
  <div class="side-label">Sistem Presensi • SMKN 2 Yogyakarta</div>
</div>
<div class="side-deco side-right">
  <div class="side-grid"></div>
  <div class="side-orb" style="width:160px;height:160px;background:rgba(16,185,129,.06);top:30%;right:-30px;animation-duration:10s;animation-delay:-3s;"></div>
  <div class="side-orb" style="width:100px;height:100px;background:rgba(59,130,246,.06);top:65%;right:20px;animation-duration:14s;"></div>
  <div class="data-stream">
    <div class="stream-particle" style="animation-duration:2.5s;"></div>
    <div class="stream-particle" style="animation-duration:3.2s;animation-delay:-1s;background:#10b981"></div>
    <div class="stream-particle" style="animation-duration:4s;animation-delay:-2.2s;"></div>
  </div>
  <div class="ring" style="width:50px;height:50px;right:20%;bottom:-50px;animation-duration:15s;animation-delay:-3s;border-color:rgba(16,185,129,.2)"></div>
  <div class="ring" style="width:70px;height:70px;right:50%;bottom:-70px;animation-duration:19s;animation-delay:-8s;"></div>
  <div class="fdot" style="width:5px;height:5px;top:30%;left:25%;animation-duration:3.5s;animation-delay:-.5s;background:rgba(16,185,129,.5)"></div>
  <div class="fdot" style="width:4px;height:4px;top:50%;left:60%;animation-duration:4.5s;animation-delay:-1.5s;"></div>
  <div class="scan-line" style="left:60%;animation-delay:-2s;animation-duration:5s;"></div>
  <div class="side-status">
    <div class="side-status-item"><div class="side-status-dot" style="background:#10b981;box-shadow:0 0 6px rgba(16,185,129,.6);"></div><div class="side-status-label">Online</div></div>
    <div class="side-status-item"><div class="side-status-dot" style="background:#3b82f6;box-shadow:0 0 6px rgba(59,130,246,.6);animation-delay:-.8s;"></div><div class="side-status-label">IoT</div></div>
    <div class="side-status-item"><div class="side-status-dot" style="background:#a855f7;box-shadow:0 0 6px rgba(168,85,247,.6);animation-delay:-1.6s;"></div><div class="side-status-label">Sync</div></div>
  </div>
  <div style="position:absolute;top:80px;right:12px;width:30px;height:30px;border-top:1px solid rgba(59,130,246,.3);border-right:1px solid rgba(59,130,246,.3);"></div>
  <div style="position:absolute;bottom:60px;left:12px;width:30px;height:30px;border-bottom:1px solid rgba(59,130,246,.3);border-left:1px solid rgba(59,130,246,.3);"></div>
  <div class="side-label">IoT Fingerprint Hub • Real-Time</div>
</div>

<!-- NAVBAR -->
<header class="header" id="navbar">
  <div class="logo-area">
    <img src="Gambar1.png" alt="Logo" onerror="this.style.display='none'">
    <div class="logo">Sistem Presensi<span class="logo-sub">SMKN 2 Yogyakarta</span></div>
  </div>
  <div class="nav-chip">
    <div class="chip-dot"></div>
    <span><?= htmlspecialchars($nav_chip) ?></span>
  </div>
  <div class="btn-nav-group">
    <button class="theme-toggle" id="themeToggle" onclick="toggleTheme()" title="Ganti tema">
      <span id="themeIcon"><?= svgMoon(18,'icon-stroke') ?></span>
    </button>
    <?php if(!isset($_SESSION['admin'])): ?>
      <button class="login-btn" onclick="openModal()">
        <?= svgLock(16,'icon-white') ?>
        <span>Login Admin</span>
      </button>
    <?php else: ?>
      <a href="dashboard.php" class="login-btn dashboard-btn">
        <?= svgDashboard(16,'icon-white') ?>
        <span>Dashboard</span>
      </a>
      <a href="index.php?logout=true" class="login-btn logout-btn">
        <?= svgLogout(16,'icon-white') ?>
        <span>Logout</span>
      </a>
    <?php endif; ?>
  </div>
</header>

<main class="main-container">

  <!-- GREETING BAR -->
  <div class="greeting-bar fade-in">
    <div class="greeting-left">
      <div class="greeting-icon-wrap" id="greetingIconWrap" style="background:<?= $greeting_bg ?>">
        <?= $greeting_icon ?>
      </div>
      <div>
        <div class="greeting-text"><?= $sapaan ?>, <span>Selamat Datang!</span></div>
        <div class="greeting-sub" id="greetingSub">Silakan gunakan sensor fingerprint di lobi untuk Presensi.</div>
      </div>
    </div>
    <div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap;">
      <?php if($warning_bel): ?>
      <div class="bel-warning">
        <div class="bel-dot"></div>
        <?= svgBell(14,'icon-orange') ?>
        Waktu masuk hampir habis!
      </div>
      <?php endif; ?>
      <!-- SERAGAM CHIP -->
      <div class="seragam-chip" id="seragamChip"
           style="background:<?= $seragam['bg'] ?>;border-color:<?= $seragam['color'] ?>33;color:<?= $seragam['color'] ?>">
        <?= svgShirt(15,'icon-stroke',1.8) ?>
        <div class="seragam-label">
          <span class="seragam-main"><?= $seragam['label'] ?></span>
          <span class="seragam-sub"><?= date('l') ?></span>
        </div>
        <div class="seragam-tooltip" id="seragamTooltip"><?= $seragam['hint'] ?></div>
      </div>
    </div>
  </div>

  <!-- ANNOUNCEMENT BAR -->
  <div class="announce-bar fade-in">
    <div class="announce-tag">
      <?= svgBroadcast(13,'icon-white') ?>
      INFO
    </div>
    <div class="announce-track">
      <div class="announce-inner">
        <span class="announce-text"><?= $pengumuman_str ?></span>
        <span class="announce-text"><?= $pengumuman_str ?></span>
      </div>
    </div>
  </div>

  <!-- WELCOME BOX -->
  <div class="welcome-box fade-in">
    <div class="status-badge">
      <?= svgActivity(10,'icon-white',2) ?>
      <?= $badge_text ?>
    </div>
    <div class="fp-wrap">
      <div class="fp-ring fp-ring-3"></div>
      <div class="fp-ring fp-ring-2"></div>
      <div class="fp-ring"></div>
      <div class="fp-icon-wrap">
        <?= svgFingerprint(38,'icon-primary',1.4) ?>
      </div>
    </div>
    <div class="clock-display" id="jam">00:00:00</div>
    <div class="date-display" id="tanggal">Memuat tanggal...</div>
    <h1>Fingerprint IoT Hub</h1>
    <div class="content-grid">
      <div class="left-col">
        <div class="highlight-container">
          <span class="highlight-badge">
            <?= svgLightning(11,'icon-orange') ?>
            Instan
          </span>
          <span class="highlight-badge">
            <?= svgTarget(11,'icon-green') ?>
            Akurat
          </span>
          <span class="highlight-badge">
            <?= svgShield(11,'icon-primary') ?>
            Aman
          </span>
        </div>
        <p class="desc-text">Portal presensi cerdas berbasis Internet of Things. Sistem ini terintegrasi langsung dengan database sekolah untuk merekam kehadiran secara real-time dan mencegah kecurangan.</p>
        <p class="desc-text">Gunakan perangkat pemindai yang tersedia di lobi sekolah. Pastikan koneksi WiFi aktif agar data Anda langsung sinkron dengan sistem manajemen presensi.</p>
      </div>
      <div class="right-col">
        <div class="info-box">
          <h4>
            <?= svgInfo(16,'icon-primary') ?>
            Panduan Presensi
          </h4>
          <ul class="instruction-list">
            <li><span class="instr-check"><?= svgCheck(13,'icon-green',2) ?></span>Pastikan jari bersih dan tidak basah.</li>
            <li><span class="instr-check"><?= svgCheck(13,'icon-green',2) ?></span>Letakkan jari terdaftar di tengah sensor.</li>
            <li><span class="instr-check"><?= svgCheck(13,'icon-green',2) ?></span>Tahan 1–2 detik hingga terdengar "Beep".</li>
            <li><span class="instr-check"><?= svgCheck(13,'icon-green',2) ?></span>Pastikan nama muncul di layar alat.</li>
            <li><span class="instr-check"><?= svgCheck(13,'icon-green',2) ?></span>Cek riwayat kehadiran di tabel Live Scan di bawah.</li>
          </ul>
        </div>
      </div>
    </div>
  </div>

  <!-- RATE BAR -->
  <div class="rate-bar-wrap fade-in">
    <div class="rate-label"><strong><?= $persen_hadir ?>%</strong>Tingkat Kehadiran</div>
    <div style="flex:1">
      <div style="display:flex;justify-content:space-between;font-size:10px;color:var(--text-dim);margin-bottom:6px;"><span>Hari ini</span><span><?= $jml_hadir ?> / <?= $total_siswa ?> siswa</span></div>
      <div class="rate-track"><div class="rate-fill" id="rateFill" data-pct="<?= $persen_hadir ?>"></div></div>
    </div>
    <div class="rate-segments">
      <div class="rate-seg"><div class="rate-dot" style="background:#10b981"></div><?= $jml_tepat ?> Tepat</div>
      <div class="rate-seg"><div class="rate-dot" style="background:#f59e0b"></div><?= $jml_telat ?> Telat</div>
      <div class="rate-seg"><div class="rate-dot" style="background:#0ea5e9"></div><?= $jml_sakit ?> Sakit</div>
      <div class="rate-seg"><div class="rate-dot" style="background:#a855f7"></div><?= $jml_izin ?> Izin</div>
      <div class="rate-seg"><div class="rate-dot" style="background:#ef4444"></div><?= $jml_alfa ?> Alfa</div>
    </div>
  </div>

  <!-- STATS -->
  <div class="stats-grid fade-in">
    <div class="stat-card card-total" onclick="showToast('primary','<?= $total_absen ?> record absensi hari ini','#3b82f6')">
      <div class="stat-icon-wrap" style="background:rgba(59,130,246,.12);"><?= svgClipboard(20,'icon-primary') ?></div>
      <h3>Total Record</h3>
      <h2 class="count-up" data-target="<?= $total_absen ?>"><?= $total_absen ?></h2>
    </div>
    <div class="stat-card card-hadir" onclick="showToast('green','<?= $jml_tepat ?> tepat waktu · <?= $jml_telat ?> terlambat','#10b981')">
      <div class="stat-icon-wrap" style="background:rgba(16,185,129,.12);"><?= svgUserCheck(20,'icon-green') ?></div>
      <h3>Hadir / Telat</h3>
      <h2 class="count-up" data-target="<?= $jml_tepat ?>"><?= $jml_tepat ?></h2>
      <span style="font-size:13px;color:#ef4444">/ <?= $jml_telat ?></span>
    </div>
    <div class="stat-card card-izin" onclick="showToast('sky','<?= $jml_sakit ?> sakit · <?= $jml_izin ?> izin','#0ea5e9')">
      <div class="stat-icon-wrap" style="background:rgba(14,165,233,.12);"><?= svgHospital(20,'icon-sky') ?></div>
      <h3>Sakit / Izin</h3>
      <h2><?= $jml_sakit ?> <span style="font-size:14px;color:#38bdf8">/ <?= $jml_izin ?></span></h2>
    </div>
    <div class="stat-card card-alfa" onclick="showToast('red','<?= $jml_alfa ?> siswa tidak hadir tanpa keterangan','#ef4444')">
      <div class="stat-icon-wrap" style="background:rgba(239,68,68,.12);"><?= svgAlertTriangle(20,'icon-red') ?></div>
      <h3>Total Alfa</h3>
      <h2 class="count-up" style="color:#ef4444" data-target="<?= $jml_alfa ?>"><?= $jml_alfa ?></h2>
    </div>
  </div>

  <!-- TICKER -->
  <div class="ticker-wrap fade-in">
    <div class="ticker-label">
      <?= svgActivity(11,'icon-white',2) ?>
      LIVE
    </div>
    <div class="ticker-track">
      <div class="ticker-inner">
        <?php
        $tk=mysqli_query($koneksi,"SELECT u.nama,u.kelas,a.keterangan,a.waktu FROM absensi a JOIN users u ON a.id_finger=u.finger_id WHERE a.tanggal='$tgl_hari_ini' ORDER BY a.waktu DESC LIMIT 8");
        $ti="";
        if(mysqli_num_rows($tk)>0){ while($t=mysqli_fetch_array($tk)) $ti.="<span class='ticker-item'><strong>{$t['nama']}</strong> ({$t['kelas']}) — {$t['keterangan']} <span class='ticker-sep'>·</span> {$t['waktu']}</span>"; }
        else { $ti="<span class='ticker-item'>Belum ada aktivitas scan hari ini. Silakan gunakan perangkat fingerprint di lobi.</span>"; }
        echo $ti.$ti;
        ?>
      </div>
    </div>
  </div>

  <!-- PANELS -->
  <div style="width:100%;max-width:950px;margin-top:14px;">
    <div class="panel-tabs">
      <button class="tab-btn active" onclick="switchTab('live',this)">
        <?= svgActivity(12,'icon-stroke',1.8) ?>
        Riwayat Scan
      </button>
      <button class="tab-btn" onclick="switchTab('absen',this)">
        <?= svgUser(12,'icon-stroke',1.8) ?>
        Belum Hadir
      </button>
    </div>
    <div class="dashboard-panels">
      <div class="panel-box fade-in" id="panel-live">
        <div class="panel-head">
          <h3>Riwayat Scan Terakhir</h3>
          <span class="live-indicator">
            <div class="live-dot"></div>
            Live
          </span>
        </div>
        <div id="skeleton-live">
          <?php for($i=0;$i<5;$i++): ?>
          <div class="skeleton-row"><div class="skeleton skeleton-circle"></div><div style="flex:1;display:flex;gap:8px;align-items:center;"><div class="skeleton skeleton-line" style="width:40px"></div><div class="skeleton skeleton-line" style="width:100px"></div><div class="skeleton skeleton-line" style="width:50px"></div><div class="skeleton skeleton-badge" style="margin-left:auto"></div></div></div>
          <?php endfor; ?>
        </div>
        <div class="table-wrapper" id="table-live" style="display:none">
          <table class="table-dark">
            <thead><tr><th>Nama Siswa</th><th>Kelas</th><th style="text-align:right">Status</th></tr></thead>
            <tbody>
            <?php if(mysqli_num_rows($query_live)>0):
              $isFirst=true;
              while($row=mysqli_fetch_array($query_live)):
                $ac=['#3b82f6','#10b981','#f59e0b','#a855f7','#0ea5e9','#ef4444','#06b6d4','#84cc16'];
                $col=$ac[abs(crc32($row['nama']))%count($ac)];
                $ini=mb_strtoupper(mb_substr($row['nama'],0,1));
                $bmap=['Tepat Waktu'=>'badge-tepat','Terlambat'=>'badge-telat','Sakit'=>'badge-sakit','Izin'=>'badge-izin'];
                $bcls=$bmap[$row['keterangan']]??'badge-alfa';
            ?>
              <tr class="<?= $isFirst?'row-newest':'' ?>">
                <td data-label="Nama"><div class="td-name"><span class="avatar" style="background:<?= $col ?>"><?= $ini ?></span><span class="text-bold"><?= $row['nama'] ?></span></div></td>
                <td data-label="Kelas"><?= $row['kelas'] ?></td>
                <td data-label="Status" style="text-align:right">
                  <span class="<?= $bcls ?>"><?= $row['keterangan'] ?></span>
                </td>
              </tr>
            <?php $isFirst=false; endwhile; else: ?>
              <tr><td colspan="4"><div class="empty-state">
                <div class="empty-state-icon"><?= svgEmptyBox(38,'icon-stroke-muted',1.3) ?></div>
                <div class="empty-state-text">Belum ada data scan hari ini.<br>Silakan tempelkan jari di sensor lobi.</div>
              </div></td></tr>
            <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>

      <div class="panel-box fade-in hidden-mobile" id="panel-absen">
        <div class="panel-head">
          <h3>Monitor Belum Hadir</h3>
          <span style="font-size:11px;color:var(--text-dim)"><?= date('d/m/Y') ?></span>
        </div>
        <div id="skeleton-absen">
          <?php for($i=0;$i<5;$i++): ?>
          <div class="skeleton-row"><div class="skeleton skeleton-circle"></div><div style="flex:1;display:flex;gap:8px;align-items:center;"><div class="skeleton skeleton-line" style="width:120px"></div><div class="skeleton skeleton-line" style="width:60px;margin-left:auto"></div></div></div>
          <?php endfor; ?>
        </div>
        <div class="table-wrapper" id="table-absen" style="display:none">
          <table class="table-dark">
            <thead><tr><th>Nama Siswa</th><th>Kelas</th></tr></thead>
            <tbody>
            <?php if(mysqli_num_rows($query_absen)>0):
              while($row2=mysqli_fetch_array($query_absen)):
                $ac2=['#3b82f6','#10b981','#f59e0b','#a855f7','#0ea5e9','#ef4444'];
                $c2=$ac2[abs(crc32($row2['nama']))%count($ac2)];
                $i2=mb_strtoupper(mb_substr($row2['nama'],0,1));
            ?>
              <tr>
                <td data-label="Nama"><div class="td-name"><span class="avatar" style="background:<?= $c2 ?>"><?= $i2 ?></span><span class="text-bold"><?= $row2['nama'] ?></span></div></td>
                <td data-label="Kelas"><?= $row2['kelas'] ?></td>
              </tr>
            <?php endwhile; else: ?>
              <tr><td colspan="2"><div class="empty-state">
                <div class="empty-state-icon"><?= svgParty(38,'icon-green',1.3) ?></div>
                <div class="empty-state-text">Semua siswa sudah presensi hari ini!<br>Kehadiran 100%.</div>
              </div></td></tr>
            <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>

  <!-- STUDENT SEARCH -->
  <div class="search-section fade-in" id="cariAbsensi">
    <div class="search-header">
      <div class="search-header-left">
        <div class="search-icon-wrap"><?= svgSearch(22,'icon-primary',1.8) ?></div>
        <div><h3>Cek Presensi Saya</h3><p>Cari dengan NIS atau Nama untuk melihat rekap kehadiranmu</p></div>
      </div>
      <span class="search-badge-month"><?= date("F Y") ?></span>
    </div>
    <form method="GET" action="#cariAbsensi" class="search-form-wrap" autocomplete="off" id="searchForm">
      <div class="search-input-group">
        <span class="search-prefix-icon"><?= svgUser(16,'icon-stroke',1.6) ?></span>
        <div class="autocomplete-wrap">
          <input type="text" name="keyword_siswa" id="searchSiswa" class="search-input" placeholder="Ketik NIS atau Nama Siswa..." value="<?= htmlspecialchars($search_query_val) ?>" required>
          <div class="ac-dropdown" id="acDropdown"></div>
        </div>
        <button type="submit" name="cari_siswa" class="search-btn" id="searchBtn">
          <span class="btn-text"><?= svgSearch(14,'icon-white',2) ?> Cari</span>
          <div class="btn-spinner"></div>
        </button>
      </div>
      <p class="search-hint">Contoh: ketik <strong>1234567</strong> (NIS) atau <strong>Ahmad</strong> (nama)</p>
    </form>
    <?php if($search_error): ?>
    <div class="search-error-box">
      <?= svgWarning(18,'icon-red') ?>
      <span><?= htmlspecialchars($search_error) ?></span>
    </div>
    <?php endif; ?>
    <?php if($search_result):
      $s=$search_result['siswa']; $sb=$search_result['stat_bulan'];
      $sa=$search_result['stat_all']; $nb=$search_result['nama_bulan']; $rw=$search_result['riwayat'];
      $tepat_b=(int)($sb['tepat']??0); $telat_b=(int)($sb['terlambat']??0);
      $sakit_b=(int)($sb['sakit']??0); $izin_b=(int)($sb['izin']??0); $alfa_b=(int)($sb['alfa']??0);
      $total_b=(int)($sb['total']??0); $hadir_b=$tepat_b+$telat_b+$sakit_b+$izin_b;
      $hari_s=max($total_b,1); $pct_s=round(($hadir_b/$hari_s)*100);
    ?>
    <div class="search-result-wrap">
      <div class="result-profile-card">
        <div class="result-avatar"><?= mb_strtoupper(mb_substr($s['nama'],0,1)) ?></div>
        <div class="result-profile-info">
          <div class="result-name"><?= htmlspecialchars($s['nama']) ?></div>
          <div class="result-meta">
            <span class="result-chip">Kelas <?= htmlspecialchars($s['kelas']??'-') ?></span>
            <?php if(!empty($s['nis'])): ?><span class="result-chip">NIS <?= htmlspecialchars($s['nis']) ?></span><?php endif; ?>
            <span class="result-chip chip-<?= ($alfa_b==0)?'good':(($alfa_b<=2)?'warn':'bad') ?>"><?= ($alfa_b==0)?'Kehadiran Baik':(($alfa_b<=2)?'Perlu Perhatian':'Sering Alfa') ?></span>
          </div>
        </div>
        <div class="result-period"><span class="period-label">Periode</span><span class="period-val"><?= $nb ?></span></div>
      </div>
      <div class="result-stat-label">Rekap Bulan Ini — <?= $nb ?></div>
      <div class="result-stats-grid">
        <div class="rs-card rs-hadir">
          <div class="rs-icon"><?= svgCheckCircle(22,'icon-green',1.6) ?></div>
          <div class="rs-val"><?= $hadir_b ?></div>
          <div class="rs-label">Hari Hadir</div>
          <div class="rs-sub"><?= $tepat_b ?> tepat · <?= $telat_b ?> terlambat</div>
        </div>
        <div class="rs-card rs-alfa">
          <div class="rs-icon"><?= svgXCircle(22,'icon-red',1.6) ?></div>
          <div class="rs-val" style="<?= $alfa_b>2?'color:#ef4444':'' ?>"><?= $alfa_b ?></div>
          <div class="rs-label">Hari Alfa</div>
          <div class="rs-sub">Tanpa keterangan</div>
        </div>
        <div class="rs-card rs-sakit">
          <div class="rs-icon"><?= svgHospital(22,'icon-sky',1.6) ?></div>
          <div class="rs-val"><?= $sakit_b ?></div>
          <div class="rs-label">Hari Sakit</div>
          <div class="rs-sub">Ada surat dokter</div>
        </div>
        <div class="rs-card rs-izin">
          <div class="rs-icon"><?= svgClipboard(22,'icon-purple',1.6) ?></div>
          <div class="rs-val"><?= $izin_b ?></div>
          <div class="rs-label">Hari Izin</div>
          <div class="rs-sub">Ada keterangan</div>
        </div>
      </div>
      <div class="result-progress-wrap">
        <div class="rp-label"><span>Tingkat Kehadiran Bulan Ini</span><span class="rp-pct" style="color:<?= $pct_s>=80?'#10b981':($pct_s>=60?'#f59e0b':'#ef4444') ?>"><?= $pct_s ?>%</span></div>
        <div class="rp-track"><div class="rp-fill" style="width:<?= $pct_s ?>%;background:<?= $pct_s>=80?'linear-gradient(90deg,#10b981,#34d399)':($pct_s>=60?'linear-gradient(90deg,#f59e0b,#fbbf24)':'linear-gradient(90deg,#ef4444,#f87171)') ?>"></div></div>
        <div class="rp-legend"><span><?= $hadir_b ?> hari hadir dari <?= $hari_s ?> hari tercatat</span>
          <?php if($pct_s>=80): ?><span style="color:#10b981">Kehadiran sangat baik!</span>
          <?php elseif($pct_s>=60): ?><span style="color:#f59e0b">Perlu ditingkatkan</span>
          <?php else: ?><span style="color:#ef4444">Kehadiran rendah, segera konsultasi</span>
          <?php endif; ?>
        </div>
      </div>
      <div class="result-history-label">Riwayat Scan Bulan Ini (6 Terakhir)</div>
      <div class="result-history-list">
        <?php
        $hid=['Sunday'=>'Minggu','Monday'=>'Senin','Tuesday'=>'Selasa','Wednesday'=>'Rabu','Thursday'=>'Kamis','Friday'=>'Jumat','Saturday'=>'Sabtu'];
        $bmap=['Tepat Waktu'=>['class'=>'badge-tepat'],'Terlambat'=>['class'=>'badge-telat'],'Sakit'=>['class'=>'badge-sakit'],'Izin'=>['class'=>'badge-izin'],'Alfa'=>['class'=>'badge-alfa']];
        if(mysqli_num_rows($rw)>0): while($r=mysqli_fetch_assoc($rw)):
          $k=$r['keterangan']; $b=$bmap[$k]??['class'=>'badge-alfa'];
          $hen=date("l",strtotime($r['tanggal']));
        ?>
          <div class="history-item">
            <div class="hi-date"><span class="hi-day"><?= $hid[$hen]??$hen ?></span><span class="hi-tgl"><?= date("d M",strtotime($r['tanggal'])) ?></span></div>
            <?= svgClock(14,'icon-stroke-muted',1.5) ?>
            <div class="hi-time"><?= $r['waktu'] ?></div>
            <div class="hi-badge"><span class="<?= $b['class'] ?>"><?= $k ?></span></div>
          </div>
        <?php endwhile; else: ?>
          <div class="empty-state" style="padding:20px 0">
            <div class="empty-state-icon"><?= svgCalendar(38,'icon-stroke-muted') ?></div>
            <div class="empty-state-text">Belum ada data presensi bulan ini.</div>
          </div>
        <?php endif; ?>
      </div>
      <div class="result-alltime">
        <span class="alltime-label">Total Keseluruhan:</span>
        <span class="alltime-item" style="color:#10b981"><?= svgCheckCircle(14,'icon-green',1.8) ?> <?= (int)$sa['tepat'] ?> Tepat</span>
        <span class="alltime-item" style="color:#f59e0b"><?= svgClock(14,'icon-orange',1.8) ?> <?= (int)$sa['terlambat'] ?> Terlambat</span>
        <span class="alltime-item" style="color:#0ea5e9"><?= svgHospital(14,'icon-sky',1.8) ?> <?= (int)$sa['sakit'] ?> Sakit</span>
        <span class="alltime-item" style="color:#a855f7"><?= svgClipboard(14,'icon-purple',1.8) ?> <?= (int)$sa['izin'] ?> Izin</span>
        <span class="alltime-item" style="color:#ef4444"><?= svgXCircle(14,'icon-red',1.8) ?> <?= (int)$sa['alfa'] ?> Alfa</span>
      </div>
    </div>
    <?php endif; ?>
  </div>

  <!-- BAR CHART -->
  <div class="chart-section fade-in">
    <div class="chart-header">
      <div class="chart-header-left">
        <?= svgBarChart(16,'icon-primary') ?>
        <h3>Komposisi Kehadiran Hari Ini</h3>
      </div>
      <span class="chart-meta"><?= date('d M Y') ?></span>
    </div>
    <?php $max=max($jml_tepat,$jml_telat,$jml_sakit,$jml_izin,$jml_alfa,1);
    $bars=[['label'=>'Tepat','val'=>$jml_tepat,'color'=>'#10b981'],['label'=>'Terlambat','val'=>$jml_telat,'color'=>'#f59e0b'],['label'=>'Sakit','val'=>$jml_sakit,'color'=>'#0ea5e9'],['label'=>'Izin','val'=>$jml_izin,'color'=>'#a855f7'],['label'=>'Alfa','val'=>$jml_alfa,'color'=>'#ef4444']]; ?>
    <div class="bar-chart">
      <?php foreach($bars as $b): $pct=$max>0?round(($b['val']/$max)*72):3; ?>
      <div class="bar-item">
        <div class="bar-val"><?= $b['val'] ?></div>
        <div class="bar-fill" style="background:<?= $b['color'] ?>;height:<?= max($pct,3) ?>px" data-h="<?= max($pct,3) ?>"><div class="bar-tip"><?= $b['label'] ?>: <?= $b['val'] ?></div></div>
        <div class="bar-label"><?= $b['label'] ?></div>
      </div>
      <?php endforeach; ?>
    </div>
  </div>

  <!-- FEATURES -->
  <div class="features fade-in">
    <div class="feature-card">
      <div class="feat-icon-wrap" style="background:rgba(245,158,11,.12);">
        <?= svgLightning(24,'icon-orange') ?>
      </div>
      <div><h3>Real-Time Data</h3><p>Data presensi masuk ke server hitungan detik setelah jari dipindai.</p></div>
    </div>
    <div class="feature-card">
      <div class="feat-icon-wrap" style="background:rgba(16,185,129,.12);">
        <?= svgTarget(24,'icon-green') ?>
      </div>
      <div><h3>Akurasi Tinggi</h3><p>Mencegah titip absen menggunakan validasi biometrik sidik jari.</p></div>
    </div>
    <div class="feature-card">
      <div class="feat-icon-wrap" style="background:rgba(59,130,246,.12);">
        <?= svgWifi(24,'icon-primary') ?>
      </div>
      <div><h3>Terintegrasi IoT</h3><p>Mesin pemindai langsung terhubung dengan jaringan internet sekolah.</p></div>
    </div>
  </div>

</main>

<!-- MODAL LOGIN -->
<div class="modal-overlay <?= $show_modal?'active':'' ?>" id="loginModal">
  <div class="modal-box" id="modalBox">
    <div class="modal-particles" id="modalParticles"></div>
    <button class="close-btn" onclick="closeModal()"><?= svgX(13,'icon-stroke',2) ?></button>
    <div class="modal-hero">
      <div class="modal-fp-anim">
        <div class="modal-fp-ring modal-fp-ring-2"></div>
        <div class="modal-fp-ring"></div>
        <div class="modal-fp-icon" id="modalIcon">
          <?= svgLock(32,'icon-primary',1.6) ?>
        </div>
      </div>
      <h2>Akses Admin</h2>
      <p class="subtitle">Masukkan kredensial Anda untuk mengakses<br>panel manajemen presensi.</p>
    </div>
    <div class="modal-body">
      <?php if($pesan_error): ?>
      <div class="alert">
        <?= svgWarning(18,'icon-red') ?>
        <span><?= $pesan_error ?></span>
      </div>
      <?php endif; ?>
      <form method="POST" id="loginForm">
        <div class="input-group">
          <label>Username / Email</label>
          <div class="input-wrap" id="wrapUser">
            <span class="input-icon"><?= svgUser(16,'icon-stroke',1.6) ?></span>
            <span class="input-state-icon" id="iconUser"></span>
            <input type="text" name="identifier" id="inputUser" placeholder="Masukkan username atau email" required autocomplete="username">
            <button type="button" style="display:none"></button>
          </div>
        </div>
        <div class="input-group">
          <label>Password</label>
          <div class="input-wrap" id="wrapPwd">
            <span class="input-icon"><?= svgKey(16,'icon-stroke',1.6) ?></span>
            <span class="input-state-icon" id="iconPwd"></span>
            <input type="password" name="password" id="pwdInput" placeholder="••••••••" required autocomplete="current-password">
            <button type="button" class="pwd-toggle" id="pwdToggle" onclick="togglePwd()">
              <span id="eyeIcon"><?= svgEye(16,'icon-stroke-muted') ?></span>
            </button>
          </div>
        </div>
        <button type="submit" name="login" class="btn-submit" id="btnSubmit">
          <?= svgLock(16,'icon-white') ?>
          Masuk ke Dashboard
        </button>
      </form>
      <div class="modal-footer-note">Sistem presensi SMKN 2 Yogyakarta &nbsp;&middot;&nbsp; <?= date('Y') ?></div>
    </div>
  </div>
</div>

<!-- FOOTER -->
<footer class="footer">
  <div class="footer-links">
    <a href="#">Beranda</a>
    <span class="footer-sep">•</span>
    <a href="#cariAbsensi">Cek Presensi</a>
    <span class="footer-sep">•</span>
    <?php if(isset($_SESSION['admin'])): ?><a href="dashboard.php">Dashboard Admin</a><span class="footer-sep">•</span><?php endif; ?>
    <a href="https://www.smkn2jogja.sch.id" target="_blank" rel="noopener">Website Sekolah</a>
  </div>
  <div>&copy; <?= date("Y") ?> SMK Negeri 2 Yogyakarta — Sistem Presensi Fingerprint IoT</div>
  <div class="footer-info">Jl. AM Sangaji No.47, Jetis, Yogyakarta &nbsp;|&nbsp; (0274) 513490</div>
</footer>

<?php if(!isset($_SESSION['admin'])): ?>
<button class="fab-login" onclick="openModal()">
  <?= svgLock(22,'icon-white') ?>
</button>
<?php endif; ?>
<button class="scroll-top" id="scrollTopBtn" onclick="window.scrollTo({top:0,behavior:'smooth'})">
  <?= svgArrowUp(18,'icon-primary',2) ?>
</button>
<div class="toast" id="toast"></div>

<script>
const SISWA_DATA  = <?= json_encode($siswa_list, JSON_UNESCAPED_UNICODE) ?>;
const LATEST_SCAN = <?= $latest_scan ? json_encode($latest_scan, JSON_UNESCAPED_UNICODE) : 'null' ?>;

/* ======================== SVG ICON STRINGS (for JS) ======================== */
const SVG = {
  sun: `<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" class="icon-stroke"><circle cx="12" cy="12" r="5"/><line x1="12" y1="1" x2="12" y2="3"/><line x1="12" y1="21" x2="12" y2="23"/><line x1="4.22" y1="4.22" x2="5.64" y2="5.64"/><line x1="18.36" y1="18.36" x2="19.78" y2="19.78"/><line x1="1" y1="12" x2="3" y2="12"/><line x1="21" y1="12" x2="23" y2="12"/><line x1="4.22" y1="19.78" x2="5.64" y2="18.36"/><line x1="18.36" y1="5.64" x2="19.78" y2="4.22"/></svg>`,
  moon: `<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" class="icon-stroke"><path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"/></svg>`,
  eye: `<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" class="icon-stroke-muted"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>`,
  eyeOff: `<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" class="icon-stroke-muted"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94"/><path d="M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19"/><line x1="1" y1="1" x2="23" y2="23"/></svg>`,
  checkGreen: `<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="icon-green"><polyline points="20 6 9 17 4 12"/></svg>`,
  xRed: `<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="icon-red"><circle cx="12" cy="12" r="10"/><line x1="15" y1="9" x2="9" y2="15"/><line x1="9" y1="9" x2="15" y2="15"/></svg>`,
  fingerprint: `<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" class="icon-primary"><path d="M12 10a2 2 0 0 0-2 2v1"/><path d="M10.5 14.5c.5.7 1 1.3 1.5 1.7"/><path d="M9 12a3 3 0 0 0 3 3"/><path d="M8 12a4 4 0 0 0 4 4"/><path d="M7 12a5 5 0 0 0 4.5 5"/><path d="M6 12a6 6 0 0 0 6 6"/><path d="M12 2C8.5 2 5.5 3.8 3.8 6.5"/><path d="M12 2c3.5 0 6.5 1.8 8.2 4.5"/><path d="M3 12a9 9 0 0 0 2 5.6"/><path d="M21 12a9 9 0 0 0-1.5-5"/><path d="M12 8a4 4 0 0 0-4 4"/></svg>`, // Keep fingerprint for other uses if needed
  sun: `<svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="icon-orange"><circle cx="12" cy="12" r="5"/><line x1="12" y1="1" x2="12" y2="3"/><line x1="12" y1="21" x2="12" y2="23"/><line x1="4.22" y1="4.22" x2="5.64" y2="5.64"/><line x1="18.36" y1="18.36" x2="19.78" y2="19.78"/><line x1="1" y1="12" x2="3" y2="12"/><line x1="21" y1="12" x2="23" y2="12"/><line x1="4.22" y1="19.78" x2="5.64" y2="18.36"/><line x1="18.36" y1="5.64" x2="19.78" y2="4.22"/></svg>`,
  sunSky: `<svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="icon-sky"><circle cx="12" cy="12" r="5"/><line x1="12" y1="1" x2="12" y2="3"/><line x1="12" y1="21" x2="12" y2="23"/><line x1="4.22" y1="4.22" x2="5.64" y2="5.64"/><line x1="18.36" y1="18.36" x2="19.78" y2="19.78"/><line x1="1" y1="12" x2="3" y2="12"/><line x1="21" y1="12" x2="23" y2="12"/><line x1="4.22" y1="19.78" x2="5.64" y2="18.36"/><line x1="18.36" y1="5.64" x2="19.78" y2="4.22"/></svg>`,
  moonPurple: `<svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="icon-purple"><path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"/></svg>`,
};

/* ======================== THEME ======================== */
const themeBtn = document.getElementById('themeToggle');
const themeIcon = document.getElementById('themeIcon');
const html = document.documentElement;
function applyTheme(t) {
  html.setAttribute('data-theme', t);
  themeIcon.innerHTML = t === 'dark' ? SVG.moon : SVG.sun;
  localStorage.setItem('theme', t);
}
applyTheme(localStorage.getItem('theme') || 'dark');
function toggleTheme() { applyTheme(html.getAttribute('data-theme') === 'dark' ? 'light' : 'dark'); }

/* ======================== GREETING ICON (changes by time) ======================== */
function updateGreetingIcon() {
  const h = new Date().getHours();
  const wrap = document.getElementById('greetingIconWrap');
  if (!wrap) return;
  if (h < 10) { wrap.innerHTML = SVG.sun; wrap.style.background = 'rgba(245,158,11,.2)'; }
  else if (h < 15) { wrap.innerHTML = SVG.sun; wrap.style.background = 'rgba(245,158,11,.2)'; }
  else if (h < 18) { wrap.innerHTML = SVG.sunSky; wrap.style.background = 'rgba(14,165,233,.2)'; }
  else { wrap.innerHTML = SVG.moonPurple; wrap.style.background = 'rgba(168,85,247,.2)'; }
}
updateGreetingIcon();

/* ======================== SKELETON REVEAL ======================== */
window.addEventListener('load', () => {
  setTimeout(() => {
    ['live', 'absen'].forEach(id => {
      const sk = document.getElementById('skeleton-' + id), tb = document.getElementById('table-' + id);
      if (!sk || !tb) return;
      sk.style.transition = 'opacity .3s'; sk.style.opacity = '0';
      setTimeout(() => { sk.style.display = 'none'; tb.style.display = 'block'; tb.style.opacity = '0'; tb.style.transition = 'opacity .4s'; requestAnimationFrame(() => tb.style.opacity = '1'); }, 300);
    });
  }, 600);
});

/* ======================== CLOCK ======================== */
function tick() {
  const n = new Date();
  document.getElementById('jam').textContent = n.toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit', second: '2-digit', hour12: false }).replace(/\./g, ':');
  document.getElementById('tanggal').textContent = n.toLocaleDateString('id-ID', { weekday: 'long', year: 'numeric', month: 'long', day: 'numeric' });
  const h = n.getHours(), m = n.getMinutes(), sub = document.getElementById('greetingSub'), txt = document.querySelector('.greeting-text');
  if(m === 0 && n.getSeconds() === 0) updateGreetingIcon();
  let sapa = "Malam";
  if (h < 10) sapa = "Pagi";
  else if (h < 15) sapa = "Siang";
  else if (h < 18) sapa = "Sore";
  if (txt) txt.innerHTML = `Selamat ${sapa}, <span>Selamat Datang!</span>`;
  if (sub) {
    if (h === 6 && m >= 45 || h === 7 && m < 15) sub.textContent = 'Waktu masuk hampir habis! Segera tempelkan jari Anda.';
    else if (h < 7) sub.textContent = 'Sekolah belum mulai. Scan tersedia mulai pukul 05:00.';
    else if (h < 8) sub.textContent = 'Jam masuk — Segera scan jari Anda di lobi!';
    else if (h >= 12 && h < 13) sub.textContent = 'Jam istirahat siang. Sistem tetap aktif.';
    else sub.textContent = 'Silakan gunakan sensor fingerprint di lobi untuk absensi.';
  }
}
setInterval(tick, 1000); tick();

/* ======================== NAVBAR SCROLL ======================== */
window.addEventListener('scroll', () => {
  document.getElementById('navbar').classList.toggle('scrolled', window.scrollY > 30);
  document.getElementById('scrollTopBtn').classList.toggle('visible', window.scrollY > 300);
});

/* ======================== SERAGAM TOOLTIP — FIXED POSITION ======================== */
(function() {
  const chip = document.getElementById('seragamChip');
  const tip = document.getElementById('seragamTooltip');
  if (!chip || !tip) return;
  chip.addEventListener('mouseenter', () => {
    const r = chip.getBoundingClientRect();
    tip.style.top = (r.bottom + 8) + 'px';
    tip.style.right = (window.innerWidth - r.right) + 'px';
    tip.style.left = 'auto';
    tip.style.bottom = 'auto';
  });
})();

/* ======================== PAGE TRANSITION ======================== */
document.querySelectorAll('a[href]:not([target="_blank"]):not([href^="#"]):not([href*="logout"])').forEach(a => {
  a.addEventListener('click', function(e) {
    e.preventDefault();
    const href = this.getAttribute('href'), ov = document.getElementById('page-transition');
    ov.style.animation = 'none'; ov.style.opacity = '1'; ov.style.pointerEvents = 'all';
    setTimeout(() => { window.location.href = href; }, 320);
  });
});

/* ======================== PARTICLES ======================== */
function spawnParticles(container, count = 12) {
  const colors = ['#3b82f6', '#6366f1', '#10b981', '#f59e0b', '#a855f7', '#0ea5e9'];
  for (let i = 0; i < count; i++) {
    const p = document.createElement('div'); p.className = 'particle';
    const size = Math.random() * 8 + 4;
    const angle = Math.random() * 360, dist = Math.random() * 90 + 40;
    const tx = Math.cos(angle * Math.PI / 180) * dist, ty = Math.sin(angle * Math.PI / 180) * dist;
    p.style.cssText = `width:${size}px;height:${size}px;background:${colors[i % colors.length]};left:50%;top:28%;--tx:${tx}px;--ty:${ty}px;margin-left:-${size / 2}px;animation-delay:${Math.random() * .12}s;animation-duration:${Math.random() * .4 + .7}s;`;
    container.appendChild(p);
    setTimeout(() => p.remove(), 1100);
  }
}

/* ======================== MODAL ======================== */
const modal = document.getElementById('loginModal');
const modalBox = document.getElementById('modalBox');
const modalIcon = document.getElementById('modalIcon');
const particles = document.getElementById('modalParticles');

function openModal() {
  modal.classList.add('active');
  document.body.style.overflow = 'hidden';
  modalIcon.classList.remove('do-bounce');
  void modalIcon.offsetWidth;
  modalIcon.classList.add('do-bounce');
  setTimeout(() => modalIcon.classList.remove('do-bounce'), 700);
  setTimeout(() => spawnParticles(particles, 10), 180);
  startTypingPlaceholder();
}
function closeModal() { modal.classList.remove('active'); document.body.style.overflow = ''; stopTypingPlaceholder(); }
modal.addEventListener('click', e => { if (e.target === modal) closeModal(); });
document.addEventListener('keydown', e => { if (e.key === 'Escape') closeModal(); });

document.addEventListener('DOMContentLoaded', () => {
  const alertEl = document.querySelector('.modal-box .alert');
  if (alertEl) {
    document.getElementById('loginModal').classList.add('active');
    document.body.style.overflow = 'hidden';
    setTimeout(() => {
      modalBox.classList.add('do-shake');
      setTimeout(() => modalBox.classList.remove('do-shake'), 600);
      ['wrapUser', 'wrapPwd'].forEach(id => {
        const w = document.getElementById(id); if (!w) return;
        w.classList.add('state-error');
        document.getElementById(id === 'wrapUser' ? 'iconUser' : 'iconPwd').innerHTML = SVG.xRed;
        setTimeout(() => w.classList.remove('state-error'), 700);
      });
    }, 480);
  }
});

/* ======================== TYPING PLACEHOLDER ======================== */
let typingTimer = null, typingActive = false;
function startTypingPlaceholder() {
  const inp = document.getElementById('inputUser');
  if (!inp || inp.value) return;
  const hints = ['admin123', 'email@sekolah.id', 'username Anda'];
  let hi = 0, ci = 0, erasing = false;
  typingActive = true;
  function step() {
    if (!typingActive) return;
    if (document.activeElement === inp) { typingTimer = setTimeout(step, 400); return; }
    const cur = hints[hi];
    if (!erasing) {
      ci++;
      inp.placeholder = 'Masukkan ' + cur.slice(0, ci) + (ci < cur.length ? '|' : '');
      if (ci >= cur.length) { erasing = true; typingTimer = setTimeout(step, 1400); return; }
    } else {
      ci--;
      inp.placeholder = 'Masukkan ' + (ci > 0 ? cur.slice(0, ci) + '|' : 'username atau email...');
      if (ci <= 0) { erasing = false; hi = (hi + 1) % hints.length; typingTimer = setTimeout(step, 500); return; }
    }
    typingTimer = setTimeout(step, erasing ? 40 : 85);
  }
  typingTimer = setTimeout(step, 600);
}
function stopTypingPlaceholder() {
  typingActive = false; clearTimeout(typingTimer);
  const inp = document.getElementById('inputUser');
  if (inp) inp.placeholder = 'Masukkan username atau email';
}

/* ======================== INPUT VALIDATION ======================== */
[['inputUser', 'wrapUser', 'iconUser'], ['pwdInput', 'wrapPwd', 'iconPwd']].forEach(([inputId, wrapId, iconId]) => {
  const inp = document.getElementById(inputId);
  const wrap = document.getElementById(wrapId);
  const icon = document.getElementById(iconId);
  if (!inp || !wrap) return;
  inp.addEventListener('blur', () => {
    wrap.classList.remove('state-success', 'state-error');
    if (inp.value.trim().length > 0) { wrap.classList.add('state-success'); if (icon) icon.innerHTML = SVG.checkGreen; }
  });
  inp.addEventListener('focus', () => { wrap.classList.remove('state-success', 'state-error'); if (icon) icon.innerHTML = ''; });
});

/* ======================== PASSWORD TOGGLE ======================== */
function togglePwd() {
  const inp = document.getElementById('pwdInput');
  inp.type = inp.type === 'password' ? 'text' : 'password';
  document.getElementById('eyeIcon').innerHTML = inp.type === 'password' ? SVG.eye : SVG.eyeOff;
}

/* ======================== SUBMIT LOADING ======================== */
document.getElementById('loginForm').addEventListener('submit', function() {
  const btn = document.getElementById('btnSubmit');
  btn.innerHTML = `<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="icon-white" style="animation:spin .7s linear infinite"><path d="M21 12a9 9 0 1 1-6.219-8.56"/></svg> Memverifikasi...`;
  btn.disabled = true; btn.style.opacity = '.85';
});

/* ======================== TOAST ======================== */
let toastTimer;
function showToast(type, msg, color = '#3b82f6') {
  const t = document.getElementById('toast');
  const iconMap = {
    primary: `<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="icon-white"><path d="M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2"/><rect x="8" y="2" width="8" height="4" rx="1"/></svg>`,
    green:   `<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="icon-white"><polyline points="20 6 9 17 4 12"/></svg>`,
    sky:     `<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="icon-white"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><path d="M12 8v8M8 12h8"/></svg>`,
    red:     `<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="icon-white"><path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/></svg>`,
  };
  const ic = iconMap[type] || iconMap.primary;
  t.innerHTML = `<span class="toast-avatar" style="background:${color}">${ic}</span><span>${msg}</span>`;
  t.classList.add('show'); clearTimeout(toastTimer);
  toastTimer = setTimeout(() => t.classList.remove('show'), 3500);
}
if (LATEST_SCAN) {
  setTimeout(() => {
    const c = { 'Tepat Waktu': '#10b981', 'Terlambat': '#f59e0b', 'Sakit': '#0ea5e9', 'Izin': '#a855f7', 'Alfa': '#ef4444' };
    const tMap = { 'Tepat Waktu': 'green', 'Terlambat': 'red', 'Sakit': 'sky', 'Izin': 'primary', 'Alfa': 'red' };
    showToast(tMap[LATEST_SCAN.keterangan] || 'primary', `${LATEST_SCAN.nama} (${LATEST_SCAN.kelas}) — ${LATEST_SCAN.keterangan} ${LATEST_SCAN.waktu}`, c[LATEST_SCAN.keterangan] || '#3b82f6');
  }, 1800);
}

/* ======================== RIPPLE ======================== */
document.querySelectorAll('.stat-card').forEach(card => {
  card.addEventListener('click', function(e) {
    const r = document.createElement('span'), rect = this.getBoundingClientRect(), size = Math.max(rect.width, rect.height);
    r.className = 'ripple';
    r.style.cssText = `width:${size}px;height:${size}px;left:${e.clientX - rect.left - size / 2}px;top:${e.clientY - rect.top - size / 2}px`;
    this.appendChild(r); setTimeout(() => r.remove(), 600);
  });
});

/* ======================== FADE IN ======================== */
const obs = new IntersectionObserver(entries => {
  entries.forEach((e, i) => { if (e.isIntersecting) { setTimeout(() => e.target.classList.add('visible'), i * 80); obs.unobserve(e.target); } });
}, { threshold: .1 });
document.querySelectorAll('.fade-in').forEach(el => obs.observe(el));

/* ======================== COUNT UP ======================== */
const cObs = new IntersectionObserver(entries => {
  entries.forEach(e => {
    if (!e.isIntersecting) return;
    const el = e.target, t = +el.dataset.target; if (!t) { el.textContent = '0'; return; }
    let s, dur = 900;
    const run = ts => { if (!s) s = ts; const p = Math.min((ts - s) / dur, 1); el.textContent = Math.round(p * t); p < 1 ? requestAnimationFrame(run) : el.textContent = t; };
    requestAnimationFrame(run); cObs.unobserve(el);
  });
}, { threshold: .2 });
document.querySelectorAll('.count-up').forEach(c => cObs.observe(c));

/* ======================== RATE BAR & CHART ======================== */
const barObs = new IntersectionObserver(entries => {
  entries.forEach(e => { if (!e.isIntersecting) return; setTimeout(() => e.target.style.width = e.target.dataset.pct + '%', 200); barObs.unobserve(e.target); });
}, { threshold: .3 });
const rf = document.getElementById('rateFill'); if (rf) barObs.observe(rf);

const chartObs = new IntersectionObserver(entries => {
  entries.forEach(e => {
    if (!e.isIntersecting) return;
    e.target.querySelectorAll('.bar-fill').forEach((b, i) => { b.style.height = '3px'; setTimeout(() => { b.style.height = b.dataset.h + 'px'; }, i * 80); });
    chartObs.unobserve(e.target);
  });
}, { threshold: .3 });
const cs = document.querySelector('.chart-section'); if (cs) chartObs.observe(cs);

/* ======================== TABS ======================== */
function switchTab(tab, btn) {
  document.querySelectorAll('.tab-btn').forEach(b => b.classList.remove('active'));
  btn.classList.add('active');
  if (tab === 'live') { document.getElementById('panel-live').classList.remove('hidden-mobile'); document.getElementById('panel-absen').classList.add('hidden-mobile'); }
  else { document.getElementById('panel-absen').classList.remove('hidden-mobile'); document.getElementById('panel-live').classList.add('hidden-mobile'); }
}

/* ======================== AUTOCOMPLETE ======================== */
const searchInput = document.getElementById('searchSiswa');
const acDropdown = document.getElementById('acDropdown');
let acActive = -1;
const aColors = ['#3b82f6', '#10b981', '#f59e0b', '#a855f7', '#0ea5e9', '#ef4444', '#06b6d4', '#84cc16'];
const getColor = name => aColors[Math.abs(name.split('').reduce((a, c) => a + c.charCodeAt(0), 0)) % aColors.length];

searchInput.addEventListener('input', function() {
  const val = this.value.trim().toLowerCase(); acDropdown.innerHTML = ''; acActive = -1;
  if (val.length < 2) { acDropdown.classList.remove('open'); return; }
  const hits = SISWA_DATA.filter(s => s.nama.toLowerCase().includes(val) || s.nis.toLowerCase().includes(val)).slice(0, 8);
  if (!hits.length) { acDropdown.classList.remove('open'); return; }
  hits.forEach(s => {
    const color = getColor(s.nama), div = document.createElement('div'); div.className = 'ac-item';
    div.innerHTML = `<span class="ac-avatar" style="background:${color}">${s.nama.charAt(0).toUpperCase()}</span><div><div class="ac-name">${s.nama}</div><div class="ac-meta">NIS: ${s.nis} · ${s.kelas}</div></div>`;
    div.addEventListener('click', () => { searchInput.value = s.nis; acDropdown.classList.remove('open'); document.getElementById('searchForm').submit(); });
    acDropdown.appendChild(div);
  });
  acDropdown.classList.add('open');
});
searchInput.addEventListener('keydown', function(e) {
  const items = acDropdown.querySelectorAll('.ac-item');
  if (e.key === 'ArrowDown') { acActive = Math.min(acActive + 1, items.length - 1); items.forEach((it, i) => it.classList.toggle('active', i === acActive)); }
  else if (e.key === 'ArrowUp') { acActive = Math.max(acActive - 1, 0); items.forEach((it, i) => it.classList.toggle('active', i === acActive)); }
  else if (e.key === 'Enter' && acActive >= 0) { e.preventDefault(); items[acActive].click(); }
  else if (e.key === 'Escape') { acDropdown.classList.remove('open'); }
});
document.addEventListener('click', e => { if (!e.target.closest('.search-input-group')) acDropdown.classList.remove('open'); });

document.getElementById('searchForm').addEventListener('submit', function() {
  const btn = document.getElementById('searchBtn');
  btn.classList.add('loading'); btn.disabled = true;
  setTimeout(() => { btn.classList.remove('loading'); btn.disabled = false; }, 5000);
});

/* ======================== AUTO SCROLL TO RESULT ======================== */
<?php if($search_result||$search_error): ?>
window.addEventListener('load', () => {
  const el = document.getElementById('cariAbsensi');
  if (el) setTimeout(() => el.scrollIntoView({ behavior: 'smooth', block: 'start' }), 400);
});
<?php endif; ?>

/* ======================== AUTO REFRESH ======================== */
let refreshTimer = setTimeout(softReload, 60000);
function softReload() { document.body.style.transition = 'opacity .4s'; document.body.style.opacity = '0'; setTimeout(() => location.reload(), 400); }
['mousemove', 'keydown', 'touchstart', 'scroll', 'click'].forEach(evt => {
  document.addEventListener(evt, () => { clearTimeout(refreshTimer); refreshTimer = setTimeout(softReload, 60000); }, { passive: true });
});
</script>
</body>
</html>