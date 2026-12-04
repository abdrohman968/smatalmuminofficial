<?php
ob_start();
/**
 * @var array $settings
 * @var string $csrf
 */

use App\Core\SchoolProfile;

$logo = SchoolProfile::versionedMediaUrl((string)($settings['logo_path'] ?? ''));
$favicon = SchoolProfile::versionedMediaUrl((string)($settings['favicon_path'] ?? ''));
$theme = (string)($settings['theme_color'] ?? '#2D5C44');
$maintenance = (string)($settings['maintenance_mode'] ?? '0') === '1';
?>
<div class="page-head">
    <div class="page-title">
        <h1>
            <span class="page-title-icon">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1 0 2.83 2 2 0 0 1-2.83 0l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-2 2 2 2 0 0 1-2-2v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83 0 2 2 0 0 1 0-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1-2-2 2 2 0 0 1 2-2h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 0-2.83 2 2 0 0 1 2.83 0l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 2-2 2 2 0 0 1 2 2v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 0 2 2 0 0 1 0 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 2 2 2 2 0 0 1-2 2h-.09a1.65 1.65 0 0 0-1.51 1z"/></svg>
            </span>
            Pengaturan Sistem
        </h1>
        <p>Kelola identitas sekolah, branding aplikasi, dan status operasional sistem.</p>
    </div>
    <div class="page-actions">
        <a href="/admin/konten/profil" class="btn btn-outline">Profil Sekolah</a>
    </div>
</div>


<form method="post" action="/admin/settings" enctype="multipart/form-data" class="settings-page">
    <input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8') ?>">

    <div class="split-2 split-even">
        <div style="display:grid;gap:20px;align-content:start;">
            <section class="settings-card">
                <h2>Identitas &amp; Branding</h2>
                <div class="field">
                    <label class="field-label" for="school_name">Nama Sekolah</label>
                    <input type="text" id="school_name" name="school_name" required maxlength="160" class="form-control" value="<?= htmlspecialchars((string)($settings['school_name'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                </div>
                <div class="field">
                    <label class="field-label" for="app_name">Nama Aplikasi</label>
                    <input type="text" id="app_name" name="app_name" required maxlength="120" class="form-control" value="<?= htmlspecialchars((string)($settings['app_name'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                </div>
                <div class="field">
                    <label class="field-label" for="academic_year_active">Tahun Ajaran Aktif</label>
                    <input type="text" id="academic_year_active" name="academic_year_active" maxlength="20" class="form-control" placeholder="2026/2027" value="<?= htmlspecialchars((string)($settings['academic_year_active'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                </div>
                <div class="field">
                    <label class="field-label" for="logo">Logo Sekolah</label>
                    <div class="upload-row">
                        <label class="file-btn">
                            Pilih Logo
                            <input type="file" id="logo" name="logo" accept="image/*">
                        </label>
                        <?php if ($logo !== ''): ?>
                            <img src="<?= htmlspecialchars($logo, ENT_QUOTES, 'UTF-8') ?>" alt="Logo" style="height:42px;width:42px;object-fit:contain;border:1px solid var(--border);border-radius:10px;padding:4px;background:#fff;">
                        <?php else: ?>
                            <span class="file-name">Belum ada logo</span>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="field mb-0">
                    <label class="field-label" for="favicon">Favicon</label>
                    <div class="upload-row">
                        <label class="file-btn">
                            Pilih Favicon
                            <input type="file" id="favicon" name="favicon" accept="image/*">
                        </label>
                        <?php if ($favicon !== ''): ?>
                            <img src="<?= htmlspecialchars($favicon, ENT_QUOTES, 'UTF-8') ?>" alt="Favicon" style="height:28px;width:28px;object-fit:contain;border:1px solid var(--border);border-radius:8px;padding:2px;background:#fff;">
                        <?php else: ?>
                            <span class="file-name">Belum ada favicon</span>
                        <?php endif; ?>
                    </div>
                </div>
            </section>
        </div>

        <div style="display:grid;gap:20px;align-content:start;">
            <section class="settings-card">
                <h2>Kontak Admin</h2>
                <div class="field">
                    <label class="field-label" for="admin_name">Nama Admin</label>
                    <input type="text" id="admin_name" name="admin_name" maxlength="120" class="form-control" placeholder="Administrator Sekolah" value="<?= htmlspecialchars((string)($settings['admin_name'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                </div>
                <div class="field mb-0">
                    <label class="field-label" for="admin_whatsapp">Nomor WhatsApp Admin</label>
                    <input type="tel" id="admin_whatsapp" name="admin_whatsapp" maxlength="20" class="form-control" placeholder="081234567890" value="<?= htmlspecialchars((string)($settings['admin_whatsapp'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                </div>
            </section>

            <section class="settings-card">
                <h2>Status Sistem</h2>
                <div class="toggle-row" style="background:var(--warning-bg);border:1px solid #fdecc0;border-radius:12px;padding:14px 16px;">
                    <span>
                        <strong style="display:block;color:var(--ink-800);">Mode Maintenance</strong>
                    </span>
                    <label class="switch">
                        <input type="checkbox" name="maintenance_mode" value="1" <?= $maintenance ? 'checked' : '' ?>>
                        <span class="track"></span>
                    </label>
                </div>
                <div class="toggle-row" style="border:1px solid var(--border);border-radius:12px;padding:14px 16px;">
                    <span>
                        <strong style="display:block;color:var(--ink-800);">Cadangkan Database</strong>
                    </span>
                    <button type="submit" form="settings-backup-form" class="btn btn-secondary">Download .SQL</button>
                </div>
            </section>

            <section class="settings-card">
                <h2>Tema Visual</h2>
                <div class="color-row">
                    <span class="color-swatch" style="background:<?= htmlspecialchars($theme, ENT_QUOTES, 'UTF-8') ?>;">
                        <input type="color" name="theme_color" id="themeColor" value="<?= htmlspecialchars($theme, ENT_QUOTES, 'UTF-8') ?>" aria-label="Warna tema">
                    </span>
                    <input type="text" id="themeHex" class="form-control mono" value="<?= htmlspecialchars($theme, ENT_QUOTES, 'UTF-8') ?>" maxlength="7" readonly style="max-width:140px;text-transform:uppercase;">
                </div>
            </section>
        </div>
    </div>

    <div class="flex justify-end items-center gap-2" style="background:#fff;border:1px solid var(--border);border-radius:14px;padding:14px 18px;margin-top:20px;">
        <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
    </div>
</form>

<form id="settings-backup-form" method="post" action="/admin/settings/backup" style="display:none;">
    <input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8') ?>">
</form>

<script nonce="<?= \App\Core\Csp::nonce() ?>">
(function () {
    var color = document.getElementById('themeColor');
    var hex = document.getElementById('themeHex');
    if (!color || !hex) return;
    color.addEventListener('input', function () {
        hex.value = color.value.toUpperCase();
        document.documentElement.style.setProperty('--brand-900', color.value);
    });
})();
</script>

<?php
$content = ob_get_clean();
$activeMenu = 'settings';
require dirname(__DIR__) . '/layouts/admin.php';