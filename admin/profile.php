<?php
session_start();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profil Admin - Kasir Digital</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100 h-screen flex items-center justify-center">
    <div class="bg-white p-10 rounded-lg shadow-lg w-full max-w-md">
        <?php if (isset($_GET['status'])): ?>
            <div class="mb-4 text-center p-3 rounded <?php echo $_GET['status'] == 'success' ? 'bg-green-200 text-green-700' : 'bg-red-200 text-red-700'; ?>">
                <?php echo $_GET['status'] == 'success' ? 'Profil berhasil diperbarui!' : 'Gagal memperbarui profil. Coba lagi.'; ?>
            </div>
        <?php endif; ?>
        
        <h1 class="text-3xl font-bold mb-6 text-center">Profil Admin</h1>
        
        <!-- Gambar Profil -->
        <div class="flex justify-center mb-4">
            <img src="profile_default.jpg" alt="Foto Profil" class="w-32 h-32 rounded-full border">
        </div>
        
        <form action="proses_profile.php" method="POST" enctype="multipart/form-data">
            <div class="mb-4">
                <label class="block text-gray-700 font-bold mb-2">Nama</label>
                <input type="text" name="nama" class="w-full p-3 border rounded" required>
            </div>
            
            <div class="mb-4">
                <label class="block text-gray-700 font-bold mb-2">Email</label>
                <input type="email" name="email" class="w-full p-3 border rounded" required>
            </div>
            
            <div class="mb-4">
                <label class="block text-gray-700 font-bold mb-2">Username</label>
                <input type="text" name="username" class="w-full p-3 border rounded" required>
            </div>
            
            <div class="mb-4">
                <label class="block text-gray-700 font-bold mb-2">Ubah Foto Profil</label>
                <input type="file" name="foto_profil" class="w-full p-3 border rounded">
            </div>
            
            <div class="mb-4">
                <label class="block text-gray-700 font-bold mb-2">Password Baru (Opsional)</label>
                <input type="password" name="password" class="w-full p-3 border rounded">
            </div>
            
            <div class="flex justify-between">
                <a href="dashboard.php" class="bg-gray-500 hover:bg-gray-700 text-white font-bold py-2 px-6 rounded">Batal</a>
                <button type="submit" class="bg-blue-500 hover:bg-blue-700 text-white font-bold py-2 px-6 rounded">Simpan Perubahan</button>
            </div>
        </form>
    </div>
</body>
</html>
