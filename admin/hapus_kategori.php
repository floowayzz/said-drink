<?php
session_start();
require '../config.php';

// Pastikan parameter id tersedia
if (!isset($_GET['id']) || empty($_GET['id'])) {
    die("ID kategori tidak ditemukan.");
}

$id_kategori = intval($_GET['id']);

// Periksa apakah kategori ada di database
$stmt = $conn->prepare("SELECT id_kategori FROM kategori WHERE id_kategori = ?");
$stmt->bind_param("i", $id_kategori);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    die("Kategori tidak ditemukan.");
}
$stmt->close();

// Hapus kategori
$stmt = $conn->prepare("DELETE FROM kategori WHERE id_kategori = ?");
$stmt->bind_param("i", $id_kategori);

if ($stmt->execute()) {
    header("Location: kategori.php?status=deleted");
    exit;
} else {
    die("Gagal menghapus kategori: " . $stmt->error);
}
?>
