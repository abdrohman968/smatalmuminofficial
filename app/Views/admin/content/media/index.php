<?php
ob_start();
/**
 * Pustaka media.
 *
 * @var array $pagination
 * @var array $folders
 * @var string $folder
 * @var string $search
 * @var array<string, int> $usage
 * @var string $csrf
 */

use App\Core\SchoolProfile;

$e = static fn($value): string => htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
$rows = $pagination['data'] ?? [];
$queryBase = ['folder' => $folder, 'search' => $search];
?>

<div class="page-head">
    <div class="page-title">
        <h1>
            <span class="page-title-icon">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="18" height="18" rx="2" ry="2"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/></svg>
            </span>
            Media
        </h1>
        <p>Pustaka gambar untuk halaman dan konten. Format JPG, PNG, WEBP, atau GIF maksimal 5 MB.</p>
    </div>
    <div class="page-actions">
        <button type="button" class="btn btn-primary" data-modal-open="modalUploadMedia">
            <svg class="ico ico-sm" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><path d="M7 10l5-5 5 5"/><path d="M12 5v11"/></svg>
            Unggah Gambar
        </button>
    </div>
</div>

<form method="get" action="/admin/konten/media" class="filter-card">
    <div class="filter-grid" style="grid-template-columns:minmax(240px,1fr) 200px auto;">
        <div class="search-box">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.2-3.2"/></svg>
            <input type="text" name="search" placeholder="Cari nama, teks alternatif, atau keterangan..." value="<?= $e($search) ?>" aria-label="Cari media">
        </div>
        <select name="folder" class="form-control" aria-label="Filter folder">
            <option value="">Semua folder</option>
            <?php foreach ($folders as $item): ?>
                <option value="<?= $e((string)$item) ?>" <?= (string)$item === $folder ? 'selected' : '' ?>><?= $e((string)$item) ?></option>
            <?php endforeach; ?>
        </select>
        <button type="submit" class="btn btn-outline">Terapkan</button>
    </div>
</form>

<?php if ($rows === []): ?>
    <div class="table-card">
        <div class="empty-state" style="padding:44px 20px;">
            <h3>Belum ada media</h3>
            <p>Unggah gambar pertama untuk digunakan pada halaman, berita, atau galeri.</p>
            <button type="button" class="btn btn-primary" data-modal-open="modalUploadMedia">Unggah gambar</button>
        </div>
    </div>
<?php else: ?>
    <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(210px,1fr));gap:16px;margin-bottom:18px;">
        <?php foreach ($rows as $item): ?>
            <?php
            $path = (string)$item['path'];
            $url = SchoolProfile::versionedMediaUrl($path);
            $used = (int)($usage[$path] ?? 0);
            $meta = [
                'id' => (int)$item['id'],
                'alt' => (string)($item['alt'] ?? ''),
                'caption' => (string)($item['caption'] ?? ''),
                'credit' => (string)($item['credit'] ?? ''),
                'path' => $path,
                'url' => $url,
            ];
            ?>
            <div class="table-card" style="margin:0;overflow:hidden;">
                <div style="aspect-ratio:4/3;background:#f1f4f5;display:grid;place-items:center;overflow:hidden;">
                    <img src="<?= $e($url) ?>" alt="<?= $e((string)($item['alt'] ?? '')) ?>" style="width:100%;height:100%;object-fit:cover;">
                </div>
                <div style="padding:12px 14px;">
                    <div style="font-size:12px;font-weight:600;color:var(--ink-800);word-break:break-all;"><?= $e((string)$item['filename']) ?></div>
                    <div style="margin-top:3px;font-size:11.5px;color:var(--ink-500);">
                        <?= (int)($item['width'] ?? 0) ?> &times; <?= (int)($item['height'] ?? 0) ?>
                        &middot; <?= (int)round(((int)($item['bytes'] ?? 0)) / 1024) ?> KB
                        &middot; <?= $e((string)$item['folder']) ?>
                    </div>
                    <div style="margin-top:6px;">
                        <?php if ($used > 0): ?>
                            <span class="badge badge-info">Dipakai <?= $used ?> konten</span>
                        <?php else: ?>
                            <span class="badge badge-neutral">Belum dipakai</span>
                        <?php endif; ?>
                    </div>
                    <div style="display:flex;align-items:center;gap:6px;margin-top:10px;">
                        <button type="button" class="icon-link" data-tip="Edit keterangan"
                                data-item="<?= $e(json_encode($meta, JSON_UNESCAPED_UNICODE | JSON_HEX_APOS | JSON_HEX_QUOT)) ?>"
                                aria-label="Edit keterangan" data-action="editMedia">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4Z"/></svg>
                        </button>
                        <button type="button" class="icon-link neutral"
                                data-copy="<?= $e($url) ?>" data-tip="Salin URL"
                                aria-label="Salin URL" onclick="copyMediaUrl(this)">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71"/><path d="M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71"/></svg>
                        </button>
                        <?php if ($used > 0): ?>
                            <button type="button" class="icon-link danger is-disabled" disabled
                                    data-tip="Masih dipakai <?= $used ?> konten"
                                    aria-label="Hapus media (masih dipakai <?= $used ?> konten)"
                                    title="Media masih dipakai <?= $used ?> konten. Lepaskan dari konten terlebih dahulu.">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M3 6h18"/><path d="M8 6V4h8v2"/><path d="M19 6l-1 14H6L5 6"/><path d="M10 11v6M14 11v6"/></svg>
                            </button>
                        <?php else: ?>
                            <form method="post" action="/admin/konten/media/<?= (int)$item['id'] ?>/delete"
                                  data-confirm="Hapus media ini? Tindakan ini tidak dapat dibatalkan."
                                  data-confirm-title="Hapus media?"
                                  data-confirm-ok="Ya, hapus">
                                <input type="hidden" name="_csrf" value="<?= $e($csrf) ?>">
                                <button type="submit" class="icon-link danger" data-tip="Hapus media" aria-label="Hapus media">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M3 6h18"/><path d="M8 6V4h8v2"/><path d="M19 6l-1 14H6L5 6"/><path d="M10 11v6M14 11v6"/></svg>
                                </button>
                            </form>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>

    <?php if ((int)($pagination['total_pages'] ?? 0) > 1): ?>
        <div class="table-card">
            <div class="table-footer">
                <span>Halaman <?= (int)$pagination['page'] ?> dari <?= (int)$pagination['total_pages'] ?> &middot; <?= (int)$pagination['total'] ?> media</span>
                <div class="pagination-links">
                    <?php if ((int)$pagination['page'] > 1): ?>
                        <a class="page-link" href="?<?= $e(http_build_query(array_merge($queryBase, ['page' => (int)$pagination['page'] - 1]))) ?>">&laquo;</a>
                    <?php endif; ?>
                    <?php for ($p = 1; $p <= (int)$pagination['total_pages']; $p++): ?>
                        <a class="page-link <?= $p === (int)$pagination['page'] ? 'active' : '' ?>" href="?<?= $e(http_build_query(array_merge($queryBase, ['page' => $p]))) ?>"><?= $p ?></a>
                    <?php endfor; ?>
                    <?php if ((int)$pagination['page'] < (int)$pagination['total_pages']): ?>
                        <a class="page-link" href="?<?= $e(http_build_query(array_merge($queryBase, ['page' => (int)$pagination['page'] + 1]))) ?>">&raquo;</a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    <?php endif; ?>
<?php endif; ?>

<div id="modalUploadMedia" class="modal-backdrop">
    <div class="modal">
        <div class="modal-header">
            <h3>Unggah Gambar</h3>
            <button type="button" class="modal-close" data-modal-close="modalUploadMedia" aria-label="Tutup">&times;</button>
        </div>
        <form method="post" action="/admin/konten/media" enctype="multipart/form-data">
            <input type="hidden" name="_csrf" value="<?= $e($csrf) ?>">
            <div class="modal-body">
                <div class="form-group">
                    <label class="field-label" for="mediaImages">Pilih gambar</label>
                    <input type="file" id="mediaImages" name="images[]" class="form-control" accept="image/jpeg,image/png,image/webp,image/gif" multiple required>
                </div>
                <div class="form-group">
                    <label class="field-label" for="mediaFolder">Folder</label>
                    <input type="text" id="mediaFolder" name="folder" class="form-control" maxlength="80" value="<?= $e($folder !== '' ? $folder : 'umum') ?>">
                </div>
                <div class="form-group">
                    <label class="field-label" for="mediaAlt">Teks alternatif</label>
                    <input type="text" id="mediaAlt" name="alt" class="form-control" maxlength="255">
                </div>
                <div class="form-group" style="margin-bottom:0;">
                    <label class="field-label" for="mediaCaption">Keterangan dan kredit</label>
                    <input type="text" id="mediaCaption" name="caption" class="form-control" maxlength="255" placeholder="Keterangan gambar">
                    <input type="text" name="credit" class="form-control" maxlength="160" placeholder="Kredit / sumber" style="margin-top:8px;">
                </div>
                <button type="submit" class="btn btn-primary btn-block" style="min-height:48px;margin-top:18px;">Unggah</button>
            </div>
        </form>
    </div>
</div>

<div id="modalEditMedia" class="modal-backdrop">
    <div class="modal">
        <div class="modal-header">
            <h3>Keterangan Media</h3>
            <button type="button" class="modal-close" data-modal-close="modalEditMedia" aria-label="Tutup">&times;</button>
        </div>
        <form id="formEditMedia" method="post" action="">
            <input type="hidden" name="_csrf" value="<?= $e($csrf) ?>">
            <div class="modal-body">
                <div class="form-group">
                    <label class="field-label" for="editMediaAlt">Teks alternatif</label>
                    <input type="text" id="editMediaAlt" name="alt" class="form-control" maxlength="255">
                </div>
                <div class="form-group">
                    <label class="field-label" for="editMediaCaption">Keterangan</label>
                    <input type="text" id="editMediaCaption" name="caption" class="form-control" maxlength="255">
                </div>
                <div class="form-group" style="margin-bottom:0;">
                    <label class="field-label" for="editMediaCredit">Kredit</label>
                    <input type="text" id="editMediaCredit" name="credit" class="form-control" maxlength="160">
                </div>
                <p class="field-help" id="editMediaPath" style="margin-top:12px;"></p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" data-modal-close="modalEditMedia">Batal</button>
                <button type="submit" class="btn btn-primary">Simpan</button>
            </div>
        </form>
    </div>
</div>

<script nonce="<?= \App\Core\Csp::nonce() ?>">
    function editMedia(button) {
        const item = JSON.parse(button.dataset.item);
        document.getElementById('formEditMedia').action = (window.__APP_BASE || '') + '/admin/konten/media/' + item.id;
        document.getElementById('editMediaAlt').value = item.alt;
        document.getElementById('editMediaCaption').value = item.caption;
        document.getElementById('editMediaCredit').value = item.credit;
        document.getElementById('editMediaPath').textContent = item.path;
        openModal('modalEditMedia');
    }

    function copyMediaUrl(button) {
        const url = new URL(button.dataset.copy, window.location.origin).href;
        const done = () => {
            if (window.showToast) {
                window.showToast({ variant: 'success', title: 'URL disalin', message: 'Tautan media siap ditempel.' });
                return;
            }
            const original = button.getAttribute('data-tip') || 'Salin URL';
            button.setAttribute('data-tip', 'Tersalin!');
            window.setTimeout(() => { button.setAttribute('data-tip', original); }, 1600);
        };
        if (navigator.clipboard && window.isSecureContext) {
            navigator.clipboard.writeText(url).then(done).catch(() => window.prompt('Salin URL media:', url));
        } else {
            window.prompt('Salin URL media:', url);
        }
    }
</script>

<?php
$content = ob_get_clean();
$activeMenu = 'content_media';
require dirname(__DIR__, 3) . '/layouts/admin.php';
