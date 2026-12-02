<?php
ob_start();
/**
 * @var array $user
 * @var array $profile
 * @var string $csrf
 */
$fullName = (string)($profile['full_name'] ?? $user['name'] ?? 'Siswa');
$username = (string)($profile['username'] ?? $user['username'] ?? '-');
$nisn = trim((string)($profile['nisn'] ?? '')) ?: '-';
$studentNumber = trim((string)($profile['student_number'] ?? '')) ?: '-';
$className = trim((string)($profile['class_name'] ?? '')) ?: '-';
$majorName = trim((string)($profile['major_name'] ?? '')) ?: '-';
$photoPath = trim((string)($profile['photo_path'] ?? $user['photo_path'] ?? ''));
?>
<div class="page-head">
    <div class="page-title">
        <h1>Profil Peserta</h1>
        <p>Identitas resmi peserta ujian. Username dan kata sandi dikelola oleh admin sekolah.</p>
    </div>
</div>

<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(280px,1fr));gap:18px;">
    <section style="background:#ffffff;border:1px solid rgba(15,23,42,0.08);border-radius:18px;padding:22px;box-shadow:0 6px 18px rgba(15,23,42,0.04);text-align:center;">
        <div style="width:104px;height:104px;border-radius:50%;margin:0 auto 14px;overflow:hidden;background:#e2e8f0;display:grid;place-items:center;border:3px solid #2563eb;">
            <?php if ($photoPath !== ''): ?>
                <img src="<?= htmlspecialchars($photoPath, ENT_QUOTES, 'UTF-8') ?>" alt="Foto Profil" style="width:100%;height:100%;object-fit:cover;">
            <?php else: ?>
                <svg viewBox="0 0 24 24" style="width:46px;height:46px;stroke:#475569;fill:none;stroke-width:1.8;"><circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/></svg>
            <?php endif; ?>
        </div>
        <h2 style="margin:0 0 4px;font-size:18px;font-weight:800;color:#0f172a;"><?= htmlspecialchars($fullName, ENT_QUOTES, 'UTF-8') ?></h2>
        <p style="margin:0 0 16px;font-size:13px;color:#475569;"><?= htmlspecialchars($className . ' • ' . $majorName, ENT_QUOTES, 'UTF-8') ?></p>

        <form method="post" action="/student/profile/photo" enctype="multipart/form-data" style="display:grid;gap:10px;text-align:left;">
            <input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8') ?>">
            <label style="font-size:12.5px;font-weight:700;color:#0f172a;" for="photoInput">Ubah Foto Profil (JPG/PNG/WEBP, maks 2MB)</label>
            <input type="file" id="photoInput" name="photo" accept="image/jpeg,image/png,image/webp" class="form-control" required>
            <button type="submit" class="btn btn-primary btn-block">Simpan Foto</button>
        </form>
    </section>

    <section style="background:#ffffff;border:1px solid rgba(15,23,42,0.08);border-radius:18px;padding:22px;box-shadow:0 6px 18px rgba(15,23,42,0.04);display:grid;gap:12px;align-content:start;">
        <h3 style="margin:0 0 4px;font-size:16px;font-weight:800;color:#0f172a;">Data Identitas (Read-Only)</h3>
        <div style="padding:10px 12px;border-radius:12px;background:#f8fafc;border:1px solid #e2e8f0;">
            <div style="font-size:11.5px;color:#64748b;font-weight:700;">Nama Lengkap</div>
            <div style="font-size:14.5px;color:#0f172a;font-weight:700;"><?= htmlspecialchars($fullName, ENT_QUOTES, 'UTF-8') ?></div>
        </div>
        <div style="padding:10px 12px;border-radius:12px;background:#f8fafc;border:1px solid #e2e8f0;">
            <div style="font-size:11.5px;color:#64748b;font-weight:700;">Username</div>
            <div style="font-size:14.5px;color:#0f172a;font-weight:700;"><?= htmlspecialchars($username, ENT_QUOTES, 'UTF-8') ?></div>
        </div>
        <div style="padding:10px 12px;border-radius:12px;background:#f8fafc;border:1px solid #e2e8f0;">
            <div style="font-size:11.5px;color:#64748b;font-weight:700;">NISN / Nomor Peserta</div>
            <div style="font-size:14.5px;color:#0f172a;font-weight:700;"><?= htmlspecialchars($nisn . ' / ' . $studentNumber, ENT_QUOTES, 'UTF-8') ?></div>
        </div>
        <div style="padding:10px 12px;border-radius:12px;background:#f8fafc;border:1px solid #e2e8f0;">
            <div style="font-size:11.5px;color:#64748b;font-weight:700;">Kelas &amp; Jurusan</div>
            <div style="font-size:14.5px;color:#0f172a;font-weight:700;"><?= htmlspecialchars($className . ' • ' . $majorName, ENT_QUOTES, 'UTF-8') ?></div>
        </div>

        <form method="post" action="/logout" data-confirm="Keluar dari akun ini?" data-confirm-title="Keluar dari Sistem?" data-confirm-ok="Ya, Keluar" data-confirm-danger="false" style="margin-top:6px;">
            <input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8') ?>">
            <button type="submit" class="btn btn-danger btn-block">Keluar Sistem</button>
        </form>
    </section>
</div>

<?php
$content = ob_get_clean();
$activeMenu = 'profile';
require dirname(__DIR__) . '/layouts/student.php';
