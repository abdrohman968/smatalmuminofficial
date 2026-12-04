<?php
/**
 * Formulir pendaftaran SPMB (publik).
 *
 * @var array $settings
 * @var string $csrf
 * @var array<string, string> $requiredDocs
 * @var array<string, string> $errors
 * @var array<string, string> $old
 */

use App\Core\SchoolProfile;

$e = static fn($value): string => htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
$year = trim((string)($settings['ppdb_year'] ?? ''));
$errors = $errors ?? [];
$old = $old ?? [];

$value = static fn(string $key): string => (string)($old[$key] ?? '');
$state = static fn(string $key): string => isset($errors[$key]) ? ' has-error' : '';
$aria = static fn(string $key): string => isset($errors[$key])
    ? ' aria-invalid="true" aria-describedby="err_' . $key . '"'
    : '';
$errorText = static function (string $key) use ($errors, $e): string {
    if (!isset($errors[$key])) {
        return '';
    }
    return '<p class="field-error" id="err_' . $e($key) . '">' . $e($errors[$key]) . '</p>';
};

$documents = [
    'kk' => ['label' => 'Kartu Keluarga', 'icon' => 'M4 5h16v14H4zM9 11a2 2 0 1 0 0-4 2 2 0 0 0 0 4zM6.5 17c.6-1.4 1.5-2.2 2.5-2.2s1.9.8 2.5 2.2M13 10h4M13 14h4'],
    'akta' => ['label' => 'Akta Kelahiran', 'icon' => 'M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8zM14 2v6h6'],
    'ijazah' => ['label' => 'Ijazah / SKL', 'icon' => 'M12 4a5 5 0 1 0 0 10 5 5 0 0 0 0-10zM8.5 13l-1.5 8 5-3 5 3-1.5-8'],
    'foto' => ['label' => 'Pas Foto', 'icon' => 'M12 4a4 4 0 1 0 0 8 4 4 0 0 0 0-8zM4 21c1.5-4 4.5-6 8-6s6.5 2 8 6'],
];
$turnstileSiteKey = (string)($turnstileSiteKey ?? '');
$turnstileRequired = (bool)($turnstileRequired ?? false);

ob_start();
?>

<section class="page-hero ppdb-hero">
    <div class="container">
        <span class="eyebrow"><?= $year !== '' ? 'SPMB ' . $e($year) : 'SPMB' ?></span>
        <h1>Formulir pendaftaran</h1>
        <p class="lead">Isi data calon murid dan orang tua atau wali. Berkas bertanda opsional boleh dilengkapi saat verifikasi berkas.</p>
    </div>
</section>

<section class="section">
    <div class="container">
        <form class="ppdb-card" action="/ppdb/register" method="post" enctype="multipart/form-data">
            <input type="hidden" name="_csrf" value="<?= $e($csrf) ?>">

            <?php if ($errors !== []): ?>
                <div class="form-error-summary" role="alert">
                    <strong>Pendaftaran belum terkirim</strong>
                    <p>Periksa kembali isian berikut, lalu kirim ulang formulir. Berkas yang sudah dipilih perlu dipilih ulang.</p>
                    <ul>
                        <?php foreach ($errors as $message): ?>
                            <li><?= $e($message) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <fieldset class="ppdb-step">
                <legend>
                    <span class="ppdb-step-num" aria-hidden="true">1</span>
                    Data calon murid
                    <span class="ppdb-step-note">Kolom bertanda <span class="req">*</span> wajib diisi</span>
                </legend>

                <div class="form-grid">
                    <div class="field field-full<?= $state('full_name') ?>">
                        <label for="full_name">Nama lengkap <span class="req">*</span></label>
                        <input type="text" id="full_name" name="full_name" required maxlength="120" placeholder="Nama sesuai akta kelahiran" autocomplete="name" value="<?= $e($value('full_name')) ?>"<?= $aria('full_name') ?>>
                        <?= $errorText('full_name') ?>
                    </div>
                    <div class="field<?= $state('nisn') ?>">
                        <label for="nisn">NISN <span class="opt">(opsional)</span></label>
                        <input type="text" id="nisn" name="nisn" maxlength="20" placeholder="10 digit, bila ada" inputmode="numeric" value="<?= $e($value('nisn')) ?>"<?= $aria('nisn') ?>>
                        <?= $errorText('nisn') ?>
                    </div>
                    <div class="field<?= $state('gender') ?>">
                        <label for="gender">Jenis kelamin <span class="opt">(opsional)</span></label>
                        <select id="gender" name="gender"<?= $aria('gender') ?>>
                            <option value="">Tidak diisi</option>
                            <option value="M"<?= $value('gender') === 'M' ? ' selected' : '' ?>>Laki-laki</option>
                            <option value="F"<?= $value('gender') === 'F' ? ' selected' : '' ?>>Perempuan</option>
                        </select>
                        <?= $errorText('gender') ?>
                    </div>
                    <div class="field<?= $state('birth_place') ?>">
                        <label for="birth_place">Tempat lahir <span class="opt">(opsional)</span></label>
                        <input type="text" id="birth_place" name="birth_place" maxlength="100" value="<?= $e($value('birth_place')) ?>"<?= $aria('birth_place') ?>>
                        <?= $errorText('birth_place') ?>
                    </div>
                    <div class="field<?= $state('birth_date') ?>">
                        <label for="birth_date">Tanggal lahir <span class="req">*</span></label>
                        <input type="date" id="birth_date" name="birth_date" required value="<?= $e($value('birth_date')) ?>"<?= $aria('birth_date') ?>>
                        <?= $errorText('birth_date') ?>
                    </div>
                    <div class="field<?= $state('religion') ?>">
                        <label for="religion">Agama <span class="opt">(opsional)</span></label>
                        <input type="text" id="religion" name="religion" maxlength="30" value="<?= $e($value('religion')) ?>"<?= $aria('religion') ?>>
                        <?= $errorText('religion') ?>
                    </div>
                    <div class="field<?= $state('previous_school') ?>">
                        <label for="previous_school">Asal sekolah <span class="opt">(opsional)</span></label>
                        <input type="text" id="previous_school" name="previous_school" maxlength="120" placeholder="Nama SMP atau MTs asal" value="<?= $e($value('previous_school')) ?>"<?= $aria('previous_school') ?>>
                        <?= $errorText('previous_school') ?>
                    </div>
                    <div class="field field-full<?= $state('address') ?>">
                        <label for="address">Alamat <span class="opt">(opsional)</span></label>
                        <textarea id="address" name="address" rows="3"<?= $aria('address') ?>><?= $e($value('address')) ?></textarea>
                        <?= $errorText('address') ?>
                    </div>
                </div>
            </fieldset>

            <fieldset class="ppdb-step">
                <legend>
                    <span class="ppdb-step-num" aria-hidden="true">2</span>
                    Orang tua atau wali
                </legend>

                <div class="form-grid">
                    <div class="field<?= $state('parent_name') ?>">
                        <label for="parent_name">Nama orang tua atau wali <span class="req">*</span></label>
                        <input type="text" id="parent_name" name="parent_name" required maxlength="120" value="<?= $e($value('parent_name')) ?>"<?= $aria('parent_name') ?>>
                        <?= $errorText('parent_name') ?>
                    </div>
                    <div class="field<?= $state('parent_phone') ?>">
                        <label for="parent_phone">Nomor HP <span class="req">*</span></label>
                        <input type="tel" id="parent_phone" name="parent_phone" required maxlength="30" placeholder="08xx" autocomplete="tel" value="<?= $e($value('parent_phone')) ?>"<?= $aria('parent_phone') ?>>
                        <?= $errorText('parent_phone') ?>
                    </div>
                    <div class="field field-full<?= $state('parent_email') ?>">
                        <label for="parent_email">Email <span class="opt">(opsional)</span></label>
                        <input type="email" id="parent_email" name="parent_email" maxlength="150" autocomplete="email" value="<?= $e($value('parent_email')) ?>"<?= $aria('parent_email') ?>>
                        <?= $errorText('parent_email') ?>
                    </div>
                </div>
            </fieldset>

            <fieldset class="ppdb-step">
                <legend>
                    <span class="ppdb-step-num" aria-hidden="true">3</span>
                    Unggah berkas
                </legend>

                <div class="file-grid">
                    <?php foreach ($documents as $key => $doc): ?>
                        <?php
                        $required = isset($requiredDocs[$key]);
                        $docError = isset($errors['doc_' . $key]);
                        ?>
                        <div class="file-field">
                            <label class="file-box<?= $docError ? ' has-error' : '' ?>" for="doc_<?= $e($key) ?>">
                                <span class="file-icon" aria-hidden="true">
                                    <svg viewBox="0 0 24 24"><path d="<?= $e($doc['icon']) ?>"/></svg>
                                </span>
                                <span class="file-copy">
                                    <b><?= $e($doc['label']) ?><?= $required ? ' <span class="req" aria-hidden="true">*</span>' : '' ?></b>
                                    <span data-file-status>Belum ada berkas dipilih</span>
                                </span>
                                <span class="file-action" aria-hidden="true">Pilih berkas</span>
                                <input class="sr-only" type="file" id="doc_<?= $e($key) ?>" name="doc_<?= $e($key) ?>" accept=".jpg,.jpeg,.png,.webp,.pdf"<?= $required ? ' required' : '' ?><?= $docError ? ' aria-invalid="true" aria-describedby="err_doc_' . $e($key) . '"' : '' ?>>
                            </label>
                            <?= $errorText('doc_' . $key) ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            </fieldset>

            <fieldset class="ppdb-step">
                <legend>
                    <span class="ppdb-step-num" aria-hidden="true">4</span>
                    Persetujuan &amp; verifikasi
                </legend>

                <div class="form-grid">
                    <div class="field field-full<?= $state('consent') ?>">
                        <label class="check-line" for="consent">
                            <input type="checkbox" id="consent" name="consent" value="1" required<?= $aria('consent') ?>>
                            <span>Saya menyetujui pengolahan data pribadi calon murid dan orang tua/wali oleh sekolah untuk keperluan seleksi penerimaan murid baru, sesuai UU PDP No. 27 Tahun 2022. <span class="req">*</span></span>
                        </label>
                        <?= $errorText('consent') ?>
                    </div>
                    <?php if ($turnstileSiteKey !== ''): ?>
                        <div class="field field-full<?= $state('turnstile') ?>">
                            <div class="cf-turnstile" data-sitekey="<?= $e($turnstileSiteKey) ?>" data-theme="light" data-language="id"></div>
                            <?= $errorText('turnstile') ?>
                        </div>
                    <?php endif; ?>
                </div>
            </fieldset>

            <p class="ppdb-hint">Nomor pendaftaran terbit otomatis setelah formulir dikirim. Simpan nomor tersebut untuk memeriksa status seleksi.</p>

            <?php if ($turnstileRequired && $turnstileSiteKey === ''): ?>
                <div class="alert alert-danger" style="margin-bottom:16px;">
                    Formulir pendaftaran belum siap: verifikasi manusia (captcha) belum dikonfigurasi. Hubungi sekolah.
                </div>
            <?php endif; ?>

            <div class="ppdb-actions">
                <button type="submit" class="btn btn-primary"<?= ($turnstileRequired && $turnstileSiteKey === '') ? ' disabled' : '' ?>>Kirim pendaftaran</button>
                <a href="/spmb" class="btn btn-outline">Kembali ke informasi SPMB</a>
            </div>
        </form>
    </div>
</section>
<?php if ($turnstileSiteKey !== ''): ?>
<script nonce="<?= \App\Core\Csp::nonce() ?>" src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>
<?php endif; ?>
<script nonce="<?= \App\Core\Csp::nonce() ?>" src="/assets/js/spmb-wizard.js?v=20261116" defer></script>
<?php
$ppdbContent = ob_get_clean();
$ppdbTitle = 'Formulir Pendaftaran SPMB - ' . SchoolProfile::name();
$ppdbActive = 'register';
require __DIR__ . '/_shell.php';