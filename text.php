<?php
session_start();
include 'koneksi.php'; // koneksi ke database

if (!isset($_SESSION['username'])) {
    header("location:login_form.php?pesan=belum_login");
    exit();
}

$username = $_SESSION['username'];

// ambil user_id
$user_stmt = $koneksi->prepare("SELECT user_id FROM users WHERE username=?");
$user_stmt->bind_param("s", $username);
$user_stmt->execute();
$user = $user_stmt->get_result()->fetch_assoc();
$user_id = $user['user_id'] ?? 0;

// ============================
// Fungsi Affine Cipher
// ============================
function affine_encrypt($text, $a = 5, $b = 8)
{
    $text = strtoupper(preg_replace('/[^A-Z]/', '', $text));
    $cipher = '';
    for ($i = 0; $i < strlen($text); $i++) {
        $x = ord($text[$i]) - 65;
        $cipher .= chr(((($a * $x + $b) % 26) + 65));
    }
    return $cipher;
}

function modInverse($a, $m)
{
    $a = $a % $m;
    for ($x = 1; $x < $m; $x++) {
        if (($a * $x) % $m == 1)
            return $x;
    }
    return 1;
}

function affine_decrypt($cipher, $a = 5, $b = 8)
{
    $cipher = strtoupper(preg_replace('/[^A-Z]/', '', $cipher));
    $text = '';
    $a_inv = modInverse($a, 26);
    for ($i = 0; $i < strlen($cipher); $i++) {
        $y = ord($cipher[$i]) - 65;
        $text .= chr((((($a_inv * ($y - $b + 26)) % 26) + 65)));
    }
    return $text;
}

// ============================
// Fungsi Camellia (AES-256 simulasi)
// ============================
function camellia_encrypt($plaintext, $key)
{
    $iv = substr(hash('sha256', 'IV_LOCKVAULT'), 0, 16);
    $cipher = openssl_encrypt($plaintext, 'AES-256-CBC', $key, 0, $iv);
    return base64_encode($cipher);
}

function camellia_decrypt($ciphertext, $key)
{
    $iv = substr(hash('sha256', 'IV_LOCKVAULT'), 0, 16);
    $ciphertext = base64_decode($ciphertext);
    return openssl_decrypt($ciphertext, 'AES-256-CBC', $key, 0, $iv);
}

// ============================
// PROSES
// ============================
$hasil = "";
$mode = "";
$fixed_key = "LOCKVAULT2025!";

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $text = $_POST['text'];
    $mode = $_POST['mode'];

    if ($mode == "encrypt") {

        $step1 = affine_encrypt($text);
        $hasil = camellia_encrypt($step1, $fixed_key);

        // simpan riwayat
        $stmt = $koneksi->prepare("INSERT INTO text_encryption (user_id, plain_text, cipher_text, key_used, date_created) VALUES (?, ?, ?, ?, NOW())");
        $stmt->bind_param("isss", $user_id, $text, $hasil, $fixed_key);
        $stmt->execute();

    } elseif ($mode == "decrypt") {

        $step1 = camellia_decrypt($text, $fixed_key);
        $hasil = affine_decrypt($step1);

    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>LockVault | Text Encryption</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<style>
body {
    background-color: #f4f6f9;
    font-family: 'Poppins', sans-serif;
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
    color: white;
    text-decoration: none;
    padding: 10px 0;
    display: block;
}
.submenu { padding-left: 20px; display: none; }
.submenu.show { display: block; }
.main-content {
    margin-left: 240px;
    padding: 30px;
}
.btn-gradient {
    background: linear-gradient(179deg, #FD749B 0%, #281AC8 100%);
    color: white;
    border: none;
    border-radius: 10px;
    padding: 10px 20px;
}
</style>
</head>

<body>

<!-- Sidebar -->
<div class="sidebar">
    <div>
        <h4 class="mb-4" style="background: linear-gradient(179deg, #FD749B 0%, #281AC8 100%);
                -webkit-background-clip: text; -webkit-text-fill-color: transparent; font-weight: 700;">LockVault</h4>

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

<!-- Main -->
<div class="main-content">
    <div class="card p-4 shadow-sm">

        <h4 class="mb-3 fw-bold" style="background: linear-gradient(179deg, #FD749B 0%, #281AC8 100%);
                -webkit-background-clip: text; -webkit-text-fill-color: transparent;">Mari Rahasiakan Isi Pesanmu</h4>

        <form method="POST">
            <label class="form-label">Masukkan teks:</label>
            <textarea class="form-control" name="text" rows="5" required><?=
                isset($_POST['text']) ? htmlspecialchars($_POST['text']) : ''; ?></textarea><br>

            <div class="d-flex gap-3">
                <button type="submit" name="mode" value="encrypt" class="btn-gradient">🔐 Enkripsi</button>
                <button type="submit" name="mode" value="decrypt" class="btn-gradient">🔓 Dekripsi</button>
            </div>
        </form>

        <?php if (!empty($hasil)): ?>
        <div class="mt-4 p-3 bg-light rounded">
            <h6 class="fw-bold">Hasil <?= strtoupper($mode); ?>:</h6>
            <p style="white-space: pre-wrap;"><?= htmlspecialchars($hasil); ?></p>
        </div>
        <?php endif; ?>

    </div>
</div>

<script>
function toggleSubmenu() {
    document.getElementById('submenu').classList.toggle('show');
}
</script>

</body>
</html>
