<?php
session_start();
include 'koneksi.php';

// Cek login
if (!isset($_SESSION['username'])) {
    header("Location: login_form.php");
    exit();
}

$username = $_SESSION['username'];

// Ambil data user dari database
$query = mysqli_query($koneksi, "SELECT * FROM users WHERE username = '$username'");
$data = mysqli_fetch_assoc($query);

/* ------------------------------
   🔐 FUNGSI AFFINE CIPHER
--------------------------------*/
function affine_encrypt($text, $a = 5, $b = 8)
{
    $text = strtoupper($text);
    $cipher = '';
    for ($i = 0; $i < strlen($text); $i++) {
        $char = $text[$i];
        if (ctype_alpha($char)) {
            $x = ord($char) - 65;
            $cipher .= chr((($a * $x + $b) % 26) + 65);
        } else {
            $cipher .= $char;
        }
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
    $cipher = strtoupper($cipher);
    $text = '';
    $a_inv = modInverse($a, 26);
    for ($i = 0; $i < strlen($cipher); $i++) {
        $char = $cipher[$i];
        if (ctype_alpha($char)) {
            $y = ord($char) - 65;
            $text .= chr((($a_inv * ($y - $b + 26)) % 26) + 65);
        } else {
            $text .= $char;
        }
    }
    return ucfirst(strtolower($text));
}

/* ------------------------------
   💾 SIMPAN BIO + FOTO PROFIL
--------------------------------*/
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $bio = mysqli_real_escape_string($koneksi, $_POST['bio']);
    $bio_encrypted = affine_encrypt($bio);
    $bio_decrypted = affine_decrypt($bio_encrypted);

    // Upload foto profil
    $photo_path = $data['photo_profile'] ?? null;
    if (!empty($_FILES['photo']['name'])) {
        $targetDir = "uploads/profile/";
        if (!is_dir($targetDir)) mkdir($targetDir, 0777, true);
        $fileName = uniqid("photo_") . "_" . basename($_FILES["photo"]["name"]);
        $targetFile = $targetDir . $fileName;
        $fileType = strtolower(pathinfo($targetFile, PATHINFO_EXTENSION));

        // Validasi ekstensi gambar
        if (in_array($fileType, ['jpg', 'jpeg', 'png', 'gif'])) {
            if (move_uploaded_file($_FILES["photo"]["tmp_name"], $targetFile)) {
                $photo_path = $targetFile;
            }
        }
    }

    mysqli_query($koneksi, "UPDATE users 
        SET bio_encryption = '$bio_encrypted', 
            bio_decryption = '$bio_decrypted',
            photo_profile = '$photo_path'
        WHERE username = '$username'");
    header("Location: profile.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Profil | LockVault</title>
    <style>
        body {
            font-family: 'Poppins', sans-serif;
            background-color: #f4f6f9;
            margin: 0;
        }
        header {
            background: linear-gradient(179deg, #f6cdd9 0%, #695efe 100%);
            color: white;
            padding: 15px 25px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        header h2 { margin: 0; font-size: 22px; }
        .header-btn { display: flex; gap: 10px; }
        .logout, .back {
            background: linear-gradient(179deg, #FD749B 0%, #281AC8 100%);
            color: #ffffffff;
            font-weight: 600;
            border: none;
            padding: 6px 15px;
            border-radius: 6px;
            cursor: pointer;
            transition: 0.3s;
        }
        .logout:hover, .back:hover {
            background-color: #FD749B;
            color: white;
        }
        .container {
            margin: 40px auto;
            background: #fff;
            border-radius: 16px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.1);
            padding: 40px;
            width: 80%;
            max-width: 850px;
        }
        h3 {
            margin-top: 0;
            background: linear-gradient(179deg, #FD749B 0%, #281AC8 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            font-weight: 700;
        }
        .profile-header {
            display: flex;
            align-items: center;
            gap: 30px;
            margin-bottom: 30px;
        }
        .profile-header img {
            width: 120px;
            height: 120px;
            border-radius: 50%;
            object-fit: cover;
            box-shadow: 0 4px 10px rgba(0,0,0,0.15);
            border: 3px solid #FD749B;
        }
        .profile-info p {
            margin: 8px 0;
            font-size: 15px;
        }
        textarea {
            width: 100%;
            height: 90px;
            border-radius: 8px;
            padding: 10px;
            border: 1px solid #ccc;
            resize: none;
            font-size: 14px;
        }
        input[type=file] {
            margin-top: 10px;
        }
        .btn {
            margin-top: 15px;
            background: linear-gradient(179deg, #FD749B 0%, #281AC8 100%);
            border: none;
            color: white;
            padding: 12px 24px;
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
            transition: 0.3s;
            box-shadow: 0 4px 10px rgba(0,0,0,0.15);
        }
        .btn:hover { opacity: 0.9; }
    </style>
</head>
<body>

<header>
    <h2>LockVault | Profil Pengguna</h2>
    <div class="header-btn">
        <button class="back" onclick="window.location.href='dashboard.php'">⬅ Kembali</button>
        <button class="logout" onclick="window.location.href='logout.php'">Logout</button>
    </div>
</header>

<div class="container">
    <div class="profile-header">
        <img src="<?= !empty($data['photo_profile']) ? htmlspecialchars($data['photo_profile']) : 'https://via.placeholder.com/120x120.png?text=User' ?>" alt="Foto Profil">
        <div>
            <h3>Halo, <?= htmlspecialchars($username); ?> 👋</h3>
            <p><strong>Email:</strong> <?= htmlspecialchars($data['email']); ?></p>
        </div>
    </div>

    <div class="profile-info">
        <p><strong>Bio (Enkripsi):</strong> <?= !empty($data['bio_encryption']) ? htmlspecialchars($data['bio_encryption']) : '<i>Belum ada</i>'; ?></p>
        <?php if (!empty($data['bio_decryption'])): ?>
            <p><strong>Bio (Dekripsi):</strong> <?= htmlspecialchars($data['bio_decryption']); ?></p>
        <?php endif; ?>
    </div>

    <form method="POST" enctype="multipart/form-data">
        <label for="bio"><strong>Ubah / Tambahkan Bio:</strong></label>
        <textarea name="bio" id="bio" placeholder="Tuliskan bio kamu di sini..."></textarea><br>
        
        <label><strong>Ganti Foto Profil:</strong></label><br>
        <input type="file" name="photo" accept=".jpg, .jpeg, .png, .gif"><br>

        <button class="btn" type="submit">💾 Simpan Perubahan</button>
    </form>
</div>

</body>
</html>
