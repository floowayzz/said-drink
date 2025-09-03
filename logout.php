<?php
require "config.php";
require "admin/function/func.php"; // Pastikan ada fungsi deleteRememberMe()

session_start();

// Hapus cookies jika ada
if (isset($_SESSION['user_id'])) {
    deleteRememberMe($conn, $_SESSION['user_id']);
}

// Hapus semua sesi
session_unset();
session_destroy();

// Redirect ke landing page
header("Location: landingpage.php");
exit;
?>
