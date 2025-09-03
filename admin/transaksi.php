<?php
session_start();
require "../config.php";
require "layouts/header.php";
require "layouts/sidebar.php";

// Konfigurasi pagination
$records_per_page = 5;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$start_from = ($page - 1) * $records_per_page;

// Hitung total records
$count_sql = "SELECT COUNT(*) AS total FROM transaksi";
$count_result = $conn->query($count_sql);
$total_records = $count_result->fetch_assoc()['total'];
$total_pages = ceil($total_records / $records_per_page);

// Ambil data transaksi dengan pagination
$sql = "
SELECT
    t.id_transaksi,
    t.tanggal_pembelian,
    a.username AS kasir,
    COALESCE(m.nama_member, '-') AS member,
    mp.metode_pembayaran,
    t.total_harga,
    t.total_bayar,
    t.total_kembalian,
    COALESCE(keuntungan.total_keuntungan, 0) AS total_keuntungan
FROM transaksi t
LEFT JOIN admin a ON t.fid_admin = a.id
LEFT JOIN (
    SELECT
        fid_transaksi,
        ANY_VALUE(fid_member) AS fid_member
    FROM detail_transaksi
    GROUP BY fid_transaksi
) dt ON t.id_transaksi = dt.fid_transaksi
LEFT JOIN member m ON dt.fid_member = m.id_member
LEFT JOIN metode_pembayaran mp ON t.fid_metode_pembayaran = mp.id_metode_pembayaran
LEFT JOIN (
    SELECT 
        dt.fid_transaksi,
        SUM((p.harga_jual - p.modal) * dt.total_produk) AS total_keuntungan
    FROM detail_transaksi dt
    JOIN produk p ON dt.fid_produk = p.id_produk
    GROUP BY dt.fid_transaksi
) keuntungan ON keuntungan.fid_transaksi = t.id_transaksi
ORDER BY t.id_transaksi ASC
LIMIT $start_from, $records_per_page
";

$result = $conn->query($sql);
?>

<div class="w-4/5 p-10 float-right">
    <h1 class="text-3xl font-bold mb-6">Detail Transaksi</h1>
    <div class="bg-white p-6 rounded-lg shadow-md overflow-x-auto">
        <?php if ($result && $result->num_rows > 0): ?>
        <table class="min-w-full divide-y divide-gray-200 text-sm">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-4 py-2 text-left">ID Transaksi</th>
                    <th class="px-4 py-2 text-left">Tanggal Pembelian</th>
                    <th class="px-4 py-2 text-left">Kasir</th>
                    <th class="px-4 py-2 text-left">Member</th>
                    <th class="px-4 py-2 text-left">Metode</th>
                    <th class="px-4 py-2 text-right">Total Harga</th>
                    <th class="px-4 py-2 text-right">Bayar</th>
                    <th class="px-4 py-2 text-right">Kembalian</th>
                    <th class="px-4 py-2 text-right">Keuntungan</th>
                    <th class="px-4 py-2 text-center">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                <?php while ($row = $result->fetch_assoc()): ?>
                <tr>
                    <td class="px-4 py-2"><?= htmlspecialchars($row['id_transaksi']) ?></td>
                    <td class="px-4 py-2"><?= htmlspecialchars($row['tanggal_pembelian']) ?></td>
                    <td class="px-4 py-2"><?= htmlspecialchars($row['kasir']) ?></td>
                    <td class="px-4 py-2"><?= htmlspecialchars($row['member']) ?></td>
                    <td class="px-4 py-2"><?= htmlspecialchars($row['metode_pembayaran']) ?></td>
                    <td class="px-4 py-2 text-right">Rp <?= number_format($row['total_harga'], 0, ',', '.') ?></td>
                    <td class="px-4 py-2 text-right">Rp <?= number_format($row['total_bayar'], 0, ',', '.') ?></td>
                    <td class="px-4 py-2 text-right">Rp <?= number_format($row['total_kembalian'], 0, ',', '.') ?></td>
                    <td class="px-4 py-2 text-right">Rp <?= number_format($row['total_keuntungan'], 0, ',', '.') ?></td>
                    <td class="px-4 py-2 text-center">
                        <a href="transaksi_detail.php?id=<?= urlencode($row['id_transaksi']) ?>" class="text-blue-500 hover:underline">Detail</a>
                    </td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>

        <!-- Pagination Controls -->
        <div class="flex justify-between items-center mt-4">
            <div>
                <?php if ($page > 1): ?>
                    <a href="?page=<?= $page - 1 ?>" class="inline-flex items-center px-4 py-2 bg-gray-200 rounded-md hover:bg-gray-300">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 mr-1" viewBox="0 0 20 20" fill="currentColor">
                            <path fill-rule="evenodd" d="M12.707 5.293a1 1 0 010 1.414L9.414 10l3.293 3.293a1 1 0 01-1.414 1.414l-4-4a1 1 0 010-1.414l4-4a1 1 0 011.414 0z" clip-rule="evenodd" />
                        </svg>
                        Sebelumnya
                    </a>
                <?php endif; ?>
            </div>
            
            <div class="text-gray-600">
                Halaman <?= $page ?> dari <?= $total_pages ?>
            </div>
            
            <div>
                <?php if ($page < $total_pages): ?>
                    <a href="?page=<?= $page + 1 ?>" class="inline-flex items-center px-4 py-2 bg-gray-200 rounded-md hover:bg-gray-300">
                        Selanjutnya
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 ml-1" viewBox="0 0 20 20" fill="currentColor">
                            <path fill-rule="evenodd" d="M7.293 14.707a1 1 0 010-1.414L10.586 10 7.293 6.707a1 1 0 011.414-1.414l4 4a1 1 0 010 1.414l-4 4a1 1 0 01-1.414 0z" clip-rule="evenodd" />
                        </svg>
                    </a>
                <?php endif; ?>
            </div>
        </div>
        <?php else: ?>
            <p class="text-gray-500">Belum ada transaksi.</p>
        <?php endif; ?>
    </div>

    <div class="mt-6">
        <a href="dashboard.php" class="inline-block px-4 py-2 bg-blue-500 text-white rounded hover:bg-blue-600">Kembali</a>
    </div>
</div>

<?php require "layouts/footer.php"; ?>