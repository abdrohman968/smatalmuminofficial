<?php
ob_start();
/**
 * Password awal hasil import. Hanya tersedia di sesi admin dan kedaluwarsa
 * satu jam; tidak pernah disimpan ke database dalam bentuk teks biasa.
 *
 * @var list<array<string, string>> $credentials
 * @var string $success
 * @var string $csrf
 */
$success = (string)($success ?? '');
?>
<div class="page-head">
    <div class="page-title">
        <h1>Password Awal Siswa</h1>
        <p>Bagikan kredensial ini satu kali kepada siswa. Setelah sesi ditutup, password tidak dapat ditampilkan lagi.</p>
    </div>
    <div class="page-actions">
        <a href="/admin/students" class="btn btn-secondary">
            <svg class="ico ico-sm" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m15 18-6-6 6-6"/></svg>
            Kembali ke Data Siswa
        </a>
        <form method="post" action="/admin/students/import/credentials/download" style="display:inline;">
            <input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8') ?>">
            <button type="submit" class="btn btn-emerald">Unduh Excel</button>
        </form>
    </div>
</div>

<div class="table-card">
    <div class="table-responsive">
        <table class="data-table" data-stack>
            <thead>
                <tr>
                    <th style="width:60px;">NO</th>
                    <th>NIS</th>
                    <th>NAMA LENGKAP</th>
                    <th>KELAS</th>
                    <th>USERNAME</th>
                    <th>PASSWORD</th>
                    <th>SUMBER</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($credentials as $index => $row): ?>
                    <tr>
                        <td class="is-index" data-label="NO"><span class="row-index"><?= $index + 1 ?></span></td>
                        <td data-label="NIS"><strong><?= htmlspecialchars((string)($row['nis'] ?? '-'), ENT_QUOTES, 'UTF-8') ?></strong></td>
                        <td class="stack-lead" data-label="Nama Lengkap"><?= htmlspecialchars((string)($row['nama'] ?? '-'), ENT_QUOTES, 'UTF-8') ?></td>
                        <td class="cell-muted" data-label="Kelas"><?= htmlspecialchars((string)($row['kelas'] ?? '-'), ENT_QUOTES, 'UTF-8') ?></td>
                        <td data-label="Username"><code class="mono" style="font-size:12.5px;"><?= htmlspecialchars((string)($row['username'] ?? ''), ENT_QUOTES, 'UTF-8') ?></code></td>
                        <td data-label="Password"><code class="mono" style="font-size:12.5px;font-weight:700;"><?= htmlspecialchars((string)($row['password'] ?? ''), ENT_QUOTES, 'UTF-8') ?></code></td>
                        <td data-label="Sumber">
                            <?php if (($row['source'] ?? '') === 'generated'): ?>
                                <span class="badge badge-success">Dibuat sistem</span>
                            <?php else: ?>
                                <span class="badge badge-warning">Dari file</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <div class="table-footer">
        <span class="muted"><?= count($credentials) ?> akun baru</span>
        <form method="post" action="/admin/students/import/credentials/clear"
              data-confirm="Tutup daftar password ini? Pastikan sudah diunduh atau dicatat."
              data-confirm-title="Tutup Password Awal?" data-confirm-ok="Ya, Tutup" data-confirm-danger="true">
            <input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8') ?>">
            <button type="submit" class="btn btn-secondary btn-sm">Tutup &amp; Hapus dari Sesi</button>
        </form>
    </div>
</div>

<?php
$content = ob_get_clean();
$activeMenu = 'students';
require dirname(__DIR__, 2) . '/layouts/admin.php';
