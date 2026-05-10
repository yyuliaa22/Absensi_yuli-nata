<?php
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../index.php"); exit;
}
include '../config/koneksi.php';

$msg = '';

// ── CRUD ───────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $act = $_POST['action'] ?? '';

    if ($act === 'tambah') {
        $nis  = trim($_POST['nis']);
        $nama = trim($_POST['nama_siswa']);
        $kls  = (int)$_POST['id_kelas'];
        $stmt = mysqli_prepare($koneksi, "INSERT INTO siswa (nis, nama_siswa, id_kelas) VALUES (?,?,?)");
        mysqli_stmt_bind_param($stmt, "ssi", $nis, $nama, $kls);
        mysqli_stmt_execute($stmt) ? $msg = 'success|Siswa berhasil ditambahkan.' : $msg = 'error|Gagal menambahkan siswa.';
    }

    if ($act === 'edit') {
        $id   = (int)$_POST['id_siswa'];
        $nis  = trim($_POST['nis']);
        $nama = trim($_POST['nama_siswa']);
        $kls  = (int)$_POST['id_kelas'];
        $stmt = mysqli_prepare($koneksi, "UPDATE siswa SET nis=?, nama_siswa=?, id_kelas=? WHERE id_siswa=?");
        mysqli_stmt_bind_param($stmt, "ssii", $nis, $nama, $kls, $id);
        mysqli_stmt_execute($stmt) ? $msg = 'success|Data siswa diperbarui.' : $msg = 'error|Gagal memperbarui.';
    }

    if ($act === 'hapus') {
        $id = (int)$_POST['id_siswa'];
        $stmt = mysqli_prepare($koneksi, "DELETE FROM siswa WHERE id_siswa=?");
        mysqli_stmt_bind_param($stmt, "i", $id);
        mysqli_stmt_execute($stmt) ? $msg = 'success|Siswa dihapus.' : $msg = 'error|Gagal menghapus.';
    }
}

$kelas_list = mysqli_query($koneksi, "SELECT * FROM kelas ORDER BY nama");
$siswa_list = mysqli_query($koneksi,
    "SELECT s.*, k.nama AS nama_kelas FROM siswa s JOIN kelas k ON s.id_kelas=k.id_kelas ORDER BY k.nama, s.nama_siswa");

[$msg_type, $msg_text] = $msg ? explode('|', $msg, 2) : ['', ''];
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Data Siswa — Absensi Sekolah</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@300;400;500;600;700&family=Playfair+Display:wght@600&display=swap" rel="stylesheet">
<style>
:root{--p1:#6367FF;--p2:#8494FF;--p3:#C9BEFF;--p4:#FFDBFD;--sidebar-w:240px;--white:#fff;--bg:#f5f5fb;--border:#ebebf5;--text:#1a1a2e;--muted:#8e8ea0;--radius:16px;}
*{margin:0;padding:0;box-sizing:border-box;}
body{font-family:'DM Sans',sans-serif;background:var(--bg);color:var(--text);min-height:100vh;display:flex;}
.sidebar{width:var(--sidebar-w);min-height:100vh;background:var(--white);border-right:1px solid var(--border);display:flex;flex-direction:column;position:fixed;top:0;left:0;bottom:0;z-index:100;}
.sidebar-logo{padding:28px 24px 20px;display:flex;align-items:center;gap:12px;border-bottom:1px solid var(--border);}
.logo-icon{width:40px;height:40px;background:linear-gradient(135deg,var(--p1),var(--p2));border-radius:11px;display:flex;align-items:center;justify-content:center;flex-shrink:0;}
.logo-icon svg{width:20px;height:20px;color:white;}
.logo-text{font-family:'Playfair Display',serif;font-size:16px;line-height:1.2;}
.logo-text span{display:block;font-size:11px;font-family:'DM Sans',sans-serif;color:var(--muted);font-weight:400;}
.sidebar-nav{padding:16px 12px;flex:1;}
.nav-label{font-size:10.5px;font-weight:700;letter-spacing:0.08em;color:var(--muted);text-transform:uppercase;padding:6px 12px;margin-bottom:4px;}
.nav-item{display:flex;align-items:center;gap:10px;padding:10px 12px;border-radius:10px;text-decoration:none;color:var(--muted);font-size:14px;font-weight:500;transition:background .15s,color .15s;margin-bottom:2px;}
.nav-item svg{width:17px;height:17px;flex-shrink:0;}
.nav-item:hover{background:var(--bg);color:var(--text);}
.nav-item.active{background:linear-gradient(135deg,rgba(99,103,255,.12),rgba(132,148,255,.08));color:var(--p1);}
.sidebar-footer{padding:16px 12px;border-top:1px solid var(--border);}
.user-chip{display:flex;align-items:center;gap:10px;padding:10px 12px;background:var(--bg);border-radius:11px;}
.user-avatar{width:32px;height:32px;background:linear-gradient(135deg,var(--p3),var(--p4));border-radius:50%;display:flex;align-items:center;justify-content:center;font-size:13px;font-weight:700;color:var(--p1);flex-shrink:0;}
.user-info{flex:1;min-width:0;}
.user-name{font-size:13px;font-weight:600;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;}
.user-role{font-size:11px;color:var(--muted);text-transform:capitalize;}
.logout-btn{background:none;border:none;cursor:pointer;color:var(--muted);padding:4px;display:flex;transition:color .15s;}
.logout-btn:hover{color:#e74c3c;}
.logout-btn svg{width:15px;height:15px;}
.main{margin-left:var(--sidebar-w);flex:1;padding:32px 36px;}
.page-header{margin-bottom:28px;}
.page-title{font-family:'Playfair Display',serif;font-size:26px;margin-bottom:4px;}
.page-sub{font-size:13.5px;color:var(--muted);}
.alert{padding:12px 16px;border-radius:11px;font-size:13.5px;margin-bottom:20px;display:flex;align-items:center;gap:8px;}
.alert-success{background:rgba(0,201,167,.1);color:#00a884;border:1px solid rgba(0,201,167,.25);}
.alert-error{background:rgba(231,76,60,.08);color:#c0392b;border:1px solid rgba(231,76,60,.2);}
.toolbar{display:flex;align-items:center;justify-content:space-between;margin-bottom:16px;}
.btn{display:inline-flex;align-items:center;gap:7px;padding:10px 18px;border-radius:10px;font-family:'DM Sans',sans-serif;font-size:13.5px;font-weight:600;cursor:pointer;border:none;transition:all .15s;text-decoration:none;}
.btn-primary{background:linear-gradient(135deg,var(--p1),var(--p2));color:#fff;box-shadow:0 4px 14px rgba(99,103,255,.3);}
.btn-primary:hover{transform:translateY(-1px);box-shadow:0 6px 20px rgba(99,103,255,.38);}
.btn-sm{padding:6px 12px;font-size:12.5px;border-radius:8px;}
.btn-edit{background:rgba(132,148,255,.12);color:var(--p1);}
.btn-edit:hover{background:rgba(132,148,255,.22);}
.btn-del{background:rgba(231,76,60,.08);color:#e74c3c;}
.btn-del:hover{background:rgba(231,76,60,.18);}
.card{background:var(--white);border:1px solid var(--border);border-radius:var(--radius);overflow:hidden;}
table{width:100%;border-collapse:collapse;}
thead th{padding:11px 16px;text-align:left;font-size:11px;font-weight:700;letter-spacing:.05em;text-transform:uppercase;color:var(--muted);background:var(--bg);}
tbody td{padding:12px 16px;font-size:13.5px;border-top:1px solid var(--border);}
tbody tr:hover td{background:#fafafe;}
.modal-overlay{display:none;position:fixed;inset:0;background:rgba(20,20,40,.35);backdrop-filter:blur(4px);z-index:200;align-items:center;justify-content:center;}
.modal-overlay.open{display:flex;}
.modal{background:var(--white);border-radius:20px;padding:36px 32px;width:440px;max-width:95vw;box-shadow:0 20px 60px rgba(0,0,0,.18);animation:pop .25s cubic-bezier(.22,.68,0,1.2);}
@keyframes pop{from{opacity:0;transform:scale(.94)}to{opacity:1;transform:scale(1)}}
.modal h3{font-family:'Playfair Display',serif;font-size:20px;margin-bottom:20px;}
.field{margin-bottom:16px;}
.field label{display:block;font-size:12px;font-weight:700;letter-spacing:.04em;text-transform:uppercase;color:var(--text);margin-bottom:6px;}
.field input,.field select{width:100%;padding:10px 13px;border:1.5px solid var(--border);border-radius:10px;font-family:'DM Sans',sans-serif;font-size:14px;color:var(--text);background:var(--bg);outline:none;transition:border-color .2s,box-shadow .2s;}
.field input:focus,.field select:focus{border-color:var(--p1);background:#fff;box-shadow:0 0 0 3px rgba(99,103,255,.1);}
.modal-actions{display:flex;gap:10px;margin-top:20px;}
.modal-actions .btn{flex:1;justify-content:center;}
.btn-ghost{background:var(--bg);color:var(--muted);}
.btn-ghost:hover{background:var(--border);}
input[type=search]{padding:9px 14px;border:1.5px solid var(--border);border-radius:10px;font-family:'DM Sans',sans-serif;font-size:13.5px;background:var(--white);outline:none;width:220px;transition:border-color .2s;}
input[type=search]:focus{border-color:var(--p1);}
</style>
</head>
<body>
<aside class="sidebar">
    <div class="sidebar-logo">
        <div class="logo-icon"><svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 10v6M2 10l10-5 10 5-10 5z"/><path d="M6 12v5c3 3 9 3 12 0v-5"/></svg></div>
        <div class="logo-text">Absensi<br><span>Sistem Sekolah</span></div>
    </div>
    <nav class="sidebar-nav">
        <div class="nav-label">Menu</div>
        <a href="../index.php" class="nav-item"><svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/></svg>Dashboard</a>
        <a href="siswa.php" class="nav-item active"><svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"/></svg>Data Siswa</a>
        <a href="kelas.php" class="nav-item"><svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/></svg>Data Kelas</a>
        <a href="../guru/absensi.php" class="nav-item"><svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/></svg>Input Absensi</a>
    </nav>
    <div class="sidebar-footer">
        <div class="user-chip">
            <div class="user-avatar"><?= strtoupper(substr($_SESSION['username'],0,1)) ?></div>
            <div class="user-info"><div class="user-name"><?= htmlspecialchars($_SESSION['username']) ?></div><div class="user-role"><?= $_SESSION['role'] ?></div></div>
            <a href="../auth/logout.php" class="logout-btn"><svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg></a>
        </div>
    </div>
</aside>

<main class="main">
    <div class="page-header">
        <h1 class="page-title">Data Siswa</h1>
        <p class="page-sub">Kelola data seluruh siswa</p>
    </div>

    <?php if ($msg_text): ?>
    <div class="alert alert-<?= $msg_type ?>"><?= htmlspecialchars($msg_text) ?></div>
    <?php endif; ?>

    <div class="toolbar">
        <input type="search" id="searchInput" placeholder="🔍  Cari nama siswa…" oninput="filterTable()">
        <button class="btn btn-primary" onclick="openModal('modal-tambah')">
            <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
            Tambah Siswa
        </button>
    </div>

    <div class="card">
        <table id="siswaTable">
            <thead><tr><th>#</th><th>NIS</th><th>Nama Siswa</th><th>Kelas</th><th>Aksi</th></tr></thead>
            <tbody>
            <?php $no=1; while($s = mysqli_fetch_assoc($siswa_list)): ?>
            <tr>
                <td><?= $no++ ?></td>
                <td><?= htmlspecialchars($s['nis']) ?></td>
                <td><?= htmlspecialchars($s['nama_siswa']) ?></td>
                <td><?= htmlspecialchars($s['nama_kelas']) ?></td>
                <td>
                    <button class="btn btn-sm btn-edit" onclick='openEdit(<?= json_encode($s) ?>)'>Edit</button>
                    <form method="post" style="display:inline" onsubmit="return confirm('Hapus siswa ini?')">
                        <input type="hidden" name="action" value="hapus">
                        <input type="hidden" name="id_siswa" value="<?= $s['id_siswa'] ?>">
                        <button type="submit" class="btn btn-sm btn-del">Hapus</button>
                    </form>
                </td>
            </tr>
            <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</main>

<!-- Modal Tambah -->
<div class="modal-overlay" id="modal-tambah">
<div class="modal">
    <h3>Tambah Siswa</h3>
    <form method="post">
        <input type="hidden" name="action" value="tambah">
        <div class="field"><label>NIS</label><input type="text" name="nis" required placeholder="2025001"></div>
        <div class="field"><label>Nama Siswa</label><input type="text" name="nama_siswa" required placeholder="Nama lengkap"></div>
        <div class="field"><label>Kelas</label>
            <select name="id_kelas" required>
                <?php mysqli_data_seek($kelas_list, 0); while($k=mysqli_fetch_assoc($kelas_list)): ?>
                <option value="<?= $k['id_kelas'] ?>"><?= htmlspecialchars($k['nama']) ?></option>
                <?php endwhile; ?>
            </select>
        </div>
        <div class="modal-actions">
            <button type="button" class="btn btn-ghost" onclick="closeModal('modal-tambah')">Batal</button>
            <button type="submit" class="btn btn-primary">Simpan</button>
        </div>
    </form>
</div>
</div>

<!-- Modal Edit -->
<div class="modal-overlay" id="modal-edit">
<div class="modal">
    <h3>Edit Siswa</h3>
    <form method="post">
        <input type="hidden" name="action" value="edit">
        <input type="hidden" name="id_siswa" id="edit-id">
        <div class="field"><label>NIS</label><input type="text" name="nis" id="edit-nis" required></div>
        <div class="field"><label>Nama Siswa</label><input type="text" name="nama_siswa" id="edit-nama" required></div>
        <div class="field"><label>Kelas</label>
            <select name="id_kelas" id="edit-kelas" required>
                <?php mysqli_data_seek($kelas_list, 0); while($k=mysqli_fetch_assoc($kelas_list)): ?>
                <option value="<?= $k['id_kelas'] ?>"><?= htmlspecialchars($k['nama']) ?></option>
                <?php endwhile; ?>
            </select>
        </div>
        <div class="modal-actions">
            <button type="button" class="btn btn-ghost" onclick="closeModal('modal-edit')">Batal</button>
            <button type="submit" class="btn btn-primary">Update</button>
        </div>
    </form>
</div>
</div>

<script>
function openModal(id){ document.getElementById(id).classList.add('open'); }
function closeModal(id){ document.getElementById(id).classList.remove('open'); }
document.querySelectorAll('.modal-overlay').forEach(o=>o.addEventListener('click',e=>{if(e.target===o)o.classList.remove('open')}));

function openEdit(s){
    document.getElementById('edit-id').value   = s.id_siswa;
    document.getElementById('edit-nis').value  = s.nis;
    document.getElementById('edit-nama').value = s.nama_siswa;
    document.getElementById('edit-kelas').value= s.id_kelas;
    openModal('modal-edit');
}

function filterTable(){
    const q = document.getElementById('searchInput').value.toLowerCase();
    document.querySelectorAll('#siswaTable tbody tr').forEach(tr=>{
        tr.style.display = tr.textContent.toLowerCase().includes(q) ? '' : 'none';
    });
}
</script>
</body></html>