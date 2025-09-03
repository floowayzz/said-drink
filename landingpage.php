<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kasir Said</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        body {
            background: url('/mnt/data/fruit-tea.jpeg') no-repeat center center fixed;
            background-size: cover;
            font-family: 'Arial', sans-serif;
        }
        .btn-animate {
            transition: transform 0.2s ease, box-shadow 0.2s ease;
        }
        .btn-animate:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 15px rgba(0, 0, 0, 0.2);
        }
    </style>
</head>
<body class="flex flex-col min-h-screen">
    <header class="bg-gradient-to-r from-cyan-500 to-pink-500 bg-opacity-90 py-6 shadow-lg relative">
        <div class="absolute top-4 right-10 z-10">
            <a href="login.php" class="btn-animate bg-blue-500 hover:bg-blue-700 text-white font-bold py-2 px-6 rounded-full text-lg">Login</a>
        </div>
        <div class="container mx-auto text-white text-center">
            <h1 class="text-5xl font-extrabold animate-bounce">Selamat Datang di Kasir Said</h1>
            <p class="mt-4 text-2xl italic">Solusi modern untuk mengelola bisnis Anda dengan lebih mudah dan cepat</p>
        </div>
    </header>

    <main class="container mx-auto p-10 bg-white bg-opacity-90 rounded-2xl shadow-2xl mt-10 mb-10 max-w-lg text-center">
        <h2 class="text-4xl font-bold text-gray-800 mb-6">Produk Kami</h2>
        <div class="bg-white p-6 shadow rounded-lg">
        <img src="uploads/blackcurrant.jpeg" alt="">
        <h3 class="text-2xl font-bold mt-4">Fruit Tea Blackcurrant</h3>
            <p class="text-gray-600 text-lg">Rp 10.000</p>
            <button onclick="redirectToLogin()" class="bg-yellow-500 hover:bg-yellow-700 text-white font-bold py-3 px-6 rounded-lg w-full mt-4">Beli</button>
        </div>
    </main>

    <footer class="bg-gradient-to-r from-cyan-500 to-pink-500 py-4 mt-auto shadow-inner text-center text-white">
        &copy; 2025 Aplikasi Kasir Digital. Dibuat dengan ❤️ oleh Nur Said Sya'ban.
    </footer>

    <script>
        function redirectToLogin() {
            console.log("Tombol Beli diklik, mengarahkan ke halaman login.");
            alert('Silakan login atau register terlebih dahulu untuk membeli produk!');
            window.location.href = 'login.php';
        }
    </script>
</body>
</html>
