<?php
session_start();
require '../config.php';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tambah Produk - Kasir Digital</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body class="bg-gray-100 flex">

    <?php require "layouts/sidebar.php"; ?>

    <div class="flex-1 min-h-screen">
        <?php require "layouts/header.php"; ?>

        <div class="px-6 py-4">
            <div class="bg-white px-8 py-6 rounded-2xl shadow-md mt-2">
                <h1 class="text-3xl font-semibold mb-6 text-gray-800">Tambah Produk</h1>

                <!-- Alert Section -->
                <?php if (isset($_SESSION['error'])): ?>
                    <div class="bg-red-100 border border-red-300 text-red-700 p-3 mb-4 rounded-md">
                        <i class="fas fa-exclamation-circle mr-2"></i>
                        <?= $_SESSION['error']; unset($_SESSION['error']); ?>
                    </div>
                <?php endif; ?>

                <?php if (isset($_SESSION['success'])): ?>
                    <div class="bg-green-100 border border-green-300 text-green-700 p-3 mb-4 rounded-md">
                        <i class="fas fa-check-circle mr-2"></i>
                        <?= $_SESSION['success']; unset($_SESSION['success']); ?>
                    </div>
                <?php endif; ?>
                <!-- End Alert -->

                <form action="proses_tambah_produk.php" method="POST" enctype="multipart/form-data" class="space-y-5">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                        <div>
                            <label class="block mb-1 font-medium text-gray-700">Nama Produk <span class="text-red-500">*</span></label>
                            <input type="text" name="nama_produk" class="w-full p-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500" required>
                        </div>

                        <div>
                            <label class="block mb-1 font-medium text-gray-700">Kategori <span class="text-red-500">*</span></label>
                            <select name="fid_kategori" class="w-full p-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500" required>
                                <option value="">-- Pilih Kategori --</option>
                                <?php
                                $kategori_query = $conn->query("SELECT id_kategori, nama_kategori FROM kategori ORDER BY nama_kategori");
                                if ($kategori_query->num_rows > 0) {
                                    while ($row = $kategori_query->fetch_assoc()):
                                ?>
                                    <option value="<?= $row['id_kategori'] ?>"><?= htmlspecialchars($row['nama_kategori']) ?></option>
                                <?php endwhile;
                                } else {
                                    echo '<option disabled>Tidak ada kategori tersedia</option>';
                                }
                                ?>
                            </select>
                        </div>

                        <div>
                            <label class="block mb-1 font-medium text-gray-700">Harga Jual <span class="text-red-500">*</span></label>
                            <div class="relative">
                                <span class="absolute left-3 top-3 text-gray-500">Rp</span>
                                <input type="number" name="harga" min="0" class="w-full p-3 pl-10 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500" required>
                            </div>
                        </div>

                        <div>
                            <label class="block mb-1 font-medium text-gray-700">Stok <span class="text-red-500">*</span></label>
                            <input type="number" name="stok" min="0" class="w-full p-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500" required>
                        </div>

                        <div>
                            <label class="block mb-1 font-medium text-gray-700">Modal <span class="text-red-500">*</span></label>
                            <div class="relative">
                                <span class="absolute left-3 top-3 text-gray-500">Rp</span>
                                <input type="number" name="modal" min="0" class="w-full p-3 pl-10 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500" required>
                            </div>
                        </div>

                        <div>
                            <label class="block mb-1 font-medium text-gray-700">Brand</label>
                            <input type="text" name="brand" class="w-full p-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                        </div>

                        <div>
                            <label class="block mb-1 font-medium text-gray-700">Tanggal Expired</label>
                            <input type="date" name="tanggal_expired" class="w-full p-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                        </div>

                        <div>
                            <label class="block mb-1 font-medium text-gray-700">Gambar Produk <span class="text-red-500">*</span></label>
                            <input type="file" name="gambar" accept="image/*" class="w-full p-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500" required>
                            <p class="text-sm text-gray-500 mt-1">Format: JPG, JPEG, PNG (Maks. 500KB)</p>
                        </div>
                    </div>

                    <div>
                        <label class="block mb-1 font-medium text-gray-700">Deskripsi Produk</label>
                        <textarea name="deskripsi" rows="3" class="w-full p-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500"></textarea>
                    </div>

                    <div class="flex justify-end space-x-3 pt-3">
                        <a href="produk.php" class="bg-gray-400 hover:bg-gray-600 text-white px-5 py-2 rounded-lg text-sm font-medium transition">
                            <i class="fas fa-times mr-1"></i>Batal
                        </a>
                        <button type="submit" class="bg-green-500 hover:bg-green-700 text-white px-6 py-2 rounded-lg text-sm font-semibold transition">
                            <i class="fas fa-save mr-1"></i>Simpan Produk
                        </button>
                    </div>
                </form>
            </div>
        </div>
        <?php require "layouts/footer.php"; ?>
    </div>
</body>
</html>
