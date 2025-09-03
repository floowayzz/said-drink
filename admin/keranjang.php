<?php
session_start();
require "../config.php";

$no_telepon = '';
$poin = 0;
$diskon = 0;
$nama_member = '';
$poin_dipakai = 0;

if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

function getProductById($conn, $id) {
    $stmt = $conn->prepare("SELECT * FROM produk WHERE id_produk = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    return $stmt->get_result()->fetch_assoc();
}

if (isset($_GET['remove'])) {
    unset($_SESSION['cart'][$_GET['remove']]);
    header("Location: keranjang.php");
    exit();
}

if (isset($_GET['action'], $_GET['id'])) {
    $id = (int)$_GET['id'];
    if (isset($_SESSION['cart'][$id])) {
        $product = getProductById($conn, $id);
        $stok = $product['stok'];

        if ($_GET['action'] === 'tambah') {
            if ($_SESSION['cart'][$id]['quantity'] < $stok) {
                $_SESSION['cart'][$id]['quantity']++;
            }
        } elseif ($_GET['action'] === 'kurang') {
            $_SESSION['cart'][$id]['quantity'] = max(1, $_SESSION['cart'][$id]['quantity'] - 1);
        }
    }
    header("Location: keranjang.php");
    exit();
}

if (isset($_GET['scanned_barcode'])) {
    $barcode_id = (int)$_GET['scanned_barcode'];
    $quantity = isset($_GET['quantity']) ? max(1, (int)$_GET['quantity']) : 1;
    $product = getProductById($conn, $barcode_id);

    if ($product) {
        $stok = $product['stok'];
        if (!isset($_SESSION['cart'][$barcode_id])) {
            $_SESSION['cart'][$barcode_id] = [
                'nama' => $product['nama_produk'],
                'harga' => $product['harga_jual'],
                'quantity' => min($quantity, $stok),
                'stok' => $stok
            ];
        } else {
            $_SESSION['cart'][$barcode_id]['quantity'] += $quantity;
            if ($_SESSION['cart'][$barcode_id]['quantity'] > $stok) {
                $_SESSION['cart'][$barcode_id]['quantity'] = $stok;
            }
        }
    }
    header("Location: keranjang.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['cek_member'])) {
    $no_telepon = $_POST['no_telepon'];
    $stmt = $conn->prepare("SELECT point, nama_member FROM member WHERE no_telp = ?");
    $stmt->bind_param("s", $no_telepon);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($row = $result->fetch_assoc()) {
        $poin = (int)$row['point'];
        $nama_member = $row['nama_member'];

        $poin_dipakai = isset($_POST['poin']) ? (int)$_POST['poin'] : 0;
        if ($poin_dipakai > $poin) {
            $poin_dipakai = $poin;
        }
        $diskon = min(100, floor($poin_dipakai / 10));
    } else {
        $nama_member = "Member tidak ditemukan";
        $poin = 0;
        $diskon = 0;
        $poin_dipakai = 0;
    }
}

// Hitung total belanja
$total = 0;
if (!empty($_SESSION['cart'])) {
    foreach ($_SESSION['cart'] as $item) {
        $subtotal = $item['harga'] * $item['quantity'];
        $total += $subtotal;
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Keranjang Belanja</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/html5-qrcode@2.3.8/html5-qrcode.min.js"></script>
</head>
<body class="bg-gray-100 min-h-screen flex flex-col">

<header class="bg-blue-900 text-white text-center py-4 text-xl font-bold">
    Keranjang Belanja
</header>

<main class="flex-1 w-full max-w-4xl mx-auto p-4">
    <div class="my-6 text-center">
        <button onclick="openScannerModal()" class="bg-blue-600 hover:bg-blue-700 text-white px-6 py-2 rounded-lg shadow-md font-semibold">
            📷 Scan Barcode
        </button>

        <div id="scannerModal" class="fixed inset-0 bg-black/60 backdrop-blur-sm flex items-center justify-center z-50 hidden p-4">
            <div class="relative bg-white w-full max-w-md mx-auto rounded-2xl shadow-xl overflow-hidden">
                <div class="flex justify-between items-center px-6 py-4 border-b">
                    <h2 class="text-xl font-semibold text-gray-800">🔍 Scan Barcode</h2>
                    <button onclick="closeScannerModal()" class="text-gray-500 hover:text-red-500 text-2xl font-bold">&times;</button>
                </div>
                <div class="p-6 bg-gray-100">
                    <div id="scanner" class="w-full h-64 bg-white rounded-lg border flex items-center justify-center text-gray-400">
                        Menunggu kamera...
                    </div>
                </div>
            </div>
        </div>
    </div>

    <form method="post" onsubmit="return validateCheckout()">
        <div class="bg-white rounded shadow mt-6">
            <table class="w-full border-collapse">
                <thead class="bg-gray-200">
                    <tr>
                        <th class="border p-2">Pilih</th>
                        <th class="border p-2">Produk</th>
                        <th class="border p-2">Harga</th>
                        <th class="border p-2">Jumlah</th>
                        <th class="border p-2">Subtotal</th>
                        <th class="border p-2">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($_SESSION['cart'])): ?>
                        <?php foreach ($_SESSION['cart'] as $id => $item):
                            $subtotal = $item['harga'] * $item['quantity'];
                            $stok_tersedia = $item['stok'] ?? getProductById($conn, $id)['stok'];
                            $boleh_tambah = $item['quantity'] < $stok_tersedia;
                        ?>
                            <tr data-stok="<?= $stok_tersedia ?>">
                                <td class="border text-center"><input type="checkbox" name="selected_items[]" value="<?= $id ?>" checked></td>
                                <td class="border p-2"><?= htmlspecialchars($item['nama']) ?></td>
                                <td class="border p-2">Rp<?= number_format($item['harga'], 0, ',', '.') ?></td>
                                <td class="border text-center">
                                    <div class="flex items-center justify-center gap-2">
                                        <a href="?action=kurang&id=<?= $id ?>" class="bg-red-500 text-white px-2 py-1 rounded">-</a>
                                        <span class="px-2"><?= $item['quantity'] ?></span>
                                        <?php if ($boleh_tambah): ?>
                                            <a href="?action=tambah&id=<?= $id ?>" class="bg-green-500 text-white px-2 py-1 rounded">+</a>
                                        <?php else: ?>
                                            <span class="bg-gray-300 text-gray-500 px-2 py-1 rounded cursor-not-allowed">+</span>
                                        <?php endif; ?>
                                    </div>
                                </td>
                                <td class="border p-2">Rp<?= number_format($subtotal, 0, ',', '.') ?></td>
                                <td class="border text-center">
                                    <a href="?remove=<?= $id ?>" class="bg-red-600 hover:bg-red-700 text-white px-3 py-1 rounded text-sm">Hapus</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="6" class="text-center text-gray-500 p-4">Keranjang belanja kosong</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>

            <div class="p-4 border-t space-y-4">
                <div class="flex flex-col gap-2">
                    <label class="font-semibold" for="no_telepon">Nomor Telepon:</label>
                    <input type="text" name="no_telepon" id="no_telepon" value="<?= htmlspecialchars($no_telepon) ?>" class="border rounded px-3 py-2 w-full" placeholder="Masukkan nomor telepon">
                    <button type="submit" name="cek_member" class="mt-2 bg-green-600 hover:bg-green-700 text-white px-4 py-2 rounded">Cek Member</button>
                </div>

                <?php if (!empty($nama_member)): ?>
                <div class="p-4 bg-green-100 border border-green-300 rounded">
                    <p class="font-semibold text-green-800">👤 Member: <?= htmlspecialchars($nama_member) ?></p>
                    <p class="text-green-700">Poin tersedia: <?= $poin ?></p>
                    <div class="mt-2 flex flex-col gap-2">
                        <label class="font-semibold" for="poin">Gunakan Poin:</label>
                        <input type="number" name="poin" id="poin" min="0" max="<?= $poin ?>" value="<?= $poin_dipakai ?>" class="border rounded px-3 py-2 w-full">
                        <input type="hidden" name="diskon" id="diskon" value="<?= $diskon ?>">
                        <p class="text-sm text-gray-600">10 poin = 1% diskon</p>
                    </div>
                </div>
                <?php endif; ?>

                <div class="flex justify-between items-center text-lg font-semibold">
                    <span>Total:</span>
                    <span id="totalText">Rp<?= number_format($total - ($total * $diskon / 1000), 0, ',', '.') ?></span>
                </div>

                <input type="hidden" name="total" id="totalValue" value="<?= $total ?>">

                <div class="flex flex-col gap-2">
                    <label class="font-semibold" for="bayar">Bayar:</label>
                    <input type="number" name="bayar" id="bayar" required min="0" oninput="hitungKembalian()" class="border rounded px-3 py-2 w-full">
                </div>

                <div class="flex justify-between items-center font-semibold text-green-600">
                    <span>Kembalian:</span>
                    <span id="kembalianText">Rp0</span>
                </div>

                <input type="hidden" name="kembalian" id="kembalian">

                <button type="button" onclick="checkout()" class="bg-blue-600 hover:bg-blue-700 text-white px-6 py-2 rounded">
                    Checkout
                </button>

                <div class="mt-6">
                    <a href="produk.php" class="inline-block px-4 py-2 bg-blue-500 text-white rounded hover:bg-blue-600">Kembali ke Halaman Produk</a>
                </div>
            </div>
        </div>
    </form>
</main>

<footer class="bg-blue-900 text-white text-center py-4">
    &copy; <?= date('Y') ?> Kasir Said
</footer>

<script>
function hitungKembalian() {
    const bayar = parseInt(document.getElementById("bayar").value) || 0;
    const total = parseInt(document.getElementById("totalValue").value) || 0;
    const diskon = parseInt(document.getElementById("diskon").value) || 0;

    const totalSetelahDiskon = total - (total * diskon / 100);
    const kembalian = bayar - totalSetelahDiskon;

    document.getElementById("kembalianText").textContent = kembalian >= 0
        ? `Rp${kembalian.toLocaleString('id-ID')}`
        : 'Rp0';

    document.getElementById("kembalian").value = kembalian >= 0 ? kembalian : 0;
    document.getElementById("totalText").textContent = `Rp${totalSetelahDiskon.toLocaleString('id-ID')}`;
}

function validateCheckout() {
    const checkboxes = document.querySelectorAll('input[name="selected_items[]"]:checked');
    if (checkboxes.length === 0) {
        alert("Pilih minimal satu produk untuk checkout.");
        return false;
    }

    const stokValid = Array.from(checkboxes).every(cb => {
        const row = cb.closest("tr");
        const quantity = parseInt(row.querySelector("span").textContent.trim());
        const stok = parseInt(row.dataset.stok || quantity);
        return quantity <= stok;
    });

    if (!stokValid) {
        alert("Jumlah produk di keranjang melebihi stok yang tersedia.");
        return false;
    }

    const bayar = parseInt(document.getElementById("bayar").value) || 0;
    const total = parseInt(document.getElementById("totalValue").value) || 0;
    const diskon = parseInt(document.getElementById("diskon").value) || 0;
    const totalSetelahDiskon = total - (total * diskon / 1000);

    if (bayar < totalSetelahDiskon) {
        alert("Jumlah bayar kurang dari total belanja setelah diskon!");
        return false;
    }

    return true;
}

document.getElementById('poin').addEventListener('input', function() {
    const poinDipakai = parseInt(this.value) || 0;
    const maxPoin = parseInt(this.max) || 0;
    const poinAktif = Math.min(poinDipakai, maxPoin);
    const diskon = Math.min(10, Math.floor(poinAktif / 10));

    document.getElementById('diskon').value = diskon;
    hitungKembalian();
});

function checkout() {
    const selectedItems = [];
    const checkboxes = document.querySelectorAll('input[name="selected_items[]"]:checked');

    checkboxes.forEach(cb => {
        const row = cb.closest("tr");
        const id = cb.value;
        const quantity = parseInt(row.querySelector("span").textContent.trim());
        const price = parseInt(row.querySelector("td:nth-child(3)").textContent.replace(/[^0-9]/g, ""));

        selectedItems.push({
            id: id,
            quantity: quantity,
            price: price
        });
    });

    const total = parseInt(document.getElementById("totalValue").value) || 0;
    const diskon = parseInt(document.getElementById("diskon").value) || 0;
    const bayar = parseInt(document.getElementById("bayar").value) || 0;
    const kembalian = parseInt(document.getElementById("kembalian").value) || 0;
    const no_telepon = document.getElementById("no_telepon").value || null;
    const poin_dipakai = parseInt(document.getElementById("poin").value) || 0;

   const data = {
        selectedItems: selectedItems,
        total: total - (total * diskon / 1000), // Send discounted total
        diskon: total * diskon / 1000, // Nilai diskon dalam rupiah
        bayar: bayar,
        kembalian: kembalian,
        no_telepon: no_telepon,
        poin_dipakai: poin_dipakai
    };

    // Kirim data menggunakan fetch API
    fetch('checkout.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify(data),
    })
    .then(response => response.text())
    .then(data => {
        window.location.href = 'checkout.php';
    })
    .catch(error => {
        console.error('Error:', error);
        alert('Terjadi kesalahan saat checkout');
    });
}
function openScannerModal() {
    document.getElementById('scannerModal').classList.remove('hidden');
    startScanner();
}

function closeScannerModal() {
    document.getElementById('scannerModal').classList.add('hidden');
    stopScanner();
}

function startScanner() {
    const scanner = new Html5Qrcode("scanner");
    scanner.start(
        { facingMode: "environment" },
        { fps: 10, qrbox: 250 },
        function(decodedText, decodedResult) {
            const barcodeId = decodedText.split("|")[0];
            window.location.href = `?scanned_barcode=${barcodeId}`;
        },
        function(errorMessage) {
            // Handle error
        }
    );
}

function stopScanner() {
    const scanner = new Html5Qrcode("scanner");
    scanner.stop();
}

// Hitung kembalian saat halaman dimuat
window.addEventListener('DOMContentLoaded', hitungKembalian);
</script>

</body>
</html>