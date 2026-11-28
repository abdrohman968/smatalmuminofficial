<?php
/**
 * Halaman masuk portal administrator dan guru.
 *
 * @var string $csrf
 * @var string|null $error
 * @var array<string, string>|null $old
 */

$e = static fn($value): string => htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
$old = is_array($old ?? null) ? $old : [];
$username = (string)($old['username'] ?? '');

ob_start();
?>
<form class="auth-form" method="post" action="/admin/login">
    <input type="hidden" name="_csrf" value="<?= $e($csrf) ?>">

    <div class="auth-field">
        <label for="username">Username</label>
        <input
            id="username"
            name="username"
            type="text"
            autocomplete="username"
            autocapitalize="none"
            spellcheck="false"
            required
            placeholder="Masukkan username administrator"
            value="<?= $e($username) ?>"
            <?= $username === '' ? '' : 'autofocus' ?>
        >
    </div>

    <div class="auth-field">
        <label for="password">Password</label>
        <div class="auth-control auth-password">
            <input id="password" type="password" name="password" autocomplete="current-password" required placeholder="Masukkan password">
            <button type="button" class="auth-toggle" data-target="password" aria-label="Tampilkan password" aria-pressed="false">
                <svg class="eye-open" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2.5 12S6 5.5 12 5.5 21.5 12 21.5 12 18 18.5 12 18.5 2.5 12 2.5 12Z"/><circle cx="12" cy="12" r="3"/></svg>
                <svg class="eye-off" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 3l18 18"/><path d="M10.6 6.1A9.8 9.8 0 0 1 12 5.5c6 0 9.5 6.5 9.5 6.5a16 16 0 0 1-3.3 4"/><path d="M6.6 6.7A16 16 0 0 0 2.5 12S6 18.5 12 18.5a9.7 9.7 0 0 0 4.2-.9"/><path d="M9.9 9.9a3 3 0 0 0 4.2 4.2"/></svg>
            </button>
        </div>
    </div>

    <button type="submit" class="btn btn-primary auth-submit">Masuk ke portal admin</button>

    <a class="auth-help" href="/kontak">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="4" y="10" width="16" height="10" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3"/><path d="M12 14v2"/></svg>
        Lupa Password? Hubungi admin sekolah
    </a>
</form>
<?php
$authContent = (string)ob_get_clean();

$authMode = 'admin';
$authTitle = 'Masuk portal administrator';
$authKicker = 'Area terbatas';
$authHeading = 'Masuk administrator';
$authLead = 'Gunakan akun administrator atau guru yang terdaftar di sekolah.';
$authError = (string)($error ?? '');
$authSwitch = '';

require __DIR__ . '/_shell.php';
