<?php
session_start();
include 'koneksi.php';

// --------------------------
// CEK LOGIN
// --------------------------
if (!isset($_SESSION['username'])) {
    header("location:login_form.php?pesan=belum_login");
    exit();
}

$username = $_SESSION['username'];

// Ambil user_id
$stmt = $koneksi->prepare("SELECT user_id FROM users WHERE username=?");
$stmt->bind_param("s", $username);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
$user_id = $user['user_id'] ?? 0;

// --------------------------
// KONFIGURASI DASAR
// --------------------------
$FIXED_KEY = "LOCKVAULT2025!LOCKVAULT2025!";
$ALGO = "AES-256-CBC";
$MARKER = "\n---LOCKVAULT-HIDDEN-MSG---\n";

$uploadDir = "uploads/";
if (!is_dir($uploadDir)) mkdir($uploadDir, 0777, true);

$resultMessage = "";

// --------------------------
// FUNGSI ENKRIPSI FILE
// --------------------------
function encrypt_file($source, $dest, $key)
{
    $iv = openssl_random_pseudo_bytes(16);
    $data = file_get_contents($source);

    $cipher_raw = openssl_encrypt($data, 'AES-256-CBC', $key, OPENSSL_RAW_DATA, $iv);
    $hmac = hash_hmac('sha256', $iv.$cipher_raw, $key, true);

    $output = base64_encode($iv.$cipher_raw.$hmac);
    return file_put_contents($dest, $output) !== false;
}

// --------------------------
// FUNGSI DEKRIPSI FILE
// --------------------------
function decrypt_file($source, $dest, $key)
{
    $raw = base64_decode(file_get_contents($source), true);
    if ($raw === false) return false;

    $iv = substr($raw, 0, 16);
    $hmac = substr($raw, -32);
    $cipher_raw = substr($raw, 16, -32);

    $calc = hash_hmac('sha256', $iv.$cipher_raw, $key, true);
    if (!hash_equals($calc, $hmac)) return false;

    $plain = openssl_decrypt($cipher_raw, 'AES-256-CBC', $key, OPENSSL_RAW_DATA, $iv);
    return file_put_contents($dest, $plain) !== false;
}

// --------------------------
// FUNGSI STEGO: ENKRIPSI PESAN
// --------------------------
function encrypt_message_stego($msg, $key)
{
    $iv = openssl_random_pseudo_bytes(16);
    $cipher_raw = openssl_encrypt($msg, 'AES-256-CBC', $key, OPENSSL_RAW_DATA, $iv);
    $hmac = hash_hmac('sha256', $iv.$cipher_raw, $key, true);
    return base64_encode($iv.$cipher_raw.$hmac);
}

// --------------------------
// FUNGSI STEGO: DEKRIPSI PESAN
// --------------------------
function decrypt_message_stego($payload, $key)
{
    $raw = base64_decode($payload, true);
    if (!$raw || strlen($raw) < 48) return false;

    $iv = substr($raw, 0, 16);
    $hmac = substr($raw, -32);
    $cipher_raw = substr($raw, 16, -32);

    $calc = hash_hmac('sha256', $iv.$cipher_raw, $key, true);
    if (!hash_equals($calc, $hmac)) return false;

    return openssl_decrypt($cipher_raw, 'AES-256-CBC', $key, OPENSSL_RAW_DATA, $iv);
}

// --------------------------
// SISIPKAN PESAN KE FILE
// --------------------------
function embed_message($filepath, $msg, $key, $marker)
{
    $encrypted = encrypt_message_stego($msg, $key);
    return file_put_contents($filepath, $marker.$encrypted, FILE_APPEND | LOCK_EX) !== false;
}

// --------------------------
// EKSTRAK PESAN DARI FILE
// --------------------------
function extract_message($filepath, $key, $marker)
{
    $content = file_get_contents($filepath);
    $pos = strrpos($content, $marker);
    if ($pos === false) return "❌ Tidak ada pesan tersembunyi.";

    $payload = trim(substr($content, $pos + strlen($marker)));
    $plain = decrypt_message_stego($payload, $key);

    return $plain ?: "❌ Gagal mendekripsi pesan.";
}

// --------------------------
// PROSES FILE
// --------------------------
if ($_SERVER['REQUEST_METHOD'] === "POST" && isset($_FILES['file'])) {

    $file = $_FILES['file'];
    $mode = $_POST['mode'];
    $OriginalName = basename($file['name']);
    $tmp = $file['tmp_name'];

    if ($file['error'] === 0) {

        $savedFile = $uploadDir . uniqid("LV_") . "_" . $OriginalName;

        // ============================
        // ENKRIPSI FILE
        // ============================
        if ($mode === "encrypt") {

            if (encrypt_file($tmp, $savedFile, $FIXED_KEY)) {

                // simpan database
                $q = $koneksi->prepare("
                    INSERT INTO file_encryption 
                    (user_id, original_filename, encrypted_filename, encryption_key, algorithm_used, created_at, file_path)
                    VALUES (?, ?, ?, ?, ?, NOW(), ?)
                ");
                $q->bind_param("isssss", $user_id, $OriginalName, $savedFile, $FIXED_KEY, $ALGO, $savedFile);
                $q->execute();

                $resultMessage = "🔒 File berhasil dienkripsi! <br><a download href='$savedFile'>📁 Download</a>";

            } else $resultMessage = "❌ Gagal mengenkripsi file.";
        }

        // ============================
        // DEKRIPSI FILE
        // ============================
        elseif ($mode === "decrypt") {

            if (decrypt_file($tmp, $savedFile, $FIXED_KEY)) {

                $q = $koneksi->prepare("
                    INSERT INTO file_encryption 
                    (user_id, original_filename, decrypted_filename, encryption_key, algorithm_used, created_at, file_path)
                    VALUES (?, ?, ?, ?, ?, NOW(), ?)
                ");
                $q->bind_param("isssss", $user_id, $OriginalName, $savedFile, $FIXED_KEY, $ALGO, $savedFile);
                $q->execute();

                $resultMessage = "🔓 File berhasil didekripsi! <br><a download href='$savedFile'>📁 Download</a>";

            } else $resultMessage = "❌ File tidak valid atau rusak.";
        }

        // ============================
        // EMBED PESAN (STEGO)
        // ============================
        elseif ($mode === "embed") {

            $msg = $_POST['message'] ?? "";
            if (trim($msg) === "") {
                $resultMessage = "⚠️ Pesan tidak boleh kosong!";
            } else {
                move_uploaded_file($tmp, $savedFile);

                if (embed_message($savedFile, $msg, $FIXED_KEY, $MARKER)) {

                    // simpan database
                    $q = $koneksi->prepare("
                        INSERT INTO file_encryption 
                        (user_id, original_filename, encrypted_filename, encryption_key, algorithm_used, created_at, file_path)
                        VALUES (?, ?, ?, ?, ?, NOW(), ?)
                    ");
                    $q->bind_param("isssss", $user_id, $OriginalName, $savedFile, $FIXED_KEY, $ALGO, $savedFile);
                    $q->execute();

                    $resultMessage = "🕵️ Pesan berhasil disembunyikan! <br><a download href='$savedFile'>📁 Download</a>";
                } else $resultMessage = "❌ Gagal menyembunyikan pesan.";
            }
        }

        // ============================
        // EXTRACT PESAN
        // ============================
        elseif ($mode === "extract") {

            move_uploaded_file($tmp, $savedFile);
            $msg = extract_message($savedFile, $FIXED_KEY, $MARKER);

            $q = $koneksi->prepare("
                INSERT INTO file_encryption 
                (user_id, original_filename, decrypted_filename, encryption_key, algorithm_used, created_at, file_path)
                VALUES (?, ?, ?, ?, ?, NOW(), ?)
            ");
            $q->bind_param("isssss", $user_id, $OriginalName, $savedFile, $FIXED_KEY, $ALGO, $savedFile);
            $q->execute();

            $resultMessage = "📜 Pesan Tersembunyi:<br><b>" . htmlspecialchars($msg) . "</b>";
        }

    } else {
        $resultMessage = "⚠️ Upload gagal!";
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>LockVault | File Encryption & Hidden Message</title>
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
        color: #ffffff;
        text-decoration: none;
        display: block;
        padding: 10px 0;
        font-weight: 500;
        transition: 0.2s;
    }
    .sidebar a:hover { opacity: 0.8; }
    .submenu { padding-left: 20px; display: none; }
    .submenu.show { display: block; }
    .main-content { margin-left: 240px; padding: 30px; }
    .card-custom {
        border-radius: 12px;
        border: none;
        box-shadow: 0 4px 12px rgba(0,0,0,0.05);
        padding: 30px;
        background: white;
    }
    .btn-gradient {
        background: linear-gradient(179deg, #FD749B 0%, #281AC8 100%);
        color: white;
        font-weight: 600;
        border: none;
        border-radius: 10px;
        padding: 10px 20px;
        transition: 0.3s;
    }
    .btn-gradient:hover { opacity: 0.9; }
    textarea { resize: none; }
    .gradient-text {
        background: linear-gradient(179deg, #FD749B 0%, #281AC8 100%);
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
        font-weight: 700;
    }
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
    <div class="card card-custom">
        <h4 class="gradient-text mb-3">🔐 Enkripsi & Steganografi File</h4>

        <form method="POST" enctype="multipart/form-data">
            <div class="mb-3">
                <label class="form-label">Pilih File:</label>
                <input type="file" class="form-control" name="file" required>
            </div>

            <div class="mb-3">
                <label class="form-label">Pesan Rahasia (Opsional):</label>
                <textarea class="form-control" name="message" placeholder="Masukkan pesan jika ingin disembunyikan..."></textarea>
            </div>

            <div class="d-flex flex-wrap gap-2 mt-3">
                <button class="btn-gradient" type="submit" name="mode" value="encrypt">Enkripsi File</button>
                <button class="btn-gradient" type="submit" name="mode" value="decrypt">Dekripsi File</button>
                <button class="btn-gradient" type="submit" name="mode" value="embed">Sembunyikan Pesan</button>
                <button class="btn-gradient" type="submit" name="mode" value="extract">Ambil Pesan</button>
            </div>
        </form>

        <?php if (!empty($resultMessage)): ?>
        <div class="mt-4 p-3 bg-light rounded border-start border-3 border-primary">
            <?= $resultMessage ?>
        </div>
        <?php endif; ?>

        <div class="mt-4 p-3 bg-light rounded border-start border-3 border-primary">
            <b>Catatan Fungsi Tombol:</b><br>
            <b>Enkripsi</b> – Mengubah file menjadi ciphertext aman (AES-256-CBC + HMAC).<br>
            <b>Dekripsi</b> – Mengembalikan file ciphertext menjadi file asli (jika valid).<br>
            <b>Sembunyikan Pesan</b> – Menyisipkan pesan terenkripsi ke akhir file (marker + payload).<br>
            <b>Ambil Pesan</b> – Menemukan pesan rahasia dari file dan mendekripsinya.
        </div>
    </div>
</div>

<script>
function toggleSubmenu() {
    document.getElementById('submenu').classList.toggle('show');
}
</script>

</body>
</html>
