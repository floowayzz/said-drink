<?php
session_start();
require "../config.php";
require "layouts/header.php"; 
require "layouts/sidebar.php";

// Secure admin_id handling
$admin_id = isset($_GET['admin_id']) ? intval($_GET['admin_id']) : (isset($_SESSION['admin_id']) ? intval($_SESSION['admin_id']) : 0);

// Fetch admin data
$query = $conn->prepare("SELECT * FROM admin WHERE id = ?");
$query->bind_param("i", $admin_id);
$query->execute();
$result = $query->get_result();
$admin = $result->fetch_assoc();

if (!$admin) {
    die("<script>alert('Admin tidak ditemukan!'); window.location.href='dashboard.php';</script>");
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username']);
    $gambar_lama = $admin['gambar'];

    // Validate username
    if (empty($username)) {
        echo "<script>alert('Username tidak boleh kosong!');</script>";
    } else {
        // Check duplicate username (excluding current admin)
        $cek = $conn->prepare("SELECT id FROM admin WHERE username = ? AND id != ?");
        $cek->bind_param("si", $username, $admin_id);
        $cek->execute();
        
        if ($cek->get_result()->num_rows > 0) {
            echo "<script>alert('Username sudah digunakan!');</script>";
        } else {
            // Handle image upload
            $gambar_baru = $gambar_lama;
            
            if (isset($_FILES['gambar']) && $_FILES['gambar']['error'] === UPLOAD_ERR_OK) {
                // Validate image
                $allowed_types = ['image/jpeg', 'image/png', 'image/gif'];
                $file_type = mime_content_type($_FILES['gambar']['tmp_name']);
                
                if (!in_array($file_type, $allowed_types)) {
                    echo "<script>alert('Hanya file JPG, PNG, atau GIF yang diizinkan!');</script>";
                } else {
                    // Generate unique filename
                    $ext = pathinfo($_FILES['gambar']['name'], PATHINFO_EXTENSION);
                    $gambar_baru = uniqid('admin_', true) . '.' . $ext;
                    $upload_path = '../uploads/' . $gambar_baru;
                    
                    if (move_uploaded_file($_FILES['gambar']['tmp_name'], $upload_path)) {
                        // Delete old image if exists
                        if ($gambar_lama && file_exists('../uploads/' . $gambar_lama)) {
                            unlink('../uploads/' . $gambar_lama);
                        }
                    } else {
                        echo "<script>alert('Gagal mengupload gambar!');</script>";
                        $gambar_baru = $gambar_lama;
                    }
                }
            }

            // Update profile
            $sql = "UPDATE admin SET username = ?, gambar = ? WHERE id = ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("ssi", $username, $gambar_baru, $admin_id);
            
            if ($stmt->execute()) {
                // Refresh admin data
                $_SESSION['admin_username'] = $username;
                if ($gambar_baru != $gambar_lama) {
                    $_SESSION['admin_gambar'] = $gambar_baru;
                }
                
                // Correct redirect (ensure filename matches)
                echo "<script>
                    alert('Profil berhasil diperbarui!');
                    window.location.href = 'edit_profil.php?admin_id=$admin_id';
                </script>";
                exit();
            } else {
                echo "<script>alert('Gagal memperbarui profil: " . addslashes($conn->error) . "');</script>";
            }
        }
    }
}
?>

<main class="relative w-full min-h-screen flex items-center justify-center bg-gray-100 py-10">
    <div class="bg-white p-8 rounded-lg shadow-md w-full max-w-xl mx-4">
        <h1 class="text-3xl font-bold mb-6 text-center">Edit Profil Admin</h1>
        
        <form action="" method="POST" enctype="multipart/form-data" class="space-y-4">
            <div>
                <label class="block font-semibold mb-2">Email</label>
                <input type="email" name="email" value="<?= htmlspecialchars($admin['email']) ?>" 
                       class="w-full border rounded px-3 py-2 bg-gray-100" readonly>
            </div>
            
            <div>
                <label class="block font-semibold mb-2">Username*</label>
                <input type="text" name="username" value="<?= htmlspecialchars($admin['username']) ?>" 
                       class="w-full border rounded px-3 py-2" required>
            </div>
            
            <div>
                <label class="block font-semibold mb-2">Gambar Profil</label>
                <input type="file" name="gambar" accept="image/*" class="w-full border p-2 rounded">
                
                <?php if (!empty($admin['gambar'])): ?>
                    <div class="mt-3 flex items-center space-x-4">
                        <img src="../uploads/<?= htmlspecialchars($admin['gambar']) ?>" 
                             alt="Foto Profil" 
                             class="w-16 h-16 rounded-full object-cover border">
                        <span class="text-sm text-gray-600"><?= htmlspecialchars($admin['gambar']) ?></span>
                    </div>
                <?php endif; ?>
            </div>
            
            <button type="submit" class="bg-blue-600 text-white px-4 py-2 rounded hover:bg-blue-700 transition w-full">
                Simpan Perubahan
            </button>
        </form>

        <div class="text-center mt-6">
            <a href="dashboard.php" class="text-blue-600 hover:underline inline-flex items-center">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 mr-1" viewBox="0 0 20 20" fill="currentColor">
                    <path fill-rule="evenodd" d="M9.707 16.707a1 1 0 01-1.414 0l-6-6a1 1 0 010-1.414l6-6a1 1 0 011.414 1.414L5.414 9H17a1 1 0 110 2H5.414l4.293 4.293a1 1 0 010 1.414z" clip-rule="evenodd" />
                </svg>
                Kembali ke Dashboard
            </a>
        </div>
    </div>
</main>

<?php 
require "layouts/footer.php";
?>