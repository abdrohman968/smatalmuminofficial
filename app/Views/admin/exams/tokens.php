<?php
ob_start();
/**
 * @var array $user
 * @var array $exam
 * @var array $tokens
 * @var string|null $newPlainToken
 * @var string $csrf
 */

// Nilai exam_tokens sudah disimpan sebagai jam Asia/Jakarta.
$formatLocal = static function (?string $value): string {
    return \App\Core\LocalTime::format($value) . ' WIB';
};
?>
<div class="page-head">
    <div class="page-title">
        <h1>Token Ujian: <?= htmlspecialchars((string)$exam['title'], ENT_QUOTES, 'UTF-8') ?></h1>
        <p>Token digunakan siswa untuk memulai sesi ujian. Token disimpan dalam bentuk hash SHA-256.</p>
    </div>
    <div class="page-actions">
        <a href="/admin/exams/<?= (int)$exam['id'] ?>/questions" class="btn btn-secondary">Bank Soal</a>
        <a href="/admin/exams" class="btn btn-secondary">Kembali</a>
    </div>
</div>

<?php if (!empty($newPlainToken)): ?>
    <div class="alert alert-success" style="align-items:flex-start;border:2px dashed #10B981;padding:20px 22px;margin-bottom:20px;">
        <div style="flex:1;min-width:min(220px,100%);">
            <div style="font-size:11px;font-weight:800;letter-spacing:.12em;text-transform:uppercase;color:#047857;">Token Baru Diterbitkan</div>
            <div class="mono" style="font-size:34px;font-weight:800;letter-spacing:.18em;color:#065F46;margin:8px 0 6px;line-height:1.1;"><?= htmlspecialchars((string)$newPlainToken, ENT_QUOTES, 'UTF-8') ?></div>
            <p style="margin:0;font-size:12.5px;line-height:1.6;color:#047857;">
                <strong>PENTING:</strong> catat dan bagikan kode 8 karakter ini kepada peserta. Token mentah hanya ditampilkan sekali dan tidak dapat dimunculkan kembali.
            </p>
        </div>
        <button type="button" class="btn btn-emerald" onclick="navigator.clipboard.writeText('<?= htmlspecialchars((string)$newPlainToken, ENT_QUOTES, 'UTF-8') ?>'); this.textContent='Tersalin!';">
            Salin Token
        </button>
    </div>
<?php endif; ?>

<div class="split-2" style="align-items:start;">
    <div class="table-card">
        <div class="table-footer" style="border-bottom:1px solid var(--border);border-top:0;padding:16px 20px;">
            <div>
                <div class="panel-title">Riwayat Token Ujian</div>
                <p class="muted" style="margin:4px 0 0;font-size:12.5px;"><?= count($tokens) ?> token terdaftar untuk ujian ini.</p>
            </div>
            <span class="badge badge-neutral"><?= count($tokens) ?> Token</span>
        </div>

        <div class="table-responsive">
            <table data-stack>
                <thead>
                    <tr>
                        <th style="width:60px;">ID</th>
                        <th>Hash Token</th>
                        <th style="width:150px;">Masa Berlaku</th>
                        <th style="width:100px;">Pemakaian</th>
                        <th style="width:105px;">Status</th>
                        <th style="width:68px;text-align:right;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($tokens)): ?>
                        <tr>
                            <td colspan="6">
                                <div class="empty-state" style="padding:44px 16px;">
                                    <span class="empty-icon">
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="8" cy="15" r="4"/><path d="m11 12 9-9M17 5l3 3M15 7l3 3"/></svg>
                                    </span>
                                    <h3>Belum Ada Token</h3>
                                    <p>Terbitkan token baru pada panel di samping untuk mengizinkan peserta masuk.</p>
                                </div>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($tokens as $token): ?>
                            <tr>
                                <td class="is-index" data-label="ID"><span class="row-index">#<?= (int)$token['id'] ?></span></td>
                                <td class="stack-lead" data-label="Hash Token">
                                    <code class="mono" style="font-size:11.5px;background:#f4f6f7;padding:3px 7px;border-radius:7px;color:var(--ink-700);" title="<?= htmlspecialchars((string)$token['token_hash'], ENT_QUOTES, 'UTF-8') ?>">
                                        <?= htmlspecialchars(mb_substr((string)$token['token_hash'], 0, 16), ENT_QUOTES, 'UTF-8') ?>…
                                    </code>
                                    <div class="cell-sub">Oleh <?= htmlspecialchars((string)$token['creator_name'], ENT_QUOTES, 'UTF-8') ?> &bull; <?= htmlspecialchars($formatLocal((string)$token['created_at']), ENT_QUOTES, 'UTF-8') ?></div>
                                </td>
                                <td class="cell-muted" data-label="Masa Berlaku">
                                    <?= $token['expires_at'] ? htmlspecialchars($formatLocal((string)$token['expires_at']), ENT_QUOTES, 'UTF-8') : 'Tidak terbatas' ?>
                                </td>
                                <td data-label="Pemakaian">
                                    <strong><?= (int)$token['usage_count'] ?></strong>
                                    <?php if ($token['usage_limit'] !== null): ?>
                                        <span class="cell-muted">/ <?= (int)$token['usage_limit'] ?></span>
                                    <?php endif; ?>
                                </td>
                                <td data-label="Status">
                                    <?php if ($token['status'] === 'active'): ?>
                                        <span class="badge badge-success">Aktif</span>
                                    <?php elseif ($token['status'] === 'revoked'): ?>
                                        <span class="badge badge-danger">Dicabut</span>
                                    <?php else: ?>
                                        <span class="badge badge-warning">Kedaluwarsa</span>
                                    <?php endif; ?>
                                </td>
                                <td class="stack-actions" data-label="Aksi">
                                    <div class="row-actions">
                                        <?php if ($token['status'] === 'active'): ?>
                                            <form method="post" action="/admin/exams/<?= (int)$exam['id'] ?>/tokens/<?= (int)$token['id'] ?>/revoke" style="margin:0;display:inline;" data-confirm="Cabut token ini? Peserta tidak dapat menggunakannya lagi." data-confirm-title="Cabut Token?" data-confirm-ok="Ya, Cabut">
                                                <input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8') ?>">
                                                <button type="submit" class="icon-link danger" data-tip="Cabut token" aria-label="Cabut token">
                                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="m5.6 5.6 12.8 12.8"/></svg>
                                                </button>
                                            </form>
                                        <?php else: ?>
                                            <span class="cell-muted">-</span>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div style="display:grid;gap:18px;align-content:start;">
        <section class="settings-card">
            <h2 style="font-size:16px;">Terbitkan Token Baru</h2>
            <p class="muted" style="margin:-10px 0 18px;font-size:12.5px;line-height:1.6;">Membuat kode token baru tanpa menonaktifkan token yang sudah ada.</p>

            <form method="post" action="/admin/exams/<?= (int)$exam['id'] ?>/tokens">
                <input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8') ?>">

                <div class="field">
                    <label class="field-label" for="expires_at_new">Masa Berlaku (Opsional)</label>
                    <input type="datetime-local" id="expires_at_new" name="expires_at" class="form-control">
                </div>

                <div class="field">
                    <label class="field-label" for="usage_limit_new">Batas Pemakaian (Opsional)</label>
                    <input type="number" id="usage_limit_new" name="usage_limit" class="form-control" placeholder="Misal: 100 peserta" min="1">
                </div>

                <button type="submit" class="btn btn-primary btn-block">Terbitkan Token</button>
            </form>
        </section>

        <section class="settings-card" style="border-top:3px solid var(--warning);">
            <h2 style="font-size:16px;color:#9a5204;">Rotasi Token</h2>
            <p class="muted" style="margin:-10px 0 18px;font-size:12.5px;line-height:1.6;">
                Mencabut <strong>seluruh token aktif</strong> lalu menerbitkan token baru. Gunakan bila ada indikasi token bocor.
            </p>

            <form method="post" action="/admin/exams/<?= (int)$exam['id'] ?>/tokens/rotate" data-confirm="Semua token aktif dicabut; peserta memakai token baru. Lanjutkan?" data-confirm-title="Rotasi Token?" data-confirm-ok="Ya, Rotasi">
                <input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8') ?>">

                <div class="field">
                    <label class="field-label" for="expires_at_rotate">Masa Berlaku Token Baru</label>
                    <input type="datetime-local" id="expires_at_rotate" name="expires_at" class="form-control">
                </div>

                <button type="submit" class="btn btn-secondary btn-block" style="color:#9a5204;border-color:#f0c987;">Rotasi Token</button>
            </form>
        </section>
    </div>
</div>

<?php
$content = ob_get_clean();
$activeMenu = 'exams';
require dirname(__DIR__, 2) . '/layouts/admin.php';
