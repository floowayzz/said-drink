<?php
session_start();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tambah Transaksi - Kasir Digital</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100 h-screen flex items-center justify-center">
    <div class="bg-white p-10 rounded-lg shadow-lg w-full max-w-md">
        <h1 class="text-3xl font-bold mb-6 text-center">Tambah Transaksi</h1>
        
        <form action="proses_tambah_transaksi.php" method="POST">
            <div class="mb-4">
                <label class="block text-gray-700 font-bold mb-2">Tanggal Pembayaran</label>
                <input type="date" name="tanggal_pembayaran" class="w-full p-3 border rounded" required>
            </div>
            
            <div class="mb-4">
                <label class="block text-gray-700 font-bold mb-2">ID Member</label>
                <input type="text" name="id_diskon" class="w-full p-3 border rounded">
            </div>

            <div class="mb-4">
                <label class="block text-gray-700 font-bold mb-2">ID Admin</label>
                <input type="text" name="id_admin" class="w-full p-3 border rounded" required>
            </div>

            <div class="mb-4">
                <label class="block text-gray-700 font-bold mb-2">Point Dipakai</label>
                <input type="text" name="id_admin" class="w-full p-3 border rounded" required>
            </div>
            
            <div class="mb-4">
                <label class="block text-gray-700 font-bold mb-2">Total Harga</label>
                <input type="number" name="total_harga" class="w-full p-3 border rounded" required>
            </div>
            
            <div class="mb-4">
                <label class="block text-gray-700 font-bold mb-2">Total Bayar</label>
                <input type="number" name="total_bayar" class="w-full p-3 border rounded" required>
            </div>
            
            <div class="mb-4">
                <label class="block text-gray-700 font-bold mb-2">Metode Pembayaran</label>
                <select name="metode_pembayaran" class="w-full p-3 border rounded">
                    <option value="Cash">Cash</option>
                    <option value="Transfer Bank">Transfer Bank</option>
                    <option value="E-Wallet">E-Wallet</option>
                </select>
            </div>
            
            <div class="mb-4">
                <label class="block text-gray-700 font-bold mb-2">Kembalian</label>
                <input type="number" name="kembalian" class="w-full p-3 border rounded" required>
            </div>
            
            <div class="flex justify-between">
                <a href="manajemen_transaksi.php" class="bg-gray-500 hover:bg-gray-700 text-white font-bold py-2 px-6 rounded">Batal</a>
                <button type="submit" class="bg-blue-500 hover:bg-blue-700 text-white font-bold py-2 px-6 rounded">Simpan Transaksi</button>
            </div>
        </form>
    </div>
</body>
</html>
