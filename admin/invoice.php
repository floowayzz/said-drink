<?php
include 'config.php';

if (!isset($_GET['id'])) {
    echo "<p class='text-red-500'>ID transaksi tidak ditemukan.</p>";
    exit;
}

$id = $_GET['id'];

$transaksi = mysqli_query($conn, "SELECT transaksi.*, member.nama_member, user.nama AS nama_kasir FROM transaksi 
    LEFT JOIN member ON transaksi.id_member = member.id_member
    LEFT JOIN user ON transaksi.id_user = user.id_user
    WHERE transaksi.id_transaksi = '$id'");

$data = mysqli_fetch_assoc($transaksi);
if (!$data) {
    echo "<p class='text-red-500'>Data transaksi tidak ditemukan.</p>";
    exit;
}

$detail = mysqli_query($conn, "SELECT td.*, b.nama_barang FROM transaksi_detail td
    LEFT JOIN barang b ON td.id_barang = b.id_barang
    WHERE td.id_transaksi = '$id'");
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Invoice Transaksi</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        @media print {
            body { margin: 0; padding: 0; font-size: 12px; }
            .no-print { display: none; }
        }
    </style>
</head>
<body onload="window.print()" class="bg-white text-black p-4">
    <div class="max-w-sm mx-auto">
        <div class="text-center mb-4">
            <h2 class="text-lg font-bold">TOKO SRI</h2>
            <p class="text-sm">Jl. Contoh Alamat No.123, Jakarta</p>
            <p class="text-sm">Telp: 0812-3456-7890</p>
        </div>

        <div class="mb-2">
            <p><strong>ID:</strong> <?= $data['id_transaksi'] ?></p>
            <p><strong>Tanggal:</strong> <?= $data['tgl'] ?></p>
            <p><strong>Kasir:</strong> <?= $data['nama_kasir'] ?></p>
            <p><strong>Member:</strong> <?= $data['nama_member'] ?? '-' ?></p>
        </div>

        <hr class="my-2">

        <table class="w-full text-xs">
            <thead>
                <tr>
                    <th class="text-left">Barang</th>
                    <th class="text-right">Jumlah</th>
                    <th class="text-right">Harga</th>
                    <th class="text-right">Subtotal</th>
                </tr>
            </thead>
            <tbody>
                <?php while($row = mysqli_fetch_assoc($detail)): ?>
                <tr>
                    <td><?= $row['nama_barang'] ?></td>
                    <td class="text-right"><?= $row['jumlah'] ?></td>
                    <td class="text-right">Rp <?= number_format($row['harga']) ?></td>
                    <td class="text-right">Rp <?= number_format($row['sub_total']) ?></td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>

        <hr class="my-2">

        <div class="text-sm">
            <p><strong>Total:</strong> Rp <?= number_format($data['total_bayar']) ?></p>
            <p><strong>Diskon:</strong> Rp <?= number_format($data['diskon']) ?></p>
            <p><strong>Bayar:</strong> Rp <?= number_format($data['bayar']) ?></p>
            <p><strong>Kembalian:</strong> Rp <?= number_format($data['kembalian']) ?></p>
        </div>

        <div class="text-center mt-4">
            <p>~ Terima Kasih ~</p>
        </div>

        <div class="no-print text-center mt-4">
            <a href="transaksi.php" class="inline-block px-4 py-2 bg-blue-500 text-white rounded">Kembali</a>
        </div>
    </div>
</body>
</html>
