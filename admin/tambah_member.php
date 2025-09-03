<?php
session_start();
require "../config.php";
require "layouts/header.php";
require "layouts/sidebar.php";
?>

<div class="bg-white p-6 rounded-lg shadow-lg w-full">
    <h1 class="text-3xl font-bold mb-6">Tambah Member</h1>
    
    <form action="proses_tambah_member.php" method="POST" class="space-y-4">
        <div>
            <label class="block text-gray-700">Nama Member</label>
            <input type="text" name="nama_member" class="w-full p-3 border rounded" required>
        </div>
        
        <div>
            <label class="block text-gray-700">No Telepon</label>
            <input type="text" name="no_telp" class="w-full p-3 border rounded" required>
        </div>
        
        <div>
            <label class="block text-gray-700">Email</label>
            <input type="email" name="email" class="w-full p-3 border rounded" required>
        </div>
        
        <div>
            <label class="block text-gray-700">Jenis Kelamin</label>
            <select name="jenis_kelamin" class="w-full p-3 border rounded" required>
                <option value="Laki-laki">Laki-laki</option>
                <option value="Perempuan">Perempuan</option>
            </select>
        </div>

        <div>
            <label class="block text-gray-700">Tanggal Lahir</label>
            <input type="date" name="tanggal_lahir" class="w-full p-3 border rounded" required>
        </div>

        <div>
            <label class="block text-gray-700">Status</label>
            <select name="status" class="w-full p-3 border rounded" required>
                <option value="aktif">Aktif</option>
                <option value="nonaktif">Tidak Aktif</option>
            </select>
        </div>
        
        <button type="submit" class="bg-blue-500 hover:bg-blue-700 text-white font-bold py-3 px-6 rounded">
            Tambah Member
        </button>
    </form>
</div>

<?php require "layouts/footer.php"; ?>
