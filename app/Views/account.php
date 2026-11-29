<?php
ob_start();
/**
 * @var array $profile
 * @var string $csrf
 */

use App\Core\Auth;
use App\Core\SchoolProfile;

$initial = strtoupper(mb_substr(trim((string)($profile['full_name'] ?? 'U')), 0, 1));
$photo = trim((string)($profile['photo_path'] ?? ''));
$photoUrl = SchoolProfile::avatarUrl($photo);
$role = (string)($profile['role'] ?? 'student');
$roleLabel = match ($role) {
    'admin' => 'Administrator',
    'teacher' => 'Guru / Pengawas',
    default => 'Siswa',
};
$isStudent = $role === 'student';
?>
<div class="page-head">
    <div class="page-title">
        <h1>Pengaturan Akun</h1>
        <p>Kelola informasi profil dan keamanan akun Anda.</p>
    </div>
</div>

<form method="post" action="/account" enctype="multipart/form-data" class="settings-page">
    <input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8') ?>">

    <div class="split-2 split-even">
        <section class="profile-card">
            <span class="avatar avatar-lg" style="display:grid;place-items:center;background:var(--brand-100);color:var(--brand-900);font-weight:800;font-size:34px;overflow:hidden;">
                <?php if ($photoUrl !== ''): ?>
                    <img src="<?= htmlspecialchars($photoUrl, ENT_QUOTES, 'UTF-8') ?>" alt="Foto profil" style="width:100%;height:100%;object-fit:cover;">
                <?php else: ?>
                    <?= htmlspecialchars($initial, ENT_QUOTES, 'UTF-8') ?>
                <?php endif; ?>
            </span>
            <h2><?= htmlspecialchars((string)($profile['full_name'] ?? 'Pengguna'), ENT_QUOTES, 'UTF-8') ?></h2>
            <div class="role"><?= htmlspecialchars($roleLabel, ENT_QUOTES, 'UTF-8') ?></div>
            <div class="bio">“<?= htmlspecialchars((string)(trim((string)($profile['bio'] ?? '')) !== '' ? $profile['bio'] : 'Belum ada bio.'), ENT_QUOTES, 'UTF-8') ?>”</div>

            <div class="field mt-3 mb-0">
                <label class="field-label" for="bio">Bio Singkat</label>
                <textarea id="bio" name="bio" rows="3" maxlength="255" class="form-control" placeholder="Ceritakan singkat tentang Anda"><?= htmlspecialchars((string)($profile['bio'] ?? ''), ENT_QUOTES, 'UTF-8') ?></textarea>
            </div>
        </section>

        <section class="settings-card">
            <h2>Informasi Privasi</h2>
            <div class="field">
                <label class="field-label" for="username">Username</label>
                <input type="text" id="username" name="username" required maxlength="80" class="form-control" value="<?= htmlspecialchars((string)($profile['username'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
            </div>
            <div class="field">
                <label class="field-label" for="full_name">Nama Lengkap</label>
                <input type="text" id="full_name" name="full_name" required maxlength="160" class="form-control" value="<?= htmlspecialchars((string)($profile['full_name'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
            </div>
            <div class="field">
                <label class="field-label" for="password">Password Baru</label>
                <input type="password" id="password" name="password" autocomplete="new-password" class="form-control" placeholder="Kosongkan jika tidak ingin mengubah">
            </div>
            <div class="field">
                <label class="field-label" for="current_password">Password Saat Ini</label>
                <input type="password" id="current_password" name="current_password" autocomplete="current-password" class="form-control">
            </div>
            <div class="field">
                <label class="field-label" for="photo">Foto Profil</label>
                <div class="upload-row">
                    <label class="file-btn">
                        Pilih Foto
                        <input type="file" id="photo" name="photo" accept="image/*">
                    </label>
                    <span class="file-name"><?= $photo !== '' ? 'Foto saat ini terpasang' : 'Belum ada foto' ?></span>
                </div>
            </div>
            <div class="flex justify-end items-center gap-2 mt-3">
                <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
            </div>
        </section>
    </div>
</form>

<?php
$content = ob_get_clean();
$activeMenu = 'account';
$roleNow = (string)(Auth::role() ?? 'student');
require __DIR__ . ($roleNow === 'student' ? '/layouts/student.php' : '/layouts/admin.php');
