<?php
session_start();
require "../config.php";

// Cek apakah parameter barcode tersedia
if (!isset($_GET['barcode']) || empty($_GET['barcode'])) {
    die("Barcode tidak ditemukan.");
}

$barcode = $_GET['barcode'];

// Ambil data produk berdasarkan barcode
$stmt = $conn->prepare("SELECT * FROM produk WHERE id_produk = ? OR kode_barcode = ?");
$stmt->bind_param("ss", $barcode, $barcode); // Bisa ID atau kode barcode
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    die("Produk dengan barcode tersebut tidak ditemukan.");
}

$produk = $result->fetch_assoc();
$id = $produk['id_produk'];

// Jika keranjang belum ada, buat array kosong
if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

// Tambahkan ke keranjang atau update jumlah
if (isset($_SESSION['cart'][$id])) {
    $_SESSION['cart'][$id]['quantity'] += 1;
} else {
    $_SESSION['cart'][$id] = [
        'nama' => $produk['nama_produk'],
        'harga' => $produk['harga_jual'],
        'quantity' => 1
    ];
}

// Redirect kembali ke keranjang
header("Location: keranjang.php");
exit();
?>
