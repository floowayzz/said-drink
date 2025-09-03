<?php
require "config.php";
require "admin/function/func.php";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username = $_POST['username'];
    $password = $_POST['password'];

    $stmt = $conn->prepare("SELECT id, email, username,  password, gambar, cookies, cookie_expiry FROM admin WHERE username = ?");
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($row = $result->fetch_assoc()) {
        if (password_verify($password, $row['password'])) {
            session_start();

            if ($row['cookie'] == null) {
                $cookie = hash('sha256', $row['password']);
                $id = $row['id'];
                $sql_update = "UPDATE admin SET cookies = '$cookie' WHERE id = $id";
                if (!mysqli_query($conn, $sql_update)) {
                    die(mysqli_error($conn));  
                }
            }
            
            $_SESSION['logged'] = [
                'id' => $row['id'],
                'email' => $row['email'],
                'username' => $row['username'],
                'gambar' => $row['gambar'],
                'cookies' => $row['cookies'],
                'cookie_expiry' => $row['cookie_expiry'],
            ];

            if (isset($_POST['remember'])) { // Jika user memilih "Remember Me"
                setRememberMe($conn, $row['id']);
            }

            header("Location: admin/dashboard.php");
            exit();
        } else {
            $error = "Password salah!";
        }
    } else {
        $error = "Username tidak ditemukan!";
    }

    $stmt->close();
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Kasir Digital</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gradient-to-r from-cyan-500 to-pink-500 h-screen flex items-center justify-center">
    <div class="bg-white p-10 rounded-xl shadow-2xl w-full max-w-md">
        <h2 class="text-3xl font-bold mb-6 text-center">Login Kasir</h2>

        <?php if (isset($error)): ?>
            <p class="text-red-500 text-center mb-4"><?= $error ?></p>
        <?php endif; ?>

        <form action="" method="post">
            <input type="text" name="username" placeholder="Username" class="w-full p-3 mb-4 border rounded" required>
            <input type="password" name="password" placeholder="Password" class="w-full p-3 mb-4 border rounded" required>
            
            <div class="flex items-center mb-4">
                <input type="checkbox" name="remember" id="remember" class="mr-2">
                <label for="remember">Ingat Saya</label>
            </div>

            <button type="submit" name="sbmt" class="bg-blue-500 hover:bg-blue-700 text-white font-bold py-3 px-6 rounded-full w-full">
                Login
            </button>
        </form>

        <p class="mt-4 text-center">
            Belum punya akun? <a href="register.php" class="text-green-500 hover:underline">Register</a>
        </p>
        <p class="mt-2 text-center">
            Lupa password? <a href="forgot-password.php" class="text-yellow-500 hover:underline">Reset Password</a>
        </p>
    </div>
</body>
</html>
