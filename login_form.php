<?php
session_start();

// Kalau sudah login, langsung ke dashboard
if (isset($_SESSION['username'])) {
    header("Location: dashboard.php");
    exit();
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login | LockVault</title>
    <style>
        body {
            font-family: Poppins, sans-serif;
            display: flex;
            justify-content: center;
             background: #ffeef9; /* pink sangat tipis */
            align-items: center;
            height: 100vh;
        }
        .container {
            background: #fff;
            padding: 40px;
            border-radius: 15px;
            box-shadow: 0 0 15px rgba(0,0,0,0.1);
            text-align: center;
            width: 350px;
        }
        h1 {
            background: linear-gradient(179deg, #FD749B 0%, #281AC8 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            font-size: 24px;
            font-weight: 750;
        }
        .login_input {
            text-align: left;
            margin-bottom: 15px;
        }
        .login_input label {
            display: block;
            font-weight: 600;
            margin-bottom: 5px;
        }
        .login_input input {
            width: 100%;
            padding: 8px;
            border: 1px solid #ccc;
            border-radius: 8px;
            outline: none;
        }
        .Button {
            background: linear-gradient(179deg, #FD749B 0%, #281AC8 100%);
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 10px;
            font-weight: 600;
            cursor: pointer;
            transition: 0.3s;
        }
        .Button:hover {
            opacity: 0.8;
        }
        a {
            color: #281AC8;
            font-weight: 600;
            text-decoration: none;
        }
    </style>
</head>
<body>

<div class="container">
    <h1>Selamat Datang!</h1>
    <p>Silakan login terlebih dahulu</p>

    <?php
    if (isset($_GET['pesan'])) {
        switch ($_GET['pesan']) {
            case "gagal":
                echo "<p style='color:red;'>Username atau password salah!</p>";
                break;
            case "logout":
                echo "<p style='color:green;'>Anda telah berhasil logout.</p>";
                break;
            case "belum_login":
                echo "<p style='color:red;'>Anda harus login untuk mengakses halaman.</p>";
                break;
            case "register_berhasil":
                echo "<p style='color:green;'>Register berhasil! Silakan login.</p>";
                break;
            case "register_gagal":
                echo "<p style='color:red;'>Register gagal. Coba lagi.</p>";
                break;
        }
    }
    ?>

    <form method="POST" action="logincek.php">
        <div class="login_input">
            <label for="username">Username</label>
            <input type="text" id="username" name="username" placeholder="Masukkan username" required>
        </div>

        <div class="login_input">
            <label for="password">Password</label>
            <input type="password" id="password" name="password" placeholder="Masukkan password" required>
        </div>

        <input type="submit" class="Button" value="LOGIN">
    </form>

    <div style="margin-top: 15px;">
        Belum punya akun? <a href="register.php">Daftar di sini</a>
    </div>
</div>

</body>
</html>
