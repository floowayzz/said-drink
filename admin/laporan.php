
<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

require_once '../config.php';
if (!$conn) die("Koneksi database gagal.");

function formatRupiah($angka) {
    return 'Rp ' . number_format($angka, 0, ',', '.');
}

function getNamaBulan($month) {
    $bulan = [
        1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
        5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
        9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
    ];
    return $bulan[(int)$month] ?? 'Bulan Tidak Valid';
}

$filter = $_GET['filter'] ?? 'bulanan';
$year = isset($_GET['year']) ? (int)$_GET['year'] : date('Y');
$month = isset($_GET['month']) ? sprintf("%02d", (int)$_GET['month']) : date('m');
$week = isset($_GET['week']) ? (int)$_GET['week'] : 1;
$day = isset($_GET['day']) ? (int)$_GET['day'] : date('d');
$week_month = isset($_GET['week-month']) ? sprintf("%02d", (int)$_GET['week-month']) : $month;

// Validasi
if ($year < 2000 || $year > 2100) $year = date('Y');
if ((int)$month < 1 || (int)$month > 12) $month = date('m');
if ($day < 1 || $day > 31) $day = date('d');
if ((int)$week_month < 1 || (int)$week_month > 12) $week_month = date('m');

// Hitung total minggu dalam bulan
$first_day_of_month = date('Y-m-01', strtotime("$year-$month-01"));
$last_day_of_month = date('Y-m-t', strtotime("$year-$month-01"));
$total_weeks_in_month = ceil((date('d', strtotime($last_day_of_month))) / 7);

if ($week < 1 || $week > $total_weeks_in_month) $week = 1;

switch ($filter) {
    case 'harian':
        $first_day = date('Y-m-d', strtotime("$year-$month-$day"));
        $sql = "
        SELECT DATE(t.tanggal_pembelian) AS periode,
               SUM(p.modal * dt.total_produk) AS total_modal,
               SUM(p.harga_jual * dt.total_produk) AS total_penjualan
        FROM transaksi t
        JOIN detail_transaksi dt ON t.id_transaksi = dt.fid_transaksi
        JOIN produk p ON dt.fid_produk = p.id_produk
        WHERE DATE(t.tanggal_pembelian) = '$first_day'
        GROUP BY DATE(t.tanggal_pembelian)
        ORDER BY periode DESC";
        $judul = "Per Hari (" . sprintf("%02d", $day) . " " . getNamaBulan($month) . " $year)";
        $kolom = "Tanggal";
        break;
        
    case 'mingguan':
        // Hitung tanggal awal dan akhir minggu dalam bulan
        $start_date = date('Y-m-d', strtotime("$year-$week_month-01 + " . ($week - 1) . " weeks"));
        $end_date = date('Y-m-d', strtotime($start_date . " + 6 days"));
        
        // Pastikan tidak melebihi akhir bulan
        if (date('m', strtotime($end_date)) != $week_month) {
            $end_date = $last_day_of_month;
        }
        
        $sql = "
        SELECT CONCAT('Minggu ke-', $week, ' (', 
               DATE_FORMAT('$start_date', '%d %b'), ' - ', 
               DATE_FORMAT('$end_date', '%d %b %Y'), ')') AS periode,
               SUM(p.modal * dt.total_produk) AS total_modal,
               SUM(p.harga_jual * dt.total_produk) AS total_penjualan
        FROM transaksi t
        JOIN detail_transaksi dt ON t.id_transaksi = dt.fid_transaksi
        JOIN produk p ON dt.fid_produk = p.id_produk
        WHERE t.tanggal_pembelian >= '$start_date' 
        AND t.tanggal_pembelian <= '$end_date'
        GROUP BY WEEK(t.tanggal_pembelian, 3), MONTH(t.tanggal_pembelian)
        ORDER BY WEEK(t.tanggal_pembelian, 3)";
        
        $judul = "Per Minggu (Minggu ke-$week - " . getNamaBulan($week_month) . " $year)";
        $kolom = "Minggu";
        break;
        
    case 'tahunan':
        $sql = "
        SELECT YEAR(t.tanggal_pembelian) AS periode,
               SUM(p.modal * dt.total_produk) AS total_modal,
               SUM(p.harga_jual * dt.total_produk) AS total_penjualan
        FROM transaksi t
        JOIN detail_transaksi dt ON t.id_transaksi = dt.fid_transaksi
        JOIN produk p ON dt.fid_produk = p.id_produk
        WHERE YEAR(t.tanggal_pembelian) = $year
        GROUP BY YEAR(t.tanggal_pembelian)
        ORDER BY periode DESC";
        $judul = "Per Tahun ($year)";
        $kolom = "Tahun";
        break;
        
    default: // bulanan
        $sql = "
        SELECT DATE_FORMAT(t.tanggal_pembelian, '%Y-%m') AS periode,
               SUM(p.modal * dt.total_produk) AS total_modal,
               SUM(p.harga_jual * dt.total_produk) AS total_penjualan
        FROM transaksi t
        JOIN detail_transaksi dt ON t.id_transaksi = dt.fid_transaksi
        JOIN produk p ON dt.fid_produk = p.id_produk
        WHERE YEAR(t.tanggal_pembelian) = $year
        AND MONTH(t.tanggal_pembelian) = " . (int)$month . "
        GROUP BY DATE_FORMAT(t.tanggal_pembelian, '%Y-%m')
        ORDER BY periode DESC";
        $judul = "Per Bulan (" . getNamaBulan($month) . " $year)";
        $kolom = "Bulan-Tahun";
}

$res = mysqli_query($conn, $sql);
$data = [];
while ($row = mysqli_fetch_assoc($res)) {
    $row['total_keuntungan'] = $row['total_penjualan'] - $row['total_modal'];
    $data[] = $row;
}

// Get years for dropdown
$years_sql = "SELECT DISTINCT YEAR(tanggal_pembelian) as year FROM transaksi ORDER BY year DESC";
$years_result = mysqli_query($conn, $years_sql);
$years = [];
while ($row = mysqli_fetch_assoc($years_result)) {
    $years[] = $row['year'];
}
if (empty($years)) $years = [date('Y')];

// Get weeks for current month
$weeks_sql = "SELECT DISTINCT 
              CEIL(DAYOFMONTH(tanggal_pembelian)/7) as week 
              FROM transaksi 
              WHERE YEAR(tanggal_pembelian) = $year
              AND MONTH(tanggal_pembelian) = " . (int)$week_month . "
              ORDER BY week";
$weeks_result = mysqli_query($conn, $weeks_sql);
$weeks = [];
while ($row = mysqli_fetch_assoc($weeks_result)) {
    $weeks[] = $row['week'];
}

// Jika tidak ada data, buat array minggu default (1-5)
if (empty($weeks)) {
    $weeks = range(1, $total_weeks_in_month);
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <title>Laporan Kasir</title>
  <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
  <script src="https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js"></script>
  <style>
    table { border-collapse: collapse; width: 80%; margin: 30px auto; }
    th, td { border: 1px solid #aaa; padding: 10px; text-align: center; }
    h2, h3 { text-align: center; margin-top: 40px; }
    canvas { max-width: 700px; margin: 0 auto 50px; display: block; }
    form { text-align: center; margin-top: 20px; }
    .filter-container { display: flex; justify-content: center; gap: 10px; margin-bottom: 20px; flex-wrap: wrap; }
    .filter-group { display: flex; align-items: center; gap: 5px; }
    .action-buttons { text-align: center; margin: 20px 0; }
    .action-buttons button { 
      padding: 10px 15px; 
      margin: 0 5px; 
      background-color: #4CAF50; 
      color: white; 
      border: none; 
      border-radius: 4px; 
      cursor: pointer; 
    }
    .action-buttons button:hover { background-color: #45a049; }
    @media print {
      .no-print { display: none; }
      body { padding: 20px; }
      table { width: 100%; }
      canvas { max-width: 100%; }
    }
  </style>
</head>
<body>

<h2>Laporan Keuntungan Kasir</h2>

<div class="no-print">
  <form method="GET">
    <div class="filter-container">
      <div class="filter-group">
        <label for="filter">Periode:</label>
        <select name="filter" id="filter" onchange="updateFilterControls()">
          <option value="harian" <?= $filter == 'harian' ? 'selected' : '' ?>>Harian</option>
          <option value="mingguan" <?= $filter == 'mingguan' ? 'selected' : '' ?>>Mingguan</option>
          <option value="bulanan" <?= $filter == 'bulanan' ? 'selected' : '' ?>>Bulanan</option>
          <option value="tahunan" <?= $filter == 'tahunan' ? 'selected' : '' ?>>Tahunan</option>
        </select>
      </div>

      <div class="filter-group" id="year-group">
        <label for="year">Tahun:</label>
        <select name="year" id="year">
          <?php foreach ($years as $y): ?>
            <option value="<?= $y ?>" <?= $y == $year ? 'selected' : '' ?>><?= $y ?></option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="filter-group" id="month-group" style="<?= $filter == 'bulanan' || $filter == 'harian' ? '' : 'display:none;' ?>">
        <label for="month">Bulan:</label>
        <select name="month" id="month">
          <?php for ($m = 1; $m <= 12; $m++): ?>
            <option value="<?= sprintf("%02d", $m) ?>" <?= $month == sprintf("%02d", $m) ? 'selected' : '' ?>>
              <?= getNamaBulan($m) ?>
            </option>
          <?php endfor; ?>
        </select>
      </div>

      <div class="filter-group" id="week-group" style="<?= $filter == 'mingguan' ? '' : 'display:none;' ?>">
        <label for="week">Minggu:</label>
        <select name="week" id="week">
          <?php foreach ($weeks as $w): ?>
            <option value="<?= $w ?>" <?= $w == $week ? 'selected' : '' ?>>Minggu ke-<?= $w ?></option>
          <?php endforeach; ?>
        </select>
        
        <label for="week-month" style="margin-left: 10px;">Bulan:</label>
        <select name="week-month" id="week-month">
          <?php for ($m = 1; $m <= 12; $m++): ?>
            <option value="<?= sprintf("%02d", $m) ?>" <?= $week_month == sprintf("%02d", $m) ? 'selected' : '' ?>>
              <?= getNamaBulan($m) ?>
            </option>
          <?php endfor; ?>
        </select>
      </div>
      
      <div class="filter-group" id="day-group" style="<?= $filter == 'harian' ? '' : 'display:none;' ?>">
        <label for="day">Hari:</label>
        <select name="day" id="day">
          <?php for ($d = 1; $d <= 31; $d++): ?>
            <option value="<?= $d ?>" <?= $d == $day ? 'selected' : '' ?>><?= $d ?></option>
          <?php endfor; ?>
        </select>
      </div>

      <button type="submit">Cari</button>
    </div>
  </form>

  <div class="action-buttons">
    <button onclick="window.print()">Cetak Laporan</button>
    <button id="pdfExport">Export PDF</button>
  </div>
</div>

<h3><?= $judul ?></h3>
<?php if (count($data) > 0): ?>
<table>
  <tr>
    <th><?= $kolom ?></th>
    <th>Total Modal</th>
    <th>Total Penjualan</th>
    <th>Total Keuntungan</th>
  </tr>
  <?php foreach ($data as $d): ?>
  <tr>
    <td><?= $d['periode'] ?></td>
    <td><?= formatRupiah($d['total_modal']) ?></td>
    <td><?= formatRupiah($d['total_penjualan']) ?></td>
    <td><?= formatRupiah($d['total_keuntungan']) ?></td>
  </tr>
  <?php endforeach; ?>
</table>

<h3>Grafik Keuntungan <?= $judul ?></h3>
<canvas id="chart"></canvas>
<?php else: ?>
<p style="text-align: center; margin: 30px 0;">Tidak ada data transaksi untuk periode yang dipilih.</p>
<?php endif; ?>

<script>
// Chart configuration
const chartData = {
  labels: <?= json_encode(array_column($data, 'periode')) ?>,
  datasets: [{
    label: 'Total Keuntungan',
    data: <?= json_encode(array_column($data, 'total_keuntungan')) ?>,
    backgroundColor: '#4CAF50'
  }]
};

const chartOptions = {
  plugins: {
    legend: { display: false },
    tooltip: {
      callbacks: {
        label: function(context) {
          return 'Rp ' + context.raw.toLocaleString('id-ID');
        }
      }
    }
  },
  scales: {
    y: {
      beginAtZero: true,
      ticks: {
        callback: function(value) {
          return 'Rp ' + value.toLocaleString('id-ID');
        }
      }
    }
  }
};

// Initialize chart if data exists
<?php if (count($data) > 0): ?>
const ctx = document.getElementById('chart').getContext('2d');
const chart = new Chart(ctx, {
  type: 'bar',
  data: chartData,
  options: chartOptions
});
<?php endif; ?>

// Update filter controls based on selected period
function updateFilterControls() {
  const filter = document.getElementById('filter').value;
  document.getElementById('year-group').style.display = 'flex';
  document.getElementById('month-group').style.display = (filter === 'bulanan' || filter === 'harian') ? 'flex' : 'none';
  document.getElementById('week-group').style.display = filter === 'mingguan' ? 'flex' : 'none';
  document.getElementById('day-group').style.display = filter === 'harian' ? 'flex' : 'none';
  
  // Reset ke nilai default saat ganti filter
  if (filter === 'mingguan') {
    document.getElementById('week').value = 1;
    document.getElementById('week-month').value = '<?= date('m') ?>';
  }
  if (filter === 'harian') document.getElementById('day').value = 1;
}

// Update weeks dropdown when year changes
document.getElementById('year').addEventListener('change', function() {
  const filter = document.getElementById('filter').value;
  if (filter === 'mingguan') {
    window.location.href = `?filter=mingguan&year=${this.value}&week=1&week-month=<?= $week_month ?>`;
  } else if (filter === 'bulanan' || filter === 'harian') {
    window.location.href = `?filter=${filter}&year=${this.value}&month=<?= $month ?>&day=<?= $day ?>`;
  }
});

// Update weeks dropdown when month changes (for weekly filter)
document.getElementById('week-month').addEventListener('change', function() {
  if (document.getElementById('filter').value === 'mingguan') {
    window.location.href = `?filter=mingguan&year=<?= $year ?>&week=<?= $week ?>&week-month=${this.value}`;
  }
});

// Update days dropdown when month changes
document.getElementById('month').addEventListener('change', function() {
  if (document.getElementById('filter').value === 'harian') {
    window.location.href = `?filter=harian&year=<?= $year ?>&month=${this.value}&day=<?= $day ?>`;
  }
});

// PDF Export functionality
document.getElementById('pdfExport').addEventListener('click', function() {
  const element = document.body;
  const opt = {
    margin: 10,
    filename: 'laporan_kasir_<?= $filter ?>.pdf',
    image: { type: 'jpeg', quality: 0.98 },
    html2canvas: { scale: 2 },
    jsPDF: { unit: 'mm', format: 'a4', orientation: 'portrait' }
  };
  
  // Clone element untuk PDF
  const clone = element.cloneNode(true);
  const noPrintElements = clone.querySelectorAll('.no-print');
  noPrintElements.forEach(el => el.remove());
  
  // Generate PDF
  html2pdf().from(clone).set(opt).save();
});
</script>

<!-- Tombol kembali ke Dashboard -->
<div class="no-print" style="text-align: center; margin-top: 20px;">
  <a href="dashboard.php" style="padding: 10px 20px; background-color: #2196F3; color: white; text-decoration: none; border-radius: 5px;">
    ← Kembali ke Dashboard
  </a>
</div>
</body>
</html>