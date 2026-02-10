<?php 

$hostname="localhost";
$username="root";
$password="";
$db="lockvault";

$koneksi=mysqli_connect($hostname,$username,$password,$db);
if($koneksi->connect_error){
    die("Koneksi gagal: " . $koneksi->connect_error);
}
?>
