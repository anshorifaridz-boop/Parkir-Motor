<?php
require_once __DIR__ . '/includes/functions.php';

$page = 'riwayat';
$title = 'Riwayat Transaksi';
$subtitle = 'Semua catatan kendaraan masuk dan keluar';

$q = trim((string) ($_GET['q'] ?? ''));
$dari = trim((string) ($_GET['dari'] ?? ''));
$sampai = trim((string) ($_GET['sampai'] ?? ''));
$status = (string) ($_GET['status'] ?? 'semua');

if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $dari)) {
    $dari = '';
}
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $sampai)) {
    $sampai = '';
}
if (!in_array($status, ['semua', 'masih_parkir', 'sudah_keluar'], true)) {
    $status = 'semua';
}

$where = [];
$params = [];

if ($q !== '') {
    $where[] = '(plat_nomor LIKE ? OR nama_pemilik LIKE ? OR kode_tiket LIKE ?)';
    $like = '%' . $q . '%';
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
}
if ($dari !== '') {
    $where[] = 'DATE(jam_masuk) >= ?';
    $params[] = $dari;
}
if ($sampai !== '') {
    $where[] = 'DATE(jam_masuk) <= ?';
    $params[] = $sampai;
}
if ($status !== 'semua') {
    $where[] = 'status = ?';
    $params[] = $status;
}

$whereSql = $where === [] ? '' : 'WHERE ' . implode(' AND ', $where);

$stmt = $pdo->prepare(
    "SELECT COUNT(*) AS total,
            COALESCE(SUM(CASE WHEN status = 'sudah_keluar' THEN biaya ELSE 0 END), 0) AS pendapatan,
            COALESCE(SUM(CASE WHEN status = 'sudah_keluar' THEN durasi_menit ELSE 0 END), 0) AS total_durasi
     FROM parkir $whereSql"
);
$stmt->execute($params);
$ringkasan = $stmt->fetch();

$total = (int) $ringkasan['total'];
$perHalaman = 8;
$totalHalaman = max(1, (int) ceil($total / $perHalaman));
$halaman = max(1, min($totalHalaman, (int) ($_GET['hal'] ?? 1)));
$offset = ($halaman - 1) * $perHalaman;

$stmt = $pdo->prepare("SELECT * FROM parkir $whereSql ORDER BY jam_masuk DESC LIMIT ? OFFSET ?");
$index = 1;
foreach ($params as $param) {
    $stmt->bindValue($index++, $param);
}
$stmt->bindValue($index++, $perHalaman, PDO::PARAM_INT);
$stmt->bindValue($index, $offset, PDO::PARAM_INT);
$stmt->execute();
$daftar = $stmt->fetchAll();

$baseQuery = $_GET;
unset($baseQuery['hal']);

$halamanAwal = max(1, $halaman - 2);
$halamanAkhir = min($totalHalaman, $halamanAwal + 4);
$halamanAwal = max(1, $halamanAkhir - 4);

require __DIR__ . '/includes/header.php';
?>

<div class="summary-grid">
    <div class="summary-card">
        <span class="stat-icon"><?= icon('receipt', 20) ?></span>
        <div>
            <strong><?= $total ?></strong>
            <small>Total transaksi</small>
        </div>
    </div>
    <div class="summary-card">
        <span class="stat-icon amber"><?= icon('wallet', 20) ?></span>
        <div>
            <strong><?= rupiah($ringkasan['pendapatan']) ?></strong>
            <small>Total pendapatan</small>
        </div>
    </div>
    <div class="summary-card">
        <span class="stat-icon sky"><?= icon('timer', 20) ?></span>
        <div>
            <strong><?= format_durasi((int) $ringkasan['total_durasi']) ?></strong>
            <small>Akumulasi durasi parkir</small>
        </div>
    </div>
</div>

<div class="card filter-card">
    <form method="get" class="filter-form">
        <div class="field">
            <label for="q">Cari</label>
            <div class="search-box" style="max-width:none">
                <span class="search-icon"><?= icon('search', 15) ?></span>
                <input type="search" id="q" name="q" class="input" value="<?= e($q) ?>" placeholder="Plat, nama, atau kode tiket">
            </div>
        </div>
        <div class="field">
            <label for="dari">Dari tanggal</label>
            <input type="date" id="dari" name="dari" class="input" value="<?= e($dari) ?>">
        </div>
        <div class="field">
            <label for="sampai">Sampai tanggal</label>
            <input type="date" id="sampai" name="sampai" class="input" value="<?= e($sampai) ?>">
        </div>
        <div class="field">
            <label for="status">Status</label>
            <select id="status" name="status" class="select">
                <option value="semua" <?= $status === 'semua' ? 'selected' : '' ?>>Semua status</option>
                <option value="masih_parkir" <?= $status === 'masih_parkir' ? 'selected' : '' ?>>Masih parkir</option>
                <option value="sudah_keluar" <?= $status === 'sudah_keluar' ? 'selected' : '' ?>>Sudah keluar</option>
            </select>
        </div>
        <div class="filter-actions">
            <button type="submit" class="btn btn-primary btn-sm"><?= icon('filter', 14) ?> Terapkan</button>
            <a href="riwayat.php" class="btn btn-outline btn-sm">Reset</a>
        </div>
    </form>
</div>

<div class="card">
    <div class="card-head bordered">
        <div>
            <h3 class="card-title">Daftar Transaksi</h3>
            <p class="card-subtitle"><?= $total ?> transaksi ditemukan</p>
        </div>
        <a href="masuk.php" class="btn btn-primary btn-sm"><?= icon('plus', 15) ?> Motor Masuk</a>
    </div>

    <?php if ($daftar === []): ?>
        <div class="empty-state">
            <span class="empty-icon"><?= icon('search', 28) ?></span>
            <h3>Tidak ada transaksi</h3>
            <p>Coba ubah kata kunci atau filter tanggal untuk menemukan transaksi.</p>
            <a href="riwayat.php" class="btn btn-outline btn-sm">Reset filter</a>
        </div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Kode Tiket</th>
                        <th>Kendaraan</th>
                        <th>Jam Masuk</th>
                        <th>Jam Keluar</th>
                        <th>Durasi</th>
                        <th>Biaya</th>
                        <th>Metode</th>
                        <th>Status</th>
                        <th class="text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($daftar as $row): ?>
                        <tr>
                            <td><span class="plate"><?= e($row['kode_tiket']) ?></span></td>
                            <td>
                                <div class="vehicle-cell">
                                    <span class="vehicle-avatar"><?= icon('motor', 18) ?></span>
                                    <div>
                                        <strong><?= e($row['plat_nomor']) ?></strong>
                                        <small><?= e($row['nama_pemilik']) ?> · <?= e($row['jenis_motor']) ?></small>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <div class="time-cell">
                                    <strong><?= date('H:i', strtotime($row['jam_masuk'])) ?></strong>
                                    <small><?= e(tanggal_indonesia($row['jam_masuk'], false)) ?></small>
                                </div>
                            </td>
                            <td>
                                <?php if ($row['jam_keluar']): ?>
                                    <div class="time-cell">
                                        <strong><?= date('H:i', strtotime($row['jam_keluar'])) ?></strong>
                                        <small><?= e(tanggal_indonesia($row['jam_keluar'], false)) ?></small>
                                    </div>
                                <?php else: ?>
                                    <span class="text-muted">—</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($row['durasi_menit'] !== null): ?>
                                    <span class="duration-chip"><?= e(format_durasi((int) $row['durasi_menit'])) ?></span>
                                <?php else: ?>
                                    <span class="duration-chip" data-duration-since="<?= e($row['jam_masuk']) ?>"><?= e(format_durasi(hitung_durasi($row['jam_masuk'], date('Y-m-d H:i:s')))) ?></span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($row['biaya'] !== null): ?>
                                    <strong><?= rupiah($row['biaya']) ?></strong>
                                <?php else: ?>
                                    <span class="text-muted">—</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($row['metode_bayar']): ?>
                                    <span class="badge <?= e(kelas_metode((string) $row['metode_bayar'])) ?>"><?= e($row['metode_bayar']) ?></span>
                                <?php else: ?>
                                    <span class="text-muted">—</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($row['status'] === 'masih_parkir'): ?>
                                    <span class="badge badge-masuk">Masih Parkir</span>
                                <?php else: ?>
                                    <span class="badge badge-keluar">Sudah Keluar</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-right">
                                <?php if ($row['status'] === 'masih_parkir'): ?>
                                    <a href="keluar.php?cari=<?= urlencode($row['plat_nomor']) ?>" class="btn btn-ghost btn-sm"><?= icon('keluar', 14) ?> Proses</a>
                                <?php else: ?>
                                    <a href="struk.php?id=<?= (int) $row['id'] ?>" class="btn btn-outline btn-sm"><?= icon('receipt', 14) ?> Struk</a>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <div class="pagination-bar">
            <span class="pagination-info">
                Menampilkan <?= $offset + 1 ?>–<?= min($offset + $perHalaman, $total) ?> dari <?= $total ?> transaksi
            </span>
            <div class="pagination">
                <a href="riwayat.php?<?= e(http_build_query(array_merge($baseQuery, ['hal' => max(1, $halaman - 1)]))) ?>" class="page-link <?= $halaman <= 1 ? 'disabled' : '' ?>"><?= icon('chevron-left', 14) ?></a>
                <?php for ($nomor = $halamanAwal; $nomor <= $halamanAkhir; $nomor++): ?>
                    <a href="riwayat.php?<?= e(http_build_query(array_merge($baseQuery, ['hal' => $nomor]))) ?>" class="page-link <?= $nomor === $halaman ? 'active' : '' ?>"><?= $nomor ?></a>
                <?php endfor; ?>
                <a href="riwayat.php?<?= e(http_build_query(array_merge($baseQuery, ['hal' => min($totalHalaman, $halaman + 1)]))) ?>" class="page-link <?= $halaman >= $totalHalaman ? 'disabled' : '' ?>"><?= icon('chevron-right', 14) ?></a>
            </div>
        </div>
    <?php endif; ?>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
