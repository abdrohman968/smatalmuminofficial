<?php
ob_start();
/**
 * Form halaman situs.
 *
 * @var array $page
 * @var array|null $existing
 * @var array $parents
 * @var array $errors
 * @var string $csrf
 */

use App\Core\SchoolProfile;

$e = static fn($value): string => htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
$isEdit = $existing !== null;
$action = $isEdit ? '/admin/konten/halaman/' . (int)$existing['id'] : '/admin/konten/halaman';
$heroPath = trim((string)($page['hero_path'] ?? ''));
$publishedAt = trim((string)($page['published_at'] ?? ''));
$publishedInput = '';
if ($publishedAt !== '') {
    $ts = strtotime($publishedAt);
    $publishedInput = $ts !== false ? date('Y-m-d\TH:i', $ts) : '';
}
$selectedParent = (int)($page['parent_id'] ?? 0);
?>

<div class="page-head">
    <div class="page-title">
        <h1><?= $isEdit ? 'Edit Halaman' : 'Halaman Baru' ?></h1>
        <p><?= $isEdit ? 'Perbarui isi dan pengaturan halaman.' : 'Buat halaman statis baru untuk website sekolah.' ?></p>
    </div>
    <div class="page-actions">
        <a href="/admin/konten/halaman" class="btn btn-outline">Kembali</a>
        <?php if ($isEdit && (string)($existing['status'] ?? '') === 'published'): ?>
            <a href="<?= $e((string)$existing['path']) ?>" class="btn btn-outline" target="_blank" rel="noopener">Lihat halaman</a>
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

    <div class="form-card">
        <div class="form-section">
            <div class="section-head">
                <h2>Isi halaman</h2>
                <p>Judul dan isi utama yang dibaca pengunjung.</p>
            </div>

            <div class="field">
                <label class="field-label" for="title">Judul <span style="color:var(--danger)">*</span></label>
                <input type="text" id="title" name="title" class="form-control" maxlength="190" required value="<?= $e((string)($page['title'] ?? '')) ?>">
            </div>

            <div class="field">
                <label class="field-label" for="subtitle">Subjudul</label>
                <input type="text" id="subtitle" name="subtitle" class="form-control" maxlength="255" value="<?= $e((string)($page['subtitle'] ?? '')) ?>">
            </div>

            <div class="field mb-0">
                <label class="field-label" for="body">Isi halaman</label>
                <div class="rich-editor"
                     data-rich="full"
                     data-placeholder="Tulis isi halaman. Gunakan toolbar untuk judul bagian, daftar, tautan, dan tabel.">
                    <textarea id="body" name="body" class="rich-source" rows="12"><?= $e((string)($page['body'] ?? '')) ?></textarea>
                </div>
            </div>
        </div>

        <div class="form-section">
            <div class="section-head">
                <h2>Gambar utama</h2>
                <p>Opsional. Tampil di bagian atas halaman.</p>
            </div>

            <input type="hidden" name="existing_hero_path" value="<?= $e($heroPath) ?>">

            <?php if ($heroPath !== ''): ?>
                <div style="display:flex;align-items:center;gap:14px;flex-wrap:wrap;margin-bottom:14px;">
                    <img src="<?= $e(SchoolProfile::mediaUrl($heroPath)) ?>" alt="Gambar saat ini" style="max-height:96px;border-radius:10px;border:1px solid var(--border);">
                    <label class="check-inline" style="color:var(--danger);">
                        <input type="checkbox" name="remove_hero" value="1"> Hapus gambar ini
                    </label>
                </div>
            <?php endif; ?>

            <div class="grid-2">
                <div class="field">
                    <label class="field-label" for="hero_image">Unggah gambar</label>
                    <input type="file" id="hero_image" name="hero_image" class="form-control" accept="image/jpeg,image/png,image/webp,image/gif">
                </div>
                <div class="field">
                    <label class="field-label" for="hero_alt">Teks alternatif gambar</label>
                    <input type="text" id="hero_alt" name="hero_alt" class="form-control" maxlength="255" value="<?= $e((string)($page['hero_alt'] ?? '')) ?>">
                </div>
            </div>
        </div>

        <div class="form-section">
            <div class="section-head">
                <h2>Alamat dan navigasi</h2>
                <p>Path menentukan URL halaman. Gunakan huruf kecil dan tanda hubung.</p>
            </div>

            <div class="grid-2">
                <div class="field">
                    <label class="field-label" for="path">Path <span style="color:var(--danger)">*</span></label>
                    <input type="text" id="path" name="path" class="form-control" maxlength="190" required value="<?= $e((string)($page['path'] ?? '')) ?>" placeholder="/profil/sejarah">
                </div>
                <div class="field">
                    <label class="field-label" for="parent_id">Induk halaman</label>
                    <select id="parent_id" name="parent_id" class="form-control">
                        <option value="0">Tanpa induk</option>
                        <?php foreach ($parents as $parent): ?>
                            <option value="<?= (int)$parent['id'] ?>" <?= $selectedParent === (int)$parent['id'] ? 'selected' : '' ?>>
                                <?= $e((string)$parent['title']) ?> (<?= $e((string)$parent['path']) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="field">
                    <label class="field-label" for="sort_order">Urutan tampil</label>
                    <input type="number" id="sort_order" name="sort_order" class="form-control" value="<?= (int)($page['sort_order'] ?? 0) ?>">
                </div>
                <div class="field">
                    <label class="field-label" for="status">Status</label>
                    <select id="status" name="status" class="form-control">
                        <option value="draft" <?= (string)($page['status'] ?? 'draft') === 'draft' ? 'selected' : '' ?>>Draf</option>
                        <option value="published" <?= (string)($page['status'] ?? '') === 'published' ? 'selected' : '' ?>>Terbit</option>
                        <option value="archived" <?= (string)($page['status'] ?? '') === 'archived' ? 'selected' : '' ?>>Arsip</option>
                    </select>
                </div>
                <div class="field">
                    <label class="field-label" for="published_at">Tanggal terbit</label>
                    <input type="datetime-local" id="published_at" name="published_at" class="form-control" value="<?= $e($publishedInput) ?>">
                </div>
                <div class="field" style="display:flex;align-items:flex-end;">
                    <label class="check-tile" style="width:100%;">
                        <input type="checkbox" name="show_in_nav" value="1" <?= (int)($page['show_in_nav'] ?? 0) === 1 ? 'checked' : '' ?>>
                        <span>Tampilkan di menu navigasi</span>
                    </label>
                </div>
            </div>
        </div>

        <div class="form-section">
            <div class="section-head">
                <h2>SEO</h2>
                <p>Opsional. Jika kosong, judul dan ringkasan halaman dipakai otomatis.</p>
            </div>

            <div class="field">
                <label class="field-label" for="meta_title">Judul meta</label>
                <input type="text" id="meta_title" name="meta_title" class="form-control" maxlength="190" value="<?= $e((string)($page['meta_title'] ?? '')) ?>">
            </div>
            <div class="field mb-0">
                <label class="field-label" for="meta_description">Deskripsi meta</label>
                <textarea id="meta_description" name="meta_description" class="form-control" rows="3" maxlength="320"><?= $e((string)($page['meta_description'] ?? '')) ?></textarea>
            </div>
        </div>
    </div>

    <div class="page-actions" style="justify-content:flex-end;margin-bottom:24px;">
        <a href="/admin/konten/halaman" class="btn btn-outline">Batal</a>
        <button type="submit" class="btn btn-primary"><?= $isEdit ? 'Simpan perubahan' : 'Buat halaman' ?></button>
    </div>
</form>

<script nonce="<?= \App\Core\Csp::nonce() ?>" src="/assets/js/rich-editor.js?v=20261130a"></script>

<?php
$content = ob_get_clean();
$activeMenu = 'content_pages';
require dirname(__DIR__, 3) . '/layouts/admin.php';
