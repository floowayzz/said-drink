<?php
session_start();
include '../config.php';

$cart = $_SESSION['cart'];

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $_SESSION['checked_items'] = json_decode(file_get_contents('php://input'), true);
}

// Ambil data dari sesi
$checked_items = $_SESSION['checked_items'];
$no_telp = $checked_items['no_telepon'];
$kembalian = $checked_items['kembalian'];
$bayar = $checked_items['bayar'];
$total = $checked_items['total'];
$diskon = $checked_items['diskon'];
$poin_dipakai = $checked_items['poin_dipakai'];
$point_transaksi = 300; // Poin yang didapat dari transaksi 300

// === POINT LOGIC ===
if ($no_telp) {
    $member_check = mysqli_query($conn, "SELECT * FROM member WHERE no_telp = '$no_telp'");
    if ($member_check->num_rows > 0) {
        $member_data = $member_check->fetch_assoc();
        $id_member = $member_data["id_member"];

        // Validasi poin yang dipakai tidak melebihi poin yang dimiliki
        if ($poin_dipakai > $member_data['point']) {
            echo "<script>
                    alert('Poin yang dipakai melebihi poin yang Anda miliki.');
                    window.location.href = 'keranjang.php';
                </script>";
            exit();
        }

        // Hitung poin baru: (poin lama - poin dipakai) + 300 poin baru
        $poin_awal = $member_data['point'];
        $poin_setelah_pemakaian = $poin_awal - $poin_dipakai;
        $new_point = $poin_setelah_pemakaian + 300; // Selalu tambah 300 poin


        // Update poin dan status member (tambahkan status='aktif')
        $update_member = mysqli_query($conn, "UPDATE member SET point = $new_point, status = 'aktif' WHERE id_member = '$id_member'");

        if (!$update_member) {
            echo "<script>
                    alert('Gagal update data member.');
                    window.location.href = 'keranjang.php';
                </script>";
            exit();
        }

        // POIN DITAMBAHKAN OTOMATIS TANPA TAMPILKAN PESAN
        // (Tidak ada echo/alert tentang penambahan poin)
    }
} else {
    $id_member = null;
}

// === UPDATE STOK PRODUK ===
foreach ($_SESSION['checked_items']['selectedItems'] as $item) {
    $id_produk = $item['id'];
    $qty = $item['quantity'];

    // Ambil stok saat ini
    $stmt_stok = $conn->prepare("SELECT stok FROM produk WHERE id_produk = ?");
    $stmt_stok->bind_param("i", $id_produk);
    $stmt_stok->execute();
    $result_stok = $stmt_stok->get_result();
    $row_stok = $result_stok->fetch_assoc();
    $stok_sekarang = $row_stok['stok'];

    // Hitung stok baru
    $stok_baru = $stok_sekarang - $qty;

    // Update stok produk
    $stmt_update = $conn->prepare("UPDATE produk SET stok = ? WHERE id_produk = ?");
    $stmt_update->bind_param("ii", $stok_baru, $id_produk);
    $stmt_update->execute();
    $stmt_update->close();
    $stmt_stok->close();
}
// === TRANSAKSI LOGIC DENGAN PENCEGAHAN DUPLIKASI (TANPA KOLOM BARU) ===
$keuntungan = 0;
foreach ($_SESSION['checked_items']['selectedItems'] as $item) {
    $id_produk = $item['id'];
    $qty = $item['quantity'];

    $stmt_modal = $conn->prepare("SELECT modal FROM produk WHERE id_produk = ?");
    $stmt_modal->bind_param("i", $id_produk);
    $stmt_modal->execute();
    $result_modal = $stmt_modal->get_result();
    $row_modal = $result_modal->fetch_assoc();
    $harga_modal = $row_modal['modal'];

    $keuntungan += ($item['price'] - $harga_modal) * $qty;
}

$id_admin = $_SESSION["logged"]["id"] ?? 1;
$metode_pembayaran = $_POST["metode_pembayaran"] ?? 1;

// Cek apakah transaksi dengan kombinasi data yang sama sudah ada dalam waktu singkat
$waktu_toleransi = date("Y-m-d H:i:s", strtotime("-5 seconds")); // Contoh toleransi 5 detik

$stmt_cek = $conn->prepare("SELECT id_transaksi FROM transaksi
                            WHERE tanggal_pembelian >= ?
                            AND total_harga = ?
                            AND fid_admin = ?
                            AND total_bayar = ?
                            AND fid_metode_pembayaran = ?
                            AND total_kembalian = ?
                            AND total_keuntungan = ?
                            AND f_point = ?");

$stmt_cek->bind_param("siiiiiii",
    $waktu_toleransi,
    $total,
    $id_admin,
    $bayar,
    $metode_pembayaran,
    $kembalian,
    $keuntungan,
    $point_transaksi
);
$stmt_cek->execute();
$stmt_cek->store_result();

if ($stmt_cek->num_rows > 0) {
    // Transaksi dengan kombinasi data serupa sudah terdeteksi
    echo "<script>alert('Transaksi Ganda Terdeteksi!'); window.location.href = 'keranjang.php';</script>";
    $stmt_cek->close();
    exit();
} else {
    $stmt_cek->close();
    $stmt_transaksi = $conn->prepare("INSERT INTO transaksi
        (tanggal_pembelian, total_harga, fid_admin, total_bayar, fid_metode_pembayaran, total_kembalian, total_keuntungan, f_point)
        VALUES (NOW(), ?, ?, ?, ?, ?, ?, ?)");

    $stmt_transaksi->bind_param("iiiiiii",
        $total,
        $id_admin,
        $bayar,
        $metode_pembayaran,
        $kembalian,
        $keuntungan,
        $point_transaksi
    );

    if ($stmt_transaksi->execute()) {
        $id_transaksi = $stmt_transaksi->insert_id;

        // Simpan detail transaksi
        foreach ($_SESSION['checked_items']['selectedItems'] as $item) {
            $id_produk = $item['id'];
            $qty = $item['quantity'];
            $harga = $item['price'] * $qty;

            $stmt_detail = $conn->prepare("INSERT INTO detail_transaksi
                (fid_transaksi, fid_produk, fid_member, total_produk, subtotal)
                VALUES (?, ?, ?, ?, ?)");

            $stmt_detail->bind_param("iiiii", $id_transaksi, $id_produk, $id_member, $qty, $harga);
            $stmt_detail->execute();
        }

        // Tampilkan pesan sukses dengan informasi poin
        $success_message = "Transaksi Sukses!";
        if ($no_telp) {
            $success_message .= " Member mendapatkan 300 poin.";
        }
    } else {
        echo "<script>alert('Transaksi Gagal'); window.location.href = 'keranjang.php';</script>";
        exit();
    }

    $stmt_transaksi->close();
}

// Ambil nama admin
$admin = $_SESSION["logged"]["nama"] ?? "Admin";

// Simulasi nomor WhatsApp pembeli
$no_wa = $no_telp;

$pesan = "*Invoice Transaksi*\n"
        . "Tanggal: " . date('d M Y H:i') . "\n"
        . "Admin: $admin\n\n";

foreach ($cart as $item) {
    $subtotal = $item['harga'] * $item['quantity'];
    $pesan .= "- {$item['nama']} ({$item['quantity']} x Rp" . number_format($item['harga']) . ") = Rp" . number_format($subtotal) . "\n";
}

$pesan .= "\n*Total:* Rp" . number_format($total)
        . "\n*Bayar:* Rp" . number_format($bayar)
        . "\n*Kembalian:* Rp" . number_format($kembalian)
        . "\n*Potongan:* Rp" . number_format($diskon)
        . "\n*Poin Dipakai:* " . $poin_dipakai . "\n";

if ($no_telp) {
    $pesan .= "\n*Poin Didapat:* 300\n";
}

$pesan .= "\n*Keuntungan:* Rp" . number_format($keuntungan);

$link_wa = "https://wa.me/$no_wa?text=" . urlencode($pesan);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Invoice Transaksi</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100 min-h-screen flex items-center justify-center">
    <div class="bg-white shadow-lg rounded-2xl p-8 w-full max-w-3xl">
        <h1 class="text-3xl font-bold text-center text-gray-800 mb-6">Invoice Transaksi</h1>

        <?php if (isset($success_message)): ?>
        <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-4">
            <?= $success_message ?>
        </div>
        <?php endif; ?>

        <div class="mb-6">
            <p class="text-gray-700"><span class="font-semibold">Tanggal:</span> <?= date('d M Y H:i') ?></p>
            <p class="text-gray-700"><span class="font-semibold">Admin:</span> <?= htmlspecialchars($admin) ?></p>
        </div>

        <table class="w-full border rounded-md overflow-hidden mb-6">
            <thead class="bg-gray-300 text-gray-800">
                <tr>
                    <th class="py-2 px-4 text-left">Produk</th>
                    <th class="py-2 px-4 text-right">Harga</th>
                    <th class="py-2 px-4 text-right">Qty</th>
                    <th class="py-2 px-4 text-right">Subtotal</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($cart as $item): ?>
                    <tr class="border-t">
                        <td class="py-2 px-4"><?= htmlspecialchars($item['nama']) ?></td>
                        <td class="py-2 px-4 text-right">Rp<?= number_format($item['harga']) ?></td>
                        <td class="py-2 px-4 text-right"><?= $item['quantity'] ?></td>
                        <td class="py-2 px-4 text-right">Rp<?= number_format($item['harga'] * $item['quantity']) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <div class="text-right space-y-2 text-gray-800">
            <p><span class="font-semibold">Total:</span> Rp<?= number_format($total) ?></p>
            <p><span class="font-semibold">Bayar:</span> Rp<?= number_format($bayar) ?></p>
            <p><span class="font-semibold">Kembalian:</span> Rp<?= number_format($kembalian) ?></p>
            <p><span class="font-semibold">Potongan:</span> Rp<?= number_format($diskon) ?></p>
            <p><span class="font-semibold">Poin Dipakai:</span> <?= $poin_dipakai ?></p>
            <?php if ($no_telp): ?>
            <p class="text-green-600"><span class="font-semibold">Poin Didapat:</span> 300</p>
            <?php endif; ?>
            <p class="text-green-600"><span class="font-semibold">Keuntungan:</span> Rp<?= number_format($keuntungan) ?></p>
        </div>

        <div class="mt-8 flex justify-between">
            <a href="keranjang.php" class="bg-gray-300 hover:bg-gray-400 text-gray-800 py-2 px-4 rounded">Kembali</a>
            <button onclick="window.print()" class="bg-blue-600 hover:bg-blue-700 text-white py-2 px-4 rounded">Cetak Invoice</button>
        </div>

        <div class="mt-4 text-center">
            <a href="<?= $link_wa ?>" target="_blank" class="bg-green-500 hover:bg-green-600 text-white py-2 px-4 rounded">
                Kirim ke WhatsApp
            </a>
        </div>
    </div>
</body>
</html>