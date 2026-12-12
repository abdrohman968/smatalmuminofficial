<?php
ob_start();
/**
 * Penampil log aktivitas (activity_logs).
 *
 * @var array $logs
 * @var array $users
 * @var int $total
 * @var int $page
 * @var int $lastPage
 * @var array<string, string|int> $filters
 */
$e = static fn($value): string => htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
$f = $filters;

$query = static function (int $p) use ($f): string {
    $params = array_filter([
        'action' => (string)($f['action'] ?? ''),
        'user_id' => (int)($f['user_id'] ?? 0),
        'from' => (string)($f['from'] ?? ''),
        'to' => (string)($f['to'] ?? ''),
    ], static fn($v): bool => $v !== '' && $v !== 0);
    $params['page'] = $p;
    return '/admin/audit?' . http_build_query($params);
};
?>
<div class="page-head">
    <div class="page-title">
        <h1>
            <span class="page-title-icon">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4Z"/></svg>
            </span>
            Log Aktivitas
        </h1>
        <p>Jejak audit aksi pengguna pada sistem. Log tidak dapat diubah atau dihapus dari panel.</p>
    </div>
</div>

<form method="get" action="/admin/audit" class="audit-filters settings-card" style="display:grid;gap:14px;grid-template-columns:repeat(4,minmax(160px,1fr));align-items:end;margin-bottom:18px;">
    <div class="field">
        <label class="field-label" for="action">Aksi (mis. settings_update)</label>
        <input type="text" id="action" name="action" class="form-control" value="<?= $e((string)($f['action'] ?? '')) ?>" maxlength="100">
    </div>
    <div class="field">
        <label class="field-label" for="user_id">Pengguna</label>
        <select id="user_id" name="user_id" class="form-control">
            <option value="0">Semua pengguna</option>
            <?php foreach ($users as $user): ?>
                <option value="<?= (int)$user['id'] ?>" <?= (int)($f['user_id'] ?? 0) === (int)$user['id'] ? 'selected' : '' ?>>
                    <?= $e((string)$user['username']) ?><?= $user['full_name'] !== '' ? ' — ' . $e((string)$user['full_name']) : '' ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="field">
        <label class="field-label" for="from">Dari tanggal</label>
        <input type="date" id="from" name="from" class="form-control" value="<?= $e((string)($f['from'] ?? '')) ?>">
    </div>
    <div class="field">
        <label class="field-label" for="to">Sampai tanggal</label>
        <input type="date" id="to" name="to" class="form-control" value="<?= $e((string)($f['to'] ?? '')) ?>">
    </div>

    <div class="field" style="display:flex;gap:8px;">
        <button type="submit" class="btn btn-primary">Filter</button>
        <a href="/admin/audit" class="btn btn-outline">Reset</a>
    </div>
</form>

<div class="settings-card" style="overflow-x:auto;">
    <p style="margin:0 0 12px;color:var(--muted);font-size:0.85rem;">Total <strong><?= number_format($total, 0, ',', '.') ?></strong> entri, halaman <?= $page ?> dari <?= $lastPage ?>.</p>

    <?php if ($logs === []): ?>
        <p style="color:var(--muted);">Tidak ada entri log yang cocok dengan filter.</p>
    <?php else: ?>
        <table class="table" data-stack style="width:100%;border-collapse:collapse;font-size:0.85rem;">
            <thead>
                <tr style="text-align:left;border-bottom:2px solid var(--border, #ddd);">
                    <th style="padding:8px 10px;">Waktu (Asia/Jakarta)</th>
                    <th style="padding:8px 10px;">Pengguna</th>
                    <th style="padding:8px 10px;">Aksi</th>
                    <th style="padding:8px 10px;">Objek</th>
                    <th style="padding:8px 10px;">IP</th>
                    <th style="padding:8px 10px;">Detail</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($logs as $log): ?>
                    <?php
                    $details = null;
                    if (!empty($log['details'])) {
                        $decoded = json_decode((string)$log['details'], true);
                        if (is_array($decoded)) {
                            $details = $decoded;
                        }
                    }
                    ?>
                    <tr style="border-bottom:1px solid var(--border, #eee);">
                        <td data-label="Waktu" style="padding:8px 10px;white-space:nowrap;"><?= $e((string)$log['created_at']) ?></td>
                        <td class="stack-lead" data-label="Pengguna" style="padding:8px 10px;">
                            <?php if (!empty($log['username'])): ?>
                                <?= $e((string)$log['username']) ?>
                                <span style="color:var(--muted);">(<?= $e((string)($log['role'] ?? '')) ?>)</span>
                            <?php else: ?>
                                <span style="color:var(--muted);">— (ID <?= (int)$log['user_id'] ?>)</span>
                            <?php endif; ?>
                        </td>
                        <td data-label="Aksi" style="padding:8px 10px;"><code><?= $e((string)$log['action']) ?></code></td>
                        <td data-label="Objek" style="padding:8px 10px;">
                            <?= $log['entity_type'] !== null
                                ? $e((string)$log['entity_type']) . ($log['entity_id'] !== null ? ' #' . (int)$log['entity_id'] : '')
                                : '<span style="color:var(--muted);">—</span>' ?>
                        </td>
                        <td data-label="IP" style="padding:8px 10px;white-space:nowrap;"><?= $log['ip_address'] !== null ? $e((string)$log['ip_address']) : '—' ?></td>
                        <td data-label="Detail" style="padding:8px 10px;">
                            <?php if ($details !== null): ?>
                                <details>
                                    <summary style="cursor:pointer;">lihat</summary>
                                    <pre style="white-space:pre-wrap;margin:6px 0 0;font-size:0.78rem;"><?= $e(json_encode($details, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT)) ?></pre>
                                </details>
                            <?php else: ?>
                                <span style="color:var(--muted);">—</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>

<?php if ($lastPage > 1): ?>
<div style="display:flex;gap:8px;align-items:center;margin-top:16px;">
    <?php if ($page > 1): ?>
        <a class="btn btn-outline" href="<?= $e($query($page - 1)) ?>">&larr; Sebelumnya</a>
    <?php endif; ?>
    <span style="color:var(--muted);font-size:0.85rem;">Halaman <?= $page ?> / <?= $lastPage ?></span>
    <?php if ($page < $lastPage): ?>
        <a class="btn btn-outline" href="<?= $e($query($page + 1)) ?>">Berikutnya &rarr;</a>
    <?php endif; ?>
</div>
<?php endif; ?>

<?php
$content = ob_get_clean();
$activeMenu = 'audit_log';
require dirname(__DIR__) . '/layouts/admin.php';
