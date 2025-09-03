<?php

// 🔹 Fungsi untuk mengecek dan menangani login otomatis dengan cookies
function checkRememberMe($conn) {
    if (isset($_SESSION['user_id'])) {
        return; // Jika sudah login, tidak perlu cek cookies
    }

    if (isset($_COOKIE['auth_token'])) {
        $token = $_COOKIE['auth_token'];

        $stmt = $conn->prepare("SELECT id, email, username, cookie_expiry FROM admin WHERE cookies = ?");
        $stmt->bind_param("s", $token);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($row = $result->fetch_assoc()) {
            if (strtotime($row['cookie_expiry']) > time()) {
                // Token masih valid, buat ulang session
                $_SESSION['user_id'] = $row['id'];
                $_SESSION['email'] = $row['email'];
                $_SESSION['username'] = $row['username'];
            } else {
                // Token expired, hapus dari database & browser
                deleteRememberMe($conn, $row['id']);
            }
        } else {
            setcookie("auth_token", "", time() - 3600, "/"); // Hapus cookies
        }

        $stmt->close();
    }

    if (!isset($_SESSION['user_id'])) {
        header("Location: login.php");
        exit();
    }
}

// 🔹 Fungsi untuk menyimpan cookies saat user login
function setRememberMe($conn, $user_id) {
    $token = bin2hex(random_bytes(32)); // Token unik
    $expiry = date("Y-m-d H:i:s", time() + (86400 * 30)); // Expiry dalam 7 hari

    $stmt = $conn->prepare("UPDATE admin SET cookies = ?, cookie_expiry = ? WHERE id = ?");
    $stmt->bind_param("ssi", $token, $expiry, $user_id);
    $stmt->execute();
    $stmt->close();

    setcookie("auth_token", $token, time() + (86400 * 30), "/", "", false, true);
}

// 🔹 Fungsi untuk menghapus cookies saat logout
function deleteRememberMe($conn, $user_id) {
    $stmt = $conn->prepare("UPDATE admin SET cookies = NULL, cookie_expiry = NULL WHERE id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $stmt->close();

    setcookie("auth_token", "", time() - 3600, "/");
    session_destroy();
}
?>
