<?php

declare(strict_types=1);

use App\Controllers\AdminController;
use App\Controllers\AuthController;
use App\Controllers\AvatarController;
use App\Controllers\PpdbController;
use App\Controllers\SettingsController;
use App\Controllers\HealthController;
use App\Controllers\QuestionMediaController;
use App\Controllers\StudentExamController;
use App\Controllers\Admin\MajorController;
use App\Controllers\Admin\ClassController;
use App\Controllers\Admin\PpdbAdminController;
use App\Controllers\Admin\SubjectController;
use App\Controllers\Admin\TeacherController;
use App\Controllers\Admin\UserController;
use App\Controllers\Admin\StudentController;
use App\Controllers\Admin\QuestionController;
use App\Controllers\Admin\ExamController;
use App\Controllers\Admin\MonitoringController;
use App\Controllers\Admin\AuditLogController;
use App\Controllers\Admin\ReportController;
use App\Controllers\Admin\TasmiController as AdminTasmiController;
use App\Controllers\Student\TasmiController as StudentTasmiController;
use App\Controllers\Student\NotificationController as StudentNotificationController;
use App\Controllers\Site\CbtController;
use App\Controllers\Site\ContactController;
use App\Controllers\Site\HomeController;
use App\Controllers\Site\InformationController;
use App\Controllers\Site\PageController;
use App\Controllers\Site\PortalController;
use App\Controllers\Site\SearchController;
use App\Controllers\Site\SitemapController;
use App\Controllers\Site\SpmbController;
use App\Controllers\Site\TasmiController as SiteTasmiController;
use App\Controllers\Admin\Content\CategoriesController as ContentCategoriesController;
use App\Controllers\Admin\Content\DashboardController as ContentDashboardController;
use App\Controllers\Admin\Content\FaqController as ContentFaqController;
use App\Controllers\Admin\Content\MediaController as ContentMediaController;
use App\Controllers\Admin\Content\MessagesController as ContentMessagesController;
use App\Controllers\Admin\Content\PagesController as ContentPagesController;
use App\Controllers\Admin\Content\PostsController as ContentPostsController;
use App\Controllers\Admin\Content\ProfileController as ContentProfileController;

/** @var \App\Core\Router $router */

// Pemeriksaan Kesehatan Sistem (Readiness & Health Check)
$router->get('/health', [HealthController::class, 'check']);
$router->get('/api/health', [HealthController::class, 'check']);

// Website sekolah: beranda dan halaman publik
$router->get('/', [HomeController::class, 'index']);
$router->get('/profil', [PageController::class, 'profil']);
$router->get('/profil/{slug}', [PageController::class, 'showProfil']);
$router->get('/informasi', [InformationController::class, 'index']);
$router->get('/informasi/{slug}', [PageController::class, 'showInformasi']);
$router->get('/berita', [InformationController::class, 'news']);
$router->get('/berita/{slug}', [InformationController::class, 'showNews']);
$router->get('/pengumuman', [InformationController::class, 'announcements']);
$router->get('/pengumuman/{slug}', [InformationController::class, 'showAnnouncement']);
$router->get('/agenda', [InformationController::class, 'agenda']);
$router->get('/agenda/{slug}', [InformationController::class, 'showAgenda']);
$router->get('/prestasi', [InformationController::class, 'achievements']);
$router->get('/prestasi/{slug}', [InformationController::class, 'showAchievement']);
$router->get('/galeri', [InformationController::class, 'gallery']);
$router->get('/galeri/{slug}', [InformationController::class, 'showGallery']);
$router->get('/faq', [InformationController::class, 'faq']);
$router->get('/kontak', [ContactController::class, 'show']);
$router->post('/kontak', [ContactController::class, 'submit']);
$router->get('/cari', [SearchController::class, 'index']);
$router->get('/kebijakan-privasi', [PageController::class, 'privacy']);
$router->get('/tasmi', [SiteTasmiController::class, 'index']);

// SPMB (nama utama), PPDB tetap tersedia sebagai alias
$router->get('/spmb', [SpmbController::class, 'index']);
$router->get('/spmb/daftar', [SpmbController::class, 'daftar']);
$router->get('/spmb/status', [SpmbController::class, 'status']);
$router->get('/spmb/kartu/{registrationNumber}', [PpdbController::class, 'cardPdf']);
$router->get('/spmb/pengumuman', [SpmbController::class, 'pengumuman']);
$router->get('/spmb/daftar-ulang', [SpmbController::class, 'daftarUlang']);
$router->get('/spmb/{section}', [SpmbController::class, 'section']);

// CBT publik dan portal
$router->get('/cbt', [CbtController::class, 'index']);
$router->get('/cbt/hasil', [CbtController::class, 'results']);
$router->get('/cbt/{section}', [CbtController::class, 'section']);
$router->get('/portal', [PortalController::class, 'index']);
$router->get('/portal/login', [PortalController::class, 'login']);

// SEO
$router->get('/sitemap.xml', [SitemapController::class, 'sitemap']);
$router->get('/robots.txt', [SitemapController::class, 'robots']);

// PPDB / SPMB (publik, tanpa login)
// GET /ppdb dialihkan ke /spmb melalui tabel redirects (fallback 404 di public/index.php).
$router->get('/ppdb/register', [PpdbController::class, 'showRegister']);
$router->post('/ppdb/register', [PpdbController::class, 'register']);
$router->get('/ppdb/check', [PpdbController::class, 'check']);
$router->post('/ppdb/check', [PpdbController::class, 'check']);
$router->get('/ppdb/success', [PpdbController::class, 'success']);

// PPDB / SPMB (panel admin) - 8 sub-halaman
$router->get('/admin/ppdb/dashboard', [PpdbAdminController::class, 'dashboard'], ['auth', 'role:admin']);
$router->get('/admin/ppdb/verifikasi', [PpdbAdminController::class, 'verification'], ['auth', 'role:admin']);
$router->get('/admin/ppdb/seleksi', [PpdbAdminController::class, 'selection'], ['auth', 'role:admin']);
$router->get('/admin/ppdb/laporan', [PpdbAdminController::class, 'laporan'], ['auth', 'role:admin']);
$router->get('/admin/ppdb/laporan/excel', [PpdbAdminController::class, 'export'], ['auth', 'role:admin']);
$router->get('/admin/ppdb/laporan/pdf', [PpdbAdminController::class, 'exportPdf'], ['auth', 'role:admin']);
$router->get('/admin/ppdb/periode', [PpdbAdminController::class, 'showPeriode'], ['auth', 'role:admin']);
$router->post('/admin/ppdb/periode', [PpdbAdminController::class, 'updatePeriode'], ['auth', 'role:admin']);
$router->get('/admin/ppdb/halaman', [PpdbAdminController::class, 'showHalaman'], ['auth', 'role:admin']);
$router->post('/admin/ppdb/halaman', [PpdbAdminController::class, 'updateHalaman'], ['auth', 'role:admin']);
$router->get('/admin/ppdb/pengaturan', [PpdbAdminController::class, 'showPengaturan'], ['auth', 'role:admin']);
$router->post('/admin/ppdb/pengaturan', [PpdbAdminController::class, 'updatePengaturan'], ['auth', 'role:admin']);
$router->get('/admin/ppdb', [PpdbAdminController::class, 'index'], ['auth', 'role:admin']);
$router->get('/admin/ppdb/docs/{filename}', [PpdbAdminController::class, 'serveDoc'], ['auth', 'role:admin']);
$router->get('/admin/ppdb/{id}', [PpdbAdminController::class, 'show'], ['auth', 'role:admin']);
$router->post('/admin/ppdb/{id}/status', [PpdbAdminController::class, 'updateStatus'], ['auth', 'role:admin']);
$router->post('/admin/ppdb/{id}/docs', [PpdbAdminController::class, 'verifyDocs'], ['auth', 'role:admin']);
$router->post('/admin/ppdb/{id}/accept', [PpdbAdminController::class, 'accept'], ['auth', 'role:admin']);
$router->post('/admin/ppdb/{id}/delete', [PpdbAdminController::class, 'delete'], ['auth', 'role:admin']);

// CMS Konten Situs (khusus admin)
$router->group(['prefix' => '/admin/konten', 'middleware' => ['auth', 'role:admin']], function ($r): void {
    $r->get('/', [ContentDashboardController::class, 'index']);

    $r->get('/halaman', [ContentPagesController::class, 'index']);
    $r->get('/halaman/create', [ContentPagesController::class, 'create']);
    $r->post('/halaman', [ContentPagesController::class, 'store']);
    $r->get('/halaman/{id}/edit', [ContentPagesController::class, 'edit']);
    $r->post('/halaman/{id}', [ContentPagesController::class, 'update']);
    $r->post('/halaman/{id}/toggle', [ContentPagesController::class, 'toggleStatus']);
    $r->post('/halaman/{id}/delete', [ContentPagesController::class, 'delete']);

    $r->get('/posts', [ContentPostsController::class, 'index']);
    $r->get('/posts/create', [ContentPostsController::class, 'create']);
    $r->post('/posts', [ContentPostsController::class, 'store']);
    $r->get('/posts/{id}/edit', [ContentPostsController::class, 'edit']);
    $r->post('/posts/{id}', [ContentPostsController::class, 'update']);
    $r->post('/posts/{id}/toggle', [ContentPostsController::class, 'toggleStatus']);
    $r->post('/posts/{id}/delete', [ContentPostsController::class, 'delete']);

    $r->get('/kategori', [ContentCategoriesController::class, 'index']);
    $r->post('/kategori', [ContentCategoriesController::class, 'store']);
    $r->post('/kategori/{id}', [ContentCategoriesController::class, 'update']);
    $r->post('/kategori/{id}/delete', [ContentCategoriesController::class, 'delete']);

    $r->get('/media', [ContentMediaController::class, 'index']);
    $r->get('/media/api', [ContentMediaController::class, 'api']);
    $r->post('/media', [ContentMediaController::class, 'upload']);
    $r->post('/media/{id}', [ContentMediaController::class, 'update']);
    $r->post('/media/{id}/delete', [ContentMediaController::class, 'delete']);

    $r->get('/pesan', [ContentMessagesController::class, 'index']);
    $r->get('/pesan/{id}', [ContentMessagesController::class, 'show']);
    $r->post('/pesan/{id}/status', [ContentMessagesController::class, 'setStatus']);
    $r->post('/pesan/{id}/delete', [ContentMessagesController::class, 'delete']);

    $r->get('/profil', [ContentProfileController::class, 'index']);
    $r->post('/profil', [ContentProfileController::class, 'update']);

    $r->get('/faq', [ContentFaqController::class, 'index']);
    $r->post('/faq', [ContentFaqController::class, 'store']);
    $r->post('/faq/{id}', [ContentFaqController::class, 'update']);
    $r->post('/faq/{id}/toggle', [ContentFaqController::class, 'toggle']);
    $r->post('/faq/{id}/delete', [ContentFaqController::class, 'delete']);
});

$router->get('/login', [AuthController::class, 'showLogin']);
$router->post('/login', [AuthController::class, 'login']);
$router->get('/admin/login', [AuthController::class, 'showAdminLogin']);
$router->post('/admin/login', [AuthController::class, 'adminLogin']);
$router->post('/logout', [AuthController::class, 'logout']);

// Pengaturan sistem & profil akun
$router->get('/admin/settings', [SettingsController::class, 'index'], ['auth', 'role:admin']);
$router->post('/admin/settings/backup', [SettingsController::class, 'backup'], ['auth', 'role:admin']);
$router->post('/admin/settings', [SettingsController::class, 'update'], ['auth', 'role:admin']);
$router->get('/admin/audit', [AuditLogController::class, 'index'], ['auth', 'role:admin']);
$router->get('/account', [SettingsController::class, 'account'], ['auth']);
$router->post('/account', [SettingsController::class, 'updateAccount'], ['auth']);

// Media pengguna (avatar & logo branding)
$router->get('/media/avatar/{filename}', [AvatarController::class, 'avatar']);
$router->get('/media/branding/{filename}', [AvatarController::class, 'branding']);

// Portal Siswa & CBT Exam Engine
$router->get('/student/dashboard', [StudentExamController::class, 'dashboard'], ['auth', 'role:student']);
$router->get('/student/exams', [StudentExamController::class, 'exams'], ['auth', 'role:student']);
$router->get('/student/history', [StudentExamController::class, 'history'], ['auth', 'role:student']);
$router->get('/student/tasmi', [StudentTasmiController::class, 'index'], ['auth', 'role:student']);
$router->post('/student/tasmi', [StudentTasmiController::class, 'store'], ['auth', 'role:student']);
$router->post('/student/tasmi/daftar', [StudentTasmiController::class, 'examRegister'], ['auth', 'role:student']);
$router->post('/student/tasmi/daftar/{id}/batal', [StudentTasmiController::class, 'examCancel'], ['auth', 'role:student']);
$router->post('/student/tasmi/{id}/delete', [StudentTasmiController::class, 'delete'], ['auth', 'role:student']);
$router->get('/student/notifikasi', [StudentNotificationController::class, 'index'], ['auth', 'role:student']);
$router->post('/student/notifikasi/baca-semua', [StudentNotificationController::class, 'markAll'], ['auth', 'role:student']);
$router->get('/student/profile', [StudentExamController::class, 'profilePage'], ['auth', 'role:student']);
$router->post('/student/profile/photo', [StudentExamController::class, 'updateProfilePhoto'], ['auth', 'role:student']);
$router->get('/student/exam/{sessionId}', [StudentExamController::class, 'showExam'], ['auth', 'role:student']);
$router->get('/student/exam/{sessionId}/result', [StudentExamController::class, 'showResult'], ['auth', 'role:student']);

$router->post('/api/exams/{examId}/start', [StudentExamController::class, 'start'], ['auth', 'role:student']);
$router->get('/api/sessions/{sessionId}/state', [StudentExamController::class, 'state'], ['auth', 'role:student']);
$router->post('/api/sessions/{sessionId}/answer', [StudentExamController::class, 'answer'], ['auth', 'role:student']);
$router->post('/api/sessions/{sessionId}/doubtful', [StudentExamController::class, 'doubtful'], ['auth', 'role:student']);
$router->post('/api/sessions/{sessionId}/event', [StudentExamController::class, 'event'], ['auth', 'role:student']);
$router->post('/api/sessions/{sessionId}/proctor-shot', [StudentExamController::class, 'proctorShot'], ['auth', 'role:student']);
$router->post('/api/sessions/{sessionId}/finish', [StudentExamController::class, 'finish'], ['auth', 'role:student']);

// Panel Administrator & Guru
$router->get('/admin/dashboard', [AdminController::class, 'dashboard'], ['auth', 'role:admin,teacher']);

// Master Data: Jurusan / Program Keahlian
$router->get('/admin/majors', [MajorController::class, 'index'], ['auth', 'role:admin']);
$router->post('/admin/majors', [MajorController::class, 'store'], ['auth', 'role:admin']);
$router->post('/admin/majors/{id}', [MajorController::class, 'update'], ['auth', 'role:admin']);
$router->post('/admin/majors/{id}/toggle', [MajorController::class, 'toggleStatus'], ['auth', 'role:admin']);
$router->post('/admin/majors/{id}/delete', [MajorController::class, 'delete'], ['auth', 'role:admin']);

// Import Jurusan Excel Dua Tahap (Preview & Commit)
$router->get('/admin/majors/import', [MajorController::class, 'showImport'], ['auth', 'role:admin']);
$router->post('/admin/majors/import/preview', [MajorController::class, 'importPreview'], ['auth', 'role:admin']);
$router->post('/admin/majors/import/commit', [MajorController::class, 'importCommit'], ['auth', 'role:admin']);
$router->get('/admin/majors/import/template', [MajorController::class, 'downloadTemplate'], ['auth', 'role:admin']);

// Master Data: Kelas & Rombel
$router->get('/admin/classes', [ClassController::class, 'index'], ['auth', 'role:admin']);
$router->post('/admin/classes', [ClassController::class, 'store'], ['auth', 'role:admin']);
$router->post('/admin/classes/{id}', [ClassController::class, 'update'], ['auth', 'role:admin']);
$router->post('/admin/classes/{id}/toggle', [ClassController::class, 'toggleStatus'], ['auth', 'role:admin']);
$router->post('/admin/classes/{id}/delete', [ClassController::class, 'delete'], ['auth', 'role:admin']);

// Import Kelas Excel Dua Tahap (Preview & Commit)
$router->get('/admin/classes/import', [ClassController::class, 'showImport'], ['auth', 'role:admin']);
$router->post('/admin/classes/import/preview', [ClassController::class, 'importPreview'], ['auth', 'role:admin']);
$router->post('/admin/classes/import/commit', [ClassController::class, 'importCommit'], ['auth', 'role:admin']);
$router->get('/admin/classes/import/template', [ClassController::class, 'downloadTemplate'], ['auth', 'role:admin']);

// Master Data: Mata Pelajaran
$router->get('/admin/subjects', [SubjectController::class, 'index'], ['auth', 'role:admin,teacher']);
$router->post('/admin/subjects', [SubjectController::class, 'store'], ['auth', 'role:admin']);
$router->post('/admin/subjects/{id}', [SubjectController::class, 'update'], ['auth', 'role:admin']);
$router->post('/admin/subjects/{id}/toggle', [SubjectController::class, 'toggleStatus'], ['auth', 'role:admin']);
$router->post('/admin/subjects/{id}/delete', [SubjectController::class, 'delete'], ['auth', 'role:admin']);

// Import Mata Pelajaran Excel Dua Tahap (Preview & Commit)
$router->get('/admin/subjects/import', [SubjectController::class, 'showImport'], ['auth', 'role:admin']);
$router->post('/admin/subjects/import/preview', [SubjectController::class, 'importPreview'], ['auth', 'role:admin']);
$router->post('/admin/subjects/import/commit', [SubjectController::class, 'importCommit'], ['auth', 'role:admin']);
$router->get('/admin/subjects/import/template', [SubjectController::class, 'downloadTemplate'], ['auth', 'role:admin']);

// Master Data: Guru & Pengawas
$router->get('/admin/teachers', [TeacherController::class, 'index'], ['auth', 'role:admin']);
$router->post('/admin/teachers', [TeacherController::class, 'store'], ['auth', 'role:admin']);
$router->post('/admin/teachers/{id}', [TeacherController::class, 'update'], ['auth', 'role:admin']);
$router->post('/admin/teachers/{id}/reset-password', [TeacherController::class, 'resetPassword'], ['auth', 'role:admin']);
$router->post('/admin/teachers/{id}/toggle', [TeacherController::class, 'toggleStatus'], ['auth', 'role:admin']);
$router->post('/admin/teachers/{id}/delete', [TeacherController::class, 'delete'], ['auth', 'role:admin']);

// Import Guru Excel Dua Tahap (Preview & Commit)
$router->get('/admin/teachers/import', [TeacherController::class, 'showImport'], ['auth', 'role:admin']);
$router->post('/admin/teachers/import/preview', [TeacherController::class, 'importPreview'], ['auth', 'role:admin']);
$router->post('/admin/teachers/import/commit', [TeacherController::class, 'importCommit'], ['auth', 'role:admin']);
$router->get('/admin/teachers/import/template', [TeacherController::class, 'downloadTemplate'], ['auth', 'role:admin']);
$router->get('/admin/teachers/import/credentials', [TeacherController::class, 'showCredentials'], ['auth', 'role:admin']);
$router->post('/admin/teachers/import/credentials/download', [TeacherController::class, 'downloadCredentials'], ['auth', 'role:admin']);
$router->post('/admin/teachers/import/credentials/clear', [TeacherController::class, 'clearCredentials'], ['auth', 'role:admin']);

// Manajemen akun login & role pengguna
$router->get('/admin/users', [UserController::class, 'index'], ['auth', 'role:admin']);
$router->post('/admin/users', [UserController::class, 'store'], ['auth', 'role:admin']);
$router->post('/admin/users/{id}', [UserController::class, 'update'], ['auth', 'role:admin']);
$router->post('/admin/users/{id}/reset-password', [UserController::class, 'resetPassword'], ['auth', 'role:admin']);
$router->post('/admin/users/{id}/toggle', [UserController::class, 'toggleStatus'], ['auth', 'role:admin']);

// Master Data: Siswa & Peserta Ujian
$router->get('/admin/students', [StudentController::class, 'index'], ['auth', 'role:admin,teacher']);
$router->post('/admin/students', [StudentController::class, 'store'], ['auth', 'role:admin']);
$router->post('/admin/students/{id}', [StudentController::class, 'update'], ['auth', 'role:admin']);
$router->post('/admin/students/{id}/reset-password', [StudentController::class, 'resetPassword'], ['auth', 'role:admin']);
$router->post('/admin/students/{id}/toggle', [StudentController::class, 'toggleStatus'], ['auth', 'role:admin']);
$router->post('/admin/students/{id}/delete', [StudentController::class, 'delete'], ['auth', 'role:admin']);
$router->post('/admin/students/{id}/reveal-password', [StudentController::class, 'revealPassword'], ['auth', 'role:admin']);
$router->post('/admin/teachers/{id}/reveal-password', [TeacherController::class, 'revealPassword'], ['auth', 'role:admin']);

// Import Siswa Excel Dua Tahap (Preview & Commit)
$router->get('/admin/students/import', [StudentController::class, 'showImport'], ['auth', 'role:admin']);
$router->post('/admin/students/import/preview', [StudentController::class, 'importPreview'], ['auth', 'role:admin']);
$router->post('/admin/students/import/commit', [StudentController::class, 'importCommit'], ['auth', 'role:admin']);
$router->get('/admin/students/import/template', [StudentController::class, 'downloadTemplate'], ['auth', 'role:admin']);
$router->get('/admin/students/import/credentials', [StudentController::class, 'showCredentials'], ['auth', 'role:admin']);
$router->post('/admin/students/import/credentials/download', [StudentController::class, 'downloadCredentials'], ['auth', 'role:admin']);
$router->post('/admin/students/import/credentials/clear', [StudentController::class, 'clearCredentials'], ['auth', 'role:admin']);

// Modul Tasmi': setoran hafalan dan jadwal/ujian tasmi'
$router->get('/admin/tasmi', [AdminTasmiController::class, 'index'], ['auth', 'role:admin,teacher']);
$router->post('/admin/tasmi', [AdminTasmiController::class, 'store'], ['auth', 'role:admin,teacher']);
$router->post('/admin/tasmi/{id}/verify', [AdminTasmiController::class, 'verify'], ['auth', 'role:admin,teacher']);
$router->post('/admin/tasmi/{id}/reject', [AdminTasmiController::class, 'reject'], ['auth', 'role:admin,teacher']);
$router->post('/admin/tasmi/{id}/delete', [AdminTasmiController::class, 'delete'], ['auth', 'role:admin,teacher']);
$router->get('/admin/tasmi/laporan', [AdminTasmiController::class, 'report'], ['auth', 'role:admin,teacher']);
$router->get('/admin/tasmi/laporan/ekspor', [AdminTasmiController::class, 'reportExport'], ['auth', 'role:admin,teacher']);
$router->get('/admin/tasmi/jadwal', [AdminTasmiController::class, 'schedules'], ['auth', 'role:admin,teacher']);
$router->post('/admin/tasmi/jadwal', [AdminTasmiController::class, 'scheduleStore'], ['auth', 'role:admin,teacher']);
$router->post('/admin/tasmi/{id}', [AdminTasmiController::class, 'update'], ['auth', 'role:admin,teacher']);
$router->get('/admin/tasmi/jadwal/{id}', [AdminTasmiController::class, 'scheduleShow'], ['auth', 'role:admin,teacher']);
$router->post('/admin/tasmi/jadwal/{id}', [AdminTasmiController::class, 'scheduleUpdate'], ['auth', 'role:admin,teacher']);
$router->post('/admin/tasmi/jadwal/{id}/publish', [AdminTasmiController::class, 'schedulePublish'], ['auth', 'role:admin,teacher']);
$router->post('/admin/tasmi/jadwal/{id}/delete', [AdminTasmiController::class, 'scheduleDelete'], ['auth', 'role:admin,teacher']);
$router->post('/admin/tasmi/jadwal/{id}/slot', [AdminTasmiController::class, 'slotStore'], ['auth', 'role:admin,teacher']);
$router->post('/admin/tasmi/slot/{id}/delete', [AdminTasmiController::class, 'slotDelete'], ['auth', 'role:admin,teacher']);
$router->post('/admin/tasmi/jadwal/{id}/evaluator', [AdminTasmiController::class, 'evaluatorStore'], ['auth', 'role:admin,teacher']);
$router->post('/admin/tasmi/evaluator/{id}', [AdminTasmiController::class, 'evaluatorUpdate'], ['auth', 'role:admin,teacher']);
$router->post('/admin/tasmi/evaluator/{id}/delete', [AdminTasmiController::class, 'evaluatorDelete'], ['auth', 'role:admin,teacher']);
$router->post('/admin/tasmi/registrasi/{id}/nilai', [AdminTasmiController::class, 'gradeRegistration'], ['auth', 'role:admin,teacher']);
$router->post('/admin/tasmi/registrasi/{id}/kehadiran', [AdminTasmiController::class, 'registrationAttendance'], ['auth', 'role:admin,teacher']);

// Bank Soal: CRUD & Two-Stage Excel Import
$router->get('/admin/questions', [QuestionController::class, 'index'], ['auth', 'role:admin,teacher']);
$router->get('/admin/questions/create', [QuestionController::class, 'showCreate'], ['auth', 'role:admin,teacher']);
$router->post('/admin/questions/ai-suggest', [QuestionController::class, 'aiSuggest'], ['auth', 'role:admin,teacher']);
$router->post('/admin/questions', [QuestionController::class, 'store'], ['auth', 'role:admin,teacher']);
$router->get('/admin/questions/import', [QuestionController::class, 'showImport'], ['auth', 'role:admin,teacher']);
$router->post('/admin/questions/import/preview', [QuestionController::class, 'importPreview'], ['auth', 'role:admin,teacher']);
$router->post('/admin/questions/import/row', [QuestionController::class, 'importUpdateRow'], ['auth', 'role:admin,teacher']);
$router->post('/admin/questions/import/delete-rows', [QuestionController::class, 'importDeleteRows'], ['auth', 'role:admin,teacher']);
$router->post('/admin/questions/import/commit', [QuestionController::class, 'importCommit'], ['auth', 'role:admin,teacher']);
$router->get('/admin/questions/import/template', [QuestionController::class, 'downloadTemplate'], ['auth', 'role:admin,teacher']);
$router->get('/admin/questions/import/template/word', [QuestionController::class, 'downloadWordTemplate'], ['auth', 'role:admin,teacher']);
$router->get('/admin/questions/export', [QuestionController::class, 'export'], ['auth', 'role:admin,teacher']);
$router->post('/admin/questions/bulk', [QuestionController::class, 'bulk'], ['auth', 'role:admin,teacher']);
$router->get('/admin/questions/{id}/preview', [QuestionController::class, 'preview'], ['auth', 'role:admin,teacher']);
$router->post('/admin/questions/{id}/duplicate', [QuestionController::class, 'duplicate'], ['auth', 'role:admin,teacher']);
$router->get('/admin/questions/{id}/edit', [QuestionController::class, 'showEdit'], ['auth', 'role:admin,teacher']);
$router->post('/admin/questions/{id}', [QuestionController::class, 'update'], ['auth', 'role:admin,teacher']);
$router->post('/admin/questions/{id}/toggle', [QuestionController::class, 'toggleStatus'], ['auth', 'role:admin,teacher']);
$router->post('/admin/questions/{id}/delete', [QuestionController::class, 'delete'], ['auth', 'role:admin,teacher']);

// Manajemen Ujian, Jadwal & Token
$router->get('/admin/exams', [ExamController::class, 'index'], ['auth', 'role:admin,teacher']);
$router->get('/admin/exams/create', [ExamController::class, 'showCreate'], ['auth', 'role:admin,teacher']);
$router->post('/admin/exams', [ExamController::class, 'store'], ['auth', 'role:admin,teacher']);
$router->get('/admin/exams/{id}/edit', [ExamController::class, 'showEdit'], ['auth', 'role:admin,teacher']);
$router->post('/admin/exams/{id}', [ExamController::class, 'update'], ['auth', 'role:admin,teacher']);
$router->post('/admin/exams/{id}/susulan', [ExamController::class, 'openSusulan'], ['auth', 'role:admin,teacher']);
$router->post('/admin/exams/{id}/status', [ExamController::class, 'updateStatus'], ['auth', 'role:admin,teacher']);
$router->post('/admin/exams/{id}/delete', [ExamController::class, 'delete'], ['auth', 'role:admin,teacher']);
$router->get('/admin/exams/{id}/questions', [ExamController::class, 'showQuestions'], ['auth', 'role:admin,teacher']);
$router->post('/admin/exams/{id}/questions', [ExamController::class, 'updateQuestions'], ['auth', 'role:admin,teacher']);
$router->get('/admin/exams/{id}/tokens', [ExamController::class, 'showTokens'], ['auth', 'role:admin,teacher']);
$router->post('/admin/exams/{id}/tokens', [ExamController::class, 'issueToken'], ['auth', 'role:admin,teacher']);
$router->post('/admin/exams/{id}/tokens/rotate', [ExamController::class, 'rotateToken'], ['auth', 'role:admin,teacher']);
$router->post('/admin/exams/{id}/tokens/{tokenId}/revoke', [ExamController::class, 'revokeToken'], ['auth', 'role:admin,teacher']);

// Live Monitoring & Exam Integrity
$router->get('/admin/monitoring', [MonitoringController::class, 'index'], ['auth', 'role:admin,teacher']);
$router->post('/admin/monitoring/reset-all', [MonitoringController::class, 'resetAll'], ['auth', 'role:admin,teacher']);
$router->post('/admin/monitoring/reset-selected', [MonitoringController::class, 'resetSelected'], ['auth', 'role:admin,teacher']);
$router->post('/admin/monitoring/reset-login-selected', [MonitoringController::class, 'resetLoginSelected'], ['auth', 'role:admin,teacher']);
$router->post('/admin/monitoring/reset-hard-selected', [MonitoringController::class, 'resetHardSelected'], ['auth', 'role:admin,teacher']);
$router->get('/api/monitoring/exams/{id}/poll', [MonitoringController::class, 'poll'], ['auth', 'role:admin,teacher']);
$router->get('/api/monitoring/sessions/{sessionId}/integrity', [MonitoringController::class, 'integrity'], ['auth', 'role:admin,teacher']);
$router->get('/api/monitoring/sessions/{sessionId}/camera', [MonitoringController::class, 'camera'], ['auth', 'role:admin,teacher']);
$router->get('/api/monitoring/sessions/{sessionId}/camera/{shotId}', [MonitoringController::class, 'cameraShot'], ['auth', 'role:admin,teacher']);
$router->post('/api/monitoring/sessions/{sessionId}/add-time', [MonitoringController::class, 'addTime'], ['auth', 'role:admin,teacher']);
$router->post('/api/monitoring/sessions/{sessionId}/terminate', [MonitoringController::class, 'terminate'], ['auth', 'role:admin,teacher']);
$router->post('/api/monitoring/sessions/{sessionId}/reset', [MonitoringController::class, 'reset'], ['auth', 'role:admin,teacher']);
$router->post('/api/monitoring/sessions/{sessionId}/reset-login', [MonitoringController::class, 'resetLogin'], ['auth', 'role:admin,teacher']);
$router->post('/api/monitoring/sessions/{sessionId}/reset-hard', [MonitoringController::class, 'resetHard'], ['auth', 'role:admin,teacher']);
$router->post('/api/monitoring/exams/{id}/attendance', [MonitoringController::class, 'attendance'], ['auth', 'role:admin,teacher']);

// Media Soal Terotorisasi
$router->get('/media/question/{filename}', [QuestionMediaController::class, 'show'], ['auth']);

// Rekap Nilai, Koreksi Esai & Laporan PDF (Stage 07)
$router->get('/admin/reports/results', [ReportController::class, 'results'], ['auth', 'role:admin,teacher']);
$router->get('/admin/reports/results/excel', [ReportController::class, 'exportResultsExcel'], ['auth', 'role:admin,teacher']);
$router->get('/admin/reports/results/pdf', [ReportController::class, 'exportResultsPdf'], ['auth', 'role:admin,teacher']);
$router->get('/admin/reports/leger', [ReportController::class, 'leger'], ['auth', 'role:admin,teacher']);
$router->get('/admin/reports/leger/excel', [ReportController::class, 'exportLegerExcel'], ['auth', 'role:admin,teacher']);
$router->get('/admin/reports/leger/pdf', [ReportController::class, 'exportLegerPdf'], ['auth', 'role:admin,teacher']);
$router->get('/admin/exams/{id}/pdf', [ReportController::class, 'downloadPdf'], ['auth', 'role:admin,teacher']);
$router->get('/admin/exams/{id}/students-pdf', [ReportController::class, 'downloadStudentsPdf'], ['auth', 'role:admin,teacher']);
$router->get('/admin/exams/{id}/answers-excel', [ReportController::class, 'exportAnswersExcel'], ['auth', 'role:admin,teacher']);
$router->get('/admin/sessions/{sessionId}/grading', [ReportController::class, 'showManualGrading'], ['auth', 'role:admin,teacher']);
$router->get('/admin/exams/{id}/essay-grading', [ReportController::class, 'showEssayGrading'], ['auth', 'role:admin,teacher']);
$router->post('/api/answers/{answerId}/grade', [ReportController::class, 'submitManualGrade'], ['auth', 'role:admin,teacher']);
$router->post('/api/sessions/{sessionId}/recalculate', [ReportController::class, 'recalculate'], ['auth', 'role:admin,teacher']);

// Halaman kustom dari CMS (1-3 segmen). Didaftarkan paling akhir agar tidak
// menutupi rute khusus di atas; halaman tanpa rute khusus kini dapat diakses.
$router->get('/{p1}', [PageController::class, 'fallback']);
$router->get('/{p1}/{p2}', [PageController::class, 'fallback']);
$router->get('/{p1}/{p2}/{p3}', [PageController::class, 'fallback']);

