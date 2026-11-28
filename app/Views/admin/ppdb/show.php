<?php
ob_start();
/**
 * Detail pendaftar PPDB: data lengkap, dokumen, verifikasi, penerimaan.
 *
 * @var array $r
 * @var string $csrf
 */
$statusBadge = [
    'pending' => ['Menunggu', 'background:#fef4e2;color:#9a5204;border-color:#f5deb8;'],
    'verified' => ['Terverifikasi', 'background:#e8efff;color:#2f5fe0;border-color:#c3d2fb;'],
    'accepted' => ['Diterima', 'background:#e3f7ee;color:#047857;border-color:#a7e3c8;'],
    'rejected' => ['Ditolak', 'background:#fdecee;color:#be123c;border-color:#f9c4cc;'],
];
[$label, $style] = $statusBadge[$r['status']] ?? ['?', ''];
$gender = $r['gender'] === 'M' ? 'Laki-laki' : ($r['gender'] === 'F' ? 'Perempuan' : '-');
$rows = [
    'NISN' => (string)($r['nisn'] ?? '-'),
    'Jenis Kelamin' => $gender,
    'Tempat / Tanggal Lahir' => trim((string)($r['birth_place'] ?? '-')) . ', ' . date('d M Y', strtotime((string)$r['birth_date'])),
    'Agama' => (string)($r['religion'] ?? '-'),
    'Asal Sekolah' => (string)($r['previous_school'] ?? '-'),
    'Alamat' => (string)($r['address'] ?? '-'),
    'Orang Tua / Wali' => (string)$r['parent_name'] . ' - ' . (string)$r['parent_phone'],
    'Email Orang Tua' => (string)($r['parent_email'] ?? '-'),
];
if (!empty($r['admin_note'])) {
    $rows['Catatan Admin'] = (string)$r['admin_note'];
}
?>
<div class="page-head">
    <div class="page-title">
        <h1><?= htmlspecialchars((string)$r['full_name'], ENT_QUOTES, 'UTF-8') ?></h1>
        <p>Nomor pendaftaran: <b><?= htmlspecialchars((string)$r['registration_number'], ENT_QUOTES, 'UTF-8') ?></b> - terdaftar <?= htmlspecialchars((string)date('d M Y H:i', strtotime((string)$r['created_at'])), ENT_QUOTES, 'UTF-8') ?></p>
    </div>
    <div class="page-actions">
        <a href="/admin/ppdb/verifikasi" class="btn btn-secondary">Verifikasi Berkas</a>
        <a href="/admin/ppdb" class="btn btn-emerald">Kembali</a>
    </div>
</div>

<div class="ppdb-split">
    <!-- Data Pendaftar -->
    <div class="ppdb-panel">
        <div style="display:flex;justify-content:space-between;align-items:center;gap:10px;margin-bottom:16px;">
            <h2 style="margin:0;">Data Pendaftar</h2>
            <span class="badge" style="<?= $style ?>"><?= $label ?></span>
        </div>
        <table style="width:100%;font-size:13.5px;border-collapse:collapse;">
            <tbody>
                <tr><td style="padding:8px 0;color:var(--ink-500);width:42%;border-bottom:1px solid #F1F4F6;">Nama Lengkap</td><td style="padding:8px 0;border-bottom:1px solid #F1F4F6;"><b><?= htmlspecialchars((string)$r['full_name'], ENT_QUOTES, 'UTF-8') ?></b></td></tr>
                <?php foreach ($rows as $key => $value): ?>
                    <tr>
                        <td style="padding:8px 0;color:var(--ink-500);border-bottom:1px solid #F1F4F6;"><?= htmlspecialchars($key, ENT_QUOTES, 'UTF-8') ?></td>
                        <td style="padding:8px 0;border-bottom:1px solid #F1F4F6;"><?= htmlspecialchars($value, ENT_QUOTES, 'UTF-8') ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <!-- Berkas + Aksi -->
    <div style="display:grid;gap:16px;">
        <div class="ppdb-panel">
            <h2>Berkas</h2>
            <?php
            $docs = [
                'kk' => 'Kartu Keluarga',
                'akta' => 'Akta Kelahiran',
                'ijazah' => 'Ijazah / SKL',
                'foto' => 'Pas Foto',
            ];
            $docVerification = \App\Repositories\PpdbRepository::decodeDocVerification($r['doc_verification'] ?? null);
            ?>
            <div style="display:grid;gap:2px;font-size:13.5px;">
                <?php foreach ($docs as $docField => $docLabel): ?>
                    <?php $file = $r['doc_' . $docField] ?? null; ?>
                    <?php $ver = $docVerification[$docField] ?? null; ?>
                    <?php $verStatus = is_array($ver) ? (string)($ver['status'] ?? 'pending') : 'pending'; ?>
                    <?php $verNote = is_array($ver) ? (string)($ver['note'] ?? '') : ''; ?>
                    <div style="display:flex;justify-content:space-between;align-items:center;gap:10px;padding:8px 0;border-bottom:1px solid #F1F4F6;">
                        <span style="color:var(--ink-600);">
                            <?= $docLabel ?>
                            <?php if ($verStatus === 'valid'): ?><span class="badge badge-success">valid</span>
                            <?php elseif ($verStatus === 'invalid'): ?><span class="badge badge-danger">tidak valid</span>
                            <?php elseif ($file !== null): ?><span class="badge badge-neutral">belum ditandai</span><?php endif; ?>
                            <?php if ($verNote !== ''): ?><br><span style="font-size:12px;color:var(--ink-500);"><?= htmlspecialchars($verNote, ENT_QUOTES, 'UTF-8') ?></span><?php endif; ?>
                        </span>
                        <?php if (!empty($file)): ?>
                            <a href="/admin/ppdb/docs/<?= htmlspecialchars((string)$file, ENT_QUOTES, 'UTF-8') ?>" target="_blank" class="btn btn-emerald btn-sm">Lihat</a>
                        <?php else: ?>
                            <span class="badge badge-neutral">Tidak ada</span>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>

        <?php if ($r['status'] !== 'accepted'): ?>
            <div class="ppdb-panel">
                <h2>Tandai Dokumen (per-berkas)</h2>
                <form method="post" action="/admin/ppdb/<?= (int)$r['id'] ?>/docs">
                    <input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8') ?>">
                    <?php foreach ($docs as $docField => $docLabel): ?>
                        <?php if (empty($r['doc_' . $docField])): continue; endif; ?>
                        <?php $ver = $docVerification[$docField] ?? null; ?>
                        <?php $verStatus = is_array($ver) ? (string)($ver['status'] ?? 'pending') : 'pending'; ?>
                        <div style="display:grid;grid-template-columns:1fr auto;gap:8px;align-items:center;padding:6px 0;border-bottom:1px solid #F1F4F6;">
                            <span style="font-size:13px;"><?= $docLabel ?></span>
                            <span style="display:flex;gap:8px;">
                                <select name="doc_status[<?= $docField ?>]" class="form-control" style="width:auto;font-size:12.5px;padding:4px 8px;">
                                    <option value="pending" <?= $verStatus === 'pending' ? 'selected' : '' ?>>Belum ditandai</option>
                                    <option value="valid" <?= $verStatus === 'valid' ? 'selected' : '' ?>>Valid</option>
                                    <option value="invalid" <?= $verStatus === 'invalid' ? 'selected' : '' ?>>Tidak valid</option>
                                </select>
                            </span>
                            <span style="grid-column:1 / -1;">
                                <input type="text" name="doc_note[<?= $docField ?>]" class="form-control" style="font-size:12.5px;padding:4px 8px;" maxlength="190" placeholder="Catatan (opsional)" value="<?= htmlspecialchars(is_array($ver) ? (string)($ver['note'] ?? '') : '', ENT_QUOTES, 'UTF-8') ?>">
                            </span>
                        </div>
                    <?php endforeach; ?>
                    <button type="submit" class="btn btn-primary" style="margin-top:12px;">Simpan Verifikasi Dokumen</button>
                </form>
            </div>

            <div class="ppdb-panel">
                <h2>Verifikasi Berkas</h2>
                <form method="post" action="/admin/ppdb/<?= (int)$r['id'] ?>/status">
                    <input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8') ?>">
                    <div class="field">
                        <label class="field-label">Status</label>
                        <select name="status" class="form-control">
                            <option value="verified" <?= $r['status'] === 'verified' ? 'selected' : '' ?>>Terverifikasi</option>
                            <option value="rejected" <?= $r['status'] === 'rejected' ? 'selected' : '' ?>>Ditolak</option>
                            <option value="pending" <?= $r['status'] === 'pending' ? 'selected' : '' ?>>Kembali ke Menunggu</option>
                        </select>
                    </div>
                    <div class="field">
                        <label class="field-label">Catatan (tampil saat cek status)</label>
                        <textarea name="admin_note" class="form-control" rows="2" maxlength="255"><?= htmlspecialchars((string)($r['admin_note'] ?? ''), ENT_QUOTES, 'UTF-8') ?></textarea>
                    </div>
                    <button type="submit" class="btn btn-primary">Simpan Status</button>
                </form>
            </div>

            <div class="ppdb-panel">
                <h2>Terima sebagai Siswa</h2>
                <form method="post" action="/admin/ppdb/<?= (int)$r['id'] ?>/accept" data-confirm="Terima pendaftar ini sebagai siswa baru?" data-confirm-title="Terima sebagai Siswa" data-confirm-ok="Terima">
                    <input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8') ?>">
                    <button type="submit" class="btn btn-primary">Terima &amp; Buat Akun</button>
                </form>
            </div>
        <?php else: ?>
            <div class="ppdb-panel">
                <h2>Sudah Diterima</h2>
                <p class="muted" style="margin:0;font-size:13px;line-height:1.6;">Pendaftar ini telah dijadikan siswa (ID siswa: <?= (int)$r['accepted_student_id'] ?>). Atur kelas via Data Master - Siswa.</p>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php
$content = ob_get_clean();
$activeMenu = 'ppdb_pendaftar';
require dirname(__DIR__, 2) . '/layouts/admin.php';
