<!-- transaksi_sukses.php -->
<?php
session_start();
if (!isset($_SESSION['transaksi'])) {
    header("Location: checkout.php");
    exit;
}
$transaksi = $_SESSION['transaksi'];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Transaksi Sukses</title>
</head>
<body>
    <h1>Transaksi Sukses</h1>
    <p>Terima kasih, <?php echo htmlspecialchars($transaksi['nama']); ?>.</p>
    <p>Transaksi Anda (ID: <?php echo htmlspecialchars($transaksi['transaksi_id']); ?>) telah berhasil diproses.</p>
    <!-- Informasi atau langkah selanjutnya -->
</body>
</html>
