<?php
session_start();
if (!isset($_SESSION['admin'])) {
    header("Location: ../login.php");
    exit;
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Admin</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <h1>Selamat datang di Dashboard Admin!</h1>
    <nav>
        <ul>
            <li><a href="produk.php">Kelola Produk</a></li>
            <li><a href="kategori.php">Kelola Kategori</a></li>
            <li><a href="member.php">Kelola Member</a></li>
            <li><a href="transaksi.php">Kelola Transaksi</a></li>
            <li><a href="../logout.php">Logout</a></li>
        </ul>
    </nav>
</body>
</html>
