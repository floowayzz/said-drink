<?php
session_start();
require '../config.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Sanitize input data
    $nama_produk = trim($conn->real_escape_string($_POST['nama_produk']));
    $kategori = intval($_POST['fid_kategori']);
    $harga = floatval($_POST['harga']);
    $stok = intval($_POST['stok']);
    $tanggal_expired = !empty($_POST['tanggal_expired']) ? $conn->real_escape_string($_POST['tanggal_expired']) : NULL;
    $modal = floatval($_POST['modal']);
    $brand = trim($conn->real_escape_string($_POST['brand']));
    $deskripsi = trim($conn->real_escape_string($_POST['deskripsi']));

    $id = mysqli_query($conn, "SELECT * FROM produk ORDER BY id_produk DESC");
    $id = $id->fetch_assoc()['id_produk'];
    $id = $id + 1;

    // Hitung keuntungan
    $keuntungan = ($harga - $modal) * $stok;

    // Validasi kategori
    $check_kategori = $conn->prepare("SELECT id_kategori FROM kategori WHERE id_kategori = ?");
    $check_kategori->bind_param("i", $kategori);
    $check_kategori->execute();
    $check_kategori->store_result();

    if ($check_kategori->num_rows == 0) {
        $_SESSION['error'] = "Kategori tidak valid!";
        header("Location: tambah_produk.php");
        exit;
    }
    $check_kategori->close();

    // ✅ Cek duplikat nama_produk
    $cek_duplikat = $conn->prepare("SELECT id_produk FROM produk WHERE nama_produk = ?");
    $cek_duplikat->bind_param("s", $nama_produk);
    $cek_duplikat->execute();
    $cek_duplikat->store_result();

    if ($cek_duplikat->num_rows > 0) {
        $_SESSION['error'] = "Produk dengan nama \"$nama_produk\" sudah ada!";
        header("Location: tambah_produk.php");
        exit;
    }
    $cek_duplikat->close();

    // Validasi gambar
    if (!isset($_FILES['gambar']) || $_FILES['gambar']['error'] !== UPLOAD_ERR_OK) {
        $_SESSION['error'] = "Gambar produk wajib diupload!";
        header("Location: tambah_produk.php");
        exit;
    }

    $target_dir = "../uploads/";
    if (!is_dir($target_dir)) {
        mkdir($target_dir, 0777, true);
    }

    $file_name = basename($_FILES['gambar']['name']);
    $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
    $new_file_name = uniqid() . '.' . $file_ext;
    $target_file = $target_dir . $new_file_name;

    // Cek ekstensi gambar
    $valid_extensions = ['jpg', 'jpeg', 'png', 'gif'];
    if (!in_array($file_ext, $valid_extensions)) {
        $_SESSION['error'] = "Format gambar tidak didukung. Gunakan JPG, JPEG, PNG, atau GIF.";
        header("Location: tambah_produk.php");
        exit;
    }

    if ($_FILES['gambar']['size'] > 500000) {
        $_SESSION['error'] = "Ukuran gambar terlalu besar. Maksimal 500KB.";
        header("Location: tambah_produk.php");
        exit;
    }

    if (!getimagesize($_FILES['gambar']['tmp_name'])) {
        $_SESSION['error'] = "File yang diupload bukan gambar valid.";
        header("Location: tambah_produk.php");
        exit;
    }

    // Upload gambar
    if (!move_uploaded_file($_FILES['gambar']['tmp_name'], $target_file)) {
        $_SESSION['error'] = "Gagal mengupload gambar. Coba lagi.";
        header("Location: tambah_produk.php");
        exit;
    }

    // Insert data
    $stmt = $conn->prepare("INSERT INTO produk (id_produk, nama_produk, fid_kategori, harga_jual, stok, tanggal_expired, modal, keuntungan, brand, gambar, deskripsi) 
                            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
    
    $stmt->bind_param("isidisdisss",
        $id,
        $nama_produk,
        $kategori,
        $harga,
        $stok,
        $tanggal_expired,
        $modal,
        $keuntungan,
        $brand,
        $new_file_name,
        $deskripsi
    );

    if ($stmt->execute()) {
        $_SESSION['success'] = "Produk berhasil ditambahkan!";
        header("Location: produk.php");
        exit;
    } else {
        if (file_exists($target_file)) {
            unlink($target_file);
        }
        $_SESSION['error'] = "Gagal menambahkan produk: " . $conn->error;
        header("Location: tambah_produk.php");
        exit;
    }
} else {
    $_SESSION['error'] = "Metode request tidak valid!";
    header("Location: tambah_produk.php");
    exit;
}
?>
