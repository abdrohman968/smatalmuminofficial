<?php
/**
 * Modal token sederhana per jadwal: tampilkan token aktif + salin,
 * atau terbitkan/rotasi token tanpa halaman khusus.
 *
 * @var array $exam
 * @var int $examId
 * @var string $csrf
 * @var bool $hasToken
 */
$tokenPlain = (string)($exam['active_token'] ?? '');
$hasUsable = $tokenPlain !== '' || $hasToken;
$modalId = 'modalToken' . $examId;
?>
<div id="<?= $modalId ?>" class="modal-backdrop">
    <div class="modal">
        <div class="modal-header">
            <h3>Token Ujian</h3>
            <button type="button" class="modal-close" onclick="closeModal('<?= $modalId ?>')" aria-label="Tutup">&times;</button>
        </div>
        <div class="modal-body">
            <p class="muted" style="margin:0 0 14px;"><?= htmlspecialchars((string)($exam['title'] ?? ''), ENT_QUOTES, 'UTF-8') ?></p>

            <?php if ($hasUsable): ?>
                <div class="field" style="margin-bottom:14px;">
                    <label class="field-label">Token Aktif</label>
                    <?php if ($tokenPlain !== ''): ?>
                        <div style="display:flex;gap:10px;align-items:center;flex-wrap:wrap;">
                            <code style="font-size:30px;font-weight:700;letter-spacing:6px;"><?= htmlspecialchars($tokenPlain, ENT_QUOTES, 'UTF-8') ?></code>
                            <button type="button" class="btn btn-secondary btn-sm"
                                    onclick="navigator.clipboard.writeText('<?= htmlspecialchars($tokenPlain, ENT_QUOTES, 'UTF-8') ?>'); this.textContent='Tersalin!';">
                                Salin
                            </button>
                        </div>
                    <?php else: ?>
                        <p class="muted" style="margin:0;">Token aktif tersedia dan tidak ditampilkan kembali untuk keamanan.</p>
                    <?php endif; ?>
                </div>

                <form method="post" action="/admin/exams/<?= $examId ?>/tokens/rotate"
                      data-confirm="Token lama langsung dicabut dan tidak bisa dipakai peserta lagi. Terbitkan token baru?"
                      data-confirm-title="Terbitkan Token Baru?"
                      data-confirm-ok="Token Baru"
                      data-confirm-danger="false">
                    <input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8') ?>">
                    <button type="submit" class="btn btn-secondary">Token Baru</button>
                </form>
            <?php else: ?>
                <p class="muted" style="margin:0 0 14px;">Belum ada token untuk ujian ini.</p>
                <form method="post" action="/admin/exams/<?= $examId ?>/tokens">
                    <input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8') ?>">
                    <button type="submit" class="btn btn-primary">Terbitkan Token</button>
                </form>
            <?php endif; ?>

            <p class="field-help" style="margin-top:14px;">Siswa memasukkan token ini saat memulai ujian.</p>
        </div>
        <div class="modal-footer">
            <button type="button" class="btn btn-secondary" onclick="closeModal('<?= $modalId ?>')">Tutup</button>
        </div>
    </div>
</div>
