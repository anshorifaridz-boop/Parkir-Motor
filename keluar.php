<?php
require_once __DIR__ . '/includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $id = (int) ($_POST['id'] ?? 0);
    $metode = (string) ($_POST['metode_bayar'] ?? '');
    $uangBayar = (int) ($_POST['uang_bayar'] ?? 0);

    if ($id <= 0 || !in_array($metode, metode_bayar_options(), true)) {
        flash('error', 'Data pembayaran tidak valid.');
        redirect('keluar.php');
    }

    try {
        $pdo->beginTransaction();

        $stmt = $pdo->prepare("SELECT * FROM parkir WHERE id = ? AND status = 'masih_parkir' FOR UPDATE");
        $stmt->execute([$id]);
        $transaksi = $stmt->fetch();

        if (!$transaksi) {
            $pdo->rollBack();
            flash('error', 'Transaksi tidak ditemukan atau kendaraan sudah keluar.');
            redirect('keluar.php');
        }

        $jamKeluar = (new DateTimeImmutable())->format('Y-m-d H:i:s');
        $durasi = hitung_durasi($transaksi['jam_masuk'], $jamKeluar);
        $biaya = hitung_biaya($durasi);

        if ($metode === 'Tunai') {
            if ($uangBayar < $biaya) {
                $pdo->rollBack();
                flash('error', 'Uang tunai yang diterima kurang dari total biaya parkir.');
                redirect('keluar.php?cari=' . urlencode($transaksi['plat_nomor']));
            }
            $kembalian = $uangBayar - $biaya;
        } else {
            $uangBayar = $biaya;
            $kembalian = 0;
        }

        $stmt = $pdo->prepare(
            "UPDATE parkir
             SET jam_keluar = ?, durasi_menit = ?, biaya = ?, metode_bayar = ?, uang_bayar = ?, kembalian = ?, status = 'sudah_keluar'
             WHERE id = ?"
        );
        $stmt->execute([$jamKeluar, $durasi, $biaya, $metode, $uangBayar, $kembalian, $id]);

        $pdo->commit();

        flash('success', 'Pembayaran ' . $transaksi['plat_nomor'] . ' berhasil. Total ' . rupiah($biaya) . '.');
        redirect('struk.php?id=' . $id);
    } catch (Throwable $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        flash('error', 'Gagal memproses pembayaran. Silakan coba lagi.');
        redirect('keluar.php');
    }
}

$page = 'keluar';
$title = 'Proses Keluar';
$subtitle = 'Hitung durasi dan biaya parkir secara otomatis';

$cari = trim((string) ($_GET['cari'] ?? ''));

$aktifList = $pdo->query(
    "SELECT * FROM parkir WHERE status = 'masih_parkir' ORDER BY jam_masuk ASC"
)->fetchAll();

$sekarang = date('Y-m-d H:i:s');
$tarifAwal = (int) setting('tarif_awal', '2000');
$tarifPerJam = (int) setting('tarif_per_jam', '1000');

require __DIR__ . '/includes/header.php';
?>

<div class="card">
    <div class="toolbar">
        <div class="toolbar-title">
            Kendaraan di Area Parkir
            <small><span data-search-count><?= count($aktifList) ?> kendaraan</span> · pilih kendaraan untuk memproses pembayaran</small>
        </div>
        <div class="search-box">
            <span class="search-icon"><?= icon('search', 16) ?></span>
            <input
                type="search"
                class="input"
                placeholder="Cari plat, nama, atau tiket..."
                value="<?= e($cari) ?>"
                data-table-search="#tabelKeluar"
                aria-label="Cari kendaraan"
            >
        </div>
    </div>

    <?php if ($aktifList === []): ?>
        <div class="empty-state">
            <span class="empty-icon"><?= icon('motor', 30) ?></span>
            <h3>Tidak ada kendaraan yang parkir</h3>
            <p>Semua kendaraan sudah keluar atau belum ada yang masuk hari ini.</p>
            <a href="masuk.php" class="btn btn-primary btn-sm"><?= icon('plus', 15) ?> Catat Motor Masuk</a>
        </div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="data-table" id="tabelKeluar">
                <thead>
                    <tr>
                        <th>Kendaraan</th>
                        <th>Kode Tiket</th>
                        <th>Jam Masuk</th>
                        <th>Durasi</th>
                        <th>Estimasi Biaya</th>
                        <th class="text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($aktifList as $row): ?>
                        <?php
                        $durasi = hitung_durasi($row['jam_masuk'], $sekarang);
                        $estimasi = hitung_biaya($durasi, $tarifAwal, $tarifPerJam);
                        ?>
                        <tr data-row>
                            <td>
                                <div class="vehicle-cell">
                                    <span class="vehicle-avatar"><?= icon('motor', 18) ?></span>
                                    <div>
                                        <strong><?= e($row['plat_nomor']) ?></strong>
                                        <small><?= e($row['nama_pemilik']) ?> · <?= e($row['jenis_motor']) ?></small>
                                    </div>
                                </div>
                            </td>
                            <td><span class="plate"><?= e($row['kode_tiket']) ?></span></td>
                            <td>
                                <div class="time-cell">
                                    <strong><?= date('H:i', strtotime($row['jam_masuk'])) ?></strong>
                                    <small><?= e(tanggal_indonesia($row['jam_masuk'], false)) ?></small>
                                </div>
                            </td>
                            <td><span class="duration-chip" data-duration-since="<?= e($row['jam_masuk']) ?>"><?= e(format_durasi($durasi)) ?></span></td>
                            <td><strong><?= rupiah($estimasi) ?></strong></td>
                            <td class="text-right">
                                <button type="button" class="btn btn-primary btn-sm" data-exit-id="<?= (int) $row['id'] ?>">
                                    <?= icon('wallet', 14) ?> Proses Keluar
                                </button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<div class="modal-overlay" id="exitModal">
    <div class="modal" role="dialog" aria-modal="true" aria-labelledby="exitModalTitle">
        <div class="modal-head">
            <div>
                <h3 id="exitModalTitle">Proses Pembayaran</h3>
                <p>Periksa detail parkir, lalu pilih metode pembayaran.</p>
            </div>
            <button type="button" class="modal-close" data-modal-close aria-label="Tutup"><?= icon('close', 17) ?></button>
        </div>
        <form method="post" id="exitForm" data-total="0">
            <?= csrf_field() ?>
            <input type="hidden" name="id" value="">

            <div class="modal-body">
                <div class="exit-summary">
                    <div class="exit-vehicle">
                        <span class="vehicle-avatar"><?= icon('motor', 21) ?></span>
                        <div>
                            <strong id="exitPlat">—</strong>
                            <small><span id="exitNama">—</span> · <span id="exitJenis">—</span></small>
                        </div>
                    </div>
                    <div class="summary-row">
                        <span>Kode tiket</span>
                        <strong id="exitKode">—</strong>
                    </div>
                    <div class="summary-row">
                        <span>Jam masuk</span>
                        <strong id="exitMasuk">—</strong>
                    </div>
                    <div class="summary-row">
                        <span>Jam keluar</span>
                        <strong id="exitKeluar">—</strong>
                    </div>
                    <div class="summary-row">
                        <span>Durasi parkir</span>
                        <strong id="exitDurasi">—</strong>
                    </div>
                    <div class="summary-row">
                        <span>Rincian tarif</span>
                        <strong id="exitRincian">—</strong>
                    </div>
                    <div class="summary-total">
                        <span>Total bayar</span>
                        <strong id="exitTotal">—</strong>
                    </div>
                </div>

                <div class="field">
                    <label>Metode Pembayaran</label>
                    <div class="payment-options">
                        <label class="payment-option">
                            <input type="radio" name="metode_bayar" value="Tunai" checked>
                            <span class="payment-icon"><?= icon('cash', 19) ?></span>
                            <span>Tunai</span>
                        </label>
                        <label class="payment-option">
                            <input type="radio" name="metode_bayar" value="QRIS">
                            <span class="payment-icon"><?= icon('qr', 19) ?></span>
                            <span>QRIS</span>
                        </label>
                        <label class="payment-option">
                            <input type="radio" name="metode_bayar" value="E-Wallet">
                            <span class="payment-icon"><?= icon('phone', 19) ?></span>
                            <span>E-Wallet</span>
                        </label>
                    </div>
                </div>

                <div class="field cash-field" id="cashField">
                    <label for="uangBayar">Uang Tunai Diterima</label>
                    <div class="input-prefix-wrap">
                        <span class="input-prefix">Rp</span>
                        <input
                            type="number"
                            id="uangBayar"
                            name="uang_bayar"
                            class="input"
                            min="0"
                            step="500"
                            inputmode="numeric"
                            placeholder="0"
                        >
                    </div>
                    <p class="help-text" id="exitCashHint">Masukkan nominal uang yang diterima.</p>
                    <div class="change-preview" id="changePreview">
                        <span>Kembalian</span>
                        <strong id="changeValue">Rp 0</strong>
                    </div>
                </div>
            </div>

            <div class="modal-foot">
                <button type="button" class="btn btn-outline" data-modal-close>Batal</button>
                <button type="submit" class="btn btn-primary" id="exitSubmit" disabled>
                    <?= icon('check', 16) ?> Konfirmasi Bayar
                </button>
            </div>
        </form>
    </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
