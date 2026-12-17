<?php
require_once __DIR__ . '/includes/functions.php';

$page = 'pengaturan';
$title = 'Pengaturan';
$subtitle = 'Atur informasi lokasi dan tarif parkir';

$errors = [];
$form = [
    'nama_lokasi' => setting('nama_lokasi', 'Parkir Motor'),
    'alamat_lokasi' => setting('alamat_lokasi', ''),
    'kapasitas' => setting('kapasitas', '50'),
    'tarif_awal' => setting('tarif_awal', '2000'),
    'tarif_per_jam' => setting('tarif_per_jam', '1000'),
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    foreach ($form as $key => $value) {
        $form[$key] = trim((string) ($_POST[$key] ?? ''));
    }

    if ($form['nama_lokasi'] === '') {
        $errors['nama_lokasi'] = 'Nama lokasi wajib diisi.';
    } elseif (mb_strlen($form['nama_lokasi']) > 100) {
        $errors['nama_lokasi'] = 'Nama lokasi maksimal 100 karakter.';
    }

    if (mb_strlen($form['alamat_lokasi']) > 255) {
        $errors['alamat_lokasi'] = 'Alamat maksimal 255 karakter.';
    }

    if ($form['kapasitas'] === '' || !ctype_digit($form['kapasitas']) || (int) $form['kapasitas'] < 1) {
        $errors['kapasitas'] = 'Kapasitas harus berupa angka minimal 1.';
    } elseif ((int) $form['kapasitas'] > 9999) {
        $errors['kapasitas'] = 'Kapasitas maksimal 9.999 kendaraan.';
    }

    if ($form['tarif_awal'] === '' || !ctype_digit($form['tarif_awal'])) {
        $errors['tarif_awal'] = 'Tarif jam pertama harus berupa angka.';
    }

    if ($form['tarif_per_jam'] === '' || !ctype_digit($form['tarif_per_jam'])) {
        $errors['tarif_per_jam'] = 'Tarif per jam harus berupa angka.';
    }

    if ($errors === []) {
        simpan_pengaturan([
            'nama_lokasi' => $form['nama_lokasi'],
            'alamat_lokasi' => $form['alamat_lokasi'],
            'kapasitas' => $form['kapasitas'],
            'tarif_awal' => $form['tarif_awal'],
            'tarif_per_jam' => $form['tarif_per_jam'],
        ]);

        flash('success', 'Pengaturan parkir berhasil diperbarui.');
        redirect('pengaturan.php');
    }
}

$aktif = (int) $pdo->query("SELECT COUNT(*) FROM parkir WHERE status = 'masih_parkir'")->fetchColumn();
$kapasitas = max(1, (int) $form['kapasitas']);
$persen = min(100, (int) round(($aktif / $kapasitas) * 100));
$pendapatanHariIni = (int) $pdo->query(
    "SELECT COALESCE(SUM(biaya), 0) FROM parkir WHERE status = 'sudah_keluar' AND DATE(jam_keluar) = CURDATE()"
)->fetchColumn();

require __DIR__ . '/includes/header.php';
?>

<div class="settings-layout">
    <div class="card">
        <div class="card-head bordered">
            <div>
                <h3 class="card-title">Informasi &amp; Tarif Parkir</h3>
                <p class="card-subtitle">Perubahan tarif berlaku untuk transaksi berikutnya</p>
            </div>
            <?= icon('settings', 20) ?>
        </div>
        <form method="post" class="card-body">
            <?= csrf_field() ?>

            <div class="form-grid">
                <div class="form-row-2">
                    <div class="field">
                        <label for="nama_lokasi">Nama Lokasi</label>
                        <input
                            type="text"
                            id="nama_lokasi"
                            name="nama_lokasi"
                            class="input <?= isset($errors['nama_lokasi']) ? 'is-invalid' : '' ?>"
                            value="<?= e($form['nama_lokasi']) ?>"
                            maxlength="100"
                            required
                        >
                        <?php if (isset($errors['nama_lokasi'])): ?>
                            <p class="error-text"><?= e($errors['nama_lokasi']) ?></p>
                        <?php endif; ?>
                    </div>

                    <div class="field">
                        <label for="kapasitas">Kapasitas Parkir</label>
                        <input
                            type="number"
                            id="kapasitas"
                            name="kapasitas"
                            class="input <?= isset($errors['kapasitas']) ? 'is-invalid' : '' ?>"
                            value="<?= e($form['kapasitas']) ?>"
                            min="1"
                            max="9999"
                            required
                        >
                        <?php if (isset($errors['kapasitas'])): ?>
                            <p class="error-text"><?= e($errors['kapasitas']) ?></p>
                        <?php else: ?>
                            <p class="help-text">Jumlah maksimal motor yang dapat ditampung.</p>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="field">
                    <label for="alamat_lokasi">Alamat Lokasi</label>
                    <input
                        type="text"
                        id="alamat_lokasi"
                        name="alamat_lokasi"
                        class="input <?= isset($errors['alamat_lokasi']) ? 'is-invalid' : '' ?>"
                        value="<?= e($form['alamat_lokasi']) ?>"
                        maxlength="255"
                        placeholder="Alamat lengkap lokasi parkir"
                    >
                    <?php if (isset($errors['alamat_lokasi'])): ?>
                        <p class="error-text"><?= e($errors['alamat_lokasi']) ?></p>
                    <?php endif; ?>
                </div>

                <div class="form-row-2">
                    <div class="field">
                        <label for="tarif_awal">Tarif Jam Pertama</label>
                        <div class="input-prefix-wrap">
                            <span class="input-prefix">Rp</span>
                            <input
                                type="number"
                                id="tarif_awal"
                                name="tarif_awal"
                                class="input <?= isset($errors['tarif_awal']) ? 'is-invalid' : '' ?>"
                                value="<?= e($form['tarif_awal']) ?>"
                                min="0"
                                step="500"
                                required
                            >
                        </div>
                        <?php if (isset($errors['tarif_awal'])): ?>
                            <p class="error-text"><?= e($errors['tarif_awal']) ?></p>
                        <?php else: ?>
                            <p class="help-text">Berlaku untuk 60 menit pertama.</p>
                        <?php endif; ?>
                    </div>

                    <div class="field">
                        <label for="tarif_per_jam">Tarif Per Jam Berikutnya</label>
                        <div class="input-prefix-wrap">
                            <span class="input-prefix">Rp</span>
                            <input
                                type="number"
                                id="tarif_per_jam"
                                name="tarif_per_jam"
                                class="input <?= isset($errors['tarif_per_jam']) ? 'is-invalid' : '' ?>"
                                value="<?= e($form['tarif_per_jam']) ?>"
                                min="0"
                                step="500"
                                required
                            >
                        </div>
                        <?php if (isset($errors['tarif_per_jam'])): ?>
                            <p class="error-text"><?= e($errors['tarif_per_jam']) ?></p>
                        <?php else: ?>
                            <p class="help-text">Dihitung setiap kelipatan jam berjalan.</p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <div class="form-actions">
                <a href="pengaturan.php" class="btn btn-outline">Batalkan Perubahan</a>
                <button type="submit" class="btn btn-primary"><?= icon('check', 17) ?> Simpan Pengaturan</button>
            </div>
        </form>
    </div>

    <div class="side-stack">
        <div class="card sim-card" id="simCard" data-tarif-awal="<?= (int) $form['tarif_awal'] ?>" data-tarif-per-jam="<?= (int) $form['tarif_per_jam'] ?>">
            <div class="card-head">
                <div>
                    <h3 class="card-title">Simulasi Biaya</h3>
                    <p class="card-subtitle">Perkiraan biaya berdasarkan tarif saat ini</p>
                </div>
            </div>
            <div class="card-body">
                <div class="sim-hours">
                    <label for="simJam">Lama parkir</label>
                    <input type="number" id="simJam" class="input" value="2" min="1" max="168" step="1">
                    <label>jam</label>
                </div>
                <div class="sim-result">
                    <span>Total perkiraan</span>
                    <strong id="simHasil">Rp 0</strong>
                    <small id="simRincian">—</small>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-head">
                <div>
                    <h3 class="card-title">Status Saat Ini</h3>
                    <p class="card-subtitle">Ringkasan kapasitas dan pendapatan</p>
                </div>
            </div>
            <div class="card-body">
                <div class="capacity-top">
                    <div>
                        <div class="capacity-big"><?= $aktif ?> <small>/ <?= $kapasitas ?></small></div>
                        <div class="capacity-label">Motor sedang parkir</div>
                    </div>
                    <span class="capacity-pct"><?= $persen ?>%</span>
                </div>
                <div class="progress">
                    <div class="progress-bar" style="width: <?= $persen ?>%"></div>
                </div>
                <div class="capacity-legend">
                    <span><i class="legend-dot"></i> Terisi <?= $aktif ?></span>
                    <span><i class="legend-dot empty"></i> Kosong <?= max(0, $kapasitas - $aktif) ?></span>
                </div>
                <div class="tariff-row" style="margin-top:12px">
                    <span>Pendapatan hari ini</span>
                    <strong><?= rupiah($pendapatanHariIni) ?></strong>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
