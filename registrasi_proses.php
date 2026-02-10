<?php
include 'koneksi.php';

$username = mysqli_real_escape_string($koneksi, $_POST['username']);
$email = mysqli_real_escape_string($koneksi, $_POST['email']);
$password = mysqli_real_escape_string($koneksi, $_POST['password']);

// Hash password (gunakan bcrypt agar aman)
$password_hash = password_hash($password, PASSWORD_BCRYPT);

// Cek apakah username/email sudah ada
$check = mysqli_query($koneksi, "SELECT * FROM users WHERE username='$username' OR email='$email'");
if (mysqli_num_rows($check) > 0) {
    header("location:login_form.php?pesan=register_gagal");
    exit();
}

// Simpan ke database
$query = "INSERT INTO users (username, email, password_hash, created_at)
          VALUES ('$username', '$email', '$password_hash', NOW())";

if (mysqli_query($koneksi, $query)) {
    header("location:login_form.php?pesan=register_berhasil");
} else {
    header("location:login_form.php?pesan=register_gagal");
}
?>
