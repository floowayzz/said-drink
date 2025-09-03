<?php
session_start();
require 'config.php'; // Pastikan koneksi database benar

// Aktifkan error reporting untuk debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email = trim($_POST['email']);

    // Validasi format email
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        echo "Format email tidak valid.";
        exit;
    }

    // Cek apakah email ada dalam database
    $stmt = $conn->prepare("SELECT id FROM admin WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $stmt->store_result();

    if ($stmt->num_rows > 0) {
        // Generate token unik
        $token = bin2hex(random_bytes(50));
        $expire_time = date("Y-m-d H:i:s", strtotime("+1 hour"));

        // Simpan token ke database
        $stmt = $conn->prepare("INSERT INTO password_resets (email, token, expire_at) VALUES (?, ?, ?)");
        $stmt->bind_param("sss", $email, $token, $expire_time);
        if ($stmt->execute()) {
            // Kirim email reset password
            $reset_link = "http://localhost/said-drink-main/projek_kasir/reset_password.php?token=$token";
            $subject = "Reset Password";
            $message = "Klik link berikut untuk mereset password Anda: $reset_link";
            $headers = "From: no-reply@said-drink.com\r\n";

            // Coba mengirim email
            if (mail($email, $subject, $message, $headers)) {
                echo "Link reset password telah dikirim ke email Anda.";
            } else {
                echo "Gagal mengirim email. Coba lagi nanti.";
            }
        } else {
            echo "Gagal menyimpan token.";
        }
    } else {
        echo "Email tidak terdaftar.";
    }
} else {
    header("Location: forgot-password.php");
    exit;
}
?>
