<?php
session_start();
require "../config.php";

// Tambah admin
if ($_SERVER['REQUEST_METHOD'] === 'POST') {    
    $email = $_POST['email'];
    $username = $_POST['username'];
    $password = $_POST['password'];

    // Cek duplikat email, atau username
    $cek = $conn->prepare("SELECT * FROM admin WHERE  email = ? OR username = ?");
    $cek->bind_param("ss", $email, $username);
    $cek->execute();
    $result_cek = $cek->get_result();

    if ($result_cek->num_rows > 0) {
        echo "<script>alert(' Email, atau Username sudah digunakan!');</script>";
    } else {
        $password_hash = password_hash($password, PASSWORD_DEFAULT);
        $sql_insert = $conn->prepare("INSERT INTO admin ( email, username, password) VALUES (?, ?, ?)");
        $sql_insert->bind_param("sss", $email, $username, $password_hash);

        if ($sql_insert->execute()) {
            echo "<script>alert('Admin berhasil ditambahkan!'); window.location.href = window.location.href;</script>";
        } else {
            echo "<script>alert('Gagal menambahkan admin!');</script>";
        }
    }
}

// Ambil semua data admin
$sql = "SELECT * FROM admin";
$result = $conn->query($sql);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tambah Admin - Kasir Digital</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100 p-10">

    <div class="max-w-4xl mx-auto">
        <!-- Form Tambah Admin -->
        <div class="bg-white p-6 rounded-lg shadow-lg mb-10">
            <h1 class="text-3xl font-bold mb-6">Form Tambah Admin</h1>
            <form action="" method="POST">
                
                <div class="mb-4">
                    <label class="block font-semibold mb-1">Email</label>
                    <input type="email" name="email" required class="w-full border px-3 py-2 rounded">
                </div>
                <div class="mb-4">
                    <label class="block font-semibold mb-1">Username</label>
                    <input type="text" name="username" required class="w-full border px-3 py-2 rounded">
                </div>
                <div class="mb-4">
                    <label class="block font-semibold mb-1">Password</label>
                    <input type="password" name="password" required class="w-full border px-3 py-2 rounded">
                </div>
                <button type="submit" class="bg-blue-600 text-white px-4 py-2 rounded hover:bg-blue-800">Tambah Admin</button>
            </form>
        </div>

                </tbody>
            </table>
        </div>
    </div>

    <script>
        function confirmDelete(id) {
            if (confirm('Apakah Anda yakin ingin menghapus admin ini?')) {
                window.location.href = 'hapus_admin.php?id=' + id;
            }
        }
    </script>
    <!-- Tombol kembali ke Dashboard -->
<div class="no-print" style="text-align: center; margin-top: 20px;">
  <a href="dashboard.php" style="padding: 10px 20px; background-color: #2196F3; color: white; text-decoration: none; border-radius: 5px;">
    ← Kembali ke Dashboard
  </a>
</div>
</body>
</html>
