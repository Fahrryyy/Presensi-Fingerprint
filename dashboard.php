<?php
session_start();
include "koneksi.php";

if (!isset($_SESSION['admin'])) {
    header("Location: index.php");
    exit;
}

if (isset($_GET['waiting_enroll'])) {
    $id_target = $_GET['waiting_enroll'];
    mysqli_query($conn, "INSERT INTO sys_config (id, status, enroll_id) VALUES (1, 'enroll', '$id_target') 
                        ON DUPLICATE KEY UPDATE status='enroll', enroll_id='$id_target'");
}

if (isset($_POST['update'])) {
    $finger_id = mysqli_real_escape_string($conn, $_POST['finger_id']);
    $nis       = mysqli_real_escape_string($conn, $_POST['nis']);
    $nama      = mysqli_real_escape_string($conn, $_POST['nama']);
    $kelas     = mysqli_real_escape_string($conn, $_POST['kelas']);
    $update = mysqli_query($conn, "UPDATE users SET nis='$nis', nama='$nama', kelas='$kelas' WHERE finger_id='$finger_id'");
    if ($update) echo "<script>alert('Data berhasil diperbarui'); window.location='dashboard.php';</script>";
    else echo "<script>alert('Gagal memperbarui data');</script>";
}

if (isset($_POST['tambah'])) {
    $finger_id = mysqli_real_escape_string($conn, $_POST['finger_id']);
    $nis       = mysqli_real_escape_string($conn, $_POST['nis']);
    $nama      = mysqli_real_escape_string($conn, $_POST['nama']);
    $kelas     = mysqli_real_escape_string($conn, $_POST['kelas']);
    $cek = mysqli_query($conn, "SELECT * FROM users WHERE finger_id='$finger_id' OR nis='$nis'");
    if (mysqli_num_rows($cek) > 0) {
        echo "<script>alert('Gagal! Finger ID atau NIS sudah terdaftar.'); window.location='dashboard.php?tambah=1';</script>";
    } else {
        $insert = mysqli_query($conn, "INSERT INTO users (finger_id, nis, nama, kelas) VALUES ('$finger_id', '$nis', '$nama', '$kelas')");
        if ($insert) {
            mysqli_query($conn, "INSERT INTO sys_config (id, status, enroll_id) VALUES (1, 'enroll', '$finger_id') 
                                ON DUPLICATE KEY UPDATE status='enroll', enroll_id='$finger_id'");
            echo "<script>alert('Data $nama berhasil disimpan. Silakan tempelkan jari ke alat.'); window.location='dashboard.php?waiting_enroll=$finger_id';</script>";
        } else {
            $error = mysqli_error($conn);
            echo "<script>alert('Gagal simpan: $error'); window.location='dashboard.php';</script>";
        }
    }
}

if (isset($_GET['hapus'])) {
    $finger_id = $_GET['hapus'];
    $hapus = mysqli_query($conn, "DELETE FROM users WHERE finger_id='$finger_id'");
    if ($hapus) echo "<script>alert('Data berhasil dihapus'); window.location='dashboard.php';</script>";
}

$res_next_id  = mysqli_query($conn, "SELECT MAX(finger_id) as max_id FROM users");
$row_next_id  = mysqli_fetch_assoc($res_next_id);
$next_id      = (int)($row_next_id['max_id'] ?? 0) + 1;

$query = mysqli_query($conn, "SELECT * FROM users ORDER BY finger_id ASC");
$total = mysqli_num_rows($query);
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Dashboard Admin — Sistem Presensi SMKN 2 Yogyakarta</title>
<link rel="icon" type="image/png" href="Gambar1.png">
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<style>
/* =============================================
   CSS VARIABLES — sama persis dengan index.php
============================================= */
:root {
  --primary:    #3b82f6;
  --primary-h:  #2563eb;
  --green:      #10b981;
  --red:        #ef4444;
  --orange:     #f59e0b;
  --sky:        #0ea5e9;
  --purple:     #a855f7;
  --glass-bg:   rgba(30,41,59,.82);
  --glass-border: rgba(255,255,255,.09);
  --card-bg:    rgba(30,41,59,.65);
  --radius:     16px;
  --radius-sm:  10px;
}
*, *::before, *::after { margin:0; padding:0; box-sizing:border-box; font-family:'Poppins',sans-serif; }

/* =============================================
   PAGE TRANSITION — sama dengan index.php
============================================= */
#page-transition {
  position:fixed; inset:0; z-index:9999;
  background:rgba(15,23,42,1); pointer-events:none;
  animation: pageReveal .55s cubic-bezier(.77,0,.18,1) forwards;
}
@keyframes pageReveal {
  from { opacity:1; clip-path:inset(0 0 0 0); }
  to   { opacity:0; clip-path:inset(0 0 100% 0); }
}

/* =============================================
   BODY & BACKGROUND — sama persis index.php
============================================= */
body { min-height:100vh; color:#fff; }
.bg-layer {
  position:fixed; inset:0; z-index:-1;
  background:url('sekolah.jpg') center/cover no-repeat;
}
@supports (-webkit-touch-callout: none) {
  .bg-layer { background-attachment: scroll; }
}
.bg-layer::after {
  content:''; position:absolute; inset:0;
  background:linear-gradient(rgba(15,23,42,.80), rgba(15,23,42,.92));
}

/* =============================================
   NAVBAR — diselaraskan dengan index.php
============================================= */
.navbar {
  background:rgba(15,23,42,.5);
  backdrop-filter:blur(18px); -webkit-backdrop-filter:blur(18px);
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
.nav-link:hover { background:rgba(59,130,246,.15); color:#93c5fd; }
.nav-link.active { background:rgba(59,130,246,.2); color:var(--primary); }

.nav-right { display:flex; align-items:center; gap:10px; }
.nav-clock {
  font-size:12px; color:#64748b; background:rgba(0,0,0,.25);
  padding:7px 14px; border-radius:50px; white-space:nowrap;
  font-variant-numeric:tabular-nums;
}

/* Buttons — selaras dengan index.php .login-btn */
.btn {
  display:inline-flex; align-items:center; gap:7px;
  padding:9px 20px; border-radius:50px; font-size:13px;
  font-weight:500; border:none; cursor:pointer;
  text-decoration:none; transition:all .25s; font-family:'Poppins',sans-serif;
}
.btn svg { width:15px; height:15px; fill:currentColor; flex-shrink:0; }
.btn-ghost {
  background:rgba(255,255,255,.07); color:#cbd5e1;
  border:1px solid rgba(255,255,255,.1);
}
.btn-ghost:hover { background:rgba(255,255,255,.13); color:#fff; }
.btn-primary { background:var(--primary); color:#fff; }
.btn-primary:hover { background:var(--primary-h); transform:translateY(-1px); box-shadow:0 6px 16px rgba(59,130,246,.45); }
.btn-success { background:var(--green); color:#fff; }
.btn-success:hover { background:#059669; transform:translateY(-1px); box-shadow:0 6px 16px rgba(16,185,129,.4); }
.btn-orange { background:var(--orange); color:#fff; }
.btn-orange:hover { background:#d97706; transform:translateY(-1px); }

/* =============================================
   HAMBURGER & MOBILE MENU
============================================= */
.hamburger {
  display:none; flex-direction:column; justify-content:center; gap:5px;
  width:38px; height:38px;
  background:rgba(255,255,255,.07); border:1px solid rgba(255,255,255,.1);
  border-radius:8px; cursor:pointer; padding:8px; flex-shrink:0;
}
.hamburger span { display:block; width:100%; height:2px; background:#94a3b8; border-radius:2px; transition:all .3s; }
.hamburger.open span:nth-child(1) { transform:translateY(7px) rotate(45deg); }
.hamburger.open span:nth-child(2) { opacity:0; transform:scaleX(0); }
.hamburger.open span:nth-child(3) { transform:translateY(-7px) rotate(-45deg); }

.mobile-menu {
  display:none; position:fixed;
  top:72px; left:0; right:0;
  background:rgba(8,15,28,.97);
  backdrop-filter:blur(24px); -webkit-backdrop-filter:blur(24px);
  border-bottom:1px solid rgba(255,255,255,.08);
  z-index:999; padding:10px 16px 16px;
  flex-direction:column; gap:4px;
  transform:translateY(-8px); opacity:0; transition:all .25s;
}
.mobile-menu.open { display:flex; transform:translateY(0); opacity:1; }
.mobile-menu .nav-link { padding:12px 16px; border-radius:10px; font-size:14px; display:flex; }
.mobile-menu-divider { height:1px; background:rgba(255,255,255,.07); margin:6px 0; }

/* =============================================
   SIDE DECORATIONS — sama persis index.php
============================================= */
.side-deco {
  position:fixed; top:0; bottom:0;
  width:calc((100vw - 1160px) / 2);
  pointer-events:none; z-index:0; overflow:hidden;
}
.side-left { left:0; } .side-right { right:0; }
@media(max-width:1300px) { .side-deco { display:none; } }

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
.side-status-dot { width:8px; height:8px; border-radius:50%; animation:pulse 2s ease-in-out infinite; }
@keyframes pulse { 0%,100%{box-shadow:0 0 0 0 currentColor} 50%{box-shadow:0 0 0 4px transparent} }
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
   MAIN CONTENT
============================================= */
main { max-width:1160px; margin:0 auto; padding:28px 36px 60px; position:relative; z-index:1; }

/* Page Header */
.page-header { display:flex; align-items:center; justify-content:space-between; margin-bottom:24px; gap:16px; flex-wrap:wrap; }
.page-title h1 { font-size:22px; font-weight:700; color:#fff; display:flex; align-items:center; gap:10px; }
.page-title h1 svg { width:22px; height:22px; fill:var(--primary); }
.page-title p { font-size:13px; color:#64748b; margin-top:3px; }
.page-actions { display:flex; gap:10px; flex-wrap:wrap; }

/* =============================================
   STAT CARDS — glass style selaras index.php
============================================= */
.stats-grid { display:grid; grid-template-columns:repeat(3,1fr); gap:14px; margin-bottom:20px; }
.stat-card {
  background:var(--card-bg);
  backdrop-filter:blur(16px); -webkit-backdrop-filter:blur(16px);
  border:1px solid var(--glass-border); border-radius:var(--radius);
  padding:20px 22px; position:relative; overflow:hidden;
  transition:transform .2s, box-shadow .2s;
}
.stat-card:hover { transform:translateY(-3px); box-shadow:0 14px 36px rgba(0,0,0,.3); }
.stat-bar { position:absolute; top:0; left:0; right:0; height:3px; }
.stat-card-icon {
  width:44px; height:44px; border-radius:12px;
  display:flex; align-items:center; justify-content:center;
  margin-bottom:14px;
}
.stat-card-icon svg { width:22px; height:22px; fill:currentColor; }
.stat-label { font-size:11px; color:#64748b; font-weight:500; text-transform:uppercase; letter-spacing:.5px; }
.stat-val   { font-size:30px; font-weight:700; color:#fff; line-height:1.1; margin-top:4px; }
.stat-sub   { font-size:12px; color:#64748b; margin-top:4px; }

/* =============================================
   ENROLL ALERT
============================================= */
.enroll-alert {
  background:rgba(245,158,11,.1); border:1px solid rgba(245,158,11,.35);
  border-radius:var(--radius); padding:22px 26px; margin-bottom:20px;
  display:flex; align-items:center; gap:20px; flex-wrap:wrap;
}
.enroll-icon-wrap {
  width:56px; height:56px; border-radius:14px;
  background:rgba(245,158,11,.15); border:1px solid rgba(245,158,11,.3);
  display:flex; align-items:center; justify-content:center; flex-shrink:0;
}
.enroll-icon-wrap svg { width:28px; height:28px; fill:#fbbf24; }
.enroll-text h3 { font-size:16px; font-weight:700; color:#fbbf24; margin-bottom:4px; }
.enroll-text p  { font-size:13px; color:#fde68a; }
.enroll-badge {
  display:inline-flex; align-items:center; gap:7px;
  background:rgba(245,158,11,.2); border:1px solid rgba(245,158,11,.4);
  color:#fbbf24; padding:6px 14px; border-radius:50px; font-size:12px; font-weight:700;
  margin-top:8px; animation:badgePulse 2s ease-in-out infinite;
}
@keyframes badgePulse { 0%,100%{opacity:1} 50%{opacity:.7} }
.enroll-dot { width:7px; height:7px; border-radius:50%; background:#fbbf24; animation:enrollDotBlink 1s infinite; }
@keyframes enrollDotBlink { 0%,100%{opacity:1} 50%{opacity:.2} }

/* =============================================
   MAIN CARD — glass selaras index.php panels
============================================= */
.main-card {
  background:var(--card-bg);
  backdrop-filter:blur(16px); -webkit-backdrop-filter:blur(16px);
  border:1px solid var(--glass-border); border-radius:var(--radius);
  overflow:hidden;
  box-shadow:0 10px 30px rgba(0,0,0,.2);
}

.card-header {
  display:flex; align-items:center; justify-content:space-between;
  padding:18px 24px; border-bottom:1px solid rgba(255,255,255,.06);
  flex-wrap:wrap; gap:14px;
}
.card-header-left { display:flex; align-items:center; gap:10px; }
.card-header h2 { font-size:15px; font-weight:600; color:#fff; }
.card-header-count { font-size:12px; color:#475569; font-weight:400; }
.card-actions { display:flex; gap:10px; align-items:center; flex-wrap:wrap; }

/* Search */
.search-wrap { position:relative; }
.search-wrap .search-icon-abs { position:absolute; left:12px; top:50%; transform:translateY(-50%); width:15px; height:15px; fill:#64748b; }
.search-input {
  background:rgba(255,255,255,.06); border:1px solid rgba(255,255,255,.1);
  color:#fff; padding:9px 14px 9px 36px; border-radius:50px; font-size:13px;
  font-family:inherit; outline:none; width:220px; transition:all .2s;
}
.search-input::placeholder { color:#475569; }
.search-input:focus { border-color:rgba(59,130,246,.5); background:rgba(59,130,246,.08); width:260px; box-shadow:0 0 0 3px rgba(59,130,246,.12); }

/* =============================================
   FORM SECTION
============================================= */
.form-section {
  padding:20px 24px; border-bottom:1px solid rgba(255,255,255,.06);
  background:rgba(255,255,255,.02);
}
.form-title { font-size:14px; font-weight:600; color:#fff; margin-bottom:14px; display:flex; align-items:center; gap:8px; }
.form-title .form-dot { width:8px; height:8px; border-radius:50%; }
.form-grid { display:grid; grid-template-columns:repeat(4,1fr) auto auto; gap:10px; align-items:end; }
.form-field { display:flex; flex-direction:column; gap:5px; }
.form-field label { font-size:11px; color:#64748b; font-weight:600; letter-spacing:.3px; text-transform:uppercase; }
.form-input {
  background:rgba(255,255,255,.07); border:1px solid rgba(255,255,255,.12);
  color:#fff; padding:10px 14px; border-radius:var(--radius-sm);
  font-size:13px; font-family:inherit; outline:none; transition:all .2s; width:100%;
}
.form-input::placeholder { color:#475569; }
.form-input:focus { border-color:rgba(59,130,246,.5); background:rgba(59,130,246,.08); box-shadow:0 0 0 3px rgba(59,130,246,.12); }
.form-input:read-only { opacity:.55; cursor:not-allowed; }

.btn-save {
  background:var(--primary); color:#fff; border:none;
  padding:10px 20px; border-radius:var(--radius-sm); font-size:13px;
  font-weight:600; cursor:pointer; font-family:inherit; white-space:nowrap;
  transition:all .2s; align-self:end; display:inline-flex; align-items:center; gap:7px;
}
.btn-save svg { width:14px; height:14px; fill:currentColor; }
.btn-save:hover { background:var(--primary-h); transform:translateY(-1px); box-shadow:0 6px 16px rgba(59,130,246,.35); }
.btn-save.edit { background:var(--orange); }
.btn-save.edit:hover { background:#d97706; box-shadow:0 6px 16px rgba(245,158,11,.3); }
.btn-cancel {
  color:#64748b; font-size:13px; text-decoration:none; padding:10px 14px;
  border-radius:var(--radius-sm); transition:all .2s; white-space:nowrap;
  align-self:end; display:inline-flex; align-items:center; gap:6px; cursor:pointer; border:none; background:none; font-family:inherit;
}
.btn-cancel svg { width:14px; height:14px; fill:currentColor; }
.btn-cancel:hover { color:var(--red); background:rgba(239,68,68,.08); }

/* =============================================
   TABLE — responsive selaras index.php
============================================= */
.table-wrap { overflow-x:auto; -webkit-overflow-scrolling:touch; }
.table-wrap::-webkit-scrollbar { height:4px; }
.table-wrap::-webkit-scrollbar-track { background:rgba(255,255,255,.04); border-radius:4px; }
.table-wrap::-webkit-scrollbar-thumb { background:rgba(255,255,255,.15); border-radius:4px; }

table { width:100%; border-collapse:collapse; min-width:560px; }
thead th {
  padding:11px 18px; text-align:left;
  font-size:10.5px; font-weight:700; color:#475569;
  text-transform:uppercase; letter-spacing:.6px;
  background:rgba(255,255,255,.02);
  border-bottom:1px solid rgba(255,255,255,.06);
  white-space:nowrap;
}
tbody td { padding:13px 18px; font-size:13px; color:#cbd5e1; border-bottom:1px solid rgba(255,255,255,.04); vertical-align:middle; }
tbody tr:last-child td { border-bottom:none; }
tbody tr { transition:background .15s; animation:rowSlide .35s ease both; }
@keyframes rowSlide { from{opacity:0;transform:translateY(-6px)} to{opacity:1;transform:translateY(0)} }
tbody tr:nth-child(1){animation-delay:.04s} tbody tr:nth-child(2){animation-delay:.08s}
tbody tr:nth-child(3){animation-delay:.12s} tbody tr:nth-child(4){animation-delay:.16s}
tbody tr:nth-child(5){animation-delay:.20s}
tbody tr:hover td { background:rgba(255,255,255,.025); }
tbody tr.row-new td { background:rgba(245,158,11,.05); }
tbody tr.row-new:hover td { background:rgba(245,158,11,.1); }

.id-badge {
  font-weight:700; color:#fff; background:rgba(59,130,246,.2);
  border:1px solid rgba(59,130,246,.3); padding:3px 10px;
  border-radius:6px; font-size:12px; font-family:monospace;
}
.name-cell { display:flex; align-items:center; gap:8px; }
.name-avatar {
  width:28px; height:28px; border-radius:8px;
  display:flex; align-items:center; justify-content:center;
  font-size:11px; font-weight:700; color:#fff; flex-shrink:0;
}
.name-text { color:#fff; font-weight:500; }
.new-tag {
  background:rgba(245,158,11,.2); color:#fbbf24;
  font-size:10px; font-weight:700; padding:2px 7px;
  border-radius:4px; margin-left:4px; border:1px solid rgba(245,158,11,.3);
}
.actions { display:flex; gap:6px; align-items:center; }

/* Action buttons — selaras glass style index */
.btn-action {
  padding:5px 12px; border-radius:7px; font-size:12px; font-weight:600;
  cursor:pointer; text-decoration:none; transition:all .2s;
  display:inline-flex; align-items:center; gap:5px; border:1px solid transparent;
  font-family:inherit;
}
.btn-action svg { width:13px; height:13px; fill:currentColor; flex-shrink:0; }
.btn-edit {
  background:rgba(245,158,11,.15); color:#fbbf24;
  border-color:rgba(245,158,11,.3);
}
.btn-edit:hover { background:rgba(245,158,11,.28); }
.btn-delete {
  background:rgba(239,68,68,.15); color:#f87171;
  border-color:rgba(239,68,68,.3);
}
.btn-delete:hover { background:rgba(239,68,68,.28); }

/* Empty state — selaras index.php */
.empty-row td { text-align:center; padding:48px 0; }
.empty-state-icon {
  width:52px; height:52px; margin:0 auto 12px;
  background:rgba(255,255,255,.04); border:1px solid rgba(255,255,255,.07);
  border-radius:14px; display:flex; align-items:center; justify-content:center;
  animation:emptyFloat 2.5s ease-in-out infinite;
}
.empty-state-icon svg { width:26px; height:26px; fill:#475569; }
@keyframes emptyFloat { 0%,100%{transform:translateY(0)} 50%{transform:translateY(-8px)} }
.empty-state-text { font-size:13px; color:#475569; margin-top:4px; }

/* =============================================
   TOAST — sama persis index.php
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

/* =============================================
   FOOTER — selaras index.php
============================================= */
.footer {
  text-align:center; padding:24px 20px 20px;
  color:#475569; font-size:12px;
  border-top:1px solid rgba(255,255,255,.06); margin-top:12px;
}
.footer-links { display:flex; justify-content:center; gap:20px; margin-bottom:8px; flex-wrap:wrap; }
.footer-links a { color:#64748b; text-decoration:none; font-size:12px; transition:color .2s; }
.footer-links a:hover { color:#94a3b8; }
.footer-sep { color:#334155; }

/* Scroll top — sama persis index.php */
.scroll-top {
  position:fixed; bottom:24px; right:20px; z-index:500;
  width:40px; height:40px; border-radius:10px;
  background:rgba(59,130,246,.2); border:1px solid rgba(59,130,246,.35);
  color:var(--primary); cursor:pointer;
  display:none; align-items:center; justify-content:center;
  transition:all .25s; backdrop-filter:blur(10px);
}
.scroll-top svg { width:16px; height:16px; fill:currentColor; }
.scroll-top.visible { display:flex; }
.scroll-top:hover { background:rgba(59,130,246,.4); transform:translateY(-2px); }

/* Fade in — sama dengan index.php */
.fade-in { opacity:0; transform:translateY(22px); transition:opacity .55s ease,transform .55s ease; }
.fade-in.visible { opacity:1; transform:translateY(0); }

/* =============================================
   RESPONSIVE
============================================= */
@media(max-width:1000px) {
  .navbar { padding:0 18px; }
  .nav-center { display:none; }
  .hamburger { display:flex; }
  main { padding:22px 18px 60px; }
  .stats-grid { grid-template-columns:1fr 1fr; }
  .form-grid { grid-template-columns:1fr 1fr; }
  .search-input { width:180px; }
  .search-input:focus { width:200px; }
}
@media(max-width:640px) {
  .navbar { height:60px; padding:0 14px; }
  .mobile-menu { top:60px; }
  .nav-clock { display:none; }
  .nav-title { font-size:15px; }
  .nav-sub { display:none; }
  main { padding:16px 12px 60px; }
  .page-header { flex-direction:column; align-items:flex-start; }
  .page-actions { width:100%; }
  .page-actions .btn { flex:1; justify-content:center; }
  .stats-grid { grid-template-columns:1fr 1fr; gap:10px; }
  .stat-val { font-size:24px; }
  .stat-card { padding:16px 14px; }
  .card-header { flex-direction:column; align-items:flex-start; padding:14px 16px; }
  .card-actions { width:100%; }
  .search-wrap { flex:1; }
  .search-input, .search-input:focus { width:100%; }
  .form-grid { grid-template-columns:1fr; }
  .form-section { padding:16px; }
  thead th, tbody td { padding:10px 12px; }
  .enroll-alert { flex-direction:column; gap:12px; padding:18px; }
}
@media(max-width:400px) {
  .stats-grid { grid-template-columns:1fr; }
}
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
  <div class="side-label">Dashboard Admin • SMKN 2 Yogyakarta</div>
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
    <div class="side-status-item"><div class="side-status-dot" style="background:#10b981;box-shadow:0 0 6px rgba(16,185,129,.6);"></div><div class="side-status-label">Online</div></div>
    <div class="side-status-item"><div class="side-status-dot" style="background:#3b82f6;box-shadow:0 0 6px rgba(59,130,246,.6);animation-delay:-.8s;"></div><div class="side-status-label">IoT</div></div>
    <div class="side-status-item"><div class="side-status-dot" style="background:#a855f7;box-shadow:0 0 6px rgba(168,85,247,.6);animation-delay:-1.6s;"></div><div class="side-status-label">Sync</div></div>
  </div>
  <div style="position:absolute;top:80px;right:12px;width:30px;height:30px;border-top:1px solid rgba(59,130,246,.3);border-right:1px solid rgba(59,130,246,.3);"></div>
  <div style="position:absolute;bottom:60px;left:12px;width:30px;height:30px;border-bottom:1px solid rgba(59,130,246,.3);border-left:1px solid rgba(59,130,246,.3);"></div>
  <div class="side-label">IoT Fingerprint Hub • Real-Time</div>
</div>

<!-- NAVBAR -->
<nav class="navbar" id="navbar">
  <div class="nav-brand">
    <div class="nav-logo">
      <img src="Gambar1.png" alt="Logo" onerror="this.style.display='none'">
    </div>
    <div>
      <div class="nav-title">Dashboard Admin
        <span class="nav-sub">SMKN 2 Yogyakarta</span>
      </div>
    </div>
  </div>

  <!-- Nav Links dengan SVG icon -->
  <div class="nav-center">
    <a href="index.php" class="nav-link" onclick="handleNavClick(event,this)">
      <svg viewBox="0 0 24 24"><path d="M10 20v-6h4v6h5v-8h3L12 3 2 12h3v8z"/></svg>
      Beranda
    </a>
    <a href="dashboard.php" class="nav-link active">
      <svg viewBox="0 0 24 24"><path d="M16 11c1.66 0 2.99-1.34 2.99-3S17.66 5 16 5c-1.66 0-3 1.34-3 3s1.34 3 3 3zm-8 0c1.66 0 2.99-1.34 2.99-3S9.66 5 8 5C6.34 5 5 6.34 5 8s1.34 3 3 3zm0 2c-2.33 0-7 1.17-7 3.5V19h14v-2.5c0-2.33-4.67-3.5-7-3.5zm8 0c-.29 0-.62.02-.97.05 1.16.84 1.97 1.97 1.97 3.45V19h6v-2.5c0-2.33-4.67-3.5-7-3.5z"/></svg>
      Data Siswa
    </a>
    <a href="rekap_absensi.php" class="nav-link" onclick="handleNavClick(event,this)">
      <svg viewBox="0 0 24 24"><path d="M19 3H5c-1.1 0-2 .9-2 2v14c0 1.1.9 2 2 2h14c1.1 0 2-.9 2-2V5c0-1.1-.9-2-2-2zm-7 3c1.93 0 3.5 1.57 3.5 3.5S13.93 13 12 13s-3.5-1.57-3.5-3.5S10.07 6 12 6zm7 13H5v-.23c0-.62.28-1.2.76-1.58C7.47 15.82 9.64 15 12 15s4.53.82 6.24 2.19c.48.38.76.97.76 1.58V19z"/></svg>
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
  <a href="dashboard.php" class="nav-link active">
    <svg viewBox="0 0 24 24"><path d="M16 11c1.66 0 2.99-1.34 2.99-3S17.66 5 16 5c-1.66 0-3 1.34-3 3s1.34 3 3 3zm-8 0c1.66 0 2.99-1.34 2.99-3S9.66 5 8 5C6.34 5 5 6.34 5 8s1.34 3 3 3zm0 2c-2.33 0-7 1.17-7 3.5V19h14v-2.5c0-2.33-4.67-3.5-7-3.5zm8 0c-.29 0-.62.02-.97.05 1.16.84 1.97 1.97 1.97 3.45V19h6v-2.5c0-2.33-4.67-3.5-7-3.5z"/></svg>
    Data Siswa
  </a>
  <a href="rekap_absensi.php" class="nav-link" onclick="handleNavClick(event,this)">
    <svg viewBox="0 0 24 24"><path d="M19 3H5c-1.1 0-2 .9-2 2v14c0 1.1.9 2 2 2h14c1.1 0 2-.9 2-2V5c0-1.1-.9-2-2-2zm-7 3c1.93 0 3.5 1.57 3.5 3.5S13.93 13 12 13s-3.5-1.57-3.5-3.5S10.07 6 12 6zm7 13H5v-.23c0-.62.28-1.2.76-1.58C7.47 15.82 9.64 15 12 15s4.53.82 6.24 2.19c.48.38.76.97.76 1.58V19z"/></svg>
    Rekap
  </a>
  <div class="mobile-menu-divider"></div>
  <a href="index.php" class="nav-link" onclick="handleNavClick(event,this)">
    <svg viewBox="0 0 24 24"><path d="M20 11H7.83l5.59-5.59L12 4l-8 8 8 8 1.41-1.41L7.83 13H20v-2z"/></svg>
    Kembali ke Beranda
  </a>
</div>

<!-- MAIN -->
<main>

  <!-- Page Header -->
  <div class="page-header fade-in">
    <div class="page-title">
      <h1>
        <svg viewBox="0 0 24 24"><path d="M12 12c2.21 0 4-1.79 4-4s-1.79-4-4-4-4 1.79-4 4 1.79 4 4 4zm0 2c-2.67 0-8 1.34-8 4v2h16v-2c0-2.66-5.33-4-8-4z"/></svg>
        Manajemen Data Siswa
      </h1>
      <p>Kelola data siswa dan pendaftaran sidik jari fingerprint</p>
    </div>
    <div class="page-actions">
      <button onclick="exportTableToCSV('data_siswa.csv')" class="btn btn-success">
        <svg viewBox="0 0 24 24"><path d="M19 9h-4V3H9v6H5l7 7 7-7zM5 18v2h14v-2H5z"/></svg>
        Export CSV
      </button>
      <a href="?tambah=1" class="btn btn-primary">
        <svg viewBox="0 0 24 24"><path d="M19 13h-6v6h-2v-6H5v-2h6V5h2v6h6v2z"/></svg>
        Tambah Siswa
      </a>
    </div>
  </div>

  <!-- Stats -->
  <div class="stats-grid fade-in">
    <div class="stat-card">
      <div class="stat-bar" style="background:linear-gradient(90deg,var(--primary),#60a5fa)"></div>
      <div class="stat-card-icon" style="background:rgba(59,130,246,.15);color:#60a5fa;">
        <svg viewBox="0 0 24 24"><path d="M16 11c1.66 0 2.99-1.34 2.99-3S17.66 5 16 5c-1.66 0-3 1.34-3 3s1.34 3 3 3zm-8 0c1.66 0 2.99-1.34 2.99-3S9.66 5 8 5C6.34 5 5 6.34 5 8s1.34 3 3 3zm0 2c-2.33 0-7 1.17-7 3.5V19h14v-2.5c0-2.33-4.67-3.5-7-3.5zm8 0c-.29 0-.62.02-.97.05 1.16.84 1.97 1.97 1.97 3.45V19h6v-2.5c0-2.33-4.67-3.5-7-3.5z"/></svg>
      </div>
      <div class="stat-label">Total Siswa Terdaftar</div>
      <div class="stat-val"><?= $total ?></div>
      <div class="stat-sub">Finger ID teregistrasi</div>
    </div>
    <div class="stat-card">
      <div class="stat-bar" style="background:linear-gradient(90deg,var(--green),#34d399)"></div>
      <div class="stat-card-icon" style="background:rgba(16,185,129,.15);color:#34d399;">
        <svg viewBox="0 0 24 24"><path d="M1 9l2 2c4.97-4.97 13.03-4.97 18 0l2-2C16.93 2.93 7.08 2.93 1 9zm8 8l3 3 3-3c-1.65-1.66-4.34-1.66-6 0zm-4-4l2 2c2.76-2.76 7.24-2.76 10 0l2-2C15.14 9.14 8.87 9.14 5 13z"/></svg>
      </div>
      <div class="stat-label">Status Modul IoT</div>
      <div class="stat-val" style="font-size:16px;color:var(--green);margin-top:6px;display:flex;align-items:center;gap:8px;">
        <span style="width:8px;height:8px;border-radius:50%;background:var(--green);display:inline-block;animation:ioPulse 1.5s ease-in-out infinite;"></span>
        Online &amp; Aktif
      </div>
      <div class="stat-sub">Sensor siap digunakan</div>
    </div>
    <div class="stat-card">
      <div class="stat-bar" style="background:linear-gradient(90deg,var(--orange),#fcd34d)"></div>
      <div class="stat-card-icon" style="background:rgba(245,158,11,.15);color:#fbbf24;">
        <svg viewBox="0 0 24 24"><path d="M17.81 4.47c-.08 0-.16-.02-.23-.06C15.66 3.42 14 3 12.01 3c-1.98 0-3.86.47-5.57 1.41-.24.13-.54.04-.68-.2-.13-.24-.04-.55.2-.68C7.82 2.52 9.86 2 12.01 2c2.13 0 3.99.47 6.03 1.52.25.13.34.43.21.67-.09.18-.26.28-.44.28zM12 16c-2.76 0-5-2.24-5-5s2.24-5 5-5 5 2.24 5 5-2.24 5-5 5z"/></svg>
      </div>
      <div class="stat-label">Finger ID Berikutnya</div>
      <div class="stat-val">#<?= $next_id ?></div>
      <div class="stat-sub">Auto-increment tersedia</div>
    </div>
  </div>

  <!-- Enroll Alert -->
  <?php if(isset($_GET['waiting_enroll'])): ?>
  <div class="enroll-alert fade-in">
    <div class="enroll-icon-wrap">
      <svg viewBox="0 0 24 24"><path d="M17.81 4.47c-.08 0-.16-.02-.23-.06C15.66 3.42 14 3 12.01 3c-1.98 0-3.86.47-5.57 1.41-.24.13-.54.04-.68-.2-.13-.24-.04-.55.2-.68C7.82 2.52 9.86 2 12.01 2c2.13 0 3.99.47 6.03 1.52.25.13.34.43.21.67-.09.18-.26.28-.44.28zM3.5 9.72c-.1 0-.2-.03-.29-.09-.23-.16-.28-.47-.12-.7.99-1.4 2.25-2.5 3.75-3.27C9.98 4.04 10.99 3.9 12 3.9c1.02 0 2.03.14 3.16.42.27.07.43.34.36.61-.07.27-.34.43-.61.36-1.03-.26-1.95-.39-2.91-.39-2.6 0-5.18 1.15-6.9 3.19-.15.18-.42.22-.6.07zM12 16c-2.76 0-5-2.24-5-5s2.24-5 5-5 5 2.24 5 5-2.24 5-5 5z"/></svg>
    </div>
    <div class="enroll-text">
      <h3>Mode Pendaftaran Biometrik Aktif</h3>
      <p>Tempelkan jari pada mesin pemindai untuk merekam sidik jari <strong>ID: <?= $_GET['waiting_enroll'] ?></strong></p>
      <div class="enroll-badge">
        <div class="enroll-dot"></div>
        <span id="status-text">Menghubungkan ke alat...</span>
      </div>
    </div>
  </div>
  <script>
    setInterval(function(){
      fetch('check_enroll_status.php')
      .then(r => r.text())
      .then(data => {
        document.getElementById('status-text').textContent = data;
        if(data === 'Pendaftaran Sukses!') {
          const badge = document.getElementById('status-text').closest('.enroll-badge');
          badge.style.background = 'rgba(16,185,129,.2)';
          badge.style.borderColor = 'rgba(16,185,129,.4)';
          badge.style.color = '#34d399';
          setTimeout(() => window.location.href = 'dashboard.php', 2000);
        }
      });
    }, 1000);
  </script>
  <?php endif; ?>

  <!-- Main Card -->
  <div class="main-card fade-in">

    <!-- Card Header -->
    <div class="card-header">
      <div class="card-header-left">
        <h2>Daftar Siswa</h2>
        <span class="card-header-count">(<?= $total ?> data)</span>
      </div>
      <div class="card-actions">
        <div class="search-wrap">
          <svg class="search-icon-abs" viewBox="0 0 24 24"><path d="M15.5 14h-.79l-.28-.27A6.47 6.47 0 0 0 16 9.5 6.5 6.5 0 1 0 9.5 16c1.61 0 3.09-.59 4.23-1.57l.27.28v.79l5 4.99L20.49 19l-4.99-5zm-6 0C7.01 14 5 11.99 5 9.5S7.01 5 9.5 5 14 7.01 14 9.5 11.99 14 9.5 14z"/></svg>
          <input type="text" class="search-input" id="searchInput" onkeyup="searchTable()" placeholder="Cari nama atau NIS...">
        </div>
      </div>
    </div>

    <!-- Form Tambah -->
    <?php if(isset($_GET['tambah'])): ?>
    <div class="form-section">
      <div class="form-title">
        <div class="form-dot" style="background:var(--primary)"></div>
        Tambah Siswa Baru
      </div>
      <form method="POST">
        <div class="form-grid">
          <div class="form-field">
            <label>Finger ID</label>
            <input type="number" class="form-input" name="finger_id" value="<?= $next_id ?>" required>
          </div>
          <div class="form-field">
            <label>NIS</label>
            <input type="text" class="form-input" name="nis" placeholder="Nomor Induk Siswa" required>
          </div>
          <div class="form-field">
            <label>Nama Lengkap</label>
            <input type="text" class="form-input" name="nama" placeholder="Nama Siswa" required autocomplete="off">
          </div>
          <div class="form-field">
            <label>Kelas</label>
            <input type="text" class="form-input" name="kelas" placeholder="contoh: XI RPL 1" required>
          </div>
          <button type="submit" name="tambah" class="btn-save">
            <svg viewBox="0 0 24 24"><path d="M17 3H5c-1.11 0-2 .9-2 2v14c0 1.1.89 2 2 2h14c1.1 0 2-.9 2-2V7l-4-4zm-5 16c-1.66 0-3-1.34-3-3s1.34-3 3-3 3 1.34 3 3-1.34 3-3 3zm3-10H5V5h10v4z"/></svg>
            Simpan & Scan
          </button>
          <a href="dashboard.php" class="btn-cancel">
            <svg viewBox="0 0 24 24"><path d="M19 6.41L17.59 5 12 10.59 6.41 5 5 6.41 10.59 12 5 17.59 6.41 19 12 13.41 17.59 19 19 17.59 13.41 12z"/></svg>
            Batal
          </a>
        </div>
      </form>
    </div>
    <?php endif; ?>

    <!-- Form Edit -->
    <?php if(isset($_GET['edit'])):
      $id_edit   = $_GET['edit'];
      $data_edit = mysqli_fetch_array(mysqli_query($conn, "SELECT * FROM users WHERE finger_id='$id_edit'"));
    ?>
    <div class="form-section">
      <div class="form-title">
        <div class="form-dot" style="background:var(--orange)"></div>
        Edit Data Siswa — ID #<?= $id_edit ?>
      </div>
      <form method="POST">
        <div class="form-grid">
          <input type="hidden" name="finger_id" value="<?= $data_edit['finger_id'] ?>">
          <div class="form-field">
            <label>Finger ID</label>
            <input type="text" class="form-input" value="<?= $data_edit['finger_id'] ?>" readonly>
          </div>
          <div class="form-field">
            <label>NIS</label>
            <input type="text" class="form-input" name="nis" value="<?= $data_edit['nis'] ?>" required>
          </div>
          <div class="form-field">
            <label>Nama Lengkap</label>
            <input type="text" class="form-input" name="nama" value="<?= $data_edit['nama'] ?>" required>
          </div>
          <div class="form-field">
            <label>Kelas</label>
            <input type="text" class="form-input" name="kelas" value="<?= $data_edit['kelas'] ?>" required>
          </div>
          <button type="submit" name="update" class="btn-save edit">
            <svg viewBox="0 0 24 24"><path d="M3 17.25V21h3.75L17.81 9.94l-3.75-3.75L3 17.25zM20.71 7.04c.39-.39.39-1.02 0-1.41l-2.34-2.34c-.39-.39-1.02-.39-1.41 0l-1.83 1.83 3.75 3.75 1.83-1.83z"/></svg>
            Update Data
          </button>
          <a href="dashboard.php" class="btn-cancel">
            <svg viewBox="0 0 24 24"><path d="M19 6.41L17.59 5 12 10.59 6.41 5 5 6.41 10.59 12 5 17.59 6.41 19 12 13.41 17.59 19 19 17.59 13.41 12z"/></svg>
            Batal
          </a>
        </div>
      </form>
    </div>
    <?php endif; ?>

    <!-- Table -->
    <div class="table-wrap">
      <table id="dataTable">
        <thead>
          <tr>
            <th>Finger ID</th>
            <th>NIS</th>
            <th>Nama Siswa</th>
            <th>Kelas</th>
            <th>Aksi</th>
          </tr>
        </thead>
        <tbody>
        <?php
        $avatar_colors = ['#3b82f6','#10b981','#f59e0b','#a855f7','#0ea5e9','#ef4444','#06b6d4','#84cc16'];
        if($total > 0):
          while($data = mysqli_fetch_array($query)):
            $is_new = ($data['nama'] == 'New Student');
            $color_idx = abs(crc32($data['nama'])) % count($avatar_colors);
            $av_color  = $avatar_colors[$color_idx];
            $av_init   = mb_strtoupper(mb_substr($data['nama'], 0, 1));
        ?>
          <tr class="<?= $is_new ? 'row-new' : '' ?>">
            <td><span class="id-badge">#<?= $data['finger_id'] ?></span></td>
            <td><?= $data['nis'] ?: '<span style="color:#334155">—</span>' ?></td>
            <td>
              <div class="name-cell">
                <span class="name-avatar" style="background:<?= $av_color ?>"><?= $av_init ?></span>
                <span class="name-text"><?= htmlspecialchars($data['nama']) ?></span>
                <?php if($is_new): ?><span class="new-tag">Belum Lengkap</span><?php endif; ?>
              </div>
            </td>
            <td><?= $data['kelas'] ?: '<span style="color:#334155">—</span>' ?></td>
            <td>
              <div class="actions">
                <a href="?edit=<?= $data['finger_id'] ?>" class="btn-action btn-edit">
                  <svg viewBox="0 0 24 24"><path d="M3 17.25V21h3.75L17.81 9.94l-3.75-3.75L3 17.25zM20.71 7.04c.39-.39.39-1.02 0-1.41l-2.34-2.34c-.39-.39-1.02-.39-1.41 0l-1.83 1.83 3.75 3.75 1.83-1.83z"/></svg>
                  Edit
                </a>
                <a href="?hapus=<?= $data['finger_id'] ?>" class="btn-action btn-delete"
                   onclick="return confirmDelete('<?= htmlspecialchars($data['nama']) ?>')">
                  <svg viewBox="0 0 24 24"><path d="M6 19c0 1.1.9 2 2 2h8c1.1 0 2-.9 2-2V7H6v12zM19 4h-3.5l-1-1h-5l-1 1H5v2h14V4z"/></svg>
                  Hapus
                </a>
              </div>
            </td>
          </tr>
        <?php endwhile; else: ?>
          <tr class="empty-row">
            <td colspan="5">
              <div class="empty-state-icon">
                <svg viewBox="0 0 24 24"><path d="M20 6h-2.18c.07-.44.18-.88.18-1.36C18 2.05 15.96 0 13.36 0c-1.31 0-2.48.54-3.36 1.4C9.12.54 7.95 0 6.64 0 4.04 0 2 2.05 2 4.64c0 .48.11.92.18 1.36H0v2h.73l1.58 10.29c.15.95.96 1.63 1.92 1.63h15.54c.96 0 1.77-.68 1.92-1.63L23.27 8H24V6h-4zM13.36 2c1.45 0 2.64 1.19 2.64 2.64 0 .48-.16.9-.4 1.28-.01.03-.01.04-.02.07H8.4c-.01-.03-.01-.04-.02-.07C8.16 5.54 8 5.12 8 4.64 8 3.19 9.19 2 10.64 2h2.72z"/></svg>
              </div>
              <div class="empty-state-text">Belum ada data siswa terdaftar.</div>
            </td>
          </tr>
        <?php endif; ?>
        </tbody>
      </table>
    </div>

  </div><!-- /main-card -->

</main>

<!-- FOOTER -->
<footer class="footer">
  <div class="footer-links">
    <a href="index.php" onclick="handleNavClick(event,this)">Beranda</a>
    <span class="footer-sep">•</span>
    <a href="dashboard.php">Data Siswa</a>
    <span class="footer-sep">•</span>
    <a href="rekap_absensi.php" onclick="handleNavClick(event,this)">Rekap Presensi</a>
    <span class="footer-sep">•</span>
    <a href="https://www.smkn2jogja.sch.id" target="_blank" rel="noopener">Website Sekolah</a>
  </div>
  <div>&copy; <?= date('Y') ?> SMK Negeri 2 Yogyakarta — Sistem Presensi Fingerprint IoT</div>
  <div style="font-size:11px;color:#334155;margin-top:4px;">Jl. AM Sangaji No.47, Jetis, Yogyakarta &nbsp;|&nbsp; (0274) 513490</div>
</footer>

<button class="scroll-top" id="scrollTopBtn" onclick="window.scrollTo({top:0,behavior:'smooth'})">
  <svg viewBox="0 0 24 24"><path d="M7.41 15.41L12 10.83l4.59 4.58L18 14l-6-6-6 6z"/></svg>
</button>
<div class="toast" id="toast"></div>

<style>
@keyframes ioPulse { 0%,100%{box-shadow:0 0 0 0 rgba(16,185,129,.6)} 50%{box-shadow:0 0 0 5px rgba(16,185,129,0)} }
</style>

<script>
// =============================================
// CLOCK
// =============================================
function tick(){
  const n = new Date();
  document.getElementById('clock').textContent =
    n.toLocaleDateString('id-ID',{weekday:'short',day:'numeric',month:'short'}) + ' · ' +
    n.toLocaleTimeString('id-ID',{hour:'2-digit',minute:'2-digit',second:'2-digit',hour12:false}).replace(/\./g,':');
}
setInterval(tick, 1000); tick();

// =============================================
// NAVBAR + SCROLL TOP
// =============================================
window.addEventListener('scroll', () => {
  document.getElementById('navbar').classList.toggle('scrolled', window.scrollY > 20);
  document.getElementById('scrollTopBtn').classList.toggle('visible', window.scrollY > 300);
});

// =============================================
// HAMBURGER
// =============================================
function toggleMenu(){
  document.getElementById('hamburger').classList.toggle('open');
  document.getElementById('mobileMenu').classList.toggle('open');
}
document.addEventListener('click', function(e){
  const btn  = document.getElementById('hamburger');
  const menu = document.getElementById('mobileMenu');
  if(!btn.contains(e.target) && !menu.contains(e.target)){
    btn.classList.remove('open');
    menu.classList.remove('open');
  }
});

// =============================================
// PAGE TRANSITION — sama dengan index.php
// =============================================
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

// =============================================
// SEARCH TABLE
// =============================================
function searchTable(){
  const f = document.getElementById('searchInput').value.toUpperCase();
  document.querySelectorAll('#dataTable tbody tr').forEach(tr => {
    const cells = tr.querySelectorAll('td');
    let found = false;
    cells.forEach((td, i) => { if(i < 4 && td.textContent.toUpperCase().includes(f)) found = true; });
    tr.style.display = found ? '' : 'none';
  });
}

// =============================================
// DELETE CONFIRM
// =============================================
function confirmDelete(nama){
  return confirm('Yakin ingin menghapus data ' + nama + '?\nData absensi terkait juga akan terpengaruh.');
}

// =============================================
// EXPORT CSV
// =============================================
function exportTableToCSV(filename){
  const csv = [];
  document.querySelectorAll('#dataTable tr').forEach(row => {
    const cols = row.querySelectorAll('td,th');
    const rowData = [];
    for(let i = 0; i < cols.length - 1; i++){
      rowData.push('"' + cols[i].innerText.replace(/"/g, '""').trim() + '"');
    }
    csv.push(rowData.join(','));
  });
  const blob = new Blob(['\uFEFF' + csv.join('\n')], {type:'text/csv;charset=utf-8;'});
  const a = document.createElement('a');
  a.href = URL.createObjectURL(blob);
  a.download = filename;
  a.click();
  showToast('check', 'File CSV berhasil diunduh!', '#10b981');
}

// =============================================
// FADE IN
// =============================================
const obs = new IntersectionObserver(entries => {
  entries.forEach((e, i) => {
    if(e.isIntersecting){
      setTimeout(() => e.target.classList.add('visible'), i*80);
      obs.unobserve(e.target);
    }
  });
}, {threshold:.08});
document.querySelectorAll('.fade-in').forEach(el => obs.observe(el));

// =============================================
// TOAST — selaras index.php
// =============================================
let toastTimer;
function showToast(icon, msg, color='#3b82f6'){
  const icons = {
    check: '<path d="M9 16.17L4.83 12l-1.42 1.41L9 19 21 7l-1.41-1.41z"/>',
    warn:  '<path d="M1 21h22L12 2 1 21zm12-3h-2v-2h2v2zm0-4h-2v-4h2v4z"/>',
    info:  '<path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm1 15h-2v-6h2v6zm0-8h-2V7h2v2z"/>'
  };
  const t = document.getElementById('toast');
  t.innerHTML = `<span class="toast-icon" style="background:${color}"><svg viewBox="0 0 24 24">${icons[icon]||icons.info}</svg></span><span>${msg}</span>`;
  t.classList.add('show');
  clearTimeout(toastTimer);
  toastTimer = setTimeout(() => t.classList.remove('show'), 3000);
}
</script>
</body>
</html>