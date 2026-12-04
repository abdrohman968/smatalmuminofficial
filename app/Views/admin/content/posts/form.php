<?php
ob_start();
/**
 * Form konten (berita, pengumuman, agenda, prestasi, galeri).
 *
 * @var array $post
 * @var array|null $existing
 * @var string $type
 * @var string $typeLabel
 * @var array $categories
 * @var array $errors
 * @var string $csrf
 */

use App\Core\SchoolProfile;
use App\Support\ContentTypes;

$e = static fn($value): string => htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
$isEdit = $existing !== null;
$action = $isEdit ? '/admin/konten/posts/' . (int)$existing['id'] : '/admin/konten/posts';
$coverPath = trim((string)($post['cover_path'] ?? ''));
$isAgenda = $type === ContentTypes::AGENDA;
$isGallery = $type === ContentTypes::GALLERY;
$toInput = static function (string $value): string {
    $value = trim($value);
    if ($value === '') {
        return '';
    }
    $ts = strtotime($value);
    return $ts !== false ? date('Y-m-d\TH:i', $ts) : '';
};
$publishedInput = $toInput((string)($post['published_at'] ?? ''));
$eventStartInput = $toInput((string)($post['event_start'] ?? ''));
$eventEndInput = $toInput((string)($post['event_end'] ?? ''));
$selectedCategory = (int)($post['category_id'] ?? 0);
$slug = (string)($post['slug'] ?? '');
?>

<div class="page-head">
    <div class="page-title">
        <h1><?= $isEdit ? 'Edit ' : 'Tambah ' ?><?= $e($typeLabel) ?></h1>
        <p><?= $isEdit ? 'Perbarui isi dan pengaturan konten.' : 'Tulis konten baru untuk website sekolah.' ?></p>
    </div>
    <div class="page-actions">
        <a href="/admin/konten/posts?type=<?= $e($type) ?>" class="btn btn-outline">Kembali</a>
        <?php if ($isEdit && (string)($existing['status'] ?? '') === 'published'): ?>
            <a href="<?= $e(ContentTypes::routePrefix($type) . '/' . $existing['slug']) ?>" class="btn btn-outline" target="_blank" rel="noopener">Lihat konten</a>
        <?php endif; ?>
    </div>
</div>

<?php if ($errors !== []): ?>
    <div class="info-note" style="border-left-color:var(--danger);border-color:#fecaca;background:#fef2f2;color:#991b1b;margin-bottom:16px;">
        <div>
            <strong>Periksa kembali isian berikut:</strong>
            <ul style="margin:6px 0 0 18px;padding:0;">
                <?php foreach ($errors as $error): ?>
                    <li><?= $e($error) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    </div>
<?php endif; ?>

<form method="post" action="<?= $e($action) ?>" enctype="multipart/form-data">
    <input type="hidden" name="_csrf" value="<?= $e($csrf) ?>">
    <input type="hidden" name="type" value="<?= $e($type) ?>">

    <div class="form-card">
        <div class="form-section">
            <div class="section-head">
                <h2>Isi konten</h2>
                <p>Judul, ringkasan, dan isi utama.</p>
            </div>

            <div class="field">
                <label class="field-label" for="title">Judul <span style="color:var(--danger)">*</span></label>
                <input type="text" id="title" name="title" class="form-control" maxlength="200" required value="<?= $e((string)($post['title'] ?? '')) ?>">
            </div>

            <div class="grid-2">
                <div class="field">
                    <label class="field-label" for="slug">Slug</label>
                    <input type="text" id="slug" name="slug" class="form-control" maxlength="180" value="<?= $e($slug) ?>">
                </div>
                <div class="field">
                    <label class="field-label" for="category_id">Kategori</label>
                    <select id="category_id" name="category_id" class="form-control">
                        <option value="0">Tanpa kategori</option>
                        <?php foreach ($categories as $category): ?>
                            <option value="<?= (int)$category['id'] ?>" <?= $selectedCategory === (int)$category['id'] ? 'selected' : '' ?>>
                                <?= $e((string)$category['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div class="field">
                <label class="field-label" for="excerpt">Ringkasan</label>
                <textarea id="excerpt" name="excerpt" class="form-control" rows="3" maxlength="400"><?= $e((string)($post['excerpt'] ?? '')) ?></textarea>
            </div>

            <div class="field mb-0">
                <label class="field-label" for="body">Isi konten</label>
                <div class="rich-editor"
                     data-rich="full"
                     data-placeholder="Tulis isi konten. Gunakan toolbar untuk judul bagian, daftar, tautan, dan tabel.">
                    <textarea id="body" name="body" class="rich-source" rows="12"><?= $e((string)($post['body'] ?? '')) ?></textarea>
                </div>
            </div>
        </div>

        <div class="form-section">
            <div class="section-head">
                <h2>Gambar sampul</h2>
                <p>Opsional. Tampil pada kartu dan halaman detail.</p>
            </div>

            <input type="hidden" name="existing_cover_path" value="<?= $e($coverPath) ?>">

            <?php if ($coverPath !== ''): ?>
                <div style="display:flex;align-items:center;gap:14px;flex-wrap:wrap;margin-bottom:14px;">
                    <img src="<?= $e(SchoolProfile::mediaUrl($coverPath)) ?>" alt="Sampul saat ini" style="max-height:96px;border-radius:10px;border:1px solid var(--border);">
                    <label class="check-inline" style="color:var(--danger);">
                        <input type="checkbox" name="remove_cover" value="1"> Hapus gambar ini
                    </label>
                </div>
            <?php endif; ?>

            <div class="grid-2">
                <div class="field">
                    <label class="field-label" for="cover_image">Unggah gambar</label>
                    <input type="file" id="cover_image" name="cover_image" class="form-control" accept="image/jpeg,image/png,image/webp,image/gif">
                </div>
                <div class="field">
                    <label class="field-label" for="cover_alt">Teks alternatif gambar</label>
                    <input type="text" id="cover_alt" name="cover_alt" class="form-control" maxlength="255" value="<?= $e((string)($post['cover_alt'] ?? '')) ?>">
                </div>
            </div>
        </div>

        <div class="form-section">
            <div class="section-head">
                <h2>Publikasi</h2>
                <p>Atur status, tanggal, dan pengaturan tampil.</p>
            </div>

            <div class="grid-2">
                <div class="field">
                    <label class="field-label" for="status">Status</label>
                    <select id="status" name="status" class="form-control">
                        <option value="draft" <?= (string)($post['status'] ?? 'draft') === 'draft' ? 'selected' : '' ?>>Draf</option>
                        <option value="published" <?= (string)($post['status'] ?? '') === 'published' ? 'selected' : '' ?>>Terbit</option>
                        <option value="archived" <?= (string)($post['status'] ?? '') === 'archived' ? 'selected' : '' ?>>Arsip</option>
                    </select>
                </div>
                <div class="field">
                    <label class="field-label" for="published_at">Tanggal terbit</label>
                    <input type="datetime-local" id="published_at" name="published_at" class="form-control" value="<?= $e($publishedInput) ?>">
                </div>
            </div>

            <?php if ($isAgenda): ?>
                <div class="grid-2" style="margin-top:4px;">
                    <div class="field">
                        <label class="field-label" for="event_start">Mulai kegiatan <span style="color:var(--danger)">*</span></label>
                        <input type="datetime-local" id="event_start" name="event_start" class="form-control" value="<?= $e($eventStartInput) ?>">
                    </div>
                    <div class="field">
                        <label class="field-label" for="event_end">Selesai kegiatan</label>
                        <input type="datetime-local" id="event_end" name="event_end" class="form-control" value="<?= $e($eventEndInput) ?>">
                    </div>
                    <div class="field span-2">
                        <label class="field-label" for="location">Lokasi</label>
                        <input type="text" id="location" name="location" class="form-control" maxlength="255" value="<?= $e((string)($post['location'] ?? '')) ?>">
                    </div>
                </div>
            <?php endif; ?>

            <label class="check-tile" style="margin-top:6px;">
                <input type="checkbox" name="is_featured" value="1" <?= (int)($post['is_featured'] ?? 0) === 1 ? 'checked' : '' ?>>
                <span>Jadikan konten unggulan</span>
            </label>
        </div>

        <div class="form-section">
            <div class="section-head">
                <h2>SEO</h2>
                <p>Opsional. Jika kosong, judul dan ringkasan dipakai otomatis.</p>
            </div>

            <div class="field">
                <label class="field-label" for="meta_title">Judul meta</label>
                <input type="text" id="meta_title" name="meta_title" class="form-control" maxlength="190" value="<?= $e((string)($post['meta_title'] ?? '')) ?>">
            </div>
            <div class="field mb-0">
                <label class="field-label" for="meta_description">Deskripsi meta</label>
                <textarea id="meta_description" name="meta_description" class="form-control" rows="3" maxlength="320"><?= $e((string)($post['meta_description'] ?? '')) ?></textarea>
            </div>
        </div>
    </div>

    <div class="page-actions" style="justify-content:flex-end;margin-bottom:24px;">
        <a href="/admin/konten/posts?type=<?= $e($type) ?>" class="btn btn-outline">Batal</a>
        <button type="submit" class="btn btn-primary"><?= $isEdit ? 'Simpan perubahan' : 'Simpan konten' ?></button>
    </div>
</form>

<script nonce="<?= \App\Core\Csp::nonce() ?>" src="/assets/js/rich-editor.js?v=20261130a"></script>

<?php
$content = ob_get_clean();
$activeMenu = 'content_posts';
require dirname(__DIR__, 3) . '/layouts/admin.php';
