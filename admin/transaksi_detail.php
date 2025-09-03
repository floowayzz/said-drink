<?php
session_start();
require "../config.php";
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

require "layouts/header.php";
require "layouts/sidebar.php";

// Cek ID transaksi
if (!isset($_GET['id'])) {
    echo "<p class='text-red-500'>ID transaksi tidak ditemukan.</p>";
    exit;
}

// Escape input
$id = $conn->real_escape_string($_GET['id']);

// Ambil data transaksi dan nama kasir dari tabel admin
$query = "
    SELECT t.*, a.username AS nama_kasir
    FROM transaksi t
    LEFT JOIN admin a ON t.fid_admin = a.id
    WHERE t.id_transaksi = '$id'
";
$result = mysqli_query($conn, $query);
$data = mysqli_fetch_assoc($result);
if (!$data) {
    echo "<p class='text-red-500'>Data transaksi tidak ditemukan.</p>";
    exit;
}

// Ambil nama member jika ada
$member_name = '-';
$mres = mysqli_query($conn, "
    SELECT m.nama_member
    FROM detail_transaksi dt
    JOIN member m ON dt.fid_member = m.id_member
    WHERE dt.fid_transaksi = '$id'
    LIMIT 1
");
if ($mrow = mysqli_fetch_assoc($mres)) {
    $member_name = $mrow['nama_member'];
}

// Ambil detail produk transaksi
$detailQ = "
    SELECT dt.*, p.nama_produk, p.harga_jual
    FROM detail_transaksi dt
    LEFT JOIN produk p ON dt.fid_produk = p.id_produk
    WHERE dt.fid_transaksi = '$id'
";
$detail = mysqli_query($conn, $detailQ);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detail Transaksi</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100 p-6">
    <div class="max-w-4xl mx-auto bg-white p-6 rounded shadow">
        <h1 class="text-2xl font-bold mb-4">Detail Transaksi</h1>

        <div class="mb-4">
            <p><strong>ID Transaksi:</strong> <?= htmlspecialchars($data['id_transaksi']) ?></p>
            <p><strong>Tanggal:</strong> <?= htmlspecialchars($data['tanggal_pembelian']) ?></p>
            <p><strong>Kasir:</strong> <?= htmlspecialchars($data['nama_kasir']) ?></p>
            <p><strong>Member:</strong> <?= htmlspecialchars($member_name) ?></p>
        </div>

        <table class="w-full table-auto border border-collapse border-gray-300">
            <thead class="bg-gray-200">
                <tr>
                    <th class="border px-4 py-2">Produk</th>
                    <th class="border px-4 py-2">Harga</th>
                    <th class="border px-4 py-2">Jumlah</th>
                    <th class="border px-4 py-2">Subtotal</th>
                </tr>
            </thead>
            <tbody>
                <?php while($row = mysqli_fetch_assoc($detail)): ?>
                <tr>
                    <td class="border px-4 py-2"><?= htmlspecialchars($row['nama_produk']) ?></td>
                    <td class="border px-4 py-2">Rp <?= number_format($row['harga_jual'], 0, ',', '.') ?></td>
                    <td class="border px-4 py-2"><?= htmlspecialchars($row['total_produk']) ?></td>
                    <td class="border px-4 py-2">Rp <?= number_format($row['subtotal'], 0, ',', '.') ?></td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>

        <div class="mt-4 text-right">
            <p><strong>Total Harga:</strong> Rp <?= number_format($data['total_harga'], 0, ',', '.') ?></p>
            <p><strong>Bayar:</strong> Rp <?= number_format($data['total_bayar'], 0, ',', '.') ?></p>
            <p><strong>Kembalian:</strong> Rp <?= number_format($data['total_kembalian'], 0, ',', '.') ?></p>
        </div>

        <a href="transaksi.php" class="inline-block mt-6 px-4 py-2 bg-blue-500 text-white rounded hover:bg-blue-600">Kembali</a>
        <button onclick="downloadPrint()" class="inline-block mt-6 ml-2 px-4 py-2 bg-green-600 text-white rounded hover:bg-green-700">Download / Print</button>

       
<!-- Script Print -->
<script>
function downloadPrint() {
    window.print();
}
</script>

<!-- CSS untuk menyembunyikan tombol saat print -->
<style>
@media print {
    a, button {
        display: none !important;
    }

    body {
        background-color: white;
    }

    .max-w-4xl {
        box-shadow: none !important;
        margin: 0 auto !important;
    }
}
</style>
</body>
</html>
