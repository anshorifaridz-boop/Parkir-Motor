<?php
require_once __DIR__ . '/includes/functions.php';

$id = (int) ($_GET['id'] ?? 0);
$stmt = $pdo->prepare('SELECT * FROM parkir WHERE id = ?');
$stmt->execute([$id]);
$data = $stmt->fetch();

if (!$data) {
    flash('error', 'Struk pembayaran tidak ditemukan.');
    redirect('riwayat.php');
}

if ($data['status'] !== 'sudah_keluar') {
    redirect('tiket.php?id=' . $id);
}

$page = 'riwayat';
$title = 'Struk Pembayaran';
$subtitle = 'Bukti pembayaran parkir kendaraan';

$durasi = (int) $data['durasi_menit'];
$blokJam = max(1, (int) ceil($durasi / 60));
$tarifAwal = (int) setting('tarif_awal', '2000');
$tarifPerJam = (int) setting('tarif_per_jam', '1000');

require __DIR__ . '/includes/header.php';
?>

<div class="receipt-page-head">
    <a href="riwayat.php" class="btn btn-outline btn-sm"><?= icon('arrow-left', 15) ?> Riwayat</a>
    <span class="badge badge-keluar">Pembayaran Lunas</span>
</div>

<div class="receipt-wrap">
    <div class="card receipt">
        <div class="receipt-head">
            <span class="receipt-logo"><?= icon('parking', 25) ?></span>
            <h2><?= e(setting('nama_lokasi', 'Parkir Motor')) ?></h2>
            <p><?= e(setting('alamat_lokasi', '')) ?></p>
            <span class="receipt-code"><?= icon('receipt', 12) ?> <?= e($data['kode_tiket']) ?></span>
        </div>

        <div class="receipt-section">
            <div class="receipt-row">
                <span>Plat nomor</span>
                <strong><?= e($data['plat_nomor']) ?></strong>
            </div>
            <div class="receipt-row">
                <span>Nama pemilik</span>
                <strong><?= e($data['nama_pemilik']) ?></strong>
            </div>
            <div class="receipt-row">
                <span>Jenis motor</span>
                <strong><?= e($data['jenis_motor']) ?></strong>
            </div>
        </div>

        <div class="receipt-section">
            <div class="receipt-row">
                <span>Jam masuk</span>
                <strong><?= e(tanggal_indonesia($data['jam_masuk'])) ?> WIB</strong>
            </div>
            <div class="receipt-row">
                <span>Jam keluar</span>
                <strong><?= e(tanggal_indonesia($data['jam_keluar'])) ?> WIB</strong>
            </div>
            <div class="receipt-row">
                <span>Durasi parkir</span>
                <strong><?= e(format_durasi($durasi)) ?></strong>
            </div>
            <div class="receipt-row">
                <span>Perhitungan</span>
                <strong><?= $blokJam ?> jam (<?= $durasi ?> menit)</strong>
            </div>
        </div>

        <div class="receipt-section">
            <div class="receipt-row">
                <span>Jam pertama</span>
                <strong><?= rupiah($tarifAwal) ?></strong>
            </div>
            <?php if ($blokJam > 1): ?>
                <div class="receipt-row">
                    <span>Jam berikutnya (<?= $blokJam - 1 ?> × <?= rupiah($tarifPerJam) ?>)</span>
                    <strong><?= rupiah(($blokJam - 1) * $tarifPerJam) ?></strong>
                </div>
            <?php endif; ?>
            <div class="receipt-row">
                <span>Metode pembayaran</span>
                <strong><span class="badge <?= e(kelas_metode((string) $data['metode_bayar'])) ?>"><?= e($data['metode_bayar']) ?></span></strong>
            </div>
            <?php if ($data['metode_bayar'] === 'Tunai'): ?>
                <div class="receipt-row">
                    <span>Uang diterima</span>
                    <strong><?= rupiah($data['uang_bayar']) ?></strong>
                </div>
                <div class="receipt-row">
                    <span>Kembalian</span>
                    <strong><?= rupiah($data['kembalian']) ?></strong>
                </div>
            <?php endif; ?>
        </div>

        <div class="receipt-total">
            <span>Total Bayar</span>
            <strong><?= rupiah($data['biaya']) ?></strong>
        </div>

        <div class="receipt-note">
            <strong>Terima kasih atas kunjungan Anda</strong>
            Struk ini merupakan bukti pembayaran parkir yang sah. Kendaraan telah tercatat keluar pada <?= date('H:i', strtotime($data['jam_keluar'])) ?> WIB.
            <div class="barcode"></div>
            <span style="display:block;margin-top:6px;letter-spacing:.18em;font-weight:700;color:#344054"><?= e($data['kode_tiket']) ?></span>
        </div>
    </div>

    <div class="receipt-actions">
        <button type="button" class="btn btn-outline" onclick="window.print()"><?= icon('print', 16) ?> Cetak Struk</button>
        <a href="keluar.php" class="btn btn-primary"><?= icon('keluar', 16) ?> Proses Keluar Lagi</a>
    </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
