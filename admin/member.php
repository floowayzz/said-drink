<?php
session_start();
require "../config.php";
require "layouts/header.php";
require "layouts/sidebar.php";
?>

<div class="bg-white p-6 rounded-lg shadow-lg w-full">
    <h1 class="text-3xl font-bold mb-6">Manajemen Member</h1>
    
    <!-- Search & Add Member -->
    <div class="flex justify-between items-center mb-4">
        <input type="text" placeholder="Cari member..." class="p-3 border rounded w-1/3">
        <a href="tambah_member.php" class="bg-green-500 hover:bg-green-700 text-white font-bold py-3 px-6 rounded">Add Member</a>
    </div>

    <!-- Tabel Member -->
    <div class="bg-white p-6 rounded-lg shadow-md">
        <table class="w-full table-auto border-collapse border border-gray-300">
            <thead class="bg-gray-200">
                <tr>
                    <th class="border px-4 py-2">ID Member</th>
                    <th class="border px-4 py-2">Nama</th>
                    <th class="border px-4 py-2">No. Telepon</th>
                    <th class="border px-4 py-2">Email</th>
                    <th class="border px-4 py-2">Jenis Kelamin</th>
                    <th class="border px-4 py-2">Status</th>
                    <th class="border px-4 py-2">Point</th>
                    <th class="border px-4 py-2">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php
                require "../config.php"; 
                $result = $conn->query("SELECT * FROM member");

                while ($row = $result->fetch_assoc()) :
                ?>
                <tr>
                    <td class="border px-4 py-2"><?= $row['id_member']; ?></td>
                    <td class="border px-4 py-2"><?= $row['nama_member']; ?></td>
                    <td class="border px-4 py-2"><?= $row['no_telp']; ?></td>
                    <td class="border px-4 py-2"><?= $row['email']; ?></td>
                    <td class="border px-4 py-2"><?= $row['jenis_kelamin']; ?></td>
                    <td class="border px-4 py-2"><?= $row['status']; ?></td>
                    <td class="border px-4 py-2"><?= $row['point'] ?? 0; ?></td>
                    <td class="border px-4 py-2">
                        <a href="edit_member.php?id=<?= $row['id_member']; ?>" class="text-blue-500">Edit</a>
                        <?php
                        if ($row['status'] != 'aktif') {
                            ?>
                            |
                            <a href="hapus_member.php?id=<?= $row['id_member']; ?>" class="text-red-500" onclick="return confirm('Yakin ingin menghapus?')">Hapus</a>
                            <?php
                        }
                        ?>
                    </td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
    function confirmDelete(id) {
        if (confirm('Apakah Anda yakin ingin menghapus member ini?')) {
            window.location.href = 'hapus_member.php?id=' + id;
        }
    }
</script>

<?php require "layouts/footer.php"; ?>
