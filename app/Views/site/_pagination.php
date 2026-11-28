<?php
/**
 * Paginasi bersama untuk daftar konten.
 *
 * @var array $pagination
 * @var string $baseUrl
 * @var array $query
 */
$e = static fn($value): string => htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
$page = (int)$pagination['page'];
$totalPages = (int)$pagination['total_pages'];
$query = $query ?? [];

if ($totalPages > 1):
    $url = static function (int $target) use ($baseUrl, $query, $e): string {
        $query['page'] = $target;
        return $baseUrl . '?' . http_build_query($query);
    };
?>
<nav class="pagination" aria-label="Navigasi halaman">
    <?php if ($page > 1): ?>
        <a href="<?= $e($url($page - 1)) ?>" aria-label="Halaman sebelumnya">&laquo;</a>
    <?php endif; ?>

    <?php
    $start = max(1, $page - 2);
    $end = min($totalPages, $page + 2);
    if ($start > 1): ?>
        <a href="<?= $e($url(1)) ?>">1</a>
        <?php if ($start > 2): ?><span aria-hidden="true">...</span><?php endif; ?>
    <?php endif; ?>

    <?php for ($p = $start; $p <= $end; $p++): ?>
        <?php if ($p === $page): ?>
            <span class="is-current" aria-current="page"><?= $p ?></span>
        <?php else: ?>
            <a href="<?= $e($url($p)) ?>"><?= $p ?></a>
        <?php endif; ?>
    <?php endfor; ?>

    <?php if ($end < $totalPages): ?>
        <?php if ($end < $totalPages - 1): ?><span aria-hidden="true">...</span><?php endif; ?>
        <a href="<?= $e($url($totalPages)) ?>"><?= $totalPages ?></a>
    <?php endif; ?>

    <?php if ($page < $totalPages): ?>
        <a href="<?= $e($url($page + 1)) ?>" aria-label="Halaman berikutnya">&raquo;</a>
    <?php endif; ?>
</nav>
<?php endif; ?>
