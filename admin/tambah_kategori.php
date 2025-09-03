<?php
session_start();

?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tambah Kategori - Kasir Digital</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100 h-screen flex items-center justify-center">
    <div class="bg-white p-10 rounded-lg shadow-lg w-full max-w-md">
        <h1 class="text-3xl font-bold mb-6">Tambah Kategori</h1>
        
        <form action="proses_tambah_kategori.php" method="POST">
            <div class="mb-4">
                <label class="block text-gray-700 font-bold mb-2">Nama Kategori</label>
                <input type="text" name="nama_kategori" class="w-full p-3 border rounded" required>
            </div>
            
            <div class="flex justify-between">
                <a href="kategori.php" class="bg-gray-500 hover:bg-gray-700 text-white font-bold py-2 px-6 rounded">Batal</a>
                <button type="submit" class="bg-green-500 hover:bg-green-700 text-white font-bold py-2 px-6 rounded">Simpan Kategori</button>
            </div>
        </form>
    </div>
</body>
</html>
