<?php
session_start();
include 'koneksi.php';

if (!isset($_SESSION['username'])) {
    header("location:login_form.php?pesan=belum_login");
    exit();
}

$username = $_SESSION['username'];

// ============================
// Ambil user_id
// ============================
$stmt = $koneksi->prepare("SELECT user_id FROM users WHERE username=?");
$stmt->bind_param("s", $username);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
$user_id = $user['user_id'] ?? 0;

// ============================
// KONFIGURASI
// ============================
$uploadDir = "uploads/";
if (!is_dir($uploadDir)) mkdir($uploadDir, 0777, true);
$resultMessage = "";

// ============================
// FUNGSI: EMBED PESAN KE WAV
// ============================
function embedMessageInWav($sourcePath, $message, $destPath)
{
    $wav = file_get_contents($sourcePath);

    if (substr($wav, 0, 4) !== "RIFF" || substr($wav, 8, 4) !== "WAVE") {
        return "❌ File bukan WAV valid.";
    }

    // Cari blok data audio
    $dataPos = strpos($wav, "data");
    if ($dataPos === false) return "❌ Tidak menemukan blok data WAV.";

    $dataPos += 8;
    $audioData = substr($wav, $dataPos);

    // Tambahkan penanda akhir pesan
    $message .= "|END|";

    // Konversi pesan ke biner
    $binaryMessage = "";
    for ($i = 0; $i < strlen($message); $i++) {
        $binaryMessage .= str_pad(decbin(ord($message[$i])), 8, "0", STR_PAD_LEFT);
    }

    // Cek kapasitas audio
    if (strlen($binaryMessage) > strlen($audioData)) {
        return "❌ Pesan terlalu panjang untuk disisipkan dalam audio ini.";
    }

    // LSB Encoding
    $audioBytes = unpack("C*", $audioData);
    for ($i = 0; $i < strlen($binaryMessage); $i++) {
        $audioBytes[$i + 1] = ($audioBytes[$i + 1] & 0xFE) | $binaryMessage[$i];
    }

    // Gabungkan audio baru
    $modifiedAudio = substr($wav, 0, $dataPos) . pack("C*", ...$audioBytes);
    file_put_contents($destPath, $modifiedAudio);

    return true;
}

// ============================
// FUNGSI: EXTRACT PESAN DARI WAV
// ============================
function extractMessageFromWav($sourcePath)
{
    $wav = file_get_contents($sourcePath);

    $dataPos = strpos($wav, "data");
    if ($dataPos === false) return "❌ Tidak menemukan blok data WAV.";

    $dataPos += 8;
    $audioData = substr($wav, $dataPos);

    $audioBytes = unpack("C*", $audioData);

    // Ambil LSB sebagai bit pesan
    $binary = "";
    foreach ($audioBytes as $byte) {
        $binary .= ($byte & 1);
    }

    // Konversi bit ke karakter
    $message = "";
    for ($i = 0; $i < strlen($binary); $i += 8) {
        $char = chr(bindec(substr($binary, $i, 8)));
        $message .= $char;

        // hentikan jika END ditemukan
        if (strpos($message, "|END|") !== false) {
            return str_replace("|END|", "", $message);
        }
    }

    return "❌ Tidak ada pesan ditemukan.";
}

// =================================================================
// LOGIKA FORM
// =================================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['audio'])) {

    $audio = $_FILES['audio'];
    $mode = $_POST['mode'];
    $tmpPath = $audio['tmp_name'];
    $originalName = basename($audio['name']);

    // Validasi format
    $ext = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
    if ($ext !== "wav") {
        $resultMessage = "❌ Format tidak valid! Hanya .wav yang diperbolehkan.";
    }
    // Validasi ukuran ≤ 5MB
    elseif ($audio['size'] > 5 * 1024 * 1024) {
        $resultMessage = "⚠️ File terlalu besar! Maksimal 5 MB.";
    }
    elseif ($audio['error'] !== 0) {
        $resultMessage = "⚠️ Terjadi kesalahan saat upload.";
    }
    else {
        // ========== PROSES EMBED ==========
        if ($mode === "embed") {
            $message = $_POST['message'] ?? '';

            if (trim($message) === "") {
                $resultMessage = "⚠️ Pesan tidak boleh kosong!";
            } else {
                $destPath = $uploadDir . uniqid("hidden_") . "_" . $originalName;

                $res = embedMessageInWav($tmpPath, $message, $destPath);

                if ($res === true) {

                    // Simpan ke database
                    $stmt = $koneksi->prepare(
                        "INSERT INTO steganography (user_id, audio_filename, hidden_message, method_used, created_at)
                         VALUES (?, ?, ?, 'LSB', NOW())"
                    );
                    $stmt->bind_param("iss", $user_id, $destPath, $message);
                    $stmt->execute();

                    $resultMessage =
                        "✅ Pesan berhasil disembunyikan!<br><a href='$destPath' download>Unduh File</a>";
                } else {
                    $resultMessage = $res;
                }
            }
        }

        // ========== PROSES EXTRACT ==========
        elseif ($mode === "extract") {
            $tempCopy = $uploadDir . uniqid("extract_") . "_" . $originalName;
            move_uploaded_file($tmpPath, $tempCopy);

            $extracted = extractMessageFromWav($tempCopy);

            $resultMessage = "📜 Pesan rahasia:<br><b>" . htmlspecialchars($extracted) . "</b>";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Audio Steganography | LockVault</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<style>
    body { font-family: Poppins, sans-serif; background-color: #f4f6f9; }
    .gradient-text {
        background: linear-gradient(179deg, #FD749B 0%, #281AC8 100%);
        -webkit-background-clip: text; -webkit-text-fill-color: transparent;
        font-weight: 700; letter-spacing: 0.5px;
    }
    .sidebar {
        width: 240px; height: 100vh;
        background: linear-gradient(179deg, #f6cdd9 0%, #695efe 100%);
        color: white; position: fixed; padding: 20px;
        display: flex; flex-direction: column; justify-content: space-between;
    }
    .sidebar a { color: #ffffff; text-decoration: none; display: block; padding: 10px 0; font-weight: 500; transition: 0.2s; }
    .sidebar a:hover { opacity: 0.8; }
    .submenu { padding-left: 20px; display: none; }
    .submenu.show { display: block; }
    .main-content { margin-left: 240px; padding: 25px; }
    .navbar { background-color: #ffffff; box-shadow: 0 2px 10px rgba(0,0,0,0.08); border-radius: 10px; padding: 15px 25px; }
    .card-custom { border-radius: 12px; border: none; box-shadow: 0 4px 12px rgba(0,0,0,0.05); }
    textarea, input[type="file"] { width: 100%; margin-top: 10px; border: 1px solid #ccc; padding: 10px; border-radius: 8px; }
    textarea { resize: none; height: 100px; }
    .btn-custom {
        background: linear-gradient(179deg, #FD749B 0%, #281AC8 100%);
        color: white; border: none; padding: 10px 20px; border-radius: 8px;
        font-weight: 600; transition: 0.3s;
    }
    .btn-custom:hover { opacity: 0.85; }
</style>
</head>
<body>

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

<div class="main-content">

    <div class="card card-custom p-4">
        <h5 class="gradient-text mb-3">Sembunyikan Pesan Rahasia di Audio 🔊</h5>
        <form method="POST" enctype="multipart/form-data">
            <label>Pilih File Audio (.wav):</label>
            <input type="file" name="audio" accept=".wav" required><br><br>

            <label>Tulis Pesan Rahasia:</label>
            <textarea name="message" placeholder="Masukkan pesan rahasia..."></textarea><br><br>

            <div class="d-flex gap-2">
                <button class="btn-custom" type="submit" name="mode" value="embed">🎧 Sembunyikan Pesan</button>
                <button class="btn-custom" type="submit" name="mode" value="extract">📜 Ambil Pesan</button>
            </div>

        </form>

        <?php if (!empty($resultMessage)): ?>
            <div class="alert alert-info mt-4"><?= $resultMessage ?></div>
        <?php endif; ?>

        <div class="notes">
            <br>
            <b>📘 Ketentuan File:</b><br>
            <b>Format yang didukung:</b> hanya file <code>.wav</code> (audio tidak terkompresi).<br>
            <b>Format MP3, M4A, AAC, OGG</b> belum didukung karena metode LSB hanya bekerja pada data mentah WAV.<br>
            <b>Ukuran maksimal:</b> disarankan di bawah <b>5 MB</b> agar proses penyisipan cepat.<br>
            <b>Pesan rahasia:</b> hindari teks terlalu panjang, maksimal sekitar <b>1000 karakter</b> untuk menjaga kualitas audio.<br>
            <b>Peringatan:</b> hasil audio mungkin sedikit berbeda ukuran file-nya, tapi suara tetap normal.
        </div>
    </div>
</div>

<script>
function toggleSubmenu() {
    const submenu = document.getElementById('submenu');
    submenu.classList.toggle('show');
}
</script>

</body>
</html>
