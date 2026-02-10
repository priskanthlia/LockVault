<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register | LockVault</title>
    <style>
        body {
            font-family: Poppins, sans-serif;
            background: #ffeef9; /* pink sangat tipis */
            display: flex;
            justify-content: center;
            align-items: center;
            height: 100vh;
        }
        .container {
            background: #fff;
            padding: 40px;
            border-radius: 15px;
            box-shadow: 0 0 15px rgba(0,0,0,0.1);
            text-align: center;
            width: 380px;
        }
        h1 {
            background: linear-gradient(179deg, #FD749B 0%, #281AC8 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            font-size: 24px;
            font-weight: 750;
        }
        .input_field {
            text-align: left;
            margin-bottom: 15px;
        }
        .input_field label {
            display: block;
            font-weight: 600;
            margin-bottom: 5px;
        }
        .input_field input {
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
    <h1>Registrasi Akun</h1>
    <p>Buat akun LockVault kamu di sini</p>

    <form method="POST" action="registrasi_proses.php">
        <div class="input_field">
            <label for="username">Username</label>
            <input type="text" id="username" name="username" placeholder="Masukkan username" required>
        </div>

        <div class="input_field">
            <label for="email">Email</label>
            <input type="email" id="email" name="email" placeholder="Masukkan email" required>
        </div>

        <div class="input_field">
            <label for="password">Password</label>
            <input type="password" id="password" name="password" placeholder="Masukkan password" required>
        </div>

        <input type="submit" class="Button" value="REGISTER">
    </form>

    <div style="margin-top: 15px;">
        Sudah punya akun? <a href="login_form.php">Login di sini</a>
    </div>
</div>

</body>
</html>
