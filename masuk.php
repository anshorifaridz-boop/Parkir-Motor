<?php
require_once __DIR__ . '/includes/functions.php';

$page = 'masuk';
$title = 'Motor Masuk';
$subtitle = 'Catat kendaraan yang baru memasuki area parkir';

$errors = [];
$old = [
    'plat_nomor' => '',
    'nama_pemilik' => '',
    'jenis_motor' => '',
    'jam_masuk' => date('Y-m-d\TH:i'),
];

$kapasitas = max(1, (int) setting('kapasitas', '50'));
$jumlahAktif = (int) $pdo->query("SELECT COUNT(*) FROM parkir WHERE status = 'masih_parkir'")->fetchColumn();
$penuh = $jumlahAktif >= $kapasitas;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $old['plat_nomor'] = normalisasi_plat($_POST['plat_nomor'] ?? '');
    $old['nama_pemilik'] = trim($_POST['nama_pemilik'] ?? '');
    $old['jenis_motor'] = trim($_POST['jenis_motor'] ?? '');
    $old['jam_masuk'] = trim($_POST['jam_masuk'] ?? '');

    if ($old['jam_masuk'] === '') {
        $old['jam_masuk'] = date('Y-m-d\TH:i');
    }

    if ($old['plat_nomor'] === '') {
        $errors['plat_nomor'] = 'Plat nomor wajib diisi.';
    } elseif (mb_strlen($old['plat_nomor']) < 3 || mb_strlen($old['plat_nomor']) > 15) {
        $errors['plat_nomor'] = 'Plat nomor harus 3 sampai 15 karakter.';
    }

    if ($old['nama_pemilik'] === '') {
        $errors['nama_pemilik'] = 'Nama pemilik wajib diisi.';
    } elseif (mb_strlen($old['nama_pemilik']) > 100) {
        $errors['nama_pemilik'] = 'Nama pemilik maksimal 100 karakter.';
    }

    if ($old['jenis_motor'] === '') {
        $errors['jenis_motor'] = 'Jenis motor wajib diisi.';
    } elseif (mb_strlen($old['jenis_motor']) > 50) {
        $errors['jenis_motor'] = 'Jenis motor maksimal 50 karakter.';
    }

    $jamMasukDate = DateTimeImmutable::createFromFormat('Y-m-d\TH:i', $old['jam_masuk']);
    if ($jamMasukDate === false) {
        $errors['jam_masuk'] = 'Format jam masuk tidak valid.';
        $jamMasukDate = null;
    } elseif ($jamMasukDate > new DateTimeImmutable('+5 minutes')) {
        $errors['jam_masuk'] = 'Jam masuk tidak boleh melebihi waktu sekarang.';
    }

    if ($penuh) {
        $errors['umum'] = 'Kapasitas parkir sudah penuh. Silakan proses kendaraan keluar terlebih dahulu.';
    }

    if ($errors === [] && $jamMasukDate !== null) {
        $stmt = $pdo->prepare(
            "SELECT COUNT(*) FROM parkir
             WHERE status = 'masih_parkir' AND REPLACE(plat_nomor, ' ', '') = REPLACE(?, ' ', '')"
        );
        $stmt->execute([$old['plat_nomor']]);

        if ((int) $stmt->fetchColumn() > 0) {
            $errors['plat_nomor'] = 'Motor dengan plat nomor ini masih tercatat parkir.';
        }
    }

    if ($errors === [] && $jamMasukDate !== null) {
        $stmt = $pdo->prepare(
            'INSERT INTO parkir (kode_tiket, plat_nomor, nama_pemilik, jenis_motor, jam_masuk, status)
             VALUES (?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            buat_kode_tiket($pdo),
            $old['plat_nomor'],
            $old['nama_pemilik'],
            $old['jenis_motor'],
            $jamMasukDate->format('Y-m-d H:i:s'),
            'masih_parkir',
        ]);

        $id = (int) $pdo->lastInsertId();
        flash('success', 'Motor ' . $old['plat_nomor'] . ' berhasil dicatat masuk.');
        redirect('tiket.php?id=' . $id);
    }

    if (isset($errors['umum'])) {
        flash('error', $errors['umum']);
    }
}

$aktifTerakhir = $pdo->query(
    "SELECT * FROM parkir WHERE status = 'masih_parkir' ORDER BY jam_masuk DESC LIMIT 4"
)->fetchAll();

require __DIR__ . '/includes/header.php';
?>

<div class="form-layout">
    <div class="card">
        <div class="card-head bordered">
            <div>
                <h3 class="card-title">Formulir Kendaraan Masuk</h3>
                <p class="card-subtitle">Lengkapi data motor, jam masuk tercatat otomatis</p>
            </div>
            <span class="badge <?= $penuh ? 'badge-masuk' : 'badge-keluar' ?>"><?= $penuh ? 'Kapasitas penuh' : $jumlahAktif . ' / ' . $kapasitas . ' terisi' ?></span>
        </div>
        <form method="post" class="card-body">
            <?= csrf_field() ?>

            <div class="form-grid">
                <div class="form-row-2">
                    <div class="field">
                        <label for="plat_nomor">Plat Nomor</label>
                        <div class="input-icon-wrap">
                            <span class="input-icon"><?= icon('motor', 17) ?></span>
                            <input
                                type="text"
                                id="plat_nomor"
                                name="plat_nomor"
                                class="input <?= isset($errors['plat_nomor']) ? 'is-invalid' : '' ?>"
                                value="<?= e($old['plat_nomor']) ?>"
                                placeholder="Contoh: B 1234 ABC"
                                maxlength="15"
                                autocomplete="off"
                                data-plate-input
                                autofocus
                                required
                            >
                        </div>
                        <?php if (isset($errors['plat_nomor'])): ?>
                            <p class="error-text"><?= e($errors['plat_nomor']) ?></p>
                        <?php else: ?>
                            <p class="help-text">Gunakan format plat tanpa tanda baca tambahan.</p>
                        <?php endif; ?>
                    </div>

                    <div class="field">
                        <label for="nama_pemilik">Nama Pemilik</label>
                        <div class="input-icon-wrap">
                            <span class="input-icon"><?= icon('user', 17) ?></span>
                            <input
                                type="text"
                                id="nama_pemilik"
                                name="nama_pemilik"
                                class="input <?= isset($errors['nama_pemilik']) ? 'is-invalid' : '' ?>"
                                value="<?= e($old['nama_pemilik']) ?>"
                                placeholder="Nama lengkap pemilik"
                                maxlength="100"
                                autocomplete="off"
                                required
                            >
                        </div>
                        <?php if (isset($errors['nama_pemilik'])): ?>
                            <p class="error-text"><?= e($errors['nama_pemilik']) ?></p>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="form-row-2">
                    <div class="field">
                        <label for="jenis_motor">Jenis Motor</label>
                        <div class="input-icon-wrap">
                            <span class="input-icon"><?= icon('parking', 17) ?></span>
                            <input
                                type="text"
                                id="jenis_motor"
                                name="jenis_motor"
                                class="input <?= isset($errors['jenis_motor']) ? 'is-invalid' : '' ?>"
                                value="<?= e($old['jenis_motor']) ?>"
                                placeholder="Contoh: Honda Beat"
                                maxlength="50"
                                list="jenisMotorList"
                                autocomplete="off"
                                required
                            >
                            <datalist id="jenisMotorList">
                                <?php foreach (jenis_motor_options() as $jenis): ?>
                                    <option value="<?= e($jenis) ?>"></option>
                                <?php endforeach; ?>
                            </datalist>
                        </div>
                        <?php if (isset($errors['jenis_motor'])): ?>
                            <p class="error-text"><?= e($errors['jenis_motor']) ?></p>
                        <?php else: ?>
                            <p class="help-text">Pilih dari daftar atau ketik manual.</p>
                        <?php endif; ?>
                    </div>

                    <div class="field">
                        <label for="jam_masuk">Jam Masuk</label>
                        <div class="input-icon-wrap">
                            <span class="input-icon"><?= icon('calendar', 17) ?></span>
                            <input
                                type="datetime-local"
                                id="jam_masuk"
                                name="jam_masuk"
                                class="input <?= isset($errors['jam_masuk']) ? 'is-invalid' : '' ?>"
                                value="<?= e($old['jam_masuk']) ?>"
                                required
                            >
                        </div>
                        <?php if (isset($errors['jam_masuk'])): ?>
                            <p class="error-text"><?= e($errors['jam_masuk']) ?></p>
                        <?php else: ?>
                            <p class="help-text">Ubah jika petugas lupa mencatat sebelumnya.</p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <div class="form-actions">
                <a href="index.php" class="btn btn-outline">Batal</a>
                <button type="submit" class="btn btn-primary" <?= $penuh ? 'disabled' : '' ?>>
                    <?= icon('check', 17) ?> Simpan &amp; Cetak Tiket
                </button>
            </div>
        </form>
    </div>

    <div class="side-stack">
        <div class="card">
            <div class="card-head">
                <div>
                    <h3 class="card-title">Informasi Tarif</h3>
                    <p class="card-subtitle">Biaya dihitung saat kendaraan keluar</p>
                </div>
            </div>
            <div class="card-body">
                <div class="info-list">
                    <div class="info-row">
                        <span class="info-icon"><?= icon('timer', 16) ?></span>
                        <div>
                            <strong>Jam pertama <?= rupiah(setting('tarif_awal', '2000')) ?></strong>
                            <small>Berlaku untuk durasi 1 menit sampai 60 menit.</small>
                        </div>
                    </div>
                    <div class="info-row">
                        <span class="info-icon"><?= icon('coins', 16) ?></span>
                        <div>
                            <strong>Jam berikutnya <?= rupiah(setting('tarif_per_jam', '1000')) ?> / jam</strong>
                            <small>Setiap jam berjalan dihitung penuh, termasuk kelebihan menit.</small>
                        </div>
                    </div>
                    <div class="info-row">
                        <span class="info-icon"><?= icon('receipt', 16) ?></span>
                        <div>
                            <strong>Struk otomatis</strong>
                            <small>Tiket masuk dan struk pembayaran siap dicetak.</small>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-head">
                <div>
                    <h3 class="card-title">Kendaraan Aktif</h3>
                    <p class="card-subtitle"><?= $jumlahAktif ?> motor sedang parkir</p>
                </div>
                <a href="keluar.php" class="link-more">Semua</a>
            </div>
            <div class="card-body">
                <?php if ($aktifTerakhir === []): ?>
                    <p class="text-muted" style="font-size:12px;margin:0">Belum ada kendaraan di area parkir.</p>
                <?php else: ?>
                    <div class="mini-list">
                        <?php foreach ($aktifTerakhir as $row): ?>
                            <div class="mini-item">
                                <span class="mini-icon"><?= icon('motor', 16) ?></span>
                                <div>
                                    <strong><?= e($row['plat_nomor']) ?></strong>
                                    <small><?= e($row['nama_pemilik']) ?></small>
                                </div>
                                <span class="mini-time" data-duration-since="<?= e($row['jam_masuk']) ?>"><?= e(format_durasi(hitung_durasi($row['jam_masuk'], date('Y-m-d H:i:s')))) ?></span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
