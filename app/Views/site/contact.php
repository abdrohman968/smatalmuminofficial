<?php
/**
 * Halaman kontak dan formulir pesan.
 *
 * @var array $profile
 * @var array $faqs
 * @var bool $submitted
 * @var string $csrf
 * @var array<string, string> $errors
 * @var array<string, string> $old
 */

use App\Core\MenuHero;
use App\Core\SchoolProfile;

$e = static fn($value): string => htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
$errors = is_array($errors ?? null) ? $errors : [];
$old = is_array($old ?? null) ? $old : [];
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

$address = SchoolProfile::addressLine();
$phone = SchoolProfile::phone();
$whatsapp = SchoolProfile::whatsappUrl();
$email = trim((string)($profile['email'] ?? ''));
$mapsUrl = trim((string)($profile['maps_url'] ?? ''));
$website = trim((string)($profile['website'] ?? ''));
?>

<section class="page-hero<?= MenuHero::has($hero ?? []) ? ' hero-photo' : '' ?>"<?= MenuHero::style($hero ?? []) ?>>
    <div class="container">
        <span class="eyebrow">Kontak</span>
        <h1>Hubungi sekolah</h1>
        <p class="lead">Sampaikan pertanyaan tentang SPMB, layanan CBT, atau informasi sekolah. Pesan akan diterima pengelola situs dan ditindaklanjuti melalui kontak yang Anda cantumkan.</p>
    </div>
</section>

<section class="section" id="formulir">
    <div class="container contact-layout">
        <div class="contact-info">
            <?php if ($address !== ''): ?>
                <div class="contact-block">
                    <h2>Alamat</h2>
                    <p><?= $e($address) ?></p>
                    <?php if ($mapsUrl !== ''): ?>
                        <p><a href="<?= $e($mapsUrl) ?>" target="_blank" rel="noopener noreferrer">Lihat di peta</a></p>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

            <div class="contact-block">
                <h2>Kontak resmi</h2>
                <?php if ($phone !== ''): ?>
                    <p>Telepon: <a href="tel:<?= $e(preg_replace('/[^0-9+]/', '', $phone) ?? $phone) ?>"><?= $e($phone) ?></a></p>
                <?php endif; ?>
                <?php if ($whatsapp !== ''): ?>
                    <p>WhatsApp: <a href="<?= $e($whatsapp) ?>" target="_blank" rel="noopener noreferrer">Kirim pesan WhatsApp</a></p>
                <?php endif; ?>
                <?php if ($email !== ''): ?>
                    <p>Email: <a href="mailto:<?= $e($email) ?>"><?= $e($email) ?></a></p>
                <?php endif; ?>
                <?php if ($website !== ''): ?>
                    <p>Website: <a href="<?= $e($website) ?>" target="_blank" rel="noopener noreferrer"><?= $e($website) ?></a></p>
                <?php endif; ?>
                <?php if ($phone === '' && $whatsapp === '' && $email === '' && $website === ''): ?>
                    <p>Kontak resmi belum diisi oleh pengelola situs. Gunakan formulir pesan di samping.</p>
                <?php endif; ?>
            </div>

            <div class="contact-block">
                <h2>Jam layanan</h2>
                <p>Jam layanan administrasi mengikuti ketentuan sekolah. Untuk memastikan waktu kedatangan, hubungi kontak resmi terlebih dahulu.</p>
            </div>

            <?php if ($faqs !== []): ?>
                <div class="contact-block">
                    <h2>Pertanyaan umum</h2>
                    <div class="side-links">
                        <?php foreach ($faqs as $faq): ?>
                            <a href="/faq"><?= $e((string)$faq['question']) ?></a>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>
        </div>

        <div class="contact-form-card">
            <h2>Kirim pesan</h2>
            <p>Kolom bertanda bintang wajib diisi. Kami tidak mempublikasikan pesan yang Anda kirim.</p>

            <?php if ($submitted): ?>
                <div class="info-note notice-success">
                    Pesan Anda sudah diterima. Terima kasih.
                </div>
            <?php endif; ?>

            <?php if ($errors !== []): ?>
                <div class="form-error-summary" role="alert">
                    <strong>Pesan belum terkirim</strong>
                    <p>Periksa kembali isian berikut, lalu kirim ulang formulir.</p>
                    <ul>
                        <?php foreach ($errors as $errorMessage): ?>
                            <li><?= $e($errorMessage) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <form method="post" action="/kontak" class="contact-form">
                <input type="hidden" name="_csrf" value="<?= $e($csrf) ?>">
                <div class="honeypot" aria-hidden="true">
                    <label for="website">Website</label>
                    <input type="text" id="website" name="website" tabindex="-1" autocomplete="off">
                </div>

                <div class="form-grid">
                    <div class="field<?= $state('name') ?>">
                        <label for="name">Nama <span aria-hidden="true">*</span></label>
                        <input type="text" id="name" name="name" maxlength="160" required autocomplete="name" value="<?= $e($value('name')) ?>"<?= $aria('name') ?>>
                        <?= $errorText('name') ?>
                    </div>
                    <div class="field<?= $state('email') ?>">
                        <label for="email">Email</label>
                        <input type="email" id="email" name="email" maxlength="190" autocomplete="email" value="<?= $e($value('email')) ?>"<?= $aria('email') ?>>
                        <?= $errorText('email') ?>
                    </div>
                    <div class="field<?= $state('phone') ?>">
                        <label for="phone">Nomor telepon / WhatsApp</label>
                        <input type="tel" id="phone" name="phone" maxlength="40" autocomplete="tel" value="<?= $e($value('phone')) ?>"<?= $aria('phone') ?>>
                        <?= $errorText('phone') ?>
                    </div>
                    <div class="field<?= $state('subject') ?>">
                        <label for="subject">Subjek <span aria-hidden="true">*</span></label>
                        <input type="text" id="subject" name="subject" maxlength="190" required value="<?= $e($value('subject')) ?>"<?= $aria('subject') ?>>
                        <?= $errorText('subject') ?>
                    </div>
                    <div class="field field-full<?= $state('message') ?>">
                        <label for="message">Pesan <span aria-hidden="true">*</span></label>
                        <textarea id="message" name="message" maxlength="5000" required<?= $aria('message') ?>><?= $e($value('message')) ?></textarea>
                        <?php if (!isset($errors['message'])): ?>
                            <span class="hint">Tuliskan pertanyaan secara jelas, minimal 10 karakter.</span>
                        <?php endif; ?>
                        <?= $errorText('message') ?>
                    </div>
                </div>

                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">Kirim pesan</button>
                    <span class="form-note">Data hanya digunakan untuk menindaklanjuti pesan Anda.</span>
                </div>
            </form>
        </div>
    </div>
</section>