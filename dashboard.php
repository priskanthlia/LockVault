<?php
session_start();
include 'koneksi.php';

// Cek login
if (!isset($_SESSION['username'])) {
    header("Location: login_form.php");
    exit();
}

$username = $_SESSION['username'];

// Ambil user_id dari username
$stmt = $koneksi->prepare("SELECT user_id FROM users WHERE username=?");
$stmt->bind_param("s", $username);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
$user_id = $user['user_id'] ?? 0;

// Hitung total data
$total_text = $koneksi->query("SELECT COUNT(*) AS total FROM text_encryption WHERE user_id=$user_id")->fetch_assoc()['total'];
$total_file = $koneksi->query("SELECT COUNT(*) AS total FROM file_encryption WHERE user_id=$user_id")->fetch_assoc()['total'];
$total_audio = $koneksi->query("SELECT COUNT(*) AS total FROM steganography WHERE user_id=$user_id")->fetch_assoc()['total'];
$total_all = $total_text + $total_file + $total_audio;

// Gabungkan semua data (teks, file, audio)
$query = "
    SELECT user_id, 'Teks' AS jenis, plain_text AS nama_data, cipher_text AS isi_data, date_created AS tanggal 
    FROM text_encryption WHERE user_id=$user_id
    UNION ALL
    SELECT user_id, 'File' AS jenis, original_filename AS nama_data, encrypted_filename AS isi_data, created_at AS tanggal
    FROM file_encryption WHERE user_id=$user_id
    UNION ALL
    SELECT user_id, 'Audio' AS jenis, audio_filename AS nama_data, hidden_message AS isi_data, created_at AS tanggal
    FROM steganography WHERE user_id=$user_id
    ORDER BY tanggal DESC";
$data_identitas = $koneksi->query($query);
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>LockVault Dashboard</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<style>
    body {
        background-color: #f4f6f9;
        font-family: 'Poppins', sans-serif;
    }
    .gradient-text {
        background: linear-gradient(179deg, #FD749B 0%, #281AC8 100%);
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
        font-weight: 700;
    }
    .sidebar {
        width: 240px;
        height: 100vh;
        background: linear-gradient(179deg, #f6cdd9 0%, #695efe 100%);
        color: white;
        position: fixed;
        padding: 20px;
        display: flex;
        flex-direction: column;
        justify-content: space-between;
    }
    .sidebar a {
        color: #ffffff;
        text-decoration: none;
        display: block;
        padding: 10px 0;
        font-weight: 500;
        transition: 0.2s;
    }
    .sidebar a:hover { opacity: 0.8; }
    .submenu {
        padding-left: 20px;
        display: none;
    }
    .submenu.show { display: block; }
    .main-content {
        margin-left: 240px;
        padding: 25px;
    }
    .navbar {
        background-color: #ffffff;
        box-shadow: 0 2px 10px rgba(0,0,0,0.08);
        border-radius: 10px;
        padding: 15px 25px;
    }
    .card-custom {
        border-radius: 12px;
        border: none;
        box-shadow: 0 4px 12px rgba(0,0,0,0.05);
    }

    .btn {
        padding:12px 28px;
        border-radius: 10px;
        font-weight: bold;
        font-size: 16px;
        text-decoration: none;
        color: white;
        margin: 12px;
        display: inline-block;
        background: linear-gradient(179deg, #FD749B 0%, #281AC8 100%);
        box-shadow: 0 4px 10px rgba(0,0,0,0.15);
        transition: .2s ease;
        border: none;
    }

    .btn:hover {
        transform: translateY(-3px);
        opacity: 0.9;
    }

    .btn-view {
        background-color: #007bff;
        color: white;
        border: none;
        border-radius: 6px;
        padding: 5px 12px;
        transition: 0.2s;
    }
    .btn-view:hover { background-color: #0056b3; }
</style>
</head>
<body>

<!-- Sidebar -->
<div class="sidebar">
    <div>
        <h4 class="mb-4 gradient-text">LockVault</h4>
        <a href="dashboard.php">Dashboard</a>
        <a class="toggle-btn" onclick="toggleSubmenu()">Enkripsi ▾</a>
        <div class="submenu" id="submenu">
            <a href="text.php">Teks</a>
            <a href="file.php">File</a>
            <a href="audio.php">Audio</a>
        </div>
    </div>

    <div class="sidebar-bottom">
        <a href="profile.php">Profil</a>
    </div>
</div>

<!-- Main Content -->
<div class="main-content">
    <nav class="navbar d-flex justify-content-between align-items-center mb-4">
        <h5 class="m-0 gradient-text">Dashboard</h5>
        <div>
            <span class="me-3">Halo, <?= htmlspecialchars($username) ?> 👋</span>
            <a href="logout.php" class="btn">Logout</a>
        </div>
    </nav>

    <!-- Widgets -->
    <div class="row g-4">
        <div class="col-md-4">
            <div class="card card-custom p-4">
                <h6>Total Data Tersimpan</h6>
                <h3><?= $total_all ?></h3>
                <p class="text-muted">Semua data telah terenkripsi</p>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card card-custom p-4">
                <h6>Total Teks</h6>
                <h3><?= $total_text ?></h3>
                <p class="text-muted">Jumlah teks terenkripsi</p>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card card-custom p-4">
                <h6>File & Audio</h6>
                <h3><?= $total_file + $total_audio ?></h3>
                <p class="text-muted">File & pesan audio terenkripsi</p>
            </div>
        </div>
    </div>

    <!-- Table -->
    <div class="card card-custom p-4 mt-4">
        <h5 class="mb-3 gradient-text">Data Enkripsi Tersimpan</h5>
        <table class="table table-striped align-middle">
            <thead>
                <tr>
                    <th>Jenis</th>
                    <th>Nama</th>
                    <th>Status</th>
                    <th>Tanggal</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($data_identitas && $data_identitas->num_rows > 0): $no=1; ?>
                    <?php while($row = $data_identitas->fetch_assoc()): ?>
                        <tr>
                            <td><?= $row['jenis'] ?></td>
                            <td><?= htmlspecialchars($row['nama_data']) ?></td>
                            <td><span class="badge bg-success">Terenkripsi</span></td>
                            <td><?= date("d M Y", strtotime($row['tanggal'])) ?></td>
                            <td>
                                <button class="btn-view" data-bs-toggle="modal" data-bs-target="#modal<?= $no ?>">Lihat</button>
                            </td>
                        </tr>

                        <!-- Modal -->
                        <div class="modal fade" id="modal<?= $no ?>" tabindex="-1" aria-hidden="true">
                            <div class="modal-dialog modal-dialog-centered">
                                <div class="modal-content">
                                    <div class="modal-header">
                                        <h5 class="modal-title gradient-text">Detail Enkripsi <?= $row['jenis'] ?></h5>
                                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                    </div>
                                    <div class="modal-body">
                                        <p><strong>Jenis:</strong> <?= $row['jenis'] ?></p>
                                        <p><strong>Nama Data:</strong><br><?= htmlspecialchars($row['nama_data']) ?></p>
                                        <?php if ($row['jenis'] === 'Audio'): ?>
                                            <p><strong>Pesan Tersembunyi:</strong><br><?= htmlspecialchars($row['isi_data']) ?></p>
                                            <audio controls class="mt-2 w-100">
                                                <source src="<?= htmlspecialchars($row['nama_data']) ?>" type="audio/wav">
                                                Browser kamu tidak mendukung audio.
                                            </audio>
                                        <?php else: ?>
                                            <p><strong>Isi Enkripsi:</strong><br><small><?= htmlspecialchars($row['isi_data']) ?></small></p>
                                        <?php endif; ?>
                                        <p><strong>Tanggal:</strong> <?= date("d M Y, H:i", strtotime($row['tanggal'])) ?></p>
                                    </div>
                                    <div class="modal-footer">
                                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Tutup</button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php $no++; endwhile; ?>
                <?php else: ?>
                    <tr><td colspan="5" class="text-center text-muted">Belum ada data terenkripsi</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
function toggleSubmenu() {
    const submenu = document.getElementById('submenu');
    submenu.classList.toggle('show');
}
</script>

</body>
</html>
