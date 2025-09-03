<?php
session_start();
require '../config.php'; // Sesuaikan path ke config.php

if (!isset($_SESSION['admin_id'])) {
    header("Location: ../login.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $admin_id = $_SESSION['admin_id'];
    $nama = mysqli_real_escape_string($conn, $_POST['nama']);
    $email = mysqli_real_escape_string($conn, $_POST['email']);
    $username = mysqli_real_escape_string($conn, $_POST['username']);
    $password = !empty($_POST['password']) ? password_hash($_POST['password'], PASSWORD_BCRYPT) : null;
    $gambar_name = null;

    // Handle file upload
    if (!empty($_FILES['foto_profil']['name'])) {
        $target_dir = "../uploads/";
        if (!is_dir($target_dir)) {
            mkdir($target_dir, 0755, true);
        }

        // Validasi file
        $allowed_ext = ['jpg', 'jpeg', 'png', 'webp'];
        $file_name = $_FILES['foto_profil']['name'];
        $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
        $file_size = $_FILES['foto_profil']['size'];

        if (!in_array($file_ext, $allowed_ext)) {
            header("Location: profile.php?status=error&message=Ekstensi file tidak diizinkan");
            exit();
        }

        if ($file_size > 2097152) { // 2MB
            header("Location: profile.php?status=error&message=Ukuran file terlalu besar (Maks 2MB)");
            exit();
        }

        // Generate unique name
        $gambar_name = uniqid('profile_', true) . '.' . $file_ext;
        $target_file = $target_dir . $gambar_name;

        if (!move_uploaded_file($_FILES['foto_profil']['tmp_name'], $target_file)) {
            header("Location: profile.php?status=error&message=Gagal mengupload gambar");
            exit();
        }
    }

    // Build update query
    $query = "UPDATE admin SET 
        username = ?, 
        email = ?, 
        password = COALESCE(?, password), 
        gambar = COALESCE(?, gambar) 
        WHERE id = ?";

    $stmt = $conn->prepare($query);
    
    // Jika ada gambar baru
    if ($gambar_name) {
        $stmt->bind_param("ssssi", $username, $email, $password, $gambar_name, $admin_id);
    } else {
        $stmt->bind_param("ssssi", $username, $email, $password, $gambar_name, $admin_id);
        $stmt->send_long_data(3, $gambar_name); // Pertahankan gambar lama
    }

    if ($stmt->execute()) {
        header("Location: profile.php?status=success");
    } else {
        header("Location: profile.php?status=error&message=" . urlencode($conn->error));
    }
    
    $stmt->close();
    exit();
}
?>