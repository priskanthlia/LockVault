<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>LockVault | Dompet Identitas Digital Aman</title>
    <style>
        body {
            margin: 0;
            font-family: Arial, sans-serif;
            background: #ffeef9; /* pink sangat tipis */
            overflow-x: hidden;
        }

        /* NAVBAR */
        .navbar {
            width: 100%;
            height: 60px;
            padding: 0 25px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            position: fixed;
            top: 0;
            left: 0;
            background: #e0a3d3ff;
            box-shadow: 0 2px 4px rgba(0,0,0,0.08);
            z-index: 20;
        }

        /* BRAND LEFT */
        .nav-left span {
            font-size: 20px;
            font-weight: bold;
            background: linear-gradient(179deg, #FD749B 0%, #281AC8 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }

        .nav-right a:hover {
            background: rgba(253, 116, 155, 0.15);
            color: #FD749B;
        }

        /* ANIMASI */
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }

        @keyframes float {
            0% { transform: translateY(0); }
            50% { transform: translateY(-8px); }
            100% { transform: translateY(0); }
        }

        /* HERO SECTION */
        .hero {
            text-align: center;
            padding: 170px 20px 130px; /* ditambah agar tidak ketutup navbar */
            position: relative;
            background: linear-gradient(180deg, #ffffff 0%, #fdeaff 100%);
            animation: fadeIn 1.2s ease-in-out;
            overflow: hidden;
        }

        .hero::before {
            content: "";
            position: absolute;
            inset: 0;
            background-image: url('background.png');
            background-size: cover;
            background-repeat: no-repeat;
            background-position: center;
            opacity: 0.30;
            z-index: 0;
        }

        .hero h1 {
            position: relative;
            z-index: 2;
            font-size: 45px;
            font-weight: bold;
            background: linear-gradient(179deg, #FD749B 0%, #281AC8 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            margin-bottom: 10px;
        }

        .tagline {
            position: relative;
            z-index: 2;
            color: #333;
            font-size: 20px;
            margin-top: 5px;
        }

        .hero p {
            position: relative;
            z-index: 2;
            font-size: 19px;
            color: #444;
            max-width: 650px;
            margin: 0 auto;
        }

        /* SECTION */
        .section {
            padding: 70px 25px;
            text-align: center;
        }

        .section h2 {
            font-size: 32px;
            margin-bottom: 18px;
        }

        .section p {
            max-width: 700px;
            margin: 0 auto;
            color: #555;
            font-size: 17px;
        }

        /* FITUR */
        .features {
            display: flex;
            justify-content: center;
            margin-top: 60px;
            gap: 25px;
            flex-wrap: wrap;
            padding: 0 20px;
            animation: fadeIn 1.6s ease;
        }

        .card {
            background: white;
            width: 280px;
            padding: 25px;
            border-radius: 18px;
            text-align: center;
            box-shadow: 0 6px 14px rgba(0,0,0,0.1);
            animation: float 4s ease-in-out infinite;
        }

        .card h3 {
            margin-top: 0;
            color: #333;
        }

        .card p {
            color: #666;
            font-size: 15px;
        }

        /* CTA */
        .cta {
            text-align: center;
            margin: 60px 0;
        }

        .btn {
            padding: 12px 28px;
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
        }

        .btn:hover {
            opacity: .85;
            transform: translateY(-3px);
        }

        footer {
            text-align: center;
            padding: 20px;
            color: #777;
            font-size: 14px;
        }
    </style>
</head>
<body>

    <!-- NAVBAR -->
    <div class="navbar">
        <div class="nav-left">
            <span>LockVault</span>
        </div>
    </div>

    <!-- HERO -->
    <section class="hero">
        <h1>LockVault</h1>
        <p class="tagline">Dompet identitas digital yang aman, cepat, dan terenkripsi.</p>
    </section>

    <!-- TENTANG KAMI -->
    <section class="section bg-white">
        <h2>Tentang Kami</h2>
        <p>
            Dompet Digital Aman untuk menyimpan identitas penting seperti KTP,
            SIM, Paspor, NPWP, dan data pribadi lainnya dengan bentuk teks, audio, maupun dokumen.
            Semua terenkripsi dan dilindungi oleh teknologi kriptografi modern.
        </p>
    </section>

    <!-- FITUR -->
    <section class="features">
        <div class="card">
            <h3>Enkripsi Kuat</h3>
            <p>AES-256, PBKDF2, hingga RSA untuk mengamankan setiap data pribadi Anda.</p>
        </div>

        <div class="card">
            <h3>Dokumen Penting</h3>
            <p>Simpan NIK, NPWP, SIM, Paspor, berkas penting dengan bentuk teks, audio, dokumen dan kartu identitas lain dengan aman.</p>
        </div>

        <div class="card">
            <h3>Akses Cepat</h3>
            <p>Butuh NIK cepat? Urus BPJS? Semua data tersimpan rapi dan mudah diakses.</p>
        </div>
    </section>

    <!-- CTA -->
    <div class="cta">
        <a href="login_form.php" class="btn">Login</a>
        <a href="register.php" class="btn">Daftar</a>
    </div>

    <footer>
        © 2025 LockVault – Dompet Identitas Digital Aman
    </footer>

</body>
</html>
