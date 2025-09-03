<?php
session_start();
require "../config.php";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $nama_member = trim($_POST["nama_member"]);
    $email = trim($_POST["email"]);
    $no_telp = trim($_POST["no_telp"]);
    $tanggal_lahir = trim($_POST["tanggal_lahir"]);
    $jenis_kelamin = trim($_POST["jenis_kelamin"]);
    $status = trim($_POST["status"]);
    $point = isset($_POST["point"]) ? intval($_POST["point"]) : 0;

    // Validasi input
    if (empty($nama_member) || empty($email) || empty($no_telp) || empty($tanggal_lahir) || empty($jenis_kelamin) || empty($status)) {
        echo "<script>alert('Semua kolom harus diisi!'); location.href='tambah_member.php';</script>";
        exit;
    }

    // Pastikan status sesuai dengan ENUM database
    if (!in_array($status, ['aktif', 'tidak aktif'])) {
        echo "<script>alert('Status tidak valid!'); location.href='tambah_member.php';</script>";
        exit;
    }

    // Cek apakah email sudah terdaftar
    $stmt = $conn->prepare("SELECT id_member FROM member WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $stmt->store_result();

    if ($stmt->num_rows > 0) {
        echo "<script>alert('Email sudah terdaftar!'); location.href='tambah_member.php';</script>";
        exit;
    }
    $stmt->close();

    // Cek apakah no_telp sudah terdaftar
    $stmt = $conn->prepare("SELECT id_member FROM member WHERE no_telp = ?");
    $stmt->bind_param("s", $no_telp);
    $stmt->execute();
    $stmt->store_result();

    if ($stmt->num_rows > 0) {
        echo "<script>alert('Nomor telepon sudah terdaftar!'); location.href='tambah_member.php';</script>";
        exit;
    }
    $stmt->close();

    // Insert ke database
    $stmt = $conn->prepare("INSERT INTO member (nama_member, email, no_telp, tanggal_lahir, jenis_kelamin, status, point) VALUES (?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("ssssssi", $nama_member, $email, $no_telp, $tanggal_lahir, $jenis_kelamin, $status, $point);

    if ($stmt->execute()) {
        echo "<script>alert('Member berhasil ditambahkan!'); location.href='dashboard.php';</script>";
    } else {
        echo "<script>alert('Gagal menambahkan member!'); location.href='tambah_member.php';</script>";
    }
    $stmt->close();
}
?>
