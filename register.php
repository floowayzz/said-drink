<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - Kasir </title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gradient-to-r from-cyan-500 to-pink-500 h-screen flex items-center justify-center">
    <div class="bg-white p-10 rounded-xl shadow-2xl w-full max-w-md">
        <h2 class="text-3xl font-bold mb-6 text-center">Register</h2>
        <form action="register_process.php" method="POST">
            <input type="text" name="username" placeholder="Username" class="w-full p-3 mb-4 border rounded" required>
            <input type="email" name="email" placeholder="Email" class="w-full p-3 mb-4 border rounded" required>
            <input type="password" name="password" placeholder="Password" class="w-full p-3 mb-4 border rounded" required>
            <button type="submit" class="bg-green-500 hover:bg-green-700 text-white font-bold py-3 px-6 rounded-full w-full">
                Register
            </button>
        </form>
        <p class="mt-4 text-center">
            Sudah punya akun? <a href="login.php" class="text-blue-500 hover:underline">Login</a>
        </p>
    </div>
</body>
</html>
