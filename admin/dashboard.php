<?php
session_start();

require "layouts/header.php";
require "layouts/sidebar.php";
require "../config.php";

// Query untuk total admin
$sql_admin = "SELECT COUNT(*) AS total_admin FROM admin WHERE cookies IS NULL";
$result_admin = $conn->query($sql_admin);
$total_admin = $result_admin->fetch_assoc()['total_admin'];

// Query untuk total produk
$sql_produk = "SELECT COUNT(*) AS total_produk FROM produk";
$result_produk = $conn->query($sql_produk);
$total_produk = $result_produk->fetch_assoc()['total_produk'];

// Query untuk total member
$sql_member = "SELECT COUNT(*) AS total_member FROM member";
$result_member = $conn->query($sql_member);
$total_member = $result_member->fetch_assoc()['total_member'];

// Query untuk total transaksi
$sql_transaksi = "SELECT COUNT(*) AS total_transaksi FROM transaksi";
$result_transaksi = $conn->query($sql_transaksi);
$total_transaksi = $result_transaksi->fetch_assoc()['total_transaksi'];

$gambar = $_SESSION['logged']['gambar'] ?? 'default.png';
?>  

<!-- Main Content -->
<main class="flex-1 p-10">
    <header class="flex justify-between items-center mb-6">
        <h1 class="text-3xl font-bold">Dashboard Admin</h1>

        <!-- Profil di pojok kanan atas -->
        <div class="relative inline-block text-left">
            <button onclick ="toggleDropdown()" class="flex items-center focus:outline-none">
                <img src="../uploads/<?= $gambar ?>" alt="Profil" class="w-10 h-10 rounded-full border object-cover">
            </button>
            <!-- Dropdown -->
            <div id="dropdown" class="hidden absolute right-0 mt-2 w-48 bg-white rounded-md shadow-lg z-10">
                <a href="edit_admin.php?admin_id=<?= $_SESSION['logged']['id'] ?>" class="block px-4 py-2 text-gray-800 hover:bg-gray-100">Profil Saya</a>
                <a href="logout.php" class="block px-4 py-2 text-gray-800 hover:bg-gray-100">Logout</a>
            </div>
        </div>
    </header>

    <!-- Ringkasan Data -->
    <section class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-10">
        <article class="bg-white p-6 rounded-lg shadow-md">
            <h2 class="text-2xl font-bold">Total Admin</h2>
            <p class="text-gray-600 mt-2"><?= $total_admin ?> Orang</p>
        </article>
        <article class="bg-white p-6 rounded-lg shadow-md">
            <h2 class="text-2xl font-bold">Total Produk</h2>
            <p class="text-gray-600 mt-2"><?= $total_produk ?> Item</p>
        </article>
        <article class="bg-white p-6 rounded-lg shadow-md">
            <h2 class="text-2xl font-bold">Total Member</h2>
            <p class="text-gray-600 mt-2"><?= $total_member ?> Orang</p>
        </article>
        <article class="bg-white p-6 rounded-lg shadow-md">
            <h2 class="text-2xl font-bold">Total Transaksi</h2>
            <p class="text-gray-600 mt-2"><?= $total_transaksi ?> Transaksi</p>
        </article>
    </section>

    <!-- Manajemen Admin -->
    <section>
        <header class="mb-4">
            <h2 class="text-2xl font-bold">Manajemen Admin</h2>
        </header>

        <div class="mb-6">
            <a href="tambah_admin.php" class="bg-green-500 hover:bg-green-700 text-white font-bold py-3 px-6 rounded">Tambah Admin</a>
        </div>

        <article class="bg-white p-6 rounded-lg shadow-md">
            <table class="w-full table-auto border-collapse border border-gray-300">
                <thead>
                    <tr class="bg-gray-200">
                        <th class="border px-4 py-2">ID</th>
                        <th class="border px-4 py-2">Email</th>
                        <th class="border px-4 py-2">Username</th>
                        <th class="border px-4 py-2">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    // Query untuk mendapatkan data admin
                    $sql = "SELECT * FROM admin WHERE cookies IS NULL";
                    $result = $conn->query($sql);
                    
                    while ($row = $result->fetch_assoc()):
                    ?>
                        <tr>
                            <td class="border px-4 py-2"><?= $row['id'] ?></td>
                            <td class="border px-4 py-2"><?= $row['email'] ?></td>
                            <td class="border px-4 py-2"><?= $row['username'] ?></td>
                            <td class="border px-4 py-2">
                                <a href="edit_admin.php?admin_id=<?= $row['id']; ?>" class="bg-yellow-500 hover:bg-yellow-700 text-white py-1 px-3 rounded">Edit</a>
                                <a href="#" onclick="confirmDelete(<?= $row['id']; ?>)" class="bg-red-500 hover:bg-red-700 text-white py-1 px-3 rounded">Hapus</a>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </article>
    </section>
</main>

<script>
    function confirmDelete(id) {
        if (confirm('Apakah Anda yakin ingin menghapus admin ini?')) {
            window.location.href = 'hapus_admin.php?id=' + id;
        }
    }

    function toggleDropdown() {
        var dropdown = document.getElementById("dropdown");
        dropdown.classList.toggle("hidden");
    }

    window.onclick = function(event) {
        if (!event.target.closest('button') && !event.target.closest('#dropdown')) {
            var dropdown = document.getElementById("dropdown");
            if (!dropdown.classList.contains("hidden")) {
                dropdown.classList.add("hidden");
            }
        }
    }
</script>

<?php
require "layouts/footer.php"; 
?>
 