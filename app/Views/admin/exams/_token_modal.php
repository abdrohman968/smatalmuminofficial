<?php
/**
 * Modal token sederhana per jadwal: token aktif + salin, status ringkas
 * (masa berlaku & pemakaian), dan terbitkan/rotasi token — tanpa halaman
 * khusus dan tanpa form panjang.
 *
 * @var array $exam
 * @var int $examId
 * @var string $csrf
 * @var bool $hasToken
 */
$tokenPlain = (string)($exam['active_token'] ?? '');
$meta = is_array($exam['token_meta'] ?? null) ? $exam['token_meta'] : null;
$hasUsable = $tokenPlain !== '' || $hasToken;
$modalId = 'modalToken' . $examId;

$statusParts = [];
if ($hasUsable) {
    $statusParts[] = 'Token aktif';
    $expiresAt = $meta['expires_at'] ?? null;
    $statusParts[] = $expiresAt !== null
        ? 'berlaku s/d ' . date('d M Y H:i', strtotime((string)$expiresAt))
        : 'berlaku tanpa batas';
    $usageCount = (int)($meta['usage_count'] ?? 0);
    $usageLimit = $meta['usage_limit'] ?? null;
    $statusParts[] = $usageLimit !== null
        ? "dipakai {$usageCount}/{$usageLimit}"
        : "dipakai {$usageCount} kali";
}
?>
<div id="<?= $modalId ?>" class="modal-backdrop">
    <div class="modal" style="max-width:430px;">
        <div class="modal-header">
            <h3>Token Ujian</h3>
            <button type="button" class="modal-close" onclick="closeModal('<?= $modalId ?>')" aria-label="Tutup">&times;</button>
        </div>
        <div class="modal-body" style="padding-top:6px;">
            <p class="muted" style="margin:0 0 10px;font-size:12px;"><?= htmlspecialchars((string)($exam['title'] ?? ''), ENT_QUOTES, 'UTF-8') ?></p>

            <?php if ($hasUsable): ?>
                <div style="display:flex;gap:8px;align-items:stretch;">
                    <code style="flex:1;font-size:24px;font-weight:700;letter-spacing:5px;text-align:center;padding:9px 8px;background:#f3f7f5;border:1px solid #d7e4df;border-radius:9px;"><?= htmlspecialchars($tokenPlain !== '' ? $tokenPlain : '••••••••', ENT_QUOTES, 'UTF-8') ?></code>
                    <?php if ($tokenPlain !== ''): ?>
                        <button type="button" class="btn btn-secondary"
                                onclick="navigator.clipboard.writeText('<?= htmlspecialchars($tokenPlain, ENT_QUOTES, 'UTF-8') ?>'); this.textContent='Tersalin!';">
                            Salin
                        </button>
                    <?php endif; ?>
                </div>
                <p style="margin:8px 0 12px;font-size:11.5px;color:var(--ink-500);"><?= htmlspecialchars(implode(' • ', $statusParts), ENT_QUOTES, 'UTF-8') ?></p>

                <div style="display:flex;gap:8px;align-items:center;">
                    <form method="post" action="/admin/exams/<?= $examId ?>/tokens/rotate"
                          data-confirm="Token lama langsung dicabut dan tidak bisa dipakai peserta lagi. Terbitkan token baru?"
                          data-confirm-title="Terbitkan Token Baru?"
                          data-confirm-ok="Token Baru"
                          data-confirm-danger="false"
                          style="margin:0;">
                        <input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8') ?>">
                        <button type="submit" class="btn btn-secondary">Token Baru</button>
                    </form>
                    <span style="flex:1;font-size:11px;color:var(--ink-500);">Siswa memasukkan token saat memulai ujian.</span>
                </div>
            <?php else: ?>
                <p class="muted" style="margin:0 0 12px;font-size:12.5px;">Belum ada token untuk ujian ini.</p>
                <div style="display:flex;gap:8px;align-items:center;">
                    <form method="post" action="/admin/exams/<?= $examId ?>/tokens" style="margin:0;">
                        <input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8') ?>">
                        <button type="submit" class="btn btn-primary">Terbitkan Token</button>
                    </form>
                    <span style="flex:1;font-size:11px;color:var(--ink-500);">Siswa memasukkan token saat memulai ujian.</span>
                </div>
            <?php endif; ?>
        </div>
        <div class="modal-footer" style="justify-content:flex-end;">
            <button type="button" class="btn btn-secondary" onclick="closeModal('<?= $modalId ?>')">Tutup</button>
        </div>
    </div>
</div>
