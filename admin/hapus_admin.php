<?php
session_start();
require '../config.php';

if (!isset($_GET['id'])) {
    $_SESSION['error'] = "ID admin tidak diberikan.";
    header("Location: dashboard.php");
    exit;
}

$id = intval($_GET['id']);

// Validasi ID minimal
if ($id <= 0) {
    $_SESSION['error'] = "ID admin tidak valid.";
    header("Location: dashboard.php");
    exit;
}

// Cek apakah admin ada menggunakan prepared statement
$stmt = $conn->prepare("SELECT id FROM admin WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    $_SESSION['error'] = "Admin tidak ditemukan.";
    header("Location: dashboard.php");
    exit;
}

// Hapus admin menggunakan prepared statement
$delete_stmt = $conn->prepare("DELETE FROM admin WHERE id = ?");
$delete_stmt->bind_param("i", $id);

if ($delete_stmt->execute()) {
    $_SESSION['success'] = "Admin berhasil dihapus.";
} else {
    $_SESSION['error'] = "Gagal menghapus admin: " . $conn->error;
}

$delete_stmt->close();
$conn->close();

header("Location: dashboard.php");
exit;
?>