<?php
session_start();
include 'koneksi.php';

// Ambil data dari form
$username = $_POST['username'];
$password = $_POST['password'];

// Cek username di database
$query = "SELECT * FROM users WHERE username = '$username'";
$result = mysqli_query($koneksi, $query);

if (mysqli_num_rows($result) > 0) {
    $row = mysqli_fetch_assoc($result);

    // Verifikasi password hash
    if (password_verify($password, $row['password_hash'])) {
        $_SESSION['username'] = $row['username'];
        $_SESSION['user_id'] = $row['user_id'];

        // Redirect ke dashboard
        header("Location: dashboard.php");
        exit();
    } else {
        header("Location: login_form.php?pesan=gagal");
        exit();
    }
} else {
    header("Location: login_form.php?pesan=gagal");
    exit();
}
?>
