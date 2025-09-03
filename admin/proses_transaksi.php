<?php
session_start();
require "../config.php";
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Fungsi mendapatkan detail produk
function getProductDetails($conn, $id) {
    $stmt = $conn->prepare("SELECT id_produk, nama_produk, harga, stok, modal FROM produk WHERE id_produk = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    return $stmt->get_result()->fetch_assoc();
}

// Redirect jika keranjang kosong
if (empty($_SESSION['cart'])) {
    $_SESSION['error'] = "Keranjang belanja kosong, silakan tambahkan produk terlebih dahulu";
    header("Location: produk.php");
    exit();
}

// Proses checkout ketika form submit
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['process_checkout'])) {
    // Validasi CSRF Token (jika ada)
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        $_SESSION['error'] = "Token keamanan tidak valid";
        header("Location: checkout.php");
        exit();
    }

    // Validasi metode pembayaran
    if (empty($_POST['metode_pembayaran'])) {
        $_SESSION['error'] = "Silakan pilih metode pembayaran";
        header("Location: checkout.php");
        exit();
    }

    // Validasi metode pembayaran di database
    $metode_pembayaran = intval($_POST['metode_pembayaran']);
    $check_method = $conn->prepare("SELECT id_metode_pembayaran FROM metode_pembayaran WHERE id_metode_pembayaran = ?");
    $check_method->bind_param("i", $metode_pembayaran);
    $check_method->execute();
    
    if (!$check_method->get_result()->num_rows) {
        $_SESSION['error'] = "Metode pembayaran tidak valid";
        header("Location: checkout.php");
        exit();
    }

    // Handle member
    $member_id = null;
    if (isset($_POST['member_option']) && $_POST['member_option'] === 'member' && !empty($_POST['member_id'])) {
        $member_id = intval($_POST['member_id']);
        
        // Validasi member
        $check_member = $conn->prepare("SELECT id_member FROM member WHERE id_member = ? AND status = 'aktif'");
        $check_member->bind_param("i", $member_id);
        $check_member->execute();
        
        if (!$check_member->get_result()->num_rows) {
            $_SESSION['error'] = "Member tidak valid atau tidak aktif";
            header("Location: checkout.php");
            exit();
        }
    }

    // Hitung total harga dan keuntungan
    $total_harga = 0;
    $total_keuntungan = 0;
    $items_valid = true;
    
    foreach ($_SESSION['cart'] as $id => $item) {
        $product = getProductDetails($conn, $id);
        
        if (!$product) {
            $_SESSION['error'] = "Produk ".htmlspecialchars($item['nama'])." tidak ditemukan";
            $items_valid = false;
            break;
        }
        
        if ($product['stok'] < $item['quantity']) {
            $_SESSION['error'] = "Stok produk ".htmlspecialchars($item['nama'])." tidak mencukupi";
            $items_valid = false;
            break;
        }
        
        $subtotal = $item['harga'] * $item['quantity'];
        $total_harga += $subtotal;
        $total_keuntungan += ($item['harga'] - $product['modal']) * $item['quantity'];
    }

    if (!$items_valid) {
        header("Location: keranjang.php");
        exit();
    }

    // Validasi pembayaran
    if (!isset($_POST['total_bayar'])) {
        $_SESSION['error'] = "Jumlah pembayaran harus diisi";
        header("Location: checkout.php");
        exit();
    }

    $total_bayar = floatval(str_replace(['Rp', '.', ','], '', $_POST['total_bayar']));
    $total_kembalian = $total_bayar - $total_harga;

    if ($total_bayar < $total_harga) {
        $_SESSION['error'] = "Jumlah pembayaran kurang dari total harga";
        header("Location: checkout.php");
        exit();
    }

    // Mulai transaksi database
    $conn->begin_transaction();

    try {
        // Hitung poin untuk member (1 poin per Rp10.000)
        $points_earned = ($member_id) ? floor($total_harga / 10000) : 0;

        // 1. Simpan data transaksi utama
        $stmt = $conn->prepare("INSERT INTO transaksi (
            tanggal_pembelian, 
            total_harga, 
            fid_admin, 
            total_bayar, 
            fid_metode_pembayaran, 
            total_kembalian, 
            total_keuntungan,
            fid_member,
            poin_didapat
        ) VALUES (NOW(), ?, ?, ?, ?, ?, ?, ?, ?)");
        
        $admin_id = $_SESSION['admin_id'];
        $stmt->bind_param(
            "diidiidi", 
            $total_harga,
            $admin_id,
            $total_bayar,
            $metode_pembayaran,
            $total_kembalian,
            $total_keuntungan,
            $member_id,
            $points_earned
        );
        $stmt->execute();
        $transaction_id = $conn->insert_id;

        // 2. Simpan detail transaksi dan update stok
        foreach ($_SESSION['cart'] as $id => $item) {
            $subtotal = $item['harga'] * $item['quantity'];
            
            // Simpan detail transaksi
            $detail_stmt = $conn->prepare("INSERT INTO detail_transaksi (
                fid_transaksi, 
                fid_produk, 
                jumlah,
                subtotal
            ) VALUES (?, ?, ?, ?)");
            
            $detail_stmt->bind_param(
                "iiid", 
                $transaction_id,
                $id,
                $item['quantity'],
                $subtotal
            );
            $detail_stmt->execute();
            
            // Update stok produk
            $update_stmt = $conn->prepare("UPDATE produk SET stok = stok - ? WHERE id_produk = ?");
            $update_stmt->bind_param("ii", $item['quantity'], $id);
            $update_stmt->execute();
        }

        // 3. Update poin member jika ada
        if ($member_id && $points_earned > 0) {
            $member_stmt = $conn->prepare("UPDATE member SET point = point + ? WHERE id_member = ?");
            $member_stmt->bind_param("ii", $points_earned, $member_id);
            $member_stmt->execute();
        }

        // Commit transaksi jika semua berhasil
        $conn->commit();

        // Clear cart dan redirect ke halaman sukses
        unset($_SESSION['cart']);
        $_SESSION['success'] = "Transaksi berhasil! ID Transaksi: #".$transaction_id;
        header("Location: transaksi_detail.php?id=".$transaction_id);
        exit();

    } catch (Exception $e) {
        // Rollback jika ada error
        $conn->rollback();
        error_log("Transaction error: " . $e->getMessage());
        $_SESSION['error'] = "Gagal memproses transaksi. Silakan coba lagi.";
        header("Location: checkout.php");
        exit();
    }
}

// Ambil data untuk tampilan checkout
$payment_methods = $conn->query("SELECT * FROM metode_pembayaran");
$members = $conn->query("SELECT id_member, nama_member FROM member WHERE status = 'aktif'");

// Hitung total harga untuk ditampilkan
$total_harga = 0;
foreach ($_SESSION['cart'] as $id => $item) {
    $total_harga += $item['harga'] * $item['quantity'];
}

// Generate CSRF Token
$_SESSION['csrf_token'] = bin2hex(random_bytes(32));
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Checkout</title>
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
</head>
<body class="bg-gray-100">
    <?php include "layouts/header.php"; ?>
    <?php include "layouts/sidebar.php"; ?>

    <div class="w-4/5 p-10 float-right">
        <div class="flex justify-between items-center mb-6">
            <h1 class="text-3xl font-bold">Checkout</h1>
            <a href="keranjang.php" class="bg-blue-500 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded">
                <i class="fas fa-arrow-left mr-2"></i> Kembali ke Keranjang
            </a>
        </div>

        <?php if (isset($_SESSION['error'])): ?>
            <div class="bg-red-100 text-red-700 p-3 rounded-lg mb-4 flex items-center">
                <i class="fas fa-exclamation-circle mr-2"></i>
                <?= $_SESSION['error']; unset($_SESSION['error']); ?>
            </div>
        <?php endif; ?>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <!-- Ringkasan Pesanan -->
            <div class="lg:col-span-2 bg-white p-6 rounded-lg shadow-md">
                <h2 class="text-xl font-bold mb-4 pb-2 border-b">Ringkasan Pesanan</h2>
                
                <div class="overflow-x-auto">
                    <table class="w-full">
                        <thead>
                            <tr class="border-b">
                                <th class="text-left pb-2">Produk</th>
                                <th class="text-right pb-2">Harga</th>
                                <th class="text-center pb-2">Qty</th>
                                <th class="text-right pb-2">Subtotal</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($_SESSION['cart'] as $id => $item): 
                                $product = getProductDetails($conn, $id);
                                $subtotal = $item['harga'] * $item['quantity'];
                            ?>
                            <tr class="border-b">
                                <td class="py-3">
                                    <div class="flex items-center">
                                        <?php if ($product && !empty($product['gambar'])): ?>
                                            <img src="../uploads/<?= htmlspecialchars($product['gambar']) ?>" 
                                                 alt="<?= htmlspecialchars($item['nama']) ?>" 
                                                 class="w-12 h-12 object-cover rounded mr-3">
                                        <?php endif; ?>
                                        <div>
                                            <h3 class="font-medium"><?= htmlspecialchars($item['nama']) ?></h3>
                                            <?php if ($product): ?>
                                                <p class="text-sm text-gray-500">Stok: <?= $product['stok'] ?></p>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </td>
                                <td class="text-right py-3">Rp<?= number_format($item['harga'], 0, ',', '.') ?></td>
                                <td class="text-center py-3"><?= $item['quantity'] ?></td>
                                <td class="text-right py-3">Rp<?= number_format($subtotal, 0, ',', '.') ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <div class="mt-6 pt-4 border-t">
                    <div class="flex justify-between items-center">
                        <span class="font-medium">Total Harga:</span>
                        <span class="font-bold text-lg">Rp<?= number_format($total_harga, 0, ',', '.') ?></span>
                    </div>
                </div>
            </div>

            <!-- Form Pembayaran -->
            <div class="bg-white p-6 rounded-lg shadow-md">
                <h2 class="text-xl font-bold mb-4 pb-2 border-b">Informasi Pembayaran</h2>
                
                <form method="post" action="">
                    <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                    
                    <!-- Metode Pembayaran -->
                    <div class="mb-4">
                        <label class="block text-gray-700 font-bold mb-2">Metode Pembayaran <span class="text-red-500">*</span></label>
                        <select name="metode_pembayaran" class="w-full p-3 border rounded focus:outline-none focus:ring-2 focus:ring-blue-500" required>
                            <option value="">-- Pilih Metode --</option>
                            <?php while ($method = $payment_methods->fetch_assoc()): ?>
                                <option value="<?= $method['id_metode_pembayaran'] ?>">
                                    <?= htmlspecialchars($method['metode_pembayaran']) ?>
                                </option>
                            <?php endwhile; ?>
                        </select>
                    </div>

                    <!-- Pilihan Member -->
                    <div class="mb-4">
                        <label class="block text-gray-700 font-bold mb-2">Tipe Pembeli</label>
                        <div class="flex items-center space-x-4">
                            <label class="inline-flex items-center">
                                <input type="radio" name="member_option" value="nonmember" checked 
                                       class="member-option h-5 w-5 text-blue-600" 
                                       onchange="toggleMemberSelect(false)">
                                <span class="ml-2">Non Member</span>
                            </label>
                            <label class="inline-flex items-center">
                                <input type="radio" name="member_option" value="member" 
                                       class="member-option h-5 w-5 text-blue-600" 
                                       onchange="toggleMemberSelect(true)">
                                <span class="ml-2">Member</span>
                            </label>
                        </div>
                    </div>

                    <!-- Daftar Member (hidden by default) -->
                    <div id="memberSelectContainer" class="mb-4 hidden">
                        <label class="block text-gray-700 font-bold mb-2">Pilih Member</label>
                        <select name="member_id" class="w-full p-3 border rounded focus:outline-none focus:ring-2 focus:ring-blue-500">
                            <option value="">-- Pilih Member --</option>
                            <?php while ($member = $members->fetch_assoc()): ?>
                                <option value="<?= $member['id_member'] ?>">
                                    <?= htmlspecialchars($member['nama_member']) ?> (ID: <?= $member['id_member'] ?>)
                                </option>
                            <?php endwhile; ?>
                        </select>
                    </div>

                    <!-- Jumlah Pembayaran -->
                    <div class="mb-4">
                        <label class="block text-gray-700 font-bold mb-2">Jumlah Pembayaran <span class="text-red-500">*</span></label>
                        <div class="relative">
                            <span class="absolute left-3 top-3">Rp</span>
                            <input type="text" 
                                   name="total_bayar" 
                                   id="paymentAmount" 
                                   class="w-full p-3 pl-10 border rounded focus:outline-none focus:ring-2 focus:ring-blue-500" 
                                   required
                                   value="<?= number_format($total_harga, 0, ',', '.') ?>">
                        </div>
                    </div>

                    <!-- Kalkulasi -->
                    <div class="mb-6 p-3 bg-gray-100 rounded">
                        <div class="flex justify-between mb-1">
                            <span>Total Harga:</span>
                            <span id="totalPrice">Rp<?= number_format($total_harga, 0, ',', '.') ?></span>
                        </div>
                        <div id="pointsContainer" class="flex justify-between text-blue-600 mb-1 hidden">
                            <span>Poin yang didapat:</span>
                            <span id="pointsEarned"><?= floor($total_harga / 10000) ?> poin</span>
                        </div>
                        <div class="flex justify-between font-bold">
                            <span>Kembalian:</span>
                            <span id="changeAmount">Rp0</span>
                        </div>
                    </div>

                    <!-- Tombol Proses -->
                    <button type="submit" 
                            name="process_checkout" 
                            class="w-full bg-green-500 hover:bg-green-700 text-white font-bold py-3 px-4 rounded transition duration-200">
                        <i class="fas fa-check-circle mr-2"></i> Proses Transaksi
                    </button>
                </form>
            </div>
        </div>
    </div>

    <script>
    // Format input uang
    document.getElementById('paymentAmount').addEventListener('input', function(e) {
        let value = this.value.replace(/[^0-9]/g, '');
        if (value.length > 0) {
            value = parseInt(value, 10).toLocaleString('id-ID');
        }
        this.value = value;
        calculateChange();
    });

    // Toggle select member
    function toggleMemberSelect(show) {
        const container = document.getElementById('memberSelectContainer');
        const pointsContainer = document.getElementById('pointsContainer');
        
        if (show) {
            container.classList.remove('hidden');
            pointsContainer.classList.remove('hidden');
        } else {
            container.classList.add('hidden');
            pointsContainer.classList.add('hidden');
        }
        calculateChange();
    }

    // Hitung kembalian dan poin
    function calculateChange() {
        const totalPrice = <?= $total_harga ?>;
        const paymentInput = document.getElementById('paymentAmount').value;
        const paymentAmount = parseInt(paymentInput.replace(/\D/g, '')) || 0;
        const changeAmount = paymentAmount - totalPrice;
        
        // Update kembalian
        document.getElementById('changeAmount').textContent = 
            changeAmount >= 0 ? 'Rp' + changeAmount.toLocaleString('id-ID') : 'Rp0';
        
        // Update poin jika member dipilih
        const isMember = document.querySelector("input[name='member_option']:checked").value === 'member';
        if (isMember) {
            const points = Math.floor(totalPrice / 10000);
            document.getElementById('pointsEarned').textContent = points + ' poin';
        }
    }

    // Inisialisasi
    calculateChange();
    </script>

    <?php include "layouts/footer.php"; ?>
</body>
</html>