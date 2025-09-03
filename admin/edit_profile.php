
<?php
session_start();
require "../config.php";
require "layouts/header.php";
require "layouts/sidebar.php";

// Pastikan admin sudah login
if (!isset($_SESSION['admin_id'])) {
    header("Location: ../login.php");
    exit();
}

$admin_id = $_GET['admin_id'] ?? null;
$logged_in_admin_id = $_SESSION['admin_id'];

if (!$admin_id) {
    echo "ID admin tidak ditemukan!";
    exit();
}

// Ambil data admin berdasarkan ID
$stmt = $conn->prepare("SELECT id, email, username, password, gambar FROM admin WHERE id = ?");
$stmt->bind_param("i", $admin_id);
$stmt->execute();
$result = $stmt->get_result();
$admin = $result->fetch_assoc();

if (!$admin) {
    echo "Admin tidak ditemukan!";
    exit();
}

// Jika form disubmit
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    if ($admin_id == $logged_in_admin_id) {  // Jika mengedit dirinya sendiri
        $username = $_POST['username'];
        $password = $_POST['password'] ?? null;

        if (!empty($password)) {
            $password = password_hash($password, PASSWORD_DEFAULT);
            $update_stmt = $conn->prepare("UPDATE admin SET username = ?, password = ? WHERE id = ?");
            $update_stmt->bind_param("ssi", $username, $password, $admin_id);
        } else {
            $update_stmt = $conn->prepare("UPDATE admin SET username = ? WHERE id = ?");
            $update_stmt->bind_param("si", $username, $admin_id);
        }

        if ($update_stmt->execute()) {
            $_SESSION['success_message'] = "Admin berhasil diperbarui!";
            header("Location: dashboard.php");
            exit();
        } else {
            $error_message = "Gagal memperbarui admin!";
        }
    }
}
?>

<!-- Form Edit Admin -->
<div class="w-4/5 p-10">
    <h1 class="text-3xl font-bold mb-6">Edit Admin</h1>

    <?php if (isset($error_message)): ?>
        <div class="bg-red-200 text-red-800 p-3 rounded-md mb-4">
            <?= $error_message; ?>
        </div>
    <?php endif; ?>

    <form method="POST">
        <div class="mb-4">
            <label class="block text-gray-700">Username</label>
            <input type="text" name="username" value="<?= htmlspecialchars($admin['username']) ?>" required class="w-full p-2 border rounded"
            <?= $admin_id != $logged_in_admin_id ? 'readonly' : '' ?>>
        </div>

        <?php if ($admin_id == $logged_in_admin_id): ?>
        <div class="mb-4">
            <label class="block text-gray-700">Password (Kosongkan jika tidak ingin diubah)</label>
            <input type="password" name="password" class="w-full p-2 border rounded">
        </div>
        <?php endif; ?>

        <?php if ($admin_id == $logged_in_admin_id): ?>
            <button type="submit" class="bg-blue-500 hover:bg-blue-700 text-white py-2 px-4 rounded">Simpan Perubahan</button>
        <?php endif; ?>
        
        <a href="dashboard.php" class="bg-gray-500 hover:bg-gray-700 text-white py-2 px-4 rounded">Batal</a>
    </form>
</div>

<?php require "layouts/footer.php"; ?>
