<?php
/**
 * Halaman masuk portal siswa.
 *
 * @var string $csrf
 * @var string $next
 * @var string|null $error
 * @var array<string, string>|null $old
 */

$e = static fn($value): string => htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
$old = is_array($old ?? null) ? $old : [];
$identifier = (string)($old['nisn'] ?? '');

ob_start();
?>
<form class="auth-form" method="post" action="/login">
    <input type="hidden" name="_csrf" value="<?= $e($csrf) ?>">
    <?php if (($next ?? '') !== ''): ?>
        <input type="hidden" name="next" value="<?= $e($next) ?>">
    <?php endif; ?>

    <div class="auth-field">
        <label for="nisn">NIS atau NISN</label>
        <input
            id="nisn"
            name="nisn"
            type="text"
            autocomplete="username"
            autocapitalize="none"
            spellcheck="false"
            required
            placeholder="Contoh: 2425.10.001 atau 0094309541"
            value="<?= $e($identifier) ?>"
            <?= $identifier === '' ? '' : 'autofocus' ?>
        >
    </div>

    <div class="auth-field">
        <label for="password">PIN atau password</label>
        <div class="auth-control auth-password">
            <input id="password" type="password" name="password" autocomplete="current-password" required placeholder="PIN atau password">
            <button type="button" class="auth-toggle" data-target="password" aria-label="Tampilkan PIN atau password" aria-pressed="false">
                <svg class="eye-open" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2.5 12S6 5.5 12 5.5 21.5 12 21.5 12 18 18.5 12 18.5 2.5 12 2.5 12Z"/><circle cx="12" cy="12" r="3"/></svg>
                <svg class="eye-off" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 3l18 18"/><path d="M10.6 6.1A9.8 9.8 0 0 1 12 5.5c6 0 9.5 6.5 9.5 6.5a16 16 0 0 1-3.3 4"/><path d="M6.6 6.7A16 16 0 0 0 2.5 12S6 18.5 12 18.5a9.7 9.7 0 0 0 4.2-.9"/><path d="M9.9 9.9a3 3 0 0 0 4.2 4.2"/></svg>
            </button>
        </div>
    </div>

    <button type="submit" class="btn btn-primary auth-submit">Masuk ke portal siswa</button>

    <a class="auth-help" href="/kontak">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="4" y="10" width="16" height="10" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3"/><path d="M12 14v2"/></svg>
        Lupa PIN atau password? Hubungi admin
    </a>
</form>
<?php
$authContent = (string)ob_get_clean();

$authMode = 'student';
$authTitle = 'Masuk portal siswa';
$authKicker = 'Masuk portal';
$authHeading = 'Masuk portal siswa';
$authLead = 'Masuk dengan NIS atau NISN dan PIN/password dari sekolah.';
$authError = (string)($error ?? '');
$authSwitch = 'Admin atau guru? <a href="/admin/login">Masuk di sini</a>';

require __DIR__ . '/_shell.php';
