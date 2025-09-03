<?php
session_start();
require "../config.php";
require "layouts/header.php";
require "layouts/sidebar.php";

// Initialize cart if not exists
if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

// Handle add to cart
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['add_to_cart'])) {
    $product_id = $_POST['id_produk'];
    $product_name = $_POST['nama_produk'];
    $product_price = $_POST['harga_jual'];

    // Ambil tanggal expired dari database
    $stmt = $conn->prepare("SELECT tanggal_expired FROM produk WHERE id_produk = ?");
    $stmt->bind_param("i", $product_id);
    $stmt->execute();
    $stmt->bind_result($tanggal_expired);
    $stmt->fetch();
    $stmt->close();

    if (strtotime($tanggal_expired) < time()) {
        $_SESSION['error'] = "Produk '$product_name' sudah kadaluarsa dan tidak bisa ditambahkan ke keranjang.";
        header("Location: produk.php");
        exit();
    }

    if (isset($_SESSION['cart'][$product_id])) {
        $_SESSION['cart'][$product_id]['quantity'] += 1;
    } else {
        $_SESSION['cart'][$product_id] = [
            'id' => $product_id,
            'nama' => $product_name,
            'harga' => $product_price,
            'quantity' => 1
        ];
    }

    header("Location: produk.php");
    exit();
}

// Get products from database with category info
$query = "SELECT p.*, k.nama_kategori as kategori 
          FROM produk p 
          JOIN kategori k ON p.fid_kategori = k.id_kategori
          ORDER BY p.id_produk DESC";
$result = $conn->query($query);
?>

<!-- Main Content -->
<div class="w-4/5 p-10">
    <div class="flex justify-between items-center mb-6">
        <h1 class="text-3xl font-bold">Manajemen Produk</h1>
        <a href="tambah_produk.php" class="bg-green-500 hover:bg-green-700 text-white font-bold py-3 px-6 rounded">Tambah Produk</a>
    </div>

    <?php if (isset($_SESSION['success'])): ?>
        <div class="bg-green-200 text-green-800 p-3 rounded-md mb-4">
            <?= $_SESSION['success']; unset($_SESSION['success']); ?>
        </div>
    <?php endif; ?>

    <?php if (isset($_SESSION['error'])): ?>
        <div class="bg-red-200 text-red-800 p-3 rounded-md mb-4">
            <?= $_SESSION['error']; unset($_SESSION['error']); ?>
        </div>
    <?php endif; ?>

    <!-- Product Table -->
    <div class="bg-white p-6 rounded-lg shadow-md overflow-x-auto">
        <table class="w-full table-auto">
            <thead>
                <tr class="bg-gray-200">
                    <th class="px-4 py-2">ID</th>
                    <th class="px-4 py-2">Nama Produk</th>
                    <th class="px-4 py-2">Harga</th>
                    <th class="px-4 py-2">Gambar</th>
                    <th class="px-4 py-2">Kategori</th>
                    <th class="px-4 py-2">Brand</th>
                    <th class="px-4 py-2">Stok</th>
                    <th class="px-4 py-2">Expired</th>
                    <th class="px-4 py-2">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($result->num_rows > 0): ?>
                    <?php while ($row = $result->fetch_assoc()): 
                        $expired = strtotime($row['tanggal_expired']) < time();
                    ?>
                    <tr class="border-b hover:bg-gray-50 <?= $expired ? 'bg-red-50' : '' ?>">
                        <td class="text-center px-4 py-2"><?= htmlspecialchars($row['id_produk']); ?></td>
                        <td class="text-left px-4 py-2"><?= htmlspecialchars($row['nama_produk']); ?></td>
                        <td class="text-center px-4 py-2">Rp<?= number_format($row['harga_jual'], 0, ',', '.'); ?></td>
                        <td class="text-center px-4 py-2">
                            <?php if (!empty($row['gambar'])): ?>
                                <img src="../uploads/<?= htmlspecialchars($row['gambar']); ?>" alt="Gambar Produk" class="w-16 h-16 object-cover mx-auto">
                            <?php else: ?>
                                <span class="text-gray-500">No Image</span>
                            <?php endif; ?>
                        </td>
                        <td class="text-center px-4 py-2"><?= htmlspecialchars($row['kategori']); ?></td>
                        <td class="text-center px-4 py-2"><?= htmlspecialchars($row['brand']); ?></td>
                        <td class="text-center px-4 py-2"><?= htmlspecialchars($row['stok']); ?></td>
                        <td class="text-center px-4 py-2">
                            <span class="<?= $expired ? 'text-red-600 font-semibold' : '' ?>">
                                <?= date('d-m-Y', strtotime($row['tanggal_expired'])) ?>
                            </span>
                        </td>
                        <td class="px-4 py-2 text-center space-x-1 whitespace-nowrap">
                            <a href="detail_produk.php?id=<?= $row['id_produk'] ?>" class="bg-blue-500 hover:bg-blue-700 text-white py-1 px-3 rounded inline-block">Detail</a>
                            <a href="edit_produk.php?id=<?= $row['id_produk'] ?>" class="bg-yellow-500 hover:bg-yellow-700 text-white py-1 px-3 rounded inline-block">Edit</a>
                            
                            <?php if ($expired): ?>
                                <a href="hapus_produk.php?id=<?= $row['id_produk'] ?>" class="bg-red-500 hover:bg-red-700 text-white py-1 px-3 rounded inline-block" onclick="return confirm('Apakah Anda yakin ingin menghapus produk ini?')">Hapus</a>
                            <?php endif; ?>

                            <?php if (!$expired): ?>
                                <form action="produk.php" method="post" class="inline-block">
                                    <input type="hidden" name="id_produk" value="<?= $row['id_produk'] ?>">
                                    <input type="hidden" name="nama_produk" value="<?= htmlspecialchars($row['nama_produk']) ?>">
                                    <input type="hidden" name="harga_jual" value="<?= $row['harga_jual'] ?>">
                                    <button type="submit" name="add_to_cart" class="bg-green-500 hover:bg-green-700 text-white py-1 px-3 rounded">Tambah ke Keranjang</button>
                                </form>
                            <?php else: ?>
                                <span class="text-sm text-red-500 font-medium">Expired</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="9" class="text-center py-4">Tidak ada produk yang ditemukan</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?php
require "layouts/footer.php";
?>
