<?php
require_once __DIR__ . '/includes/functions.php';

$id = (int) ($_GET['id'] ?? 0);
$stmt = $pdo->prepare('SELECT * FROM parkir WHERE id = ?');
$stmt->execute([$id]);
$data = $stmt->fetch();

if (!$data) {
    flash('error', 'Tiket parkir tidak ditemukan.');
    redirect('index.php');
}

if ($data['status'] === 'sudah_keluar') {
    redirect('struk.php?id=' . $id);
}

$page = 'masuk';
$title = 'Tiket Parkir';
$subtitle = 'Tiket masuk kendaraan siap dicetak';

require __DIR__ . '/includes/header.php';
?>

<div class="receipt-page-head">
    <a href="masuk.php" class="btn btn-outline btn-sm"><?= icon('arrow-left', 15) ?> Kembali</a>
    <a href="keluar.php?cari=<?= urlencode($data['plat_nomor']) ?>" class="btn btn-primary btn-sm"><?= icon('keluar', 15) ?> Proses Keluar</a>
</div>

<div class="receipt-wrap">
    <div class="card receipt">
        <div class="receipt-head">
            <span class="receipt-logo"><?= icon('parking', 25) ?></span>
            <h2><?= e(setting('nama_lokasi', 'Parkir Motor')) ?></h2>
            <p><?= e(setting('alamat_lokasi', '')) ?></p>
            <span class="receipt-code"><?= icon('receipt', 12) ?> <?= e($data['kode_tiket']) ?></span>
            <div>
                <span class="ticket-status"><?= icon('timer', 12) ?> Kendaraan sedang parkir</span>
            </div>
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
            <div class="receipt-row">
                <span>Jam masuk</span>
                <strong><?= date('H:i', strtotime($data['jam_masuk'])) ?> WIB</strong>
            </div>
            <div class="receipt-row">
                <span>Tanggal masuk</span>
                <strong><?= e(tanggal_indonesia($data['jam_masuk'], false)) ?></strong>
            </div>
            <div class="receipt-row">
                <span>Durasi berjalan</span>
                <strong data-duration-since="<?= e($data['jam_masuk']) ?>"><?= e(format_durasi(hitung_durasi($data['jam_masuk'], date('Y-m-d H:i:s')))) ?></strong>
            </div>
        </div>

        <div class="receipt-section">
            <div class="receipt-row">
                <span>Tarif jam pertama</span>
                <strong><?= rupiah(setting('tarif_awal', '2000')) ?></strong>
            </div>
            <div class="receipt-row">
                <span>Tarif jam berikutnya</span>
                <strong><?= rupiah(setting('tarif_per_jam', '1000')) ?> / jam</strong>
            </div>
        </div>

        <div class="receipt-note">
            <strong>Simpan tiket ini dengan baik</strong>
            Tunjukkan tiket saat kendaraan keluar. Biaya parkir dihitung otomatis berdasarkan durasi dan tarif yang berlaku.
            <div class="barcode"></div>
            <span style="display:block;margin-top:6px;letter-spacing:.18em;font-weight:700;color:#344054"><?= e($data['kode_tiket']) ?></span>
        </div>
    </div>

    <div class="receipt-actions">
        <button type="button" class="btn btn-outline" onclick="window.print()"><?= icon('print', 16) ?> Cetak Tiket</button>
        <a href="index.php" class="btn btn-primary"><?= icon('dashboard', 16) ?> Ke Dashboard</a>
    </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
