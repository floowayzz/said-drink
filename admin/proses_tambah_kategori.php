<?php
session_start();
require '../config.php';

if ($_SERVER["REQUEST_METHOD"] === 'POST') {
    $nama = trim($_POST['nama_kategori']);
    
    if (empty($nama)) {
        echo "<script>alert('Nama kategori harus diisi!'); location.href='tambah_kategori.php';</script>";
        exit;
    }
    
    // Check if category already exists
    $check_stmt = $conn->prepare("SELECT 1 FROM kategori WHERE nama_kategori = ?");
    $check_stmt->bind_param("s", $nama);
    $check_stmt->execute();
    $check_stmt->store_result();
    
    if ($check_stmt->num_rows > 0) {
        // Category already exists
        echo "<script>alert('Kategori sudah ada, tidak dapat ditambahkan!'); location.href='tambah_kategori.php';</script>";
        exit;
    }
    $check_stmt->close();

    // Insert new category
    $stmt = $conn->prepare("INSERT INTO kategori (nama_kategori) VALUES (?)");
    $stmt->bind_param("s", $nama);
    
    if ($stmt->execute()) {
        header("Location: kategori.php?status=success");
        exit;
    } else {
        echo "Error: " . $stmt->error;
    }
}
?>
