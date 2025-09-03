<?php
session_start();
require "../config.php";

// Pastikan ada parameter id di URL
if (!isset($_GET['id']) || empty($_GET['id'])) {
    die("ID produk tidak ditemukan.");
}

$id_produk = $_GET['id'];
$path = "../uploads/";
$error_message = null;
$success_message = null;

// Ambil data produk berdasarkan id, termasuk tanggal_expired dan stok
$stmt = $conn->prepare("SELECT nama_produk, harga_jual, deskripsi, gambar, tanggal_expired, stok FROM produk WHERE id_produk = ?");
$stmt->bind_param("i", $id_produk);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    die("Produk tidak ditemukan.");
}

$produk = $result->fetch_assoc();

// Proses update produk
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $nama_produk = $_POST['nama_produk'];
    $harga_jual = $_POST['harga_jual'];
    $deskripsi = $_POST['deskripsi'];
    $tanggal_expired = $_POST['tanggal_expired'];
    $stok = $_POST['stok'];
    $gambar_baru = $_FILES['gambar'];
    $gambar_lama = $produk['gambar'];

    // Validasi input
    if (empty($nama_produk)) {
        $error_message = "Nama produk harus diisi.";
    } elseif (empty($harga_jual) || !is_numeric($harga_jual) || $harga_jual <= 0) {
        $error_message = "Harga harus berupa angka positif.";
    } elseif (empty($deskripsi)) {
        $error_message = "Deskripsi harus diisi.";
    } elseif (empty($tanggal_expired)) {
        $error_message = "Tanggal Kadaluarsa harus diisi.";
    } elseif (empty($stok) || !is_numeric($stok) || $stok < 0) {
        $error_message = "Stok harus berupa angka positif atau nol.";
    }

    // Cek duplikasi nama produk, kecuali untuk dirinya sendiri
    if (empty($error_message)) {
        $cek_stmt = $conn->prepare("SELECT id_produk FROM produk WHERE nama_produk = ? AND id_produk != ?");
        $cek_stmt->bind_param("si", $nama_produk, $id_produk);
        $cek_stmt->execute();
        $cek_result = $cek_stmt->get_result();

        if ($cek_result->num_rows > 0) {
            $error_message = "Nama produk sudah digunakan. Silakan gunakan nama lain.";
        }
    }

    // Proses upload gambar baru jika ada
    if (empty($error_message) && !empty($gambar_baru['name'])) {
        $target_dir = "../uploads/";
        $file_name = basename($gambar_baru["name"]);
        $target_file = $target_dir . $file_name;
        $file_type = strtolower(pathinfo($target_file, PATHINFO_EXTENSION));
        $allowed_types = ["jpg", "jpeg", "png", "gif"];
        $max_file_size = 2 * 1024 * 1024; // 2MB

        if (!in_array($file_type, $allowed_types)) {
            $error_message = "Format gambar tidak didukung. Gunakan JPG, JPEG, PNG, atau GIF.";
        } elseif ($gambar_baru["size"] > $max_file_size) {
            $error_message = "Ukuran gambar terlalu besar. Maksimal 2MB.";
        }

        if (empty($error_message)) {
            if (move_uploaded_file($gambar_baru["tmp_name"], $target_file)) {
                // Hapus gambar lama jika bukan default dan berbeda dari yang baru
                if (!empty($gambar_lama) && $gambar_lama !== $file_name && file_exists($target_dir . $gambar_lama)) {
                    unlink($target_dir . $gambar_lama);
                }
                $gambar = $file_name;
            } else {
                $error_message = "Gagal mengupload gambar.";
                $gambar = $gambar_lama;
            }
        } else {
            $gambar = $gambar_lama;
        }
    } else {
        $gambar = $gambar_lama;
    }

    // Update data jika tidak ada error
    if (empty($error_message)) {
        $stmt = $conn->prepare("UPDATE produk SET nama_produk=?, harga_jual=?, deskripsi=?, gambar=?, tanggal_expired=?, stok=? WHERE id_produk=?");
        $stmt->bind_param("ssissii", $nama_produk, $harga_jual, $deskripsi, $gambar, $tanggal_expired, $stok, $id_produk);

        if ($stmt->execute()) {
            $success_message = "Produk berhasil diperbarui!";
            echo "<script>setTimeout(function(){ window.location='produk.php'; }, 1500);</script>";
        } else {
            $error_message = "Gagal memperbarui produk.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Produk - <?= htmlspecialchars($produk['nama_produk']); ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100 flex justify-center items-center h-screen">

<div class="bg-white p-6 rounded-lg shadow-md w-1/3">
    <h1 class="text-2xl font-bold mb-4 text-center">Edit Produk</h1>

    <?php if ($error_message): ?>
        <div class="bg-red-200 text-red-800 p-3 rounded-md mb-4">
            <?= $error_message; ?>
        </div>
    <?php endif; ?>

    <?php if ($success_message): ?>
        <div class="bg-green-200 text-green-800 p-3 rounded-md mb-4">
            <?= $success_message; ?>
        </div>
    <?php endif; ?>

    <form action="" method="POST" enctype="multipart/form-data">
        <label class="block mb-2 text-gray-700">Nama Produk</label>
        <input type="text" name="nama_produk" value="<?= htmlspecialchars($produk['nama_produk']); ?>" class="w-full p-2 border rounded mb-4" required>

        <label class="block mb-2 text-gray-700">Harga</label>
        <input type="number" name="harga_jual" value="<?= $produk['harga_jual']; ?>" class="w-full p-2 border rounded mb-4" required>

        <label class="block mb-2 text-gray-700">Deskripsi</label>
        <textarea name="deskripsi" class="w-full p-2 border rounded mb-4" required><?= htmlspecialchars($produk['deskripsi']); ?></textarea>

        <label class="block mb-2 text-gray-700">Stok</label>
        <input type="number" name="stok" value="<?= htmlspecialchars($produk['stok']); ?>" class="w-full p-2 border rounded mb-4" required>

        <label class="block mb-2 text-gray-700">Tanggal Kadaluarsa</label>
        <input type="date" name="tanggal_expired" value="<?= htmlspecialchars($produk['tanggal_expired']); ?>" class="w-full p-2 border rounded mb-4" required>

        <label class="block mb-2 text-gray-700">Gambar Produk</label>
        <input type="file" name="gambar" class="w-full p-2 border rounded mb-4">
        <div class="mb-4">
            <img src="<?= $path . htmlspecialchars($produk['gambar']); ?>" alt="Gambar Produk" class="w-32 h-32 object-cover rounded">
        </div>

        <div class="flex justify-between">
            <a href="produk.php" class="bg-gray-500 hover:bg-gray-700 text-white font-bold py-2 px-4 rounded">Batal</a>
            <button type="submit" class="bg-green-500 hover:bg-green-700 text-white font-bold py-2 px-4 rounded">Simpan Perubahan</button>
        </div>
    </form>
</div>

</body>
</html>