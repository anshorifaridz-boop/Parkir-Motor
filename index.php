<?php
require_once __DIR__ . '/includes/functions.php';

$page = 'dashboard';
$title = 'Dashboard';
$subtitle = 'Ringkasan operasional parkir hari ini';

$aktif = (int) $pdo->query("SELECT COUNT(*) FROM parkir WHERE status = 'masih_parkir'")->fetchColumn();

$ringkasanHariIni = $pdo->query(
    "SELECT COUNT(*) AS jumlah, COALESCE(SUM(biaya), 0) AS pendapatan, COALESCE(AVG(durasi_menit), 0) AS rata_durasi
     FROM parkir
     WHERE status = 'sudah_keluar' AND DATE(jam_keluar) = CURDATE()"
)->fetch();

$keluarHariIni = (int) $ringkasanHariIni['jumlah'];
$pendapatanHariIni = (int) $ringkasanHariIni['pendapatan'];
$rataDurasi = (int) round((float) $ringkasanHariIni['rata_durasi']);
$kapasitas = max(1, (int) setting('kapasitas', '50'));
$persenKapasitas = min(100, (int) round(($aktif / $kapasitas) * 100));

$aktifList = $pdo->query(
    "SELECT * FROM parkir WHERE status = 'masih_parkir' ORDER BY jam_masuk DESC LIMIT 5"
)->fetchAll();

$riwayatTerbaru = $pdo->query(
    "SELECT * FROM parkir WHERE status = 'sudah_keluar' ORDER BY jam_keluar DESC LIMIT 5"
)->fetchAll();

$jamSekarang = (int) date('G');
$sapaan = $jamSekarang < 11 ? 'pagi' : ($jamSekarang < 15 ? 'siang' : ($jamSekarang < 19 ? 'sore' : 'malam'));

require __DIR__ . '/includes/header.php';
?>

<section class="hero">
    <div class="hero-copy">
        <span class="hero-eyebrow"><?= icon('sparkle', 13) ?> Ringkasan Hari Ini</span>
        <h2>Selamat <?= e($sapaan) ?>, Admin.</h2>
        <p>Pantau kendaraan yang sedang parkir, catat motor masuk, dan proses pembayaran keluar dengan cepat dalam satu tempat.</p>
        <div class="hero-actions">
            <a href="masuk.php" class="btn btn-light"><?= icon('plus', 17) ?> Catat Motor Masuk</a>
            <a href="keluar.php" class="btn btn-glass"><?= icon('keluar', 17) ?> Proses Keluar</a>
        </div>
    </div>
    <div class="hero-ring" style="--progress: <?= $persenKapasitas ?>%">
        <div class="hero-ring-inner">
            <strong><?= $aktif ?>/<?= $kapasitas ?></strong>
            <span>slot terisi</span>
        </div>
    </div>
</section>

<section class="stats-grid">
    <article class="stat-card">
        <div class="stat-top">
            <span class="stat-icon"><?= icon('motor', 21) ?></span>
            <span class="stat-trend"><?= icon('trending', 11) ?> Live</span>
        </div>
        <div class="stat-value"><?= $aktif ?></div>
        <div class="stat-label">Motor Sedang Parkir</div>
        <div class="stat-foot"><?= icon('parking', 13) ?> <?= max(0, $kapasitas - $aktif) ?> slot masih tersedia</div>
    </article>

    <article class="stat-card">
        <div class="stat-top">
            <span class="stat-icon green"><?= icon('keluar', 21) ?></span>
            <span class="stat-trend neutral">Hari ini</span>
        </div>
        <div class="stat-value"><?= $keluarHariIni ?></div>
        <div class="stat-label">Motor Sudah Keluar</div>
        <div class="stat-foot"><?= icon('receipt', 13) ?> Transaksi selesai hari ini</div>
    </article>

    <article class="stat-card">
        <div class="stat-top">
            <span class="stat-icon amber"><?= icon('wallet', 21) ?></span>
            <span class="stat-trend neutral">Hari ini</span>
        </div>
        <div class="stat-value" style="font-size:23px"><?= rupiah($pendapatanHariIni) ?></div>
        <div class="stat-label">Pendapatan Parkir</div>
        <div class="stat-foot"><?= icon('coins', 13) ?> Dari <?= $keluarHariIni ?> transaksi</div>
    </article>

    <article class="stat-card">
        <div class="stat-top">
            <span class="stat-icon sky"><?= icon('timer', 21) ?></span>
            <span class="stat-trend neutral">Rata-rata</span>
        </div>
        <div class="stat-value" style="font-size:22px"><?= $rataDurasi > 0 ? e(format_durasi($rataDurasi)) : '—' ?></div>
        <div class="stat-label">Durasi Parkir</div>
        <div class="stat-foot"><?= icon('history', 13) ?> Dihitung dari transaksi selesai</div>
    </article>
</section>

<section class="dashboard-grid">
    <div class="card">
        <div class="card-head">
            <div>
                <h3 class="card-title">Kendaraan Sedang Parkir</h3>
                <p class="card-subtitle">Daftar motor yang masih berada di area parkir</p>
            </div>
            <a href="keluar.php" class="link-more">Lihat semua <?= icon('arrow-right', 14) ?></a>
        </div>
        <div class="card-body flush">
            <?php if ($aktifList === []): ?>
                <div class="empty-state">
                    <span class="empty-icon"><?= icon('motor', 30) ?></span>
                    <h3>Belum ada motor yang parkir</h3>
                    <p>Catat kendaraan masuk pertama dengan menekan tombol di bawah ini.</p>
                    <a href="masuk.php" class="btn btn-primary btn-sm"><?= icon('plus', 15) ?> Motor Masuk</a>
                </div>
            <?php else: ?>
                <div class="table-wrap">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Kendaraan</th>
                                <th>Jam Masuk</th>
                                <th>Durasi</th>
                                <th>Status</th>
                                <th class="text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($aktifList as $row): ?>
                                <tr>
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
                                    <td><span class="duration-chip" data-duration-since="<?= e($row['jam_masuk']) ?>"><?= e(format_durasi(hitung_durasi($row['jam_masuk'], date('Y-m-d H:i:s')))) ?></span></td>
                                    <td><span class="badge badge-masuk">Masih Parkir</span></td>
                                    <td class="text-right">
                                        <a href="keluar.php?cari=<?= urlencode($row['plat_nomor']) ?>" class="btn btn-ghost btn-sm"><?= icon('keluar', 14) ?> Keluar</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <div class="right-stack">
        <div class="card capacity-card">
            <div class="capacity-top">
                <div>
                    <div class="capacity-big"><?= $aktif ?> <small>/ <?= $kapasitas ?></small></div>
                    <div class="capacity-label">Kapasitas terpakai</div>
                </div>
                <span class="capacity-pct"><?= $persenKapasitas ?>%</span>
            </div>
            <div class="progress">
                <div class="progress-bar" style="width: <?= $persenKapasitas ?>%"></div>
            </div>
            <div class="capacity-legend">
                <span><i class="legend-dot"></i> Terisi <?= $aktif ?></span>
                <span><i class="legend-dot empty"></i> Kosong <?= max(0, $kapasitas - $aktif) ?></span>
            </div>
            <div class="quick-grid">
                <a href="masuk.php" class="quick-action">
                    <span class="quick-icon"><?= icon('plus', 15) ?></span>
                    Motor Masuk
                </a>
                <a href="keluar.php" class="quick-action alt">
                    <span class="quick-icon"><?= icon('keluar', 15) ?></span>
                    Proses Keluar
                </a>
            </div>
        </div>

        <div class="card tariff-card">
            <div class="card-head" style="padding:0 0 8px">
                <h3 class="card-title" style="font-size:13.5px">Tarif Parkir</h3>
                <a href="pengaturan.php" class="link-more">Ubah</a>
            </div>
            <div class="tariff-row">
                <span>Jam pertama</span>
                <strong><?= rupiah(setting('tarif_awal', '2000')) ?></strong>
            </div>
            <div class="tariff-row">
                <span>Setiap jam berikutnya</span>
                <strong><?= rupiah(setting('tarif_per_jam', '1000')) ?></strong>
            </div>
            <div class="tariff-row">
                <span>Pembulatan</span>
                <strong>Per jam</strong>
            </div>
        </div>
    </div>
</section>

<section class="card">
    <div class="card-head bordered">
        <div>
            <h3 class="card-title">Transaksi Terbaru</h3>
            <p class="card-subtitle">Riwayat kendaraan yang baru saja keluar</p>
        </div>
        <a href="riwayat.php" class="link-more">Lihat riwayat <?= icon('arrow-right', 14) ?></a>
    </div>
    <div class="card-body flush">
        <?php if ($riwayatTerbaru === []): ?>
            <div class="empty-state">
                <span class="empty-icon"><?= icon('history', 30) ?></span>
                <h3>Belum ada transaksi</h3>
                <p>Transaksi akan muncul setelah kendaraan keluar dari area parkir.</p>
            </div>
        <?php else: ?>
            <div class="table-wrap">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Kode Tiket</th>
                            <th>Kendaraan</th>
                            <th>Masuk</th>
                            <th>Keluar</th>
                            <th>Durasi</th>
                            <th>Biaya</th>
                            <th>Metode</th>
                            <th class="text-right">Struk</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($riwayatTerbaru as $row): ?>
                            <tr>
                                <td><span class="plate"><?= e($row['kode_tiket']) ?></span></td>
                                <td>
                                    <div class="vehicle-cell">
                                        <span class="vehicle-avatar"><?= icon('motor', 18) ?></span>
                                        <div>
                                            <strong><?= e($row['plat_nomor']) ?></strong>
                                            <small><?= e($row['nama_pemilik']) ?></small>
                                        </div>
                                    </div>
                                </td>
                                <td><div class="time-cell"><strong><?= date('H:i', strtotime($row['jam_masuk'])) ?></strong><small><?= e(tanggal_indonesia($row['jam_masuk'], false)) ?></small></div></td>
                                <td><div class="time-cell"><strong><?= date('H:i', strtotime($row['jam_keluar'])) ?></strong><small><?= e(tanggal_indonesia($row['jam_keluar'], false)) ?></small></div></td>
                                <td><span class="duration-chip"><?= e(format_durasi((int) $row['durasi_menit'])) ?></span></td>
                                <td><strong><?= rupiah($row['biaya']) ?></strong></td>
                                <td><span class="badge <?= e(kelas_metode((string) $row['metode_bayar'])) ?>"><?= e($row['metode_bayar']) ?></span></td>
                                <td class="text-right">
                                    <a href="struk.php?id=<?= (int) $row['id'] ?>" class="btn btn-outline btn-sm"><?= icon('receipt', 14) ?> Struk</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
