<?php
session_start();
require 'config.php'; // File konfigurasi database

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['email'])) {
    $email = trim($_POST['email']);
    
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Format email tidak valid.";
    } else {
        // Cek apakah email ada dalam database
        $stmt = $conn->prepare("SELECT id FROM admin WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $stmt->store_result();
        
        if ($stmt->num_rows > 0) {
            $_SESSION['reset_email'] = $email;
            $_SESSION['show_reset_form'] = true;
        } else {
            $error = "Email tidak terdaftar.";
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['new_password']) && isset($_SESSION['reset_email'])) {
    $new_password = trim($_POST['new_password']); // Tidak di-hash
    $email = $_SESSION['reset_email'];
    $new_password = password_hash($new_password, PASSWORD_DEFAULT);
    // Update password di database
    $stmt = $conn->prepare("UPDATE admin SET password = ? WHERE email = ?");
    $stmt->bind_param("ss", $new_password, $email);
    if ($stmt->execute()) {
        $success = "Password berhasil diperbarui. Silakan login.";
        session_unset();
        session_destroy();
    } else {
        $error = "Gagal memperbarui password.";
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lupa Password - Kasir Digital</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100 h-screen flex items-center justify-center">
    <div class="bg-white p-10 rounded-lg shadow-lg w-full max-w-md">
        <h1 class="text-3xl font-bold mb-6 text-center">Lupa Password</h1>

        <?php if (isset($error)): ?>
            <p class="text-red-500"> <?= $error ?> </p>
        <?php endif; ?>
        
        <?php if (isset($success)): ?>
            <p class="text-green-500"> <?= $success ?> </p>
            <a href="login.php" class="block mt-4 text-blue-500">Kembali ke Login</a>
        <?php elseif (!isset($_SESSION['show_reset_form'])): ?>
            <form action="" method="POST">
                <div class="mb-4">
                    <label class="block text-gray-700 font-bold mb-2">Email</label>
                    <input type="email" name="email" class="w-full p-3 border rounded" required placeholder="Masukkan email Anda">
                </div>
                <div class="flex justify-between">
                    <a href="login.php" class="bg-gray-500 hover:bg-gray-700 text-white font-bold py-2 px-6 rounded">Batal</a>
                    <button type="submit" class="bg-blue-500 hover:bg-blue-700 text-white font-bold py-2 px-6 rounded">Kirim</button>
                </div>
            </form>
        <?php else: ?>
            <form action="" method="POST">
                <div class="mb-4">
                    <label class="block text-gray-700 font-bold mb-2">Email</label>
                    <input type="email" class="w-full p-3 border rounded bg-gray-200" value="<?= $_SESSION['reset_email'] ?>" disabled>
                </div>
                <div class="mb-4">
                    <label class="block text-gray-700 font-bold mb-2">Password Baru</label>
                    <input type="password" name="new_password" class="w-full p-3 border rounded" required placeholder="Masukkan password baru">
                </div>
                <div class="flex justify-between">
                    <a href="login.php" class="bg-gray-500 hover:bg-gray-700 text-white font-bold py-2 px-6 rounded">Batal</a>
                    <button type="submit" class="bg-green-500 hover:bg-green-700 text-white font-bold py-2 px-6 rounded">Reset Password</button>
                </div>
            </form>
        <?php endif; ?>
    </div>
</body>
</html>
