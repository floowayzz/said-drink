<?php
session_start();
require '../config.php';

// Pastikan parameter id tersedia
if (!isset($_GET['id']) || empty($_GET['id'])) {
    die("Kategori tidak ditemukan.");
}

$id_kategori = intval($_GET['id']);

// Ambil data kategori dari database
$stmt = $conn->prepare("SELECT * FROM kategori WHERE id_kategori = ?");
$stmt->bind_param("i", $id_kategori);
$stmt->execute();
$result = $stmt->get_result();
$kategori = $result->fetch_assoc();
$stmt->close();

if (!$kategori) {
    die("Kategori dengan ID $id_kategori tidak ditemukan di database.");
}

// Jika form disubmit
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama_kategori = trim($_POST['nama_kategori']);
    
    // Check if the new category name already exists
    $check_stmt = $conn->prepare("SELECT 1 FROM kategori WHERE nama_kategori = ? AND id_kategori != ?");
    $check_stmt->bind_param("si", $nama_kategori, $id_kategori);
    $check_stmt->execute();
    $check_stmt->store_result();
    
    if ($check_stmt->num_rows > 0) {
        // Category already exists
        echo "<script>alert('Kategori dengan nama ini sudah ada, silakan gunakan nama lain!'); location.href='edit_kategori.php?id=$id_kategori';</script>";
        exit;
    }
    $check_stmt->close();

    // Update category
    $stmt = $conn->prepare("UPDATE kategori SET nama_kategori = ? WHERE id_kategori = ?");
    $stmt->bind_param("si", $nama_kategori, $id_kategori);
    
    if ($stmt->execute()) {
        header("Location: kategori.php?status=updated");
        exit;
    } else {
        echo "Error: " . $stmt->error;
    }
    $stmt->close();
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Edit Kategori</title>
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet" />
</head>
<body class="bg-gray-100 flex items-center justify-center min-h-screen">
    <div class="bg-white p-6 rounded-lg shadow-md w-96">
        <h2 class="text-2xl font-bold mb-4">Edit Kategori</h2>
        <form method="POST">
            <div class="mb-4">
                <label class="block text-gray-700">Nama Kategori</label>
                <input
                    type="text"
                    name="nama_kategori"
                    value="<?php echo htmlspecialchars($kategori['nama_kategori'] ?? ''); ?>"
                    class="w-full px-4 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500"
                    required
                />
            </div>
            <button
                type="submit"
                class="w-full bg-blue-500 hover:bg-blue-700 text-white py-2 px-4 rounded-lg mb-2"
            >
                Simpan Perubahan
            </button>
            <a
                href="kategori.php"
                class="block text-center w-full bg-gray-300 hover:bg-gray-400 text-gray-700 py-2 px-4 rounded-lg"
            >
                Kembali
            </a>
        </form>
    </div>
</body>
</html>
