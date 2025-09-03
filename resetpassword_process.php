<?php
require 'db_connect.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = $_POST['email'];

    $stmt = $pdo->prepare("SELECT id FROM admin WHERE email = ?");
    $stmt->execute([$email]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($user) {
        $verification_code = bin2hex(random_bytes(16));
        
        $stmt = $pdo->prepare("UPDATE admin SET cookie = ? WHERE id = ?");
        $stmt->execute([$verification_code, $user['id']]);
        
        echo "Kode reset dikirim ke email (simulasi). Kode: $verification_code";
    } else {
        header('Location: forgot-password.php?status=error');
        exit;
    }
}
?>
