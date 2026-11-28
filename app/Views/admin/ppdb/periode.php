<?php
ob_start();
/**
 * Pengaturan Periode PPDB: tahun ajaran penerimaan, tanggal buka/tutup, status.
 *
 * @var array $settings
 * @var string $academicYear
 * @var array $counts
 * @var string $csrf
 */
?>
<div class="page-head">
    <div class="page-title">
        <h1>
            <span class="page-title-icon">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
            </span>
            Periode Pendaftaran
        </h1>
        <p>Status buka/tutup, tanggal, dan tahun ajaran penerimaan siswa baru.</p>
    </div>
    <div class="page-actions">
        <a href="/ppdb" target="_blank" class="btn btn-emerald">Lihat Halaman Publik</a>
    </div>
</div>

<div class="split-2">
    <div class="settings-card">
        <h2>Status &amp; Tanggal</h2>
        <form method="post" action="/admin/ppdb/periode">
            <input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8') ?>">
            <div class="field">
                <label class="field-label">Status Pendaftaran</label>
                <select name="ppdb_active" class="form-control">
                    <option value="1" <?= $settings['ppdb_active'] === '1' ? 'selected' : '' ?>>Dibuka</option>
                    <option value="0" <?= $settings['ppdb_active'] !== '1' ? 'selected' : '' ?>>Ditutup</option>
                </select>
            </div>
            <div class="field">
                <label class="field-label">Tahun Ajaran Penerimaan (4 digit)</label>
                <input type="text" name="ppdb_year" class="form-control" value="<?= htmlspecialchars((string)$settings['ppdb_year'], ENT_QUOTES, 'UTF-8') ?>" maxlength="4" placeholder="<?= date('Y') ?>">
            </div>
            <div class="grid-2" style="margin-bottom:14px;">
                <div class="field" style="margin-bottom:0;">
                    <label class="field-label">Tanggal Buka</label>
                    <input type="date" name="ppdb_start" class="form-control" value="<?= htmlspecialchars((string)$settings['ppdb_start'], ENT_QUOTES, 'UTF-8') ?>">
                </div>
                <div class="field" style="margin-bottom:0;">
                    <label class="field-label">Tanggal Tutup</label>
                    <input type="date" name="ppdb_end" class="form-control" value="<?= htmlspecialchars((string)$settings['ppdb_end'], ENT_QUOTES, 'UTF-8') ?>">
                </div>
            </div>
            <button type="submit" class="btn btn-primary">Simpan Periode</button>
        </form>
    </div>

    <div class="settings-card">
        <h2>Ringkasan</h2>
        <table style="width:100%;font-size:13.5px;">
            <tbody>
                <tr><td style="padding:7px 0;color:var(--ink-500);width:55%;">Tahun ajaran aktif (kelas)</td><td style="padding:7px 0;text-align:right;"><b><?= htmlspecialchars($academicYear !== '' ? $academicYear : '-', ENT_QUOTES, 'UTF-8') ?></b></td></tr>
                <tr><td style="padding:7px 0;color:var(--ink-500);">Menunggu verifikasi</td><td style="padding:7px 0;text-align:right;"><b><?= (int)$counts['pending'] ?></b></td></tr>
                <tr><td style="padding:7px 0;color:var(--ink-500);">Terverifikasi</td><td style="padding:7px 0;text-align:right;"><b><?= (int)$counts['verified'] ?></b></td></tr>
                <tr><td style="padding:7px 0;color:var(--ink-500);">Diterima</td><td style="padding:7px 0;text-align:right;"><b style="color:#047857;"><?= (int)$counts['accepted'] ?></b></td></tr>
                <tr><td style="padding:7px 0;color:var(--ink-500);">Ditolak</td><td style="padding:7px 0;text-align:right;"><b style="color:#b42318;"><?= (int)$counts['rejected'] ?></b></td></tr>
            </tbody>
        </table>
        <a href="/admin/ppdb/dashboard" class="btn btn-secondary" style="margin-top:14px;">Dashboard PPDB</a>
    </div>
</div>

<?php
$content = ob_get_clean();
$activeMenu = 'ppdb_periode';
require dirname(__DIR__, 2) . '/layouts/admin.php';
