<?php
require '../config.php'; // Pastikan ini sesuai dengan lokasi config kamu

if (isset($_GET['id'])) {
    $id = $_GET['id'];

    // Ambil nama file gambar sebelum menghapus produk
    $query = $conn->prepare("SELECT gambar FROM produk WHERE id_produk = ?");
    $query->bind_param("i", $id);
    $query->execute();
    $query->bind_result($gambar);
    $query->fetch();
    $query->close();

    // Hapus file gambar dari folder uploads jika ada
    if (!empty($gambar) && file_exists("../uploads/" . $gambar)) {
        unlink("../uploads/" . $gambar);
    }

    // Hapus data produk dari database
    $stmt = $conn->prepare("DELETE FROM produk WHERE id_produk = ?");
    $stmt->bind_param("i", $id);

    if ($stmt->execute()) {
        header("Location: produk.php?status=deleted"); // Redirect ke produk.php dengan status sukses
        exit;
    } else {
        echo "Gagal menghapus produk: " . $stmt->error;
    }
}
?>
