<?php
ob_start();
/**
 * Detail pesan kontak.
 *
 * @var array $message
 * @var string $csrf
 */

$e = static fn($value): string => htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
$fmtDate = static function (?string $value): string {
    $value = trim((string)$value);
    if ($value === '' || str_starts_with($value, '0000-00-00')) {
        return '&mdash;';
    }
    $ts = strtotime($value);

    return $ts !== false ? date('d M Y, H:i', $ts) : $e($value);
};
$status = (string)($message['status'] ?? 'new');
$email = trim((string)($message['email'] ?? ''));
?>

<div class="page-head">
    <div class="page-title">
        <h1><?= $e((string)$message['subject']) ?></h1>
        <p>Dari <?= $e((string)$message['name']) ?> &middot; diterima <?= $fmtDate((string)$message['created_at']) ?></p>
    </div>
    <div class="page-actions">
        <a href="/admin/konten/pesan" class="btn btn-outline">Kembali</a>
        <?php if ($email !== ''): ?>
            <a href="mailto:<?= $e($email) ?>?subject=<?= $e(rawurlencode('Balasan: ' . (string)$message['subject'])) ?>" class="btn btn-primary">Balas lewat email</a>
        <?php endif; ?>
    </div>
</div>

<div class="grid-2">
    <div class="form-card">
        <div class="form-section">
            <div class="section-head">
                <h2>Isi pesan</h2>
            </div>
            <p style="white-space:pre-line;font-size:14px;line-height:1.7;color:var(--ink-800);"><?= $e((string)$message['message']) ?></p>
        </div>
    </div>

    <div>
        <div class="form-card">
            <div class="form-section">
                <div class="section-head">
                    <h2>Data pengirim</h2>
                </div>
                <dl style="display:grid;gap:10px;margin:0;font-size:13px;">
                    <div style="display:flex;justify-content:space-between;gap:12px;">
                        <dt style="color:var(--ink-500);">Nama</dt>
                        <dd style="margin:0;font-weight:600;"><?= $e((string)$message['name']) ?></dd>
                    </div>
                    <div style="display:flex;justify-content:space-between;gap:12px;">
                        <dt style="color:var(--ink-500);">Email</dt>
                        <dd style="margin:0;font-weight:600;word-break:break-all;"><?= $email !== '' ? $e($email) : '-' ?></dd>
                    </div>
                    <div style="display:flex;justify-content:space-between;gap:12px;">
                        <dt style="color:var(--ink-500);">Telepon</dt>
                        <dd style="margin:0;font-weight:600;"><?= trim((string)($message['phone'] ?? '')) !== '' ? $e((string)$message['phone']) : '-' ?></dd>
                    </div>
                    <div style="display:flex;justify-content:space-between;gap:12px;">
                        <dt style="color:var(--ink-500);">Status</dt>
                        <dd style="margin:0;font-weight:600;">
                            <?= $status === 'new' ? 'Baru' : ($status === 'archived' ? 'Arsip' : 'Dibaca') ?>
                        </dd>
                    </div>
                    <div style="display:flex;justify-content:space-between;gap:12px;">
                        <dt style="color:var(--ink-500);">Alamat IP</dt>
                        <dd style="margin:0;font-weight:600;"><?= $e((string)($message['ip_address'] ?? '-')) ?></dd>
                    </div>
                    <?php if (trim((string)($message['read_at'] ?? '')) !== ''): ?>
                        <div style="display:flex;justify-content:space-between;gap:12px;">
                            <dt style="color:var(--ink-500);">Dibaca pada</dt>
                            <dd style="margin:0;font-weight:600;"><?= $fmtDate((string)$message['read_at']) ?></dd>
                        </div>
                    <?php endif; ?>
                </dl>
            </div>
        </div>

        <div class="form-card">
            <div class="form-section">
                <div class="section-head">
                    <h2>Tindakan</h2>
                </div>
                <form method="post" action="/admin/konten/pesan/<?= (int)$message['id'] ?>/status" style="margin-bottom:12px;">
                    <input type="hidden" name="_csrf" value="<?= $e($csrf) ?>">
                    <div class="field">
                        <label class="field-label" for="messageStatus">Ubah status</label>
                        <select id="messageStatus" name="status" class="form-control">
                            <option value="new" <?= $status === 'new' ? 'selected' : '' ?>>Baru</option>
                            <option value="read" <?= $status === 'read' ? 'selected' : '' ?>>Dibaca</option>
                            <option value="archived" <?= $status === 'archived' ? 'selected' : '' ?>>Arsip</option>
                        </select>
                    </div>
                    <button type="submit" class="btn btn-outline btn-block">Simpan status</button>
                </form>

                <form method="post" action="/admin/konten/pesan/<?= (int)$message['id'] ?>/delete"
                      data-confirm="Hapus pesan ini secara permanen?"
                      data-confirm-title="Hapus pesan?"
                      data-confirm-ok="Ya, hapus">
                    <input type="hidden" name="_csrf" value="<?= $e($csrf) ?>">
                    <button type="submit" class="btn btn-soft-danger btn-block">Hapus pesan</button>
                </form>
            </div>
        </div>
    </div>
</div>

<?php
$content = ob_get_clean();
$activeMenu = 'content_messages';
require dirname(__DIR__, 3) . '/layouts/admin.php';
