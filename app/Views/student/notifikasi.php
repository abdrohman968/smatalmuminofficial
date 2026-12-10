<?php
ob_start();
/**
 * @var array $items
 * @var int $unread
 * @var string $csrf
 */
$e = static fn($value): string => htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
?>
<style>
    .notif-head { display: flex; justify-content: space-between; align-items: center; gap: 12px; margin-bottom: 14px; }
    .notif-head h1 { font-size: 18px; font-weight: 800; margin: 0; color: #0f172a; }
    .notif-wrap { display: grid; gap: 10px; }
    .notif-item { display: flex; gap: 12px; padding: 14px; border: 1px solid #e2e8f0; border-radius: 14px; background: #fff; }
    .notif-item.unread { border-color: #bfe3d0; background: #f3fbf7; }
    .notif-ic { flex-shrink: 0; width: 38px; height: 38px; border-radius: 10px; display: inline-flex; align-items: center; justify-content: center; background: #ecfdf5; color: #047857; }
    .notif-body { min-width: 0; flex: 1; }
    .notif-title { font-size: 13.5px; font-weight: 800; color: #0f172a; margin: 0 0 2px; }
    .notif-msg { font-size: 12.5px; color: #475569; margin: 0; }
    .notif-time { font-size: 11px; color: #94a3b8; margin: 6px 0 0; }
    .notif-link { display: inline-block; margin-top: 6px; font-size: 12px; font-weight: 700; color: #047857; text-decoration: none; }
</style>

<div class="notif-head">
    <h1>Notifikasi</h1>
    <?php if ($unread > 0): ?>
        <form method="post" action="/student/notifikasi/baca-semua" style="margin:0;">
            <input type="hidden" name="_csrf" value="<?= $e($csrf) ?>">
            <button type="submit" class="btn btn-secondary btn-sm">Tandai semua dibaca</button>
        </form>
    <?php endif; ?>
</div>

<?php if (empty($items)): ?>
    <div class="card" style="padding:28px;text-align:center;color:#475569;">
        <p style="margin:0;">Belum ada notifikasi. Kabar verifikasi setoran dan hasil ujian Tasmi' akan muncul di sini.</p>
    </div>
<?php else: ?>
    <div class="notif-wrap">
        <?php foreach ($items as $n): ?>
            <?php $unreadItem = empty($n['read_at']); ?>
            <div class="notif-item <?= $unreadItem ? 'unread' : '' ?>">
                <span class="notif-ic">
                    <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 8a6 6 0 1 0-12 0c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.7 21a2 2 0 0 1-3.4 0"/></svg>
                </span>
                <span class="notif-body">
                    <p class="notif-title"><?= $e($n['title']) ?></p>
                    <p class="notif-msg"><?= $e($n['message']) ?></p>
                    <p class="notif-time"><?= $e(date('d M Y H:i', strtotime((string)$n['created_at']))) ?> WIB</p>
                    <?php if (!empty($n['link'])): ?>
                        <a class="notif-link" href="<?= $e($n['link']) ?>">Buka &rarr;</a>
                    <?php endif; ?>
                </span>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php
$content = ob_get_clean();
require dirname(__DIR__) . '/layouts/student.php';
