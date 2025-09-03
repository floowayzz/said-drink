<?php
$server = "localhost";
$username = "root";
$pw = "";
$dbname = "kasir";

// Membuat koneksi ke database
$conn = mysqli_connect($server, $username, $pw, $dbname);

// Cek koneksi
if (!$conn) {
    die("Koneksi gagal: " . mysqli_connect_error());
} 
// else {
//     echo "Koneksi berhasil!";
// }
?>
