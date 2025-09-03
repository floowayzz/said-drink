<?php
session_start();
require "../config.php";

if (isset($_GET['id'])) {
    $id_member = $_GET['id'];

    // Hapus data dari database
    $stmt = $conn->prepare("DELETE FROM member WHERE id_member = ?");
    $stmt->bind_param("i", $id_member);

    if ($stmt->execute()) {
        echo "<script>alert('Member berhasil dihapus!'); location.href='member.php';</script>";
    } else {
        echo "<script>alert('Gagal menghapus member!'); location.href='member.php';</script>";
    }

    $stmt->close();
    $conn->close();
} else {
    echo "<script>alert('ID member tidak ditemukan!'); location.href='member.php';</script>";
}
?>
