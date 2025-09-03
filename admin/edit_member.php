<?php
session_start();
require "../config.php";
require "layouts/header.php";
require "layouts/sidebar.php";

// Pastikan ada parameter ID di URL
if (!isset($_GET['id']) || empty($_GET['id'])) {
    echo "<script>alert('ID Member tidak valid!'); location.href='member.php';</script>";
    exit;
}

$id_member = $_GET['id'];

// Ambil data member berdasarkan ID termasuk point
$stmt = $conn->prepare("SELECT id_member, nama_member, no_telp, email, status, point FROM member WHERE id_member = ?");
$stmt->bind_param("i", $id_member);
$stmt->execute();
$result = $stmt->get_result();
$member = $result->fetch_assoc();
$stmt->close();

if (!$member) {
    echo "<script>alert('Member tidak ditemukan!'); location.href='member.php';</script>";
    exit;
}
?>

<div class="bg-white p-6 rounded-lg shadow-lg w-full">
    <h1 class="text-3xl font-bold mb-6">Edit Member</h1>
    
    <form action="proses_edit_member.php" method="POST" class="space-y-4">
        <input type="hidden" name="id_member" value="<?php echo $member['id_member']; ?>">
        
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
                <label class="block text-gray-700">Nama Member</label>
                <input type="text" name="nama_member" class="w-full p-3 border rounded" 
                       value="<?php echo htmlspecialchars($member['nama_member']); ?>" required>
            </div>
            
            <div>
                <label class="block text-gray-700">No Telepon</label>
                <input type="text" name="no_telp" class="w-full p-3 border rounded" 
                       value="<?php echo htmlspecialchars($member['no_telp']); ?>" required>
            </div>
        </div>
        
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
                <label class="block text-gray-700">Email</label>
                <input type="email" name="email" class="w-full p-3 border rounded" 
                       value="<?php echo htmlspecialchars($member['email']); ?>" required>
            </div>
            
            <div>
                <label class="block text-gray-700">Point</label>
                <div class="flex items-center">
                    <input type="number" name="point" class="w-full p-3 border rounded" 
                           value="<?php echo (int)$member['point']; ?>" min="0" required>
                </div>
            </div>
        </div>
        
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
                <label class="block text-gray-700">Status</label>
                <select name="status" class="w-full p-3 border rounded" required>
                    <option value="aktif" <?php echo ($member['status'] == 'aktif') ? 'selected' : ''; ?>>Aktif</option>
                    <option value="tidak aktif" <?php echo ($member['status'] == 'tidak aktif') ? 'selected' : ''; ?>>Tidak Aktif</option>
                </select>
            </div>
            
           
        
        <div class="flex justify-between pt-4">
            <a href="member.php" class="bg-gray-500 hover:bg-gray-700 text-white font-bold py-3 px-6 rounded">
                Kembali
            </a>
            <button type="submit" class="bg-blue-500 hover:bg-blue-700 text-white font-bold py-3 px-6 rounded">
                Simpan Perubahan
            </button>
        </div>
    </form>
</div>

<?php require "layouts/footer.php"; ?>