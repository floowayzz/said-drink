<?php
session_start();
require "../config.php";

if (!isset($_GET['id']) || empty($_GET['id'])) {
    die("ID produk tidak ditemukan.");
}

$id_produk = $_GET['id'];

$path = "../uploads/";

$stmt = $conn->prepare("SELECT * FROM produk WHERE id_produk = ?");
$stmt->bind_param("i", $id_produk);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    die("Produk tidak ditemukan.");
}

$produk = $result->fetch_assoc();
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detail Produk - <?= htmlspecialchars($produk['nama_produk']); ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <!-- Tambahkan library JsBarcode -->
    <script src="https://cdn.jsdelivr.net/npm/jsbarcode@3.11.5/dist/JsBarcode.all.min.js"></script>
</head>
<body class="bg-gray-100 flex justify-center items-center h-screen">

    <div class="bg-white p-6 rounded-lg shadow-md w-1/3">
        <h1 class="text-2xl font-bold mb-4 text-center"><?= htmlspecialchars($produk['nama_produk']); ?></h1>

        <div class="flex justify-center mb-4">
            <img src="../uploads/<?= htmlspecialchars($produk['gambar']); ?>" alt="Gambar Produk" class="w-48 h-48 object-cover rounded">
        </div>

        <!-- Tambahkan canvas untuk barcode -->
        <div class="mt-4 text-center">
            <canvas id="barcode" class="mx-auto"></canvas>
        </div>

        <p class="text-gray-700"><strong>Harga:</strong> Rp <?= number_format($produk['harga_jual'], 0, ',', '.'); ?></p>
        <p class="text-gray-700 mt-2"><strong>Deskripsi:</strong></p>
        <p class="text-gray-600"><?= nl2br(htmlspecialchars($produk['deskripsi'])); ?></p>

        <div class="mt-6 text-center">
            <a href="produk.php" class="bg-blue-500 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded">Kembali</a>
        </div>
    </div>

    <script>
        // Generate barcode menggunakan ID produk
        document.addEventListener('DOMContentLoaded', function() {
            JsBarcode("#barcode", "<?= htmlspecialchars($id_produk) ?>", {
                format: "CODE128",    // Jenis format barcode
                displayValue: true,   // Tampilkan nilai angka
                fontSize: 14,         // Ukuran teks
                lineColor: "#000",    // Warna garis
                width: 2,             // Lebar garis
                height: 60,           // Tinggi barcode
                margin: 10            // Margin sekitar barcode
            });
        });
    </script>

</body>
</html>
