<?php
/**
 * Cek status pendaftaran SPMB (nomor pendaftaran + tanggal lahir).
 *
 * @var array $settings
 * @var array|null $found
 * @var bool $searched
 * @var string $csrf
 */

use App\Core\SchoolProfile;

$e = static fn($value): string => htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');

$statusMap = [
    'pending' => ['Menunggu verifikasi', 'status-pending'],
    'verified' => ['Berkas terverifikasi', 'status-verified'],
    'accepted' => ['Diterima', 'status-accepted'],
    'rejected' => ['Tidak lolos', 'status-rejected'],
];

$errors = $errors ?? [];
$old = $old ?? [];
$value = static fn(string $key): string => (string)($old[$key] ?? '');

ob_start();
?>
<section class="page-hero ppdb-hero">
    <div class="container">
        <span class="eyebrow">SPMB</span>
        <h1>Cek status pendaftaran</h1>
        <p class="lead">Masukkan nomor pendaftaran yang Anda terima setelah mengirim formulir, beserta tanggal lahir calon murid.</p>
    </div>
</section>

<section class="section">
    <div class="container">
        <div class="ppdb-card ppdb-card-narrow">
            <form action="/ppdb/check" method="post">
                <input type="hidden" name="_csrf" value="<?= $e($csrf) ?>">

                <?php if ($errors !== []): ?>
                    <div class="form-error-summary" role="alert">
                        <strong>Data belum lengkap</strong>
                        <p>Lengkapi kolom berikut, lalu cek status kembali.</p>
                        <ul>
                            <?php foreach ($errors as $message): ?>
                                <li><?= $e($message) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>

                <div class="ppdb-fields">
                    <div class="field<?= isset($errors['registration_number']) ? ' has-error' : '' ?>">
                        <label for="registration_number">Nomor pendaftaran</label>
                        <input type="text" id="registration_number" name="registration_number" required placeholder="Contoh: PPDB2026-0001" autocomplete="off" value="<?= $e($value('registration_number')) ?>"<?= isset($errors['registration_number']) ? ' aria-invalid="true" aria-describedby="err_registration_number"' : '' ?>>
                        <?php if (isset($errors['registration_number'])): ?>
                            <p class="field-error" id="err_registration_number"><?= $e($errors['registration_number']) ?></p>
                        <?php endif; ?>
                    </div>

                    <div class="field<?= isset($errors['birth_date']) ? ' has-error' : '' ?>">
                        <label for="birth_date">Tanggal lahir</label>
                        <input type="date" id="birth_date" name="birth_date" required value="<?= $e($value('birth_date')) ?>"<?= isset($errors['birth_date']) ? ' aria-invalid="true" aria-describedby="err_birth_date"' : '' ?>>
                        <?php if (isset($errors['birth_date'])): ?>
                            <p class="field-error" id="err_birth_date"><?= $e($errors['birth_date']) ?></p>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="ppdb-actions">
                    <button type="submit" class="btn btn-primary">Cek status</button>
                </div>
            </form>

            <?php if ($searched): ?>
                <?php if ($found !== null): ?>
                    <?php [$label, $statusClass] = $statusMap[(string)$found['status']] ?? ['Status belum diketahui', 'status-pending']; ?>
                    <div class="result-block">
                        <span class="status-pill <?= $e($statusClass) ?>"><?= $e($label) ?></span>
                        <h2>Data pendaftaran</h2>
                        <ul class="detail-list">
                            <li><span>Nama</span><strong><?= $e((string)$found['full_name']) ?></strong></li>
                            <li><span>Nomor pendaftaran</span><strong><?= $e((string)$found['registration_number']) ?></strong></li>
                            <li><span>Tanggal daftar</span><strong><?= $e(date('j F Y', strtotime((string)$found['created_at']))) ?></strong></li>
                        </ul>
                        <?php if (!empty($found['admin_note'])): ?>
                            <div class="info-note">
                                <strong>Catatan sekolah:</strong> <?= $e((string)$found['admin_note']) ?>
                            </div>
                        <?php endif; ?>
                        <?php
                        $docVer = \App\Repositories\PpdbRepository::decodeDocVerification($found['doc_verification'] ?? null);
                        if ($docVer !== []):
                            $docVerLabels = ['kk' => 'Kartu Keluarga', 'akta' => 'Akta Kelahiran', 'ijazah' => 'Ijazah / SKL', 'foto' => 'Pas Foto'];
                            $docVerText = ['valid' => 'Diverifikasi', 'invalid' => 'Perlu diperbaiki', 'pending' => 'Diperiksa'];
                        ?>
                            <div class="info-note">
                                <strong>Status dokumen:</strong>
                                <ul style="margin:6px 0 0;padding-left:18px;font-size:inherit;">
                                    <?php foreach ($docVerLabels as $docField => $docLabel): ?>
                                        <?php if (isset($docVer[$docField]) && is_array($docVer[$docField])): ?>
                                            <li><?= $e($docLabel) ?>: <?= $e($docVerText[(string)($docVer[$docField]['status'] ?? 'pending')] ?? 'Diperiksa') ?></li>
                                        <?php endif; ?>
                                    <?php endforeach; ?>
                                </ul>
                            </div>
                        <?php endif; ?>
                        <div class="ppdb-actions">
                            <a href="/spmb/kartu/<?= $e((string)$found['registration_number']) ?>?tgl=<?= $e($value('birth_date')) ?>" class="btn btn-primary">Unduh Kartu Pendaftaran (PDF)</a>
                        </div>
                    </div>
                <?php else: ?>
                    <div class="notice-warning" role="alert">
                        Data tidak ditemukan. Periksa kembali nomor pendaftaran dan tanggal lahir, lalu coba lagi.
                    </div>
                <?php endif; ?>
            <?php endif; ?>

            <p class="ppdb-hint">Lupa nomor pendaftaran? Hubungi sekolah melalui halaman <a href="/kontak">kontak</a> dengan menyebutkan nama lengkap calon murid.</p>
        </div>
    </div>
</section>
<?php
$ppdbContent = ob_get_clean();
$ppdbTitle = 'Cek Status Pendaftaran SPMB - ' . SchoolProfile::name();
$ppdbActive = 'check';
require __DIR__ . '/_shell.php';
