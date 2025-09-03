<?php
session_start();
require '../config.php';


if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $tanggal_pembayaran = $_POST['tanggal_pembayaran'];
    $id_diskon = $_POST['id_diskon'];
    $total_harga = $_POST['total_harga'];
    $id_admin = $_POST['id_admin'];
    $total_bayar = $_POST['total_bayar'];
    $metode_pembayaran = $_POST['metode_pembayaran'];
    $kembalian = $_POST['kembalian'];
    
    try {
        $stmt = $conn->prepare("INSERT INTO transaksi (tanggal_pembelian, fid_diskon, total_harga, fid_admin, total_bayar, fid_metode_pembayaran, total_kembalian, total_keuntungan, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([$tanggal_pembayaran, $id_diskon, $total_harga, $id_admin, $total_bayar, $metode_pembayaran, $kembalian, $keuntungan, $status]);
        
        header('Location: manajemen_transaksi.php?status=success');
        exit;
    } catch (PDOException $e) {
        header('Location: tambah_transaksi.php?status=error');
        exit;
    }
}
?>
