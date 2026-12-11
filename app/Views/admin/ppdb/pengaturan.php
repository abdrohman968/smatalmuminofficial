<?php
ob_start();
/**
 * Pengaturan PPDB: persyaratan dokumen formulir dan kontak notifikasi.
 *
 * @var array $docFields
 * @var array $requiredDocs
 * @var string $adminName
 * @var string $adminWhatsapp
 * @var bool $turnstileRequired
 * @var bool $turnstileEnabled
 * @var string $csrf
 */
?>
<div class="page-head">
    <div class="page-title">
        <h1>
            <span class="page-title-icon">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1 0 2.83 2 2 0 0 1-2.83 0l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-2 2 2 2 0 0 1-2-2v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83 0 2 2 0 0 1 0-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1-2-2 2 2 0 0 1 2-2h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 0-2.83 2 2 0 0 1 2.83 0l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 2-2 2 2 0 0 1 2 2v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 0 2 2 0 0 1 0 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 2 2 2 2 0 0 1-2 2h-.09a1.65 1.65 0 0 0-1.51 1z"/></svg>
            </span>
            Pengaturan PPDB
        </h1>
        <p>Persyaratan dokumen formulir pendaftaran dan kontak pemberitahuan hasil.</p>
    </div>
    <div class="page-actions">
        <a href="/ppdb/register" target="_blank" class="btn btn-emerald">Pratinjau Formulir</a>
    </div>
</div>

<?php if ($turnstileRequired && !$turnstileEnabled): ?>
        <div class="info-note" style="margin-bottom:18px;">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><path d="M12 16v-4M12 8h.01"/></svg>
        <div>Turnstile belum dikonfigurasi. Isi <code>TURNSTILE_SITE_KEY</code> dan <code>TURNSTILE_SECRET_KEY</code> di <code>.env</code> sebelum produksi.</div>
    </div>
<?php endif; ?>

<div class="split-2">
    <div class="settings-card">
        <h2>Persyaratan Dokumen</h2>
        <form method="post" action="/admin/ppdb/pengaturan">
            <input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8') ?>">
            <div style="display:grid;gap:10px;margin-bottom:6px;">
                <?php foreach ($docFields as $field => $label): ?>
                    <label style="display:flex;align-items:center;gap:10px;font-size:13.5px;cursor:pointer;">
                        <input type="checkbox" name="doc_required_<?= $field ?>" value="1" <?= !empty($requiredDocs[$field]) ? 'checked' : '' ?> style="width:17px;height:17px;accent-color:#2D5C44;flex:0 0 auto;">
                        <?= htmlspecialchars($label, ENT_QUOTES, 'UTF-8') ?>
                    </label>
                <?php endforeach; ?>
            </div>

            <h2 style="margin:20px 0 10px;">Notifikasi Hasil</h2>
            <div class="field">
                <label class="field-label">Nama Petugas (tampil pada sapaan WhatsApp)</label>
                <input type="text" class="form-control" value="<?= htmlspecialchars($adminName, ENT_QUOTES, 'UTF-8') ?>" disabled>
            </div>
            <div class="field">
                <label class="field-label">Nomor WhatsApp Admin</label>
                <input type="text" name="admin_whatsapp" class="form-control" value="<?= htmlspecialchars($adminWhatsapp, ENT_QUOTES, 'UTF-8') ?>" maxlength="30" placeholder="08xx / 62xx">
            </div>
            <button type="submit" class="btn btn-primary">Simpan Pengaturan</button>
        </form>
    </div>

    <div class="settings-card">
        <h2>Tautan Terkait</h2>
        <table style="width:100%;font-size:13.5px;">
            <tbody>
                <tr><td style="padding:7px 0;color:var(--ink-500);width:45%;">Halaman info PPDB</td><td style="padding:7px 0;"><a href="/ppdb" target="_blank">/ppdb</a></td></tr>
                <tr><td style="padding:7px 0;color:var(--ink-500);">Formulir pendaftaran</td><td style="padding:7px 0;"><a href="/ppdb/register" target="_blank">/ppdb/register</a></td></tr>
                <tr><td style="padding:7px 0;color:var(--ink-500);">Cek status (publik)</td><td style="padding:7px 0;"><a href="/ppdb/check" target="_blank">/ppdb/check</a></td></tr>
            </tbody>
        </table>
    </div>
</div>

<?php
$content = ob_get_clean();
$activeMenu = 'ppdb_pengaturan';
require dirname(__DIR__, 2) . '/layouts/admin.php';
