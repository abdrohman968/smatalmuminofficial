<?php
ob_start();
/**
 * Profil sekolah dan pengaturan beranda.
 *
 * @var array $profile
 * @var array $settings
 * @var array $social
 * @var string $csrf
 */

use App\Core\MenuHero;
use App\Core\SchoolProfile;

$e = static fn($value): string => htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
$socialValue = static function (string $key) use ($social): string {
    return trim((string)($social[$key] ?? ''));
};
$heroMenus = [];
foreach (MenuHero::MENUS as $key => $label) {
    $resolved = MenuHero::resolve($key);
    $heroMenus[$key] = [
        'label' => $label,
        'custom' => MenuHero::current($key),
        'preview' => $resolved['path'],
        'alt' => $resolved['alt'],
    ];
}
?>

<div class="page-head">
    <div class="page-title">
        <h1>
            <span class="page-title-icon">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/></svg>
            </span>
            Profil Sekolah
        </h1>
        <p>Identitas sekolah, kontak resmi, dan pengaturan tampilan beranda.</p>
    </div>
    <div class="page-actions">
        <a href="/profil" class="btn btn-outline" target="_blank" rel="noopener">Lihat halaman profil</a>
        <a href="/" class="btn btn-outline" target="_blank" rel="noopener">Lihat beranda</a>
    </div>
</div>

<form method="post" action="/admin/konten/profil" enctype="multipart/form-data">
    <input type="hidden" name="_csrf" value="<?= $e($csrf) ?>">

    <style>
        .profile-tabs-nav {
            display: flex;
            gap: 6px;
            border-bottom: 2px solid var(--border);
            margin-bottom: 20px;
            overflow-x: auto;
            padding-bottom: 2px;
            scrollbar-width: thin;
        }
        .profile-tab-btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 10px 18px;
            font-size: 13.5px;
            font-weight: 600;
            color: var(--ink-500);
            background: transparent;
            border: none;
            border-bottom: 2.5px solid transparent;
            margin-bottom: -2px;
            border-radius: var(--radius-sm) var(--radius-sm) 0 0;
            cursor: pointer;
            white-space: nowrap;
            transition: all 0.15s ease-in-out;
        }
        .profile-tab-btn svg {
            width: 17px;
            height: 17px;
            stroke-width: 2;
            opacity: 0.7;
        }
        .profile-tab-btn:hover {
            color: var(--brand-700);
            background: rgba(0, 0, 0, 0.02);
        }
        .profile-tab-btn.active {
            color: var(--brand-700);
            border-bottom-color: var(--brand-700);
            font-weight: 700;
            background: rgba(0, 0, 0, 0.03);
        }
        .profile-tab-btn.active svg {
            opacity: 1;
        }
        .profile-tab-pane {
            display: none;
            animation: fadeInTab 0.18s ease-in-out;
        }
        .profile-tab-pane.active {
            display: block;
        }
        @keyframes fadeInTab {
            from { opacity: 0; transform: translateY(3px); }
            to { opacity: 1; transform: translateY(0); }
        }
        .compact-section {
            padding: 20px;
        }
        .compact-section .section-head {
            margin-bottom: 14px;
        }
        .compact-section .grid-2,
        .compact-section .grid-3 {
            gap: 12px 14px;
        }
        .compact-section .field {
            margin-bottom: 0;
        }
        .compact-section .field-label {
            margin-bottom: 4px;
            font-size: 13px;
        }
    </style>

    <!-- TAB NAVIGATION -->
    <div class="profile-tabs-nav" role="tablist">
        <button type="button" class="profile-tab-btn active" data-tab="tab-identitas" role="tab" aria-selected="true">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor"><path d="M3 21h18M3 7v1a3 3 0 0 0 6 0V7m0 1a3 3 0 0 0 6 0V7m0 1a3 3 0 0 0 6 0V7H3l2-4h14l2 4M5 21V10.85M19 21V10.85M9 21v-4a2 2 0 0 1 2-2h2a2 2 0 0 1 2 2v4"/></svg>
            Identitas Sekolah
        </button>
        <button type="button" class="profile-tab-btn" data-tab="tab-alamat-kontak" role="tab" aria-selected="false">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor"><path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z"/><circle cx="12" cy="10" r="3"/></svg>
            Alamat &amp; Kontak
        </button>
        <button type="button" class="profile-tab-btn" data-tab="tab-visimisi" role="tab" aria-selected="false">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor"><path d="M2 3h6a4 4 0 0 1 4 4v14a3 3 0 0 0-3-3H2z"/><path d="M22 3h-6a4 4 0 0 0-4 4v14a3 3 0 0 1 3-3h7z"/></svg>
            Visi, Misi &amp; Beranda
        </button>
        <button type="button" class="profile-tab-btn" data-tab="tab-hero" role="tab" aria-selected="false">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor"><rect width="18" height="18" x="3" y="3" rx="2" ry="2"/><circle cx="9" cy="9" r="2"/><path d="m21 15-3.086-3.086a2 2 0 0 0-2.828 0L6 21"/></svg>
            Foto Hero Menu
        </button>
    </div>

    <div class="form-card">
        <!-- TAB 1: IDENTITAS SEKOLAH -->
        <div id="tab-identitas" class="profile-tab-pane active" role="tabpanel">
            <div class="form-section compact-section">
                <div class="section-head">
                    <h2>Identitas Sekolah &amp; Pimpinan</h2>
                    <p>Nama dan data pokok yang dipakai di seluruh halaman publik dan sertifikat/laporan.</p>
                </div>

                <div class="grid-2">
                    <div class="field">
                        <label class="field-label" for="name">Nama sekolah <span style="color:var(--danger)">*</span></label>
                        <input type="text" id="name" name="name" class="form-control" maxlength="160" required value="<?= $e((string)($profile['name'] ?? '')) ?>">
                    </div>
                    <div class="field">
                        <label class="field-label" for="short_name">Nama singkat</label>
                        <input type="text" id="short_name" name="short_name" class="form-control" maxlength="80" value="<?= $e((string)($profile['short_name'] ?? '')) ?>" placeholder="Contoh: SMA Talmumin">
                    </div>
                    <div class="field">
                        <label class="field-label" for="npsn">NPSN</label>
                        <input type="text" id="npsn" name="npsn" class="form-control" maxlength="20" value="<?= $e((string)($profile['npsn'] ?? '')) ?>" placeholder="8 digit NPSN">
                    </div>
                    <div class="field">
                        <label class="field-label" for="accreditation">Akreditasi</label>
                        <input type="text" id="accreditation" name="accreditation" class="form-control" maxlength="60" value="<?= $e((string)($profile['accreditation'] ?? '')) ?>" placeholder="Misal: A (Unggul)">
                    </div>
                    <div class="field">
                        <label class="field-label" for="founded_year">Tahun berdiri</label>
                        <input type="text" id="founded_year" name="founded_year" class="form-control" maxlength="10" value="<?= $e((string)($profile['founded_year'] ?? '')) ?>" placeholder="Contoh: 1998">
                    </div>
                    <div class="field">
                        <label class="field-label" for="principal_name">Nama kepala sekolah</label>
                        <input type="text" id="principal_name" name="principal_name" class="form-control" maxlength="160" value="<?= $e((string)($profile['principal_name'] ?? '')) ?>">
                    </div>
                    <div class="field span-2">
                        <label class="field-label" for="motto">Motto</label>
                        <input type="text" id="motto" name="motto" class="form-control" maxlength="180" value="<?= $e((string)($profile['motto'] ?? '')) ?>" placeholder="Motto atau semboyan sekolah">
                    </div>
                    <div class="field span-2">
                        <label class="field-label" for="principal_photo">Foto kepala sekolah</label>
                        <div style="display:flex;align-items:center;gap:16px;flex-wrap:wrap;background:var(--surface-sunken,#f8fafc);padding:10px 14px;border-radius:var(--radius-md);border:1px solid var(--border);">
                            <?php $principalPhoto = SchoolProfile::avatarUrl((string)($profile['principal_photo_path'] ?? '')); ?>
                            <?php if ($principalPhoto !== ''): ?>
                                <img src="<?= $e($principalPhoto) ?>" alt="Foto kepala sekolah" style="height:54px;width:54px;object-fit:cover;border-radius:50%;border:2px solid var(--brand-500);flex-shrink:0;">
                                <label class="check-inline" style="color:var(--danger);margin-right:12px;">
                                    <input type="checkbox" name="remove_principal_photo" value="1"> Hapus foto
                                </label>
                            <?php endif; ?>
                            <div style="flex:1;min-width:min(200px,100%);">
                                <input type="file" id="principal_photo" name="principal_photo" class="form-control" accept="image/jpeg,image/png,image/webp,image/gif">
                                <span class="field-help" style="display:block;margin-top:4px;font-size:11.5px;color:var(--ink-500);">Format: JPG, PNG, WEBP, GIF. Ukuran maksimal 2 MB (rasio 1:1 disarankan).</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- TAB 2: ALAMAT & KONTAK -->
        <div id="tab-alamat-kontak" class="profile-tab-pane" role="tabpanel">
            <div class="form-section compact-section">
                <div class="section-head">
                    <h2>Alamat &amp; Titik Lokasi</h2>
                    <p>Lokasi fisik sekolah untuk footer, peta kontak, dan metadata Google Maps.</p>
                </div>

                <div class="field" style="margin-bottom:12px;">
                    <label class="field-label" for="address">Alamat jalan</label>
                    <textarea id="address" name="address" class="form-control" rows="2" maxlength="500" placeholder="Jl. Raya ..."><?= $e((string)($profile['address'] ?? '')) ?></textarea>
                </div>

                <div class="grid-3">
                    <div class="field">
                        <label class="field-label" for="village">Desa / kelurahan</label>
                        <input type="text" id="village" name="village" class="form-control" maxlength="100" value="<?= $e((string)($profile['village'] ?? '')) ?>">
                    </div>
                    <div class="field">
                        <label class="field-label" for="district">Kecamatan</label>
                        <input type="text" id="district" name="district" class="form-control" maxlength="100" value="<?= $e((string)($profile['district'] ?? '')) ?>">
                    </div>
                    <div class="field">
                        <label class="field-label" for="city">Kabupaten / kota</label>
                        <input type="text" id="city" name="city" class="form-control" maxlength="100" value="<?= $e((string)($profile['city'] ?? '')) ?>">
                    </div>
                    <div class="field">
                        <label class="field-label" for="province">Provinsi</label>
                        <input type="text" id="province" name="province" class="form-control" maxlength="100" value="<?= $e((string)($profile['province'] ?? '')) ?>">
                    </div>
                    <div class="field">
                        <label class="field-label" for="postal_code">Kode pos</label>
                        <input type="text" id="postal_code" name="postal_code" class="form-control" maxlength="10" value="<?= $e((string)($profile['postal_code'] ?? '')) ?>">
                    </div>
                    <div class="field">
                        <label class="field-label" for="latitude">Latitude</label>
                        <input type="text" id="latitude" name="latitude" class="form-control" maxlength="20" value="<?= $e((string)($profile['latitude'] ?? '')) ?>" placeholder="-6.2088">
                    </div>
                    <div class="field">
                        <label class="field-label" for="longitude">Longitude</label>
                        <input type="text" id="longitude" name="longitude" class="form-control" maxlength="20" value="<?= $e((string)($profile['longitude'] ?? '')) ?>" placeholder="106.8456">
                    </div>
                    <div class="field span-2">
                        <label class="field-label" for="maps_url">Tautan Google Maps</label>
                        <input type="url" id="maps_url" name="maps_url" class="form-control" maxlength="500" value="<?= $e((string)($profile['maps_url'] ?? '')) ?>" placeholder="https://maps.google.com/...">
                    </div>
                </div>
            </div>

            <div class="form-section compact-section" style="border-top:1px solid var(--border);">
                <div class="section-head">
                    <h2>Kontak Resmi &amp; Media Sosial</h2>
                    <p>Kontak publik aktif dan akun media sosial resmi sekolah.</p>
                </div>

                <div class="grid-2">
                    <div class="field">
                        <label class="field-label" for="phone">Telepon</label>
                        <input type="text" id="phone" name="phone" class="form-control" maxlength="40" value="<?= $e((string)($profile['phone'] ?? '')) ?>" placeholder="(021) ...">
                    </div>
                    <div class="field">
                        <label class="field-label" for="whatsapp">WhatsApp</label>
                        <input type="text" id="whatsapp" name="whatsapp" class="form-control" maxlength="20" value="<?= $e((string)($profile['whatsapp'] ?? '')) ?>" placeholder="081234567890">
                    </div>
                    <div class="field">
                        <label class="field-label" for="email">Email</label>
                        <input type="email" id="email" name="email" class="form-control" maxlength="190" value="<?= $e((string)($profile['email'] ?? '')) ?>" placeholder="info@sekolah.sch.id">
                    </div>
                    <div class="field">
                        <label class="field-label" for="website">Website</label>
                        <input type="url" id="website" name="website" class="form-control" maxlength="255" value="<?= $e((string)($profile['website'] ?? '')) ?>" placeholder="https://...">
                    </div>

                    <?php foreach (['facebook' => 'Facebook', 'instagram' => 'Instagram', 'youtube' => 'YouTube', 'tiktok' => 'TikTok'] as $key => $label): ?>
                        <div class="field">
                            <label class="field-label" for="social_<?= $e($key) ?>"><?= $e($label) ?></label>
                            <input type="url" id="social_<?= $e($key) ?>" name="social_<?= $e($key) ?>" class="form-control" maxlength="255" value="<?= $e($socialValue($key)) ?>" placeholder="https://<?= $e($key) ?>.com/...">
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

        <!-- TAB 3: VISI, MISI & BERANDA -->
        <div id="tab-visimisi" class="profile-tab-pane" role="tabpanel">
            <div class="form-section compact-section">
                <div class="section-head">
                    <h2>Visi &amp; Misi</h2>
                    <p>Rumusan resmi visi dan misi sekolah yang ditampilkan pada profil.</p>
                </div>

                <div class="grid-2">
                    <div class="field">
                        <label class="field-label" for="vision">Visi Sekolah</label>
                        <textarea id="vision" name="vision" class="form-control" rows="5" maxlength="2000" placeholder="Rumusan visi sekolah..."><?= $e((string)($profile['vision'] ?? '')) ?></textarea>
                    </div>
                    <div class="field">
                        <label class="field-label" for="mission">Misi Sekolah</label>
                        <textarea id="mission" name="mission" class="form-control" rows="5" maxlength="4000" placeholder="Rumusan poin-poin misi sekolah..."><?= $e((string)($profile['mission'] ?? '')) ?></textarea>
                    </div>
                </div>
            </div>

            <div class="form-section compact-section" style="border-top:1px solid var(--border);">
                <div class="section-head">
                    <h2>Konten Teks Beranda</h2>
                    <p>Teks judul, keterangan singkat, dan sambutan kepala sekolah di beranda.</p>
                </div>

                <div class="grid-2" style="margin-bottom:12px;">
                    <div class="field">
                        <label class="field-label" for="home_hero_title">Judul Beranda (Hero)</label>
                        <input type="text" id="home_hero_title" name="home_hero_title" class="form-control" maxlength="190" value="<?= $e((string)($settings['home_hero_title'] ?? '')) ?>" placeholder="Mewujudkan Generasi Unggul...">
                    </div>
                    <div class="field">
                        <label class="field-label" for="home_hero_lead">Deskripsi Singkat Beranda</label>
                        <input type="text" id="home_hero_lead" name="home_hero_lead" class="form-control" maxlength="400" value="<?= $e((string)($settings['home_hero_lead'] ?? '')) ?>" placeholder="Ringkasan pengantar beranda...">
                    </div>
                </div>

                <div class="field">
                    <label class="field-label" for="home_welcome">Sambutan Kepala Sekolah di Beranda</label>
                    <textarea id="home_welcome" name="home_welcome" class="form-control" rows="5" maxlength="4000" placeholder="Teks kata sambutan..."><?= $e((string)($settings['home_welcome'] ?? '')) ?></textarea>
                </div>
            </div>
        </div>

        <!-- TAB 4: FOTO HERO MENU -->
        <div id="tab-hero" class="profile-tab-pane" role="tabpanel">
            <div class="form-section compact-section">
                <div class="section-head">
                    <h2>Foto Hero Header Tiap Menu</h2>
                    <p>Foto pembuka (rasio 16:9/21:9, JPG/PNG/WEBP, maks. 5 MB) pada header masing-masing menu publik.</p>
                </div>

                <div class="hero-menu-grid">
                    <?php foreach ($heroMenus as $key => $item): ?>
                        <div class="hero-menu-card">
                            <div class="hero-menu-preview" style="background-image:url(<?= $e(SchoolProfile::mediaUrl($item['preview'])) ?>)">
                                <span class="hero-menu-tag"><?= $e($item['label']) ?></span>
                            </div>
                            <div class="hero-menu-body">
                                <label class="field-label" for="menu_hero_<?= $e($key) ?>">Unggah Foto <?= $e($item['label']) ?></label>
                                <input type="file" id="menu_hero_<?= $e($key) ?>" name="menu_hero_<?= $e($key) ?>" class="form-control" accept="image/jpeg,image/png,image/webp,image/gif">
                                <span class="field-help" style="display:block;margin-top:2px;font-size:11px;color:var(--ink-500);">Maks. 5 MB (JPG/PNG/WEBP, rasio ideal 16:9 atau 21:9)</span>
                                <input type="text" name="menu_hero_<?= $e($key) ?>_alt" class="form-control" maxlength="255" placeholder="Teks alternatif foto" value="<?= $e($item['alt']) ?>">
                                <?php if ($item['custom'] !== ''): ?>
                                    <label class="check-inline" style="color:var(--danger);font-size:12px;margin-top:2px;">
                                        <input type="checkbox" name="remove_menu_hero_<?= $e($key) ?>" value="1"> Hapus foto kustom
                                    </label>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>

    <div class="page-actions" style="display:flex;justify-content:space-between;align-items:center;margin-bottom:24px;">
        <span style="font-size:13px;color:var(--ink-500);">Perubahan disimpan untuk seluruh tab sekaligus.</span>
        <div style="display:flex;gap:10px;">
            <a href="/admin/konten" class="btn btn-outline">Batal</a>
            <button type="submit" class="btn btn-primary">Simpan Profil Sekolah</button>
        </div>
    </div>
</form>

<script nonce="<?= \App\Core\Csp::nonce() ?>">
document.addEventListener('DOMContentLoaded', function () {
    const tabButtons = document.querySelectorAll('.profile-tab-btn');
    const tabPanes = document.querySelectorAll('.profile-tab-pane');

    function switchTab(targetId) {
        tabButtons.forEach(btn => {
            const isActive = btn.dataset.tab === targetId;
            btn.classList.toggle('active', isActive);
            btn.setAttribute('aria-selected', isActive ? 'true' : 'false');
        });
        tabPanes.forEach(pane => {
            pane.classList.toggle('active', pane.id === targetId);
        });
        // Simpan tab terakhir ke sessionStorage agar tidak reset saat refresh/submit
        sessionStorage.setItem('activeProfileTab', targetId);
    }

    tabButtons.forEach(btn => {
        btn.addEventListener('click', function () {
            switchTab(this.dataset.tab);
        });
    });

    // Cek jika ada hash di URL atau sessionStorage
    const currentHash = window.location.hash ? window.location.hash.substring(1) : null;
    const savedTab = sessionStorage.getItem('activeProfileTab');
    if (currentHash && document.getElementById(currentHash)) {
        switchTab(currentHash);
    } else if (savedTab && document.getElementById(savedTab)) {
        switchTab(savedTab);
    }
});
</script>

<?php
$content = ob_get_clean();
$activeMenu = 'content_profile';
require dirname(__DIR__, 2) . '/layouts/admin.php';
