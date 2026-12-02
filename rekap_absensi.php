<?php
session_start();
include "koneksi.php";

if (!isset($_SESSION['admin'])) {
    header("Location: index.php");
    exit;
}

if(isset($_POST['simpan_izin'])){
    $nis_input  = mysqli_real_escape_string($conn, $_POST['nis']);
    $tanggal    = mysqli_real_escape_string($conn, $_POST['tanggal']);
    $keterangan = mysqli_real_escape_string($conn, $_POST['keterangan']);
    $waktu_sekarang = date("H:i:s");
    $cari = mysqli_query($conn, "SELECT * FROM users WHERE nis='$nis_input'");
    if(mysqli_num_rows($cari) > 0){
        $ds = mysqli_fetch_assoc($cari);
        $id_finger = $ds['finger_id']; $nama_s = $ds['nama']; $kelas_s = $ds['kelas'];
        $cek = mysqli_query($conn, "SELECT * FROM absensi WHERE id_finger='$id_finger' AND tanggal='$tanggal'");
        if(mysqli_num_rows($cek) > 0)
            mysqli_query($conn, "UPDATE absensi SET nis='$nis_input',nama='$nama_s',kelas='$kelas_s',keterangan='$keterangan',waktu='$waktu_sekarang' WHERE id_finger='$id_finger' AND tanggal='$tanggal'");
        else
            mysqli_query($conn, "INSERT INTO absensi (nis,id_finger,nama,kelas,tanggal,waktu,status,keterangan) VALUES ('$nis_input','$id_finger','$nama_s','$kelas_s','$tanggal','$waktu_sekarang','0','$keterangan')");
        echo "<script>alert('Data $keterangan untuk NIS $nis_input berhasil dicatat!'); window.location='rekap_absensi.php';</script>";
    } else {
        echo "<script>alert('Siswa dengan NIS $nis_input tidak ditemukan.'); window.location='rekap_absensi.php';</script>";
    }
}
if(isset($_GET['hapus'])){
    $id_hapus = mysqli_real_escape_string($conn, $_GET['hapus']);
    if(mysqli_query($conn, "DELETE FROM absensi WHERE id='$id_hapus'"))
        echo "<script>alert('Data berhasil dihapus'); window.location='rekap_absensi.php';</script>";
}
if(isset($_GET['hapus_semua'])){
    if(mysqli_query($conn, "DELETE FROM absensi"))
        echo "<script>alert('Semua data berhasil dikosongkan'); window.location='rekap_absensi.php';</script>";
}
if(isset($_GET['proses_alfa'])){
    date_default_timezone_set('Asia/Jakarta');
    $hari_ini = date('Y-m-d'); $waktu_alfa = date('H:i:s');
    $q = mysqli_query($conn, "SELECT * FROM users WHERE finger_id NOT IN (SELECT id_finger FROM absensi WHERE tanggal='$hari_ini')");
    $n = 0;
    while($r = mysqli_fetch_array($q)){
        mysqli_query($conn, "INSERT INTO absensi (nis,id_finger,nama,kelas,tanggal,waktu,status,keterangan) VALUES ('{$r['nis']}','{$r['finger_id']}','{$r['nama']}','{$r['kelas']}','$hari_ini','$waktu_alfa','0','Alfa')");
        $n++;
    }
    echo "<script>alert('Berhasil memproses $n siswa ALFA.'); window.location='rekap_absensi.php';</script>";
}

$conditions = [];
if(!empty($_GET['tanggal']))    $conditions[] = "absensi.tanggal = '".mysqli_real_escape_string($conn,$_GET['tanggal'])."'";
if(!empty($_GET['search_nis'])) $conditions[] = "users.nis LIKE '%".mysqli_real_escape_string($conn,$_GET['search_nis'])."%'";
$where = $conditions ? "WHERE ".implode(" AND ",$conditions) : "";

if(isset($_GET['export'])){
    header("Content-type: application/vnd-ms-excel");
    header("Content-Disposition: attachment; filename=rekap_absensi.xls");
    echo "<table border='1'><tr><th>Tanggal</th><th>NIS</th><th>Nama</th><th>Kelas</th><th>Waktu</th><th>Status</th><th>Keterangan</th></tr>";
    $q = mysqli_query($conn,"SELECT absensi.*,users.nama,users.kelas,users.nis FROM absensi JOIN users ON absensi.id_finger=users.finger_id $where ORDER BY tanggal DESC,waktu DESC");
    while($d=mysqli_fetch_array($q)) echo "<tr><td>{$d['tanggal']}</td><td>{$d['nis']}</td><td>{$d['nama']}</td><td>{$d['kelas']}</td><td>{$d['waktu']}</td><td>{$d['status']}</td><td>{$d['keterangan']}</td></tr>";
    echo "</table>"; exit;
}

$query = mysqli_query($conn,"
    SELECT absensi.*, users.nama, users.kelas, users.nis,
    (SELECT COUNT(*) FROM absensi a WHERE a.id_finger=absensi.id_finger AND a.keterangan='Terlambat'
     AND MONTH(a.tanggal)=MONTH(CURRENT_DATE()) AND YEAR(a.tanggal)=YEAR(CURRENT_DATE())) as total_telat_bulan_ini
    FROM absensi JOIN users ON absensi.id_finger=users.finger_id
    $where ORDER BY tanggal DESC, waktu DESC
");

$stat_q = mysqli_query($conn,"
    SELECT COUNT(*) as total,
    SUM(CASE WHEN absensi.keterangan='Tepat Waktu' THEN 1 ELSE 0 END) as tepat,
    SUM(CASE WHEN absensi.keterangan='Terlambat' THEN 1 ELSE 0 END) as terlambat,
    SUM(CASE WHEN absensi.keterangan='Sakit' THEN 1 ELSE 0 END) as sakit,
    SUM(CASE WHEN absensi.keterangan='Izin' THEN 1 ELSE 0 END) as izin,
    SUM(CASE WHEN absensi.keterangan='Alfa' THEN 1 ELSE 0 END) as alfa
    FROM absensi JOIN users ON absensi.id_finger=users.finger_id $where
");
$stat = mysqli_fetch_array($stat_q);
$total_absen=$stat['total']??0; $jml_tepat=$stat['tepat']??0; $jml_telat=$stat['terlambat']??0;
$jml_sakit=$stat['sakit']??0; $jml_izin=$stat['izin']??0; $jml_alfa=$stat['alfa']??0;
$total_rows = mysqli_num_rows($query);
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Rekap Presensi — Sistem Presensi SMKN 2 Yogyakarta</title>
<link rel="icon" type="image/png" href="Gambar1.png">
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<style>
/* =============================================
   CSS VARIABLES — identik dengan dashboard.php
============================================= */
:root {
  --primary:      #3b82f6;
  --primary-h:    #2563eb;
  --green:        #10b981;
  --red:          #ef4444;
  --orange:       #f59e0b;
  --sky:          #0ea5e9;
  --purple:       #a855f7;
  --glass-bg:     rgba(30,41,59,.82);
  --glass-border: rgba(255,255,255,.09);
  --card-bg:      rgba(30,41,59,.65);
  --radius:       16px;
  --radius-sm:    10px;
}
*,*::before,*::after { margin:0; padding:0; box-sizing:border-box; font-family:'Poppins',sans-serif; }

/* PAGE TRANSITION */
#page-transition {
  position:fixed; inset:0; z-index:9999;
  background:rgba(15,23,42,1); pointer-events:none;
  animation:pageReveal .55s cubic-bezier(.77,0,.18,1) forwards;
}
@keyframes pageReveal { from{opacity:1;clip-path:inset(0 0 0 0)} to{opacity:0;clip-path:inset(0 0 100% 0)} }

/* BODY & BACKGROUND */
body { min-height:100vh; color:#fff; }
.bg-layer { position:fixed; inset:0; z-index:-1; background:url('sekolah.jpg') center/cover no-repeat; }
@supports (-webkit-touch-callout:none){ .bg-layer{ background-attachment:scroll; } }
.bg-layer::after { content:''; position:absolute; inset:0; background:linear-gradient(rgba(15,23,42,.80),rgba(15,23,42,.92)); }

/* =============================================
   NAVBAR — identik dengan dashboard.php
============================================= */
.navbar {
  background:rgba(15,23,42,.5); backdrop-filter:blur(18px); -webkit-backdrop-filter:blur(18px);
  border-bottom:1px solid var(--glass-border);
  display:flex; align-items:center; justify-content:space-between;
  padding:14px 48px; position:sticky; top:0; z-index:1000;
  transition:background .3s; height:72px;
}
.navbar.scrolled { background:rgba(10,18,35,.95); }
.nav-brand { display:flex; align-items:center; gap:12px; }
.nav-logo  { width:38px; height:38px; border-radius:8px; overflow:hidden; flex-shrink:0; }
.nav-logo img { width:100%; height:100%; object-fit:cover; }
.nav-title { font-size:18px; font-weight:700; color:#fff; line-height:1.2; }
.nav-sub   { font-size:10px; color:#64748b; display:block; font-weight:400; }
.nav-center { display:flex; gap:4px; }
.nav-link {
  color:#94a3b8; text-decoration:none; font-size:13px; font-weight:500;
  padding:8px 16px; border-radius:50px; transition:all .2s;
  display:inline-flex; align-items:center; gap:7px;
}
.nav-link svg { width:15px; height:15px; fill:currentColor; flex-shrink:0; }
.nav-link:hover  { background:rgba(59,130,246,.15); color:#93c5fd; }
.nav-link.active { background:rgba(59,130,246,.2); color:var(--primary); }
.nav-right { display:flex; align-items:center; gap:10px; }
.nav-clock { font-size:12px; color:#64748b; background:rgba(0,0,0,.25); padding:7px 14px; border-radius:50px; white-space:nowrap; font-variant-numeric:tabular-nums; }

/* Buttons */
.btn {
  display:inline-flex; align-items:center; justify-content:center; gap:7px;
  padding:9px 18px; border-radius:50px; font-size:13px; font-weight:500;
  border:none; cursor:pointer; text-decoration:none; transition:all .25s;
  font-family:'Poppins',sans-serif;
}
.btn svg { width:15px; height:15px; fill:currentColor; flex-shrink:0; }
.btn-ghost   { background:rgba(255,255,255,.07); color:#cbd5e1; border:1px solid rgba(255,255,255,.1); }
.btn-ghost:hover   { background:rgba(255,255,255,.13); color:#fff; }
.btn-primary { background:var(--primary); color:#fff; }
.btn-primary:hover { background:var(--primary-h); transform:translateY(-1px); box-shadow:0 6px 16px rgba(59,130,246,.45); }
.btn-success { background:var(--green); color:#fff; }
.btn-success:hover { background:#059669; transform:translateY(-1px); box-shadow:0 6px 16px rgba(16,185,129,.4); }
.btn-warning { background:var(--orange); color:#fff; }
.btn-warning:hover { background:#d97706; transform:translateY(-1px); box-shadow:0 6px 14px rgba(245,158,11,.35); }
.btn-sky     { background:var(--sky); color:#fff; }
.btn-sky:hover     { background:#0284c7; transform:translateY(-1px); box-shadow:0 6px 14px rgba(14,165,233,.35); }
.btn-danger  { background:rgba(239,68,68,.18); color:#f87171; border:1px solid rgba(239,68,68,.3); }
.btn-danger:hover  { background:rgba(239,68,68,.3); }
.btn-sm { padding:5px 12px; font-size:11.5px; border-radius:7px; }

/* Hamburger */
.hamburger {
  display:none; flex-direction:column; justify-content:center; gap:5px;
  width:38px; height:38px; background:rgba(255,255,255,.07);
  border:1px solid rgba(255,255,255,.1); border-radius:8px; cursor:pointer; padding:8px; flex-shrink:0;
}
.hamburger span { display:block; width:100%; height:2px; background:#94a3b8; border-radius:2px; transition:all .3s; }
.hamburger.open span:nth-child(1) { transform:translateY(7px) rotate(45deg); }
.hamburger.open span:nth-child(2) { opacity:0; transform:scaleX(0); }
.hamburger.open span:nth-child(3) { transform:translateY(-7px) rotate(-45deg); }

/* Mobile Menu */
.mobile-menu {
  display:none; position:fixed; top:72px; left:0; right:0;
  background:rgba(8,15,28,.97); backdrop-filter:blur(24px); -webkit-backdrop-filter:blur(24px);
  border-bottom:1px solid rgba(255,255,255,.08); z-index:999;
  padding:10px 16px 16px; flex-direction:column; gap:4px;
  transform:translateY(-8px); opacity:0; transition:all .25s;
}
.mobile-menu.open { display:flex; transform:translateY(0); opacity:1; }
.mobile-menu .nav-link { padding:12px 16px; border-radius:10px; font-size:14px; display:flex; }
.mobile-menu-divider  { height:1px; background:rgba(255,255,255,.07); margin:6px 0; }

/* =============================================
   SIDE DECORATIONS — identik dashboard.php
============================================= */
.side-deco { position:fixed; top:0; bottom:0; width:calc((100vw - 1160px)/2); pointer-events:none; z-index:0; overflow:hidden; }
.side-left { left:0; } .side-right { right:0; }
@media(max-width:1300px){ .side-deco { display:none; } }
.ring { position:absolute; border-radius:50%; border:1px solid rgba(59,130,246,.18); animation:ringFloat linear infinite; }
@keyframes ringFloat { 0%{transform:translateY(0) scale(1);opacity:0} 15%{opacity:1} 85%{opacity:1} 100%{transform:translateY(-100vh) scale(1.1);opacity:0} }
.scan-line { position:absolute; left:50%; width:1px; background:linear-gradient(to bottom,transparent,rgba(59,130,246,.5),rgba(16,185,129,.3),transparent); animation:scanMove 4s ease-in-out infinite; transform:translateX(-50%); }
@keyframes scanMove { 0%,100%{top:10%;height:25%;opacity:.4} 50%{top:60%;height:30%;opacity:.9} }
.fdot { position:absolute; border-radius:50%; background:rgba(59,130,246,.35); animation:dotBlink ease-in-out infinite; }
@keyframes dotBlink { 0%,100%{opacity:.15;transform:scale(1)} 50%{opacity:.7;transform:scale(1.4)} }
.side-label { position:absolute; bottom:30%; left:50%; transform:translateX(-50%) rotate(-90deg); font-size:10px; font-weight:700; letter-spacing:3px; color:rgba(255,255,255,.1); white-space:nowrap; text-transform:uppercase; }
.side-grid { position:absolute; inset:0; background-image:linear-gradient(rgba(59,130,246,.04) 1px,transparent 1px),linear-gradient(90deg,rgba(59,130,246,.04) 1px,transparent 1px); background-size:30px 30px; mask-image:radial-gradient(ellipse 80% 80% at 50% 50%,black 0%,transparent 100%); }
.side-status { position:absolute; top:30%; left:50%; transform:translateX(-50%); display:flex; flex-direction:column; align-items:center; gap:12px; }
.side-status-item { display:flex; flex-direction:column; align-items:center; gap:4px; }
.side-status-dot { width:8px; height:8px; border-radius:50%; animation:ssPulse 2s ease-in-out infinite; }
@keyframes ssPulse { 0%,100%{opacity:1;transform:scale(1)} 50%{opacity:.6;transform:scale(.85)} }
.side-status-label { font-size:9px; font-weight:600; letter-spacing:1px; text-transform:uppercase; writing-mode:vertical-rl; color:rgba(255,255,255,.25); }
.side-orb { position:absolute; border-radius:50%; filter:blur(40px); animation:orbDrift ease-in-out infinite; }
@keyframes orbDrift { 0%,100%{transform:translateY(0) scale(1)} 50%{transform:translateY(-30px) scale(1.08)} }
.corner-tl,.corner-br { position:absolute; width:30px; height:30px; }
.corner-tl { top:80px; left:12px; border-top:1px solid rgba(59,130,246,.3); border-left:1px solid rgba(59,130,246,.3); }
.corner-br { bottom:60px; right:12px; border-bottom:1px solid rgba(59,130,246,.3); border-right:1px solid rgba(59,130,246,.3); }
.data-stream { position:absolute; right:18px; top:80px; bottom:60px; width:1px; background:linear-gradient(to bottom,transparent,rgba(59,130,246,.12),transparent); }
.stream-particle { position:absolute; width:3px; height:3px; border-radius:50%; background:var(--primary); right:-1px; animation:streamFall linear infinite; }
@keyframes streamFall { from{top:0;opacity:0} 10%{opacity:1} 90%{opacity:1} to{top:100%;opacity:0} }

/* =============================================
   MAIN LAYOUT
============================================= */
main { max-width:1160px; margin:0 auto; padding:28px 36px 60px; position:relative; z-index:1; }

/* Page Header */
.page-header { display:flex; align-items:flex-start; justify-content:space-between; margin-bottom:24px; gap:16px; flex-wrap:wrap; }
.page-title h1 { font-size:22px; font-weight:700; color:#fff; display:flex; align-items:center; gap:10px; }
.page-title h1 svg { width:22px; height:22px; fill:var(--primary); }
.page-title p { font-size:13px; color:#64748b; margin-top:3px; }
.page-actions { display:flex; gap:10px; flex-wrap:wrap; }

/* =============================================
   STAT CARDS — 5 kolom, glass selaras dashboard
============================================= */
.stats-row { display:grid; grid-template-columns:repeat(5,1fr); gap:12px; margin-bottom:20px; }
.stat-card {
  background:var(--card-bg); backdrop-filter:blur(16px); -webkit-backdrop-filter:blur(16px);
  border:1px solid var(--glass-border); border-radius:var(--radius);
  padding:18px 16px; position:relative; overflow:hidden;
  transition:transform .22s, box-shadow .22s; cursor:default;
}
.stat-card:hover { transform:translateY(-3px); box-shadow:0 14px 36px rgba(0,0,0,.3); }
.stat-bar { position:absolute; top:0; left:0; right:0; height:3px; border-radius:var(--radius) var(--radius) 0 0; }
.stat-card-icon {
  width:40px; height:40px; border-radius:10px;
  display:flex; align-items:center; justify-content:center; margin-bottom:12px;
}
.stat-card-icon svg { width:20px; height:20px; fill:currentColor; }
.stat-label { font-size:10px; color:#64748b; font-weight:600; text-transform:uppercase; letter-spacing:.5px; }
.stat-val   { font-size:26px; font-weight:700; color:#fff; line-height:1.1; margin-top:4px; }
.stat-sub   { font-size:12px; color:#64748b; margin-top:3px; }

/* =============================================
   MIDDLE SECTION: Chart + Sidebar
============================================= */
.mid-section { display:grid; grid-template-columns:1fr 320px; gap:16px; margin-bottom:20px; }

/* Chart card */
.chart-card {
  background:var(--card-bg); backdrop-filter:blur(16px); -webkit-backdrop-filter:blur(16px);
  border:1px solid var(--glass-border); border-radius:var(--radius); padding:22px 24px;
  display:flex; flex-direction:column;
  box-shadow:0 10px 30px rgba(0,0,0,.2);
}
.card-title { font-size:14px; font-weight:600; color:#fff; margin-bottom:16px; display:flex; align-items:center; gap:8px; }
.card-title svg { width:16px; height:16px; fill:var(--primary); }
.card-title .title-dot { width:8px; height:8px; border-radius:50%; }
.chart-inner { flex:1; position:relative; min-height:200px; }

/* Sidebar panels */
.right-panel { display:flex; flex-direction:column; gap:14px; }
.panel-card {
  background:var(--card-bg); backdrop-filter:blur(16px); -webkit-backdrop-filter:blur(16px);
  border:1px solid var(--glass-border); border-radius:var(--radius); padding:18px 20px;
  box-shadow:0 10px 30px rgba(0,0,0,.2);
}

/* Filter form */
.filter-field { margin-bottom:12px; }
.filter-label { font-size:10px; color:#64748b; font-weight:600; text-transform:uppercase; letter-spacing:.4px; margin-bottom:5px; display:block; }
.filter-input {
  background:rgba(255,255,255,.07); border:1px solid rgba(255,255,255,.12);
  color:#fff; padding:9px 14px; border-radius:var(--radius-sm);
  font-size:13px; font-family:inherit; outline:none; width:100%; transition:all .2s;
}
.filter-input::placeholder { color:#475569; }
.filter-input:focus { border-color:rgba(59,130,246,.5); background:rgba(59,130,246,.08); box-shadow:0 0 0 3px rgba(59,130,246,.12); }
.filter-input[type=date]::-webkit-calendar-picker-indicator { filter:invert(1) opacity(.5); cursor:pointer; }
.filter-btns { display:grid; grid-template-columns:1fr 1fr; gap:8px; margin-top:4px; }
.filter-btns .btn { border-radius:var(--radius-sm); padding:9px 12px; font-size:12.5px; font-weight:600; }

/* Action grid */
.action-grid { display:grid; grid-template-columns:1fr 1fr; gap:8px; }
.action-grid .btn { border-radius:var(--radius-sm); padding:9px 10px; font-size:12px; font-weight:600; text-align:center; }
.action-grid .btn svg { width:14px; height:14px; }

/* =============================================
   TABLE CARD — identik dashboard.php
============================================= */
.main-card {
  background:var(--card-bg); backdrop-filter:blur(16px); -webkit-backdrop-filter:blur(16px);
  border:1px solid var(--glass-border); border-radius:var(--radius); overflow:hidden;
  box-shadow:0 10px 30px rgba(0,0,0,.2);
}
.card-header {
  display:flex; align-items:center; justify-content:space-between;
  padding:16px 22px; border-bottom:1px solid rgba(255,255,255,.06);
  flex-wrap:wrap; gap:10px;
}
.card-header h2 { font-size:15px; font-weight:600; color:#fff; }
.card-header-count { font-size:12px; color:#475569; }

/* Table responsive — selaras dashboard.php */
.table-wrap { overflow-x:auto; -webkit-overflow-scrolling:touch; }
.table-wrap::-webkit-scrollbar { height:4px; }
.table-wrap::-webkit-scrollbar-track { background:rgba(255,255,255,.04); border-radius:4px; }
.table-wrap::-webkit-scrollbar-thumb { background:rgba(255,255,255,.15); border-radius:4px; }

table { width:100%; border-collapse:collapse; min-width:700px; }
thead th {
  padding:11px 18px; text-align:left;
  font-size:10px; font-weight:700; color:#475569;
  text-transform:uppercase; letter-spacing:.7px;
  background:rgba(255,255,255,.02); border-bottom:1px solid rgba(255,255,255,.06);
  white-space:nowrap;
}
tbody td { padding:13px 18px; font-size:13px; color:#cbd5e1; border-bottom:1px solid rgba(255,255,255,.04); vertical-align:middle; }
tbody tr:last-child td { border-bottom:none; }
tbody tr { transition:background .15s; animation:rowSlide .35s ease both; }
@keyframes rowSlide { from{opacity:0;transform:translateY(-5px)} to{opacity:1;transform:translateY(0)} }
tbody tr:nth-child(1){animation-delay:.04s} tbody tr:nth-child(2){animation-delay:.08s}
tbody tr:nth-child(3){animation-delay:.12s} tbody tr:nth-child(4){animation-delay:.16s}
tbody tr:nth-child(5){animation-delay:.20s}
tbody tr:hover td { background:rgba(255,255,255,.025); }

/* Name cell with avatar */
.name-cell { display:flex; align-items:center; gap:8px; }
.name-avatar { width:28px; height:28px; border-radius:8px; display:flex; align-items:center; justify-content:center; font-size:11px; font-weight:700; color:#fff; flex-shrink:0; }
.name-text { color:#fff; font-weight:500; }
.telat-tag { display:inline-flex; align-items:center; gap:4px; background:rgba(239,68,68,.12); color:#f87171; border:1px solid rgba(239,68,68,.2); padding:2px 7px; border-radius:4px; font-size:10px; font-weight:600; margin-top:4px; }
.time-mono  { font-family:monospace; font-size:13px; color:#94a3b8; }
.date-cell  { font-size:12px; color:#64748b; }
.nis-cell   { font-family:monospace; font-size:12px; color:#64748b; }

/* Badges */
.badge { padding:4px 10px; border-radius:6px; font-size:11px; font-weight:700; display:inline-flex; align-items:center; gap:4px; }
.badge svg { width:11px; height:11px; fill:currentColor; }
.b-hadir { background:rgba(16,185,129,.18); color:#34d399; border:1px solid rgba(16,185,129,.25); }
.b-telat  { background:rgba(245,158,11,.18); color:#fbbf24; border:1px solid rgba(245,158,11,.25); }
.b-alfa   { background:rgba(239,68,68,.18);  color:#f87171; border:1px solid rgba(239,68,68,.25); }
.b-sakit  { background:rgba(14,165,233,.18); color:#38bdf8; border:1px solid rgba(14,165,233,.25); }
.b-izin   { background:rgba(168,85,247,.18); color:#c084fc; border:1px solid rgba(168,85,247,.25); }

/* Action btn in table */
.btn-action { padding:5px 12px; border-radius:7px; font-size:11.5px; font-weight:600; cursor:pointer; text-decoration:none; transition:all .2s; display:inline-flex; align-items:center; gap:5px; border:1px solid transparent; font-family:inherit; }
.btn-action svg { width:12px; height:12px; fill:currentColor; }
.btn-delete { background:rgba(239,68,68,.15); color:#f87171; border-color:rgba(239,68,68,.3); }
.btn-delete:hover { background:rgba(239,68,68,.28); }

/* Empty state */
.empty-td { text-align:center; padding:52px 0; }
.empty-state-icon { width:52px; height:52px; margin:0 auto 12px; background:rgba(255,255,255,.04); border:1px solid rgba(255,255,255,.07); border-radius:14px; display:flex; align-items:center; justify-content:center; animation:emptyFloat 2.5s ease-in-out infinite; }
.empty-state-icon svg { width:26px; height:26px; fill:#475569; }
@keyframes emptyFloat { 0%,100%{transform:translateY(0)} 50%{transform:translateY(-8px)} }
.empty-text { font-size:13px; color:#475569; }

/* =============================================
   MODAL — ditingkatkan dari dashboard style
============================================= */
.modal-overlay {
  position:fixed; inset:0; background:rgba(0,0,0,.6);
  backdrop-filter:blur(6px); -webkit-backdrop-filter:blur(6px);
  z-index:2000; display:none; align-items:center; justify-content:center; padding:20px;
}
.modal-overlay.open { display:flex; }
.modal-box {
  background:rgba(15,23,42,.95); backdrop-filter:blur(24px); -webkit-backdrop-filter:blur(24px);
  border:1px solid rgba(59,130,246,.2); border-radius:24px;
  padding:36px 32px; width:100%; max-width:420px;
  box-shadow:0 30px 60px rgba(0,0,0,.6);
  animation:modalIn .3s cubic-bezier(.34,1.56,.64,1);
  position:relative;
}
@keyframes modalIn { from{transform:translateY(22px) scale(.96);opacity:0} to{transform:none;opacity:1} }
/* accent line top */
.modal-box::before { content:''; position:absolute; top:-1px; left:20%; right:20%; height:1px; background:linear-gradient(90deg,transparent,var(--primary),transparent); border-radius:1px; }

.modal-head { display:flex; align-items:center; justify-content:space-between; margin-bottom:24px; }
.modal-head-left { display:flex; align-items:center; gap:12px; }
.modal-icon-wrap { width:44px; height:44px; border-radius:12px; background:rgba(59,130,246,.15); border:1px solid rgba(59,130,246,.25); display:flex; align-items:center; justify-content:center; }
.modal-icon-wrap svg { width:22px; height:22px; fill:#60a5fa; }
.modal-head h2 { font-size:17px; font-weight:700; color:#fff; }
.modal-head p  { font-size:12px; color:#64748b; margin-top:1px; }
.modal-close { background:rgba(255,255,255,.07); border:1px solid rgba(255,255,255,.1); color:#94a3b8; width:32px; height:32px; border-radius:8px; font-size:14px; cursor:pointer; display:flex; align-items:center; justify-content:center; transition:.2s; }
.modal-close svg { width:14px; height:14px; fill:currentColor; }
.modal-close:hover { background:rgba(239,68,68,.15); color:#f87171; border-color:rgba(239,68,68,.3); }

.form-group { margin-bottom:16px; }
.form-group label { display:block; font-size:10.5px; font-weight:700; color:#64748b; text-transform:uppercase; letter-spacing:.5px; margin-bottom:6px; }
.form-control {
  width:100%; padding:10px 14px;
  background:rgba(255,255,255,.07); border:1.5px solid rgba(255,255,255,.12);
  color:#fff; border-radius:var(--radius-sm); font-size:13px; font-family:inherit; outline:none; transition:all .2s;
}
.form-control::placeholder { color:#475569; }
.form-control:focus { border-color:rgba(59,130,246,.5); background:rgba(59,130,246,.08); box-shadow:0 0 0 3px rgba(59,130,246,.12); }
.form-control option { background:#1e2d42; }
.form-control[type=date]::-webkit-calendar-picker-indicator { filter:invert(1) opacity(.5); }
.modal-foot { display:flex; justify-content:flex-end; gap:10px; margin-top:22px; }
.modal-foot .btn { border-radius:var(--radius-sm); padding:10px 20px; font-weight:600; font-size:13px; }

/* =============================================
   TOAST — identik dashboard.php
============================================= */
.toast {
  position:fixed; bottom:28px; left:50%;
  transform:translateX(-50%) translateY(10px);
  background:rgba(15,23,42,.97); color:#fff; border:1px solid rgba(255,255,255,.12);
  padding:11px 20px; border-radius:12px; font-size:13px;
  z-index:3000; opacity:0; pointer-events:none;
  transition:all .35s cubic-bezier(.34,1.3,.64,1);
  white-space:nowrap; box-shadow:0 10px 30px rgba(0,0,0,.4);
  display:flex; align-items:center; gap:10px;
}
.toast.show { opacity:1; transform:translateX(-50%) translateY(0); }
.toast-icon { width:28px; height:28px; border-radius:8px; display:flex; align-items:center; justify-content:center; flex-shrink:0; }
.toast-icon svg { width:15px; height:15px; fill:#fff; }

/* FOOTER */
.footer { text-align:center; padding:24px 20px 20px; color:#475569; font-size:12px; border-top:1px solid rgba(255,255,255,.06); margin-top:12px; position:relative; z-index:1; }
.footer-links { display:flex; justify-content:center; gap:20px; margin-bottom:8px; flex-wrap:wrap; }
.footer-links a { color:#64748b; text-decoration:none; font-size:12px; transition:color .2s; }
.footer-links a:hover { color:#94a3b8; }
.footer-sep { color:#334155; }

/* Scroll top */
.scroll-top { position:fixed; bottom:24px; right:20px; z-index:500; width:40px; height:40px; border-radius:10px; background:rgba(59,130,246,.2); border:1px solid rgba(59,130,246,.35); color:var(--primary); cursor:pointer; display:none; align-items:center; justify-content:center; transition:all .25s; backdrop-filter:blur(10px); }
.scroll-top svg { width:16px; height:16px; fill:currentColor; }
.scroll-top.visible { display:flex; }
.scroll-top:hover { background:rgba(59,130,246,.4); transform:translateY(-2px); }

/* Fade in */
.fade-in { opacity:0; transform:translateY(22px); transition:opacity .55s ease,transform .55s ease; }
.fade-in.visible { opacity:1; transform:translateY(0); }

/* =============================================
   RESPONSIVE
============================================= */
@media(max-width:1100px){ .mid-section{ grid-template-columns:1fr; } .right-panel{ display:grid; grid-template-columns:1fr 1fr; } }
@media(max-width:900px){
  .navbar{ padding:0 18px; } .nav-center{ display:none; } .hamburger{ display:flex; }
  main{ padding:20px 18px 50px; } .stats-row{ grid-template-columns:repeat(3,1fr); }
}
@media(max-width:640px){
  .navbar{ height:60px; padding:0 14px; } .mobile-menu{ top:60px; }
  .nav-clock{ display:none; } .nav-title{ font-size:15px; } .nav-sub{ display:none; }
  main{ padding:16px 12px 50px; }
  .stats-row{ grid-template-columns:1fr 1fr; } .stat-val{ font-size:22px; }
  .mid-section{ grid-template-columns:1fr; } .right-panel{ display:flex; flex-direction:column; }
  .page-header{ flex-direction:column; } .page-actions{ width:100%; }
  .page-actions .btn{ flex:1; justify-content:center; }
  .card-header{ flex-direction:column; align-items:flex-start; }
  .action-grid{ grid-template-columns:1fr; }
  .filter-btns{ grid-template-columns:1fr; }
  .modal-box{ padding:24px 18px; }
}
@media(max-width:400px){ .stats-row{ grid-template-columns:1fr 1fr; } }
</style>
</head>
<body>

<!-- PAGE TRANSITION -->
<div id="page-transition"></div>

<!-- BACKGROUND LAYER -->
<div class="bg-layer"></div>

<!-- SIDE DECO LEFT -->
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
  <div class="side-label">Rekap Presensi • SMKN 2 Yogyakarta</div>
</div>

<!-- SIDE DECO RIGHT -->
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
    <div class="side-status-item"><div class="side-status-dot" style="background:#10b981;box-shadow:0 0 6px rgba(16,185,129,.6);"></div><div class="side-status-label">Live</div></div>
    <div class="side-status-item"><div class="side-status-dot" style="background:#3b82f6;box-shadow:0 0 6px rgba(59,130,246,.6);animation-delay:-.8s;"></div><div class="side-status-label">Data</div></div>
    <div class="side-status-item"><div class="side-status-dot" style="background:#a855f7;box-shadow:0 0 6px rgba(168,85,247,.6);animation-delay:-1.6s;"></div><div class="side-status-label">Sync</div></div>
  </div>
  <div style="position:absolute;top:80px;right:12px;width:30px;height:30px;border-top:1px solid rgba(59,130,246,.3);border-right:1px solid rgba(59,130,246,.3);"></div>
  <div style="position:absolute;bottom:60px;left:12px;width:30px;height:30px;border-bottom:1px solid rgba(59,130,246,.3);border-left:1px solid rgba(59,130,246,.3);"></div>
  <div class="side-label">Visualisasi Kehadiran • Real-Time</div>
</div>

<!-- NAVBAR -->
<nav class="navbar" id="navbar">
  <div class="nav-brand">
    <div class="nav-logo"><img src="Gambar1.png" alt="Logo" onerror="this.style.display='none'"></div>
    <div>
      <div class="nav-title">Rekap Presensi</div>
      <div class="nav-sub">
        <span class="nav-sub">SMKN 2 Yogyakarta</span></div>
    </div>
  </div>

  <div class="nav-center">
    <a href="index.php" class="nav-link" onclick="handleNavClick(event,this)">
      <svg viewBox="0 0 24 24"><path d="M10 20v-6h4v6h5v-8h3L12 3 2 12h3v8z"/></svg>
      Beranda
    </a>
    <a href="dashboard.php" class="nav-link" onclick="handleNavClick(event,this)">
      <svg viewBox="0 0 24 24"><path d="M16 11c1.66 0 2.99-1.34 2.99-3S17.66 5 16 5c-1.66 0-3 1.34-3 3s1.34 3 3 3zm-8 0c1.66 0 2.99-1.34 2.99-3S9.66 5 8 5C6.34 5 5 6.34 5 8s1.34 3 3 3zm0 2c-2.33 0-7 1.17-7 3.5V19h14v-2.5c0-2.33-4.67-3.5-7-3.5zm8 0c-.29 0-.62.02-.97.05 1.16.84 1.97 1.97 1.97 3.45V19h6v-2.5c0-2.33-4.67-3.5-7-3.5z"/></svg>
      Data Siswa
    </a>
    <a href="rekap_absensi.php" class="nav-link active">
      <svg viewBox="0 0 24 24"><path d="M19 3H5c-1.1 0-2 .9-2 2v14c0 1.1.9 2 2 2h14c1.1 0 2-.9 2-2V5c0-1.1-.9-2-2-2zm-5 14H7v-2h7v2zm3-4H7v-2h10v2zm0-4H7V7h10v2z"/></svg>
      Rekap
    </a>
  </div>

  <div class="nav-right">
    <div class="nav-clock" id="clock">—</div>
    <a href="index.php" class="btn btn-ghost" onclick="handleNavClick(event,this)">
      <svg viewBox="0 0 24 24" style="width:14px;height:14px;fill:currentColor"><path d="M20 11H7.83l5.59-5.59L12 4l-8 8 8 8 1.41-1.41L7.83 13H20v-2z"/></svg>
      Kembali
    </a>
    <button class="hamburger" id="hamburger" onclick="toggleMenu()" aria-label="Menu">
      <span></span><span></span><span></span>
    </button>
  </div>
</nav>

<!-- Mobile Menu -->
<div class="mobile-menu" id="mobileMenu">
  <a href="index.php" class="nav-link" onclick="handleNavClick(event,this)">
    <svg viewBox="0 0 24 24"><path d="M10 20v-6h4v6h5v-8h3L12 3 2 12h3v8z"/></svg>
    Beranda
  </a>
  <a href="dashboard.php" class="nav-link" onclick="handleNavClick(event,this)">
    <svg viewBox="0 0 24 24"><path d="M16 11c1.66 0 2.99-1.34 2.99-3S17.66 5 16 5c-1.66 0-3 1.34-3 3s1.34 3 3 3zm-8 0c1.66 0 2.99-1.34 2.99-3S9.66 5 8 5C6.34 5 5 6.34 5 8s1.34 3 3 3zm0 2c-2.33 0-7 1.17-7 3.5V19h14v-2.5c0-2.33-4.67-3.5-7-3.5zm8 0c-.29 0-.62.02-.97.05 1.16.84 1.97 1.97 1.97 3.45V19h6v-2.5c0-2.33-4.67-3.5-7-3.5z"/></svg>
    Data Siswa
  </a>
  <a href="rekap_absensi.php" class="nav-link active">
    <svg viewBox="0 0 24 24"><path d="M19 3H5c-1.1 0-2 .9-2 2v14c0 1.1.9 2 2 2h14c1.1 0 2-.9 2-2V5c0-1.1-.9-2-2-2zm-5 14H7v-2h7v2zm3-4H7v-2h10v2zm0-4H7V7h10v2z"/></svg>
    Rekap
  </a>
  <div class="mobile-menu-divider"></div>
  <a href="index.php" class="nav-link" onclick="handleNavClick(event,this)">
    <svg viewBox="0 0 24 24"><path d="M20 11H7.83l5.59-5.59L12 4l-8 8 8 8 1.41-1.41L7.83 13H20v-2z"/></svg>
    Kembali ke Beranda
  </a>
</div>

<main>

  <!-- Page Header -->
  <div class="page-header fade-in">
    <div class="page-title">
      <h1>
        <svg viewBox="0 0 24 24"><path d="M19 3H5c-1.1 0-2 .9-2 2v14c0 1.1.9 2 2 2h14c1.1 0 2-.9 2-2V5c0-1.1-.9-2-2-2zm-5 14H7v-2h7v2zm3-4H7v-2h10v2zm0-4H7V7h10v2z"/></svg>
        Rekap Presensi
      </h1>
      <p>Data kehadiran dan kedisiplinan seluruh siswa</p>
    </div>
    <div class="page-actions">
      <button onclick="openModal()" class="btn btn-sky">
        <svg viewBox="0 0 24 24"><path d="M19 3h-1V1h-2v2H8V1H6v2H5c-1.11 0-1.99.9-1.99 2L3 19c0 1.1.89 2 2 2h14c1.1 0 2-.9 2-2V5c0-1.1-.9-2-2-2zm0 16H5V8h14v11zM7 10h5v5H7z"/></svg>
        Input Sakit / Izin
      </button>
      <a href="?export=1&tanggal=<?= $_GET['tanggal']??'' ?>&search_nis=<?= $_GET['search_nis']??'' ?>" class="btn btn-success">
        <svg viewBox="0 0 24 24"><path d="M19 9h-4V3H9v6H5l7 7 7-7zM5 18v2h14v-2H5z"/></svg>
        Export Excel
      </a>
    </div>
  </div>

  <!-- STAT CARDS -->
  <div class="stats-row fade-in">
    <div class="stat-card">
      <div class="stat-bar" style="background:linear-gradient(90deg,var(--primary),#60a5fa)"></div>
      <div class="stat-card-icon" style="background:rgba(59,130,246,.15);color:#60a5fa;">
        <svg viewBox="0 0 24 24"><path d="M19 3H5c-1.1 0-2 .9-2 2v14c0 1.1.9 2 2 2h14c1.1 0 2-.9 2-2V5c0-1.1-.9-2-2-2zm-7 3c1.93 0 3.5 1.57 3.5 3.5S13.93 13 12 13s-3.5-1.57-3.5-3.5S10.07 6 12 6zm7 13H5v-.23c0-.62.28-1.2.76-1.58C7.47 15.82 9.64 15 12 15s4.53.82 6.24 2.19c.48.38.76.97.76 1.58V19z"/></svg>
      </div>
      <div class="stat-label">Total Record</div>
      <div class="stat-val"><?= $total_absen ?></div>
    </div>
    <div class="stat-card">
      <div class="stat-bar" style="background:linear-gradient(90deg,var(--green),#34d399)"></div>
      <div class="stat-card-icon" style="background:rgba(16,185,129,.15);color:#34d399;">
        <svg viewBox="0 0 24 24"><path d="M9 16.17L4.83 12l-1.42 1.41L9 19 21 7l-1.41-1.41z"/></svg>
      </div>
      <div class="stat-label">Tepat Waktu</div>
      <div class="stat-val" style="color:var(--green)"><?= $jml_tepat ?></div>
    </div>
    <div class="stat-card">
      <div class="stat-bar" style="background:linear-gradient(90deg,var(--orange),#fcd34d)"></div>
      <div class="stat-card-icon" style="background:rgba(245,158,11,.15);color:#fbbf24;">
        <svg viewBox="0 0 24 24"><path d="M11.99 2C6.47 2 2 6.48 2 12s4.47 10 9.99 10C17.52 22 22 17.52 22 12S17.52 2 11.99 2zM12 20c-4.42 0-8-3.58-8-8s3.58-8 8-8 8 3.58 8 8-3.58 8-8 8zm.5-13H11v6l5.25 3.15.75-1.23-4.5-2.67V7z"/></svg>
      </div>
      <div class="stat-label">Terlambat</div>
      <div class="stat-val" style="color:var(--orange)"><?= $jml_telat ?></div>
    </div>
    <div class="stat-card">
      <div class="stat-bar" style="background:linear-gradient(90deg,var(--sky),#7dd3fc)"></div>
      <div class="stat-card-icon" style="background:rgba(14,165,233,.15);color:#38bdf8;">
        <svg viewBox="0 0 24 24"><path d="M19 3H5c-1.1 0-1.99.9-1.99 2L3 19c0 1.1.9 2 2 2h14c1.1 0 2-.9 2-2V5c0-1.1-.9-2-2-2zm-7 3c1.93 0 3.5 1.57 3.5 3.5S13.93 13 12 13s-3.5-1.57-3.5-3.5S10.07 6 12 6zm7 13H5v-.23c0-.62.28-1.2.76-1.58A11.12 11.12 0 0112 15c1.99 0 3.84.54 5.24 1.19.48.38.76.97.76 1.58V19z"/></svg>
      </div>
      <div class="stat-label">Sakit / Izin</div>
      <div class="stat-val"><?= $jml_sakit ?><span style="font-size:14px;color:#38bdf8"> / <?= $jml_izin ?></span></div>
    </div>
    <div class="stat-card">
      <div class="stat-bar" style="background:linear-gradient(90deg,var(--red),#fca5a5)"></div>
      <div class="stat-card-icon" style="background:rgba(239,68,68,.15);color:#f87171;">
        <svg viewBox="0 0 24 24"><path d="M1 21h22L12 2 1 21zm12-3h-2v-2h2v2zm0-4h-2v-4h2v4z"/></svg>
      </div>
      <div class="stat-label">Alfa</div>
      <div class="stat-val" style="color:var(--red)"><?= $jml_alfa ?></div>
    </div>
  </div>

  <!-- MIDDLE SECTION -->
  <div class="mid-section fade-in">

    <!-- Chart -->
    <div class="chart-card">
      <div class="card-title">
        <svg viewBox="0 0 24 24"><path d="M11 2v20c-5.07-.5-9-4.79-9-10s3.93-9.5 9-10zm2.03 0v8.99H22c-.47-4.74-4.24-8.52-8.97-8.99zm0 11.01V22c4.74-.47 8.5-4.25 8.97-8.99h-8.97z"/></svg>
        Distribusi Kehadiran
      </div>
      <div class="chart-inner">
        <canvas id="disiplinChart"></canvas>
      </div>
    </div>

    <!-- Right Panel -->
    <div class="right-panel">

      <!-- Filter -->
      <div class="panel-card">
        <div class="card-title">
          <svg viewBox="0 0 24 24"><path d="M4.25 5.61C6.27 8.2 10 13 10 13v6c0 .55.45 1 1 1h2c.55 0 1-.45 1-1v-6s3.72-4.8 5.74-7.39A1 1 0 0019 4H5a1 1 0 00-.75 1.61z"/></svg>
          Filter Data
        </div>
        <form method="GET">
          <div class="filter-field">
            <label class="filter-label">Tanggal</label>
            <input type="date" name="tanggal" class="filter-input" value="<?= $_GET['tanggal']??'' ?>">
          </div>
          <div class="filter-field">
            <label class="filter-label">Cari NIS Siswa</label>
            <input type="text" name="search_nis" class="filter-input" placeholder="Ketik NIS…" value="<?= $_GET['search_nis']??'' ?>">
          </div>
          <div class="filter-btns">
            <button type="submit" class="btn btn-primary">
              <svg viewBox="0 0 24 24"><path d="M15.5 14h-.79l-.28-.27A6.47 6.47 0 0016 9.5 6.5 6.5 0 109.5 16c1.61 0 3.09-.59 4.23-1.57l.27.28v.79l5 4.99L20.49 19l-4.99-5zm-6 0C7.01 14 5 11.99 5 9.5S7.01 5 9.5 5 14 7.01 14 9.5 11.99 14 9.5 14z"/></svg>
              Terapkan
            </button>
            <a href="rekap_absensi.php" class="btn btn-ghost">
              <svg viewBox="0 0 24 24"><path d="M19 6.41L17.59 5 12 10.59 6.41 5 5 6.41 10.59 12 5 17.59 6.41 19 12 13.41 17.59 19 19 17.59 13.41 12z"/></svg>
              Reset
            </a>
          </div>
        </form>
      </div>

      <!-- Aksi Cepat -->
      <div class="panel-card">
        <div class="card-title">
          <svg viewBox="0 0 24 24"><path d="M13 2.05v2.02c3.95.49 7 3.85 7 7.93 0 3.21-1.81 6-4.72 7.28L13 17v5h5l-1.22-1.22C19.91 19.07 22 15.76 22 12c0-5.18-3.95-9.45-9-9.95zM11 2.05C5.95 2.55 2 6.82 2 12c0 3.76 2.09 7.07 5.22 8.78L6 22h5V2.05z"/></svg>
          Aksi Cepat
        </div>
        <div class="action-grid">
          <a href="?proses_alfa=1&tanggal=<?= $_GET['tanggal']??'' ?>&search_nis=<?= $_GET['search_nis']??'' ?>"
             class="btn btn-warning"
             onclick="return confirm('Proses ALFA untuk semua siswa yang belum absen hari ini?')">
            <svg viewBox="0 0 24 24"><path d="M19 6.41L17.59 5 12 10.59 6.41 5 5 6.41 10.59 12 5 17.59 6.41 19 12 13.41 17.59 19 19 17.59 13.41 12z"/></svg>
            Generate Alfa
          </a>
          <a href="?hapus_semua=1"
             class="btn btn-danger"
             onclick="return confirm('PERHATIAN: Ini akan menghapus SEMUA data absensi. Lanjutkan?')">
            <svg viewBox="0 0 24 24"><path d="M6 19c0 1.1.9 2 2 2h8c1.1 0 2-.9 2-2V7H6v12zM19 4h-3.5l-1-1h-5l-1 1H5v2h14V4z"/></svg>
            Kosongkan
          </a>
        </div>
      </div>

    </div>
  </div>

  <!-- TABLE -->
  <div class="main-card fade-in">
    <div class="card-header">
      <h2>
        Data Presensi
        <?= !empty($_GET['tanggal']) ? '— <span style="color:#60a5fa">'.date('d M Y', strtotime($_GET['tanggal'])).'</span>' : 'Seluruh Periode' ?>
      </h2>
      <span class="card-header-count"><?= $total_rows ?> baris data</span>
    </div>
    <div class="table-wrap">
      <table>
        <thead>
          <tr>
            <th>Tanggal</th>
            <th>Waktu</th>
            <th>NIS</th>
            <th>Nama Siswa</th>
            <th>Kelas</th>
            <th>Status</th>
            <th>Aksi</th>
          </tr>
        </thead>
        <tbody>
        <?php
        $avatar_colors = ['#3b82f6','#10b981','#f59e0b','#a855f7','#0ea5e9','#ef4444','#06b6d4','#84cc16'];
        if($total_rows > 0):
          while($data = mysqli_fetch_array($query)):
            $k = $data['keterangan'];
            $badge_map = [
              'Tepat Waktu' => ['b-hadir','<svg viewBox="0 0 24 24"><path d="M9 16.17L4.83 12l-1.42 1.41L9 19 21 7l-1.41-1.41z"/></svg>','Tepat Waktu'],
              'Terlambat'   => ['b-telat', '<svg viewBox="0 0 24 24"><path d="M11.99 2C6.47 2 2 6.48 2 12s4.47 10 9.99 10C17.52 22 22 17.52 22 12S17.52 2 11.99 2zM12 20c-4.42 0-8-3.58-8-8s3.58-8 8-8 8 3.58 8 8-3.58 8-8 8zm.5-13H11v6l5.25 3.15.75-1.23-4.5-2.67V7z"/></svg>', 'Terlambat'],
              'Sakit'       => ['b-sakit', '<svg viewBox="0 0 24 24"><path d="M19 3H5c-1.1 0-1.99.9-1.99 2L3 19c0 1.1.9 2 2 2h14c1.1 0 2-.9 2-2V5c0-1.1-.9-2-2-2zm-7 3c1.93 0 3.5 1.57 3.5 3.5S13.93 13 12 13s-3.5-1.57-3.5-3.5S10.07 6 12 6zm7 13H5v-.23c0-.62.28-1.2.76-1.58A11.12 11.12 0 0112 15c1.99 0 3.84.54 5.24 1.19.48.38.76.97.76 1.58V19z"/></svg>', 'Sakit'],
              'Izin'        => ['b-izin',  '<svg viewBox="0 0 24 24"><path d="M20 4H4c-1.1 0-2 .9-2 2v12c0 1.1.9 2 2 2h16c1.1 0 2-.9 2-2V6c0-1.1-.9-2-2-2zm0 4l-8 5-8-5V6l8 5 8-5v2z"/></svg>', 'Izin'],
              'Alfa'        => ['b-alfa',  '<svg viewBox="0 0 24 24"><path d="M1 21h22L12 2 1 21zm12-3h-2v-2h2v2zm0-4h-2v-4h2v4z"/></svg>', 'Alfa'],
            ];
            [$bcls, $bicon, $blbl] = $badge_map[$k] ?? ['b-alfa','','Tidak Diketahui'];
            $color_idx = abs(crc32($data['nama'])) % count($avatar_colors);
            $av_color  = $avatar_colors[$color_idx];
            $av_init   = mb_strtoupper(mb_substr($data['nama'], 0, 1));
        ?>
          <tr>
            <td class="date-cell"><?= date('d M Y', strtotime($data['tanggal'])) ?></td>
            <td class="time-mono"><?= $data['waktu']=='00:00:00' ? '—' : $data['waktu'] ?></td>
            <td class="nis-cell"><?= $data['nis'] ?></td>
            <td>
              <div class="name-cell">
                <span class="name-avatar" style="background:<?= $av_color ?>"><?= $av_init ?></span>
                <div>
                  <div class="name-text"><?= htmlspecialchars($data['nama']) ?></div>
                  <?php if($data['total_telat_bulan_ini'] > 0): ?>
                    <div class="telat-tag">
                      <svg viewBox="0 0 24 24" style="width:9px;height:9px;fill:currentColor"><path d="M1 21h22L12 2 1 21zm12-3h-2v-2h2v2zm0-4h-2v-4h2v4z"/></svg>
                      Telat <?= $data['total_telat_bulan_ini'] ?>× bulan ini
                    </div>
                  <?php endif; ?>
                </div>
              </div>
            </td>
            <td><?= $data['kelas'] ?></td>
            <td><span class="badge <?= $bcls ?>"><?= $bicon ?> <?= $blbl ?></span></td>
            <td>
              <a href="?hapus=<?= $data['id'] ?>&tanggal=<?= $_GET['tanggal']??'' ?>&search_nis=<?= $_GET['search_nis']??'' ?>"
                 class="btn-action btn-delete"
                 onclick="return confirm('Hapus riwayat absensi ini?')">
                <svg viewBox="0 0 24 24"><path d="M6 19c0 1.1.9 2 2 2h8c1.1 0 2-.9 2-2V7H6v12zM19 4h-3.5l-1-1h-5l-1 1H5v2h14V4z"/></svg>
                Hapus
              </a>
            </td>
          </tr>
        <?php endwhile; else: ?>
          <tr><td colspan="7" class="empty-td">
            <div class="empty-state-icon">
              <svg viewBox="0 0 24 24"><path d="M19 3H5c-1.1 0-2 .9-2 2v14c0 1.1.9 2 2 2h14c1.1 0 2-.9 2-2V5c0-1.1-.9-2-2-2zm-7 3c1.93 0 3.5 1.57 3.5 3.5S13.93 13 12 13s-3.5-1.57-3.5-3.5S10.07 6 12 6zm7 13H5v-.23c0-.62.28-1.2.76-1.58C7.47 15.82 9.64 15 12 15s4.53.82 6.24 2.19c.48.38.76.97.76 1.58V19z"/></svg>
            </div>
            <div class="empty-text">Belum ada data Presensi<?= !empty($_GET['tanggal']) ? ' untuk tanggal ini' : '' ?>.</div>
          </td></tr>
        <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>

</main>

<!-- FOOTER -->
<footer class="footer">
  <div class="footer-links">
    <a href="index.php" onclick="handleNavClick(event,this)">Beranda</a>
    <span class="footer-sep">•</span>
    <a href="dashboard.php" onclick="handleNavClick(event,this)">Data Siswa</a>
    <span class="footer-sep">•</span>
    <a href="rekap_absensi.php">Rekap Presensi</a>
    <span class="footer-sep">•</span>
    <a href="https://www.smkn2jogja.sch.id" target="_blank" rel="noopener">Website Sekolah</a>
  </div>
  <div>&copy; <?= date('Y') ?> SMK Negeri 2 Yogyakarta — Sistem Presensi Fingerprint IoT</div>
  <div style="font-size:11px;color:#334155;margin-top:4px;">Jl. AM Sangaji No.47, Jetis, Yogyakarta &nbsp;|&nbsp; (0274) 513490</div>
</footer>

<!-- MODAL Input Sakit/Izin -->
<div class="modal-overlay" id="izinModal">
  <div class="modal-box">
    <div class="modal-head">
      <div class="modal-head-left">
        <div class="modal-icon-wrap">
          <svg viewBox="0 0 24 24"><path d="M19 3h-1V1h-2v2H8V1H6v2H5c-1.11 0-1.99.9-1.99 2L3 19c0 1.1.89 2 2 2h14c1.1 0 2-.9 2-2V5c0-1.1-.9-2-2-2zm0 16H5V8h14v11zM7 10h5v5H7z"/></svg>
        </div>
        <div>
          <h2>Input / Edit Absensi</h2>
          <p>Masukkan data sakit, izin, atau alfa</p>
        </div>
      </div>
      <button class="modal-close" onclick="closeModal()">
        <svg viewBox="0 0 24 24"><path d="M19 6.41L17.59 5 12 10.59 6.41 5 5 6.41 10.59 12 5 17.59 6.41 19 12 13.41 17.59 19 19 17.59 13.41 12z"/></svg>
      </button>
    </div>
    <form method="POST">
      <div class="form-group">
        <label>NIS Siswa</label>
        <input list="data_siswa" name="nis" class="form-control" placeholder="Ketik NIS atau nama…" required autocomplete="off">
        <datalist id="data_siswa">
          <?php
          $qs = mysqli_query($conn, "SELECT nis,nama,kelas FROM users ORDER BY nis ASC");
          while($s = mysqli_fetch_array($qs))
            echo "<option value='{$s['nis']}'>{$s['nama']} ({$s['kelas']})</option>";
          ?>
        </datalist>
      </div>
      <div class="form-group">
        <label>Tanggal</label>
        <input type="date" name="tanggal" class="form-control" value="<?= date('Y-m-d') ?>" required>
      </div>
      <div class="form-group">
        <label>Keterangan</label>
        <select name="keterangan" class="form-control" required>
          <option value="Sakit">🤒 Sakit</option>
          <option value="Izin">✉️ Izin</option>
          <option value="Alfa">❌ Alfa</option>
        </select>
      </div>
      <div class="modal-foot">
        <button type="button" class="btn btn-ghost" onclick="closeModal()">Batal</button>
        <button type="submit" name="simpan_izin" class="btn btn-primary">
          <svg viewBox="0 0 24 24"><path d="M17 3H5c-1.11 0-2 .9-2 2v14c0 1.1.89 2 2 2h14c1.1 0 2-.9 2-2V7l-4-4zm-5 16c-1.66 0-3-1.34-3-3s1.34-3 3-3 3 1.34 3 3-1.34 3-3 3zm3-10H5V5h10v4z"/></svg>
          Simpan Data
        </button>
      </div>
    </form>
  </div>
</div>

<button class="scroll-top" id="scrollTopBtn" onclick="window.scrollTo({top:0,behavior:'smooth'})">
  <svg viewBox="0 0 24 24"><path d="M7.41 15.41L12 10.83l4.59 4.58L18 14l-6-6-6 6z"/></svg>
</button>
<div class="toast" id="toast"></div>

<script>
// CLOCK
function tick(){
  const n = new Date();
  document.getElementById('clock').textContent =
    n.toLocaleDateString('id-ID',{weekday:'short',day:'numeric',month:'short'}) + ' · ' +
    n.toLocaleTimeString('id-ID',{hour:'2-digit',minute:'2-digit',second:'2-digit',hour12:false}).replace(/\./g,':');
}
setInterval(tick, 1000); tick();

// NAVBAR + SCROLL TOP
window.addEventListener('scroll', () => {
  document.getElementById('navbar').classList.toggle('scrolled', window.scrollY > 20);
  document.getElementById('scrollTopBtn').classList.toggle('visible', window.scrollY > 300);
});

// HAMBURGER
function toggleMenu(){
  document.getElementById('hamburger').classList.toggle('open');
  document.getElementById('mobileMenu').classList.toggle('open');
}
document.addEventListener('click', function(e){
  const btn = document.getElementById('hamburger');
  const menu = document.getElementById('mobileMenu');
  if(!btn.contains(e.target) && !menu.contains(e.target)){
    btn.classList.remove('open'); menu.classList.remove('open');
  }
});

// PAGE TRANSITION — identik dashboard.php
function handleNavClick(e, el){
  e.preventDefault();
  const href = el.getAttribute('href');
  const overlay = document.getElementById('page-transition');
  overlay.style.animation = 'none';
  overlay.style.opacity = '1';
  overlay.style.clipPath = 'inset(0 0 0 0)';
  overlay.style.pointerEvents = 'all';
  setTimeout(() => { window.location.href = href; }, 320);
}

// MODAL
const modal = document.getElementById('izinModal');
function openModal()  { modal.classList.add('open');  document.body.style.overflow = 'hidden'; }
function closeModal() { modal.classList.remove('open'); document.body.style.overflow = ''; }
modal.addEventListener('click', e => { if(e.target === modal) closeModal(); });
document.addEventListener('keydown', e => { if(e.key === 'Escape') closeModal(); });

// TOAST
let toastTimer;
function showToast(icon, msg, color='#3b82f6'){
  const icons = {
    check: '<path d="M9 16.17L4.83 12l-1.42 1.41L9 19 21 7l-1.41-1.41z"/>',
    info:  '<path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm1 15h-2v-6h2v6zm0-8h-2V7h2v2z"/>',
  };
  const t = document.getElementById('toast');
  t.innerHTML = `<span class="toast-icon" style="background:${color}"><svg viewBox="0 0 24 24">${icons[icon]||icons.info}</svg></span><span>${msg}</span>`;
  t.classList.add('show');
  clearTimeout(toastTimer);
  toastTimer = setTimeout(() => t.classList.remove('show'), 3000);
}

// FADE IN
const obs = new IntersectionObserver(entries => {
  entries.forEach((e, i) => {
    if(e.isIntersecting){ setTimeout(() => e.target.classList.add('visible'), i*100); obs.unobserve(e.target); }
  });
}, {threshold:.08});
document.querySelectorAll('.fade-in').forEach(el => obs.observe(el));

// DOUGHNUT CHART
document.addEventListener('DOMContentLoaded', () => {
  const ctx = document.getElementById('disiplinChart').getContext('2d');
  const vals   = [<?=$jml_tepat?>,<?=$jml_telat?>,<?=$jml_sakit?>,<?=$jml_izin?>,<?=$jml_alfa?>];
  const tot    = vals.reduce((a,b) => a+b, 0);
  const labels = tot === 0 ? ['Belum ada data'] : ['Tepat Waktu','Terlambat','Sakit','Izin','Alfa'];
  const data   = tot === 0 ? [1] : vals;
  const colors = tot === 0 ? ['rgba(255,255,255,0.05)'] : ['#10b981','#f59e0b','#0ea5e9','#a855f7','#ef4444'];
  const borders= tot === 0 ? ['rgba(255,255,255,0.08)'] : ['#065f46','#92400e','#075985','#6b21a8','#991b1b'];

  new Chart(ctx, {
    type: 'doughnut',
    data: {
      labels,
      datasets: [{
        data, backgroundColor: colors, borderColor: borders,
        borderWidth: 1, hoverOffset: 10,
        hoverBorderColor: '#fff', hoverBorderWidth: 2
      }]
    },
    options: {
      responsive: true, maintainAspectRatio: false, cutout: '65%',
      plugins: {
        legend: {
          position: 'right',
          labels: { color:'#94a3b8', boxWidth:10, borderRadius:4, useBorderRadius:true, font:{size:12,family:'Poppins'}, padding:16 }
        },
        tooltip: {
          enabled: tot !== 0,
          backgroundColor: 'rgba(15,23,42,.95)',
          borderColor: 'rgba(255,255,255,.1)',
          borderWidth: 1, padding: 12,
          titleColor: '#fff', bodyColor: '#94a3b8',
          titleFont: {family:'Poppins', weight:'600'},
          callbacks: {
            label: ctx => ` ${ctx.label}: ${ctx.parsed} siswa (${Math.round(ctx.parsed/tot*100)}%)`
          }
        }
      },
      animation: { animateRotate: true, duration: 1000, easing: 'easeInOutQuart' }
    }
  });
});
</script>
</body>
</html>