<?php
session_start();
require '../config.php';

$result = $conn->query("SELECT * FROM kategori ORDER BY id_kategori ASC");
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Data Kategori</title>
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
</head>
<body class="bg-gray-100 p-6">
    <h1 class="text-3xl font-bold mb-6">Data Kategori</h1>

    <!-- Tombol Kembali ke Dashboard -->
    <a href="dashboard.php" class="bg-gray-500 hover:bg-gray-700 text-white font-bold py-2 px-4 rounded mb-4 inline-block">Kembali ke Dashboard</a>
    

    <!-- Tombol Tambah Kategori -->
    <a href="tambah_kategori.php" class="bg-green-500 hover:bg-green-700 text-white font-bold py-2 px-4 rounded mb-4 inline-block">Tambah Kategori</a>
    <table class="min-w-full bg-white border-collapse border border-gray-300">
        <thead>
            <tr>
                <th class="border border-gray-300 px-4 py-2">ID</th>
                <th class="border border-gray-300 px-4 py-2">Nama Kategori</th>
                <th class="border border-gray-300 px-4 py-2">Aksi</th>
            </tr>
        </thead>
        <tbody>
            <?php while($row = $result->fetch_assoc()): ?>
            <tr>
                <?php 
                $id_kategori = $row['id_kategori'];
                $count = $conn->query("SELECT COUNT(*) AS tp FROM produk WHERE fid_kategori = $id_kategori");
                $count_res = $count->fetch_assoc();
                ?>
                <td class="border border-gray-300 px-4 py-2"><?php echo $row['id_kategori']; ?></td>
                <td class="border border-gray-300 px-4 py-2"><?php echo htmlspecialchars($row['nama_kategori']); ?></td>
                <td class="border border-gray-300 px-4 py-2">
                    <a href="edit_kategori.php?id=<?php echo $row['id_kategori']; ?>" class="bg-blue-500 hover:bg-blue-700 text-white py-1 px-3 rounded">Edit</a>
                    <?php if ($count_res['tp'] <= 0) {
                        ?>
                    <a href="hapus_kategori.php?id=<?php echo $row['id_kategori']; ?>" class="bg-red-500 hover:bg-red-700 text-white py-1 px-3 rounded" onclick="return confirm('Apakah Anda yakin ingin menghapus kategori ini?')">Hapus</a>

                        <?php
                    }?>
                </td>
            </tr>
            <?php endwhile; ?>
        </tbody>
    </table>
</body>
</html>
