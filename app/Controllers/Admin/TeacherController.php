<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Auth;
use App\Core\Csrf;
use App\Core\HttpException;
use App\Core\Request;
use App\Core\Response;
use App\Repositories\TeacherRepository;
use App\Repositories\SubjectRepository;
use App\Services\AuditService;
use App\Services\TeacherImportService;

final class TeacherController
{
    public function __construct(
        private TeacherRepository $teachers,
        private SubjectRepository $subjects,
        private AuditService $audit,
        private TeacherImportService $importer
    ) {}

    public function index(Request $request): void
    {
        Auth::requireRole('admin');

        $page = max(1, (int)$request->input('page', 1));
        $search = $request->input('search');
        $isActive = $request->input('status') !== null && $request->input('status') !== ''
            ? (int)$request->input('status')
            : null;
        $subjectId = $request->input('subject_id') ? (int)$request->input('subject_id') : null;

        $pagination = $this->teachers->paginate($page, 15, $search ? (string)$search : null, $isActive, $subjectId);

        Response::view('admin/teachers/index', [
            'title' => 'Data Guru',
            'pagination' => $pagination,
            'subjects' => $this->subjects->allActive(),
            'search' => (string)($search ?? ''),
            'statusFilter' => $isActive,
            'subjectFilter' => $subjectId,
            'canRevealPassword' => Auth::role() === 'admin',
            'csrf' => Csrf::token(),
        ]);
    }

    public function store(Request $request): never
    {
        Auth::requireRole('admin');
        Csrf::verify($request->csrfToken());

        $validated = $request->validate([
            'employee_number' => 'required|string|max:40',
            'full_name' => 'required|string|max:160',
            'username' => 'required|string|min:3|max:80',
            'password' => 'required|string|min:6',
        ]);

        $nip = trim((string)$validated['employee_number']);
        $username = trim((string)$validated['username']);

        if ($this->teachers->findByEmployeeNumber($nip)) {
            throw new HttpException(422, "NIP/No. Pegawai '{$nip}' sudah digunakan.");
        }

        if ($this->teachers->findByUsername($username)) {
            throw new HttpException(422, "Username '{$username}' sudah digunakan.");
        }

        $id = $this->teachers->create([
            'username' => $username,
            'email' => $request->input('email') ?: null,
            'full_name' => trim((string)$validated['full_name']),
            'password' => (string)$validated['password'],
            'is_active' => (int)$request->input('is_active', 1),
        ], $nip);
        $this->teachers->syncSubjects($id, array_map('intval', (array)($request->input('subject_ids') ?? [])));

        $this->audit->log('create_teacher', 'teachers', $id, ['nip' => $nip, 'username' => $username]);

        if (str_starts_with($request->path(), '/api/')) {
            Response::json(['ok' => true, 'id' => $id, 'message' => 'Data guru ditambahkan.']);
        }
        Response::redirect('/admin/teachers?success=Data+guru+ditambahkan');
    }

    public function update(Request $request, string $id): never
    {
        Auth::requireRole('admin');
        Csrf::verify($request->csrfToken());

        $teacherId = (int)$id;
        $teacher = $this->teachers->find($teacherId);
        if (!$teacher) {
            throw new HttpException(404, 'Data guru tidak ditemukan.');
        }

        $validated = $request->validate([
            'employee_number' => 'required|string|max:40',
            'full_name' => 'required|string|max:160',
            'username' => 'required|string|min:3|max:80',
        ]);

        $nip = trim((string)$validated['employee_number']);
        $username = trim((string)$validated['username']);

        if ($this->teachers->findByEmployeeNumber($nip, $teacherId)) {
            throw new HttpException(422, "NIP/No. Pegawai '{$nip}' sudah digunakan oleh guru lain.");
        }

        if ($this->teachers->findByUsername($username, (int)$teacher['user_id'])) {
            throw new HttpException(422, "Username '{$username}' sudah digunakan oleh pengguna lain.");
        }

        $this->teachers->update($teacherId, [
            'username' => $username,
            'email' => $request->input('email') ?: null,
            'full_name' => trim((string)$validated['full_name']),
            'is_active' => (int)$request->input('is_active', 1),
        ], $nip);
        $this->teachers->syncSubjects($teacherId, array_map('intval', (array)($request->input('subject_ids') ?? [])));

        $this->audit->log('update_teacher', 'teachers', $teacherId, ['nip' => $nip]);

        if (str_starts_with($request->path(), '/api/')) {
            Response::json(['ok' => true, 'message' => 'Data guru diperbarui.']);
        }
        Response::redirect('/admin/teachers?success=Data+guru+diperbarui');
    }

    public function resetPassword(Request $request, string $id): never
    {
        Auth::requireRole('admin');
        Csrf::verify($request->csrfToken());

        $teacherId = (int)$id;
        $teacher = $this->teachers->find($teacherId);
        if (!$teacher) {
            throw new HttpException(404, 'Data guru tidak ditemukan.');
        }

        $validated = $request->validate([
            'password' => 'required|string|min:6',
        ]);

        $this->teachers->resetPassword((int)$teacher['user_id'], (string)$validated['password']);
        $this->audit->log('reset_password_teacher', 'teachers', $teacherId);

        Response::redirect('/admin/teachers?success=Password+guru+direset');
    }

    public function toggleStatus(Request $request, string $id): never
    {
        Auth::requireRole('admin');
        Csrf::verify($request->csrfToken());

        $teacherId = (int)$id;
        $teacher = $this->teachers->find($teacherId);
        if (!$teacher) {
            throw new HttpException(404, 'Data guru tidak ditemukan.');
        }

        $this->teachers->toggleStatus((int)$teacher['user_id']);
        $this->audit->log('toggle_status_teacher', 'teachers', $teacherId);

        Response::redirect('/admin/teachers?success=Status+guru+diubah');
    }

    public function delete(Request $request, string $id): never
    {
        Auth::requireRole('admin');
        Csrf::verify($request->csrfToken());

        $teacherId = (int)$id;
        $teacher = $this->teachers->find($teacherId);
        if (!$teacher) {
            throw new HttpException(404, 'Data guru tidak ditemukan.');
        }

        $userId = (int)$teacher['user_id'];
        $reasons = $this->teachers->dependencyReasons($teacherId, $userId);
        if ($reasons !== []) {
            throw new HttpException(422, 'Guru tidak dapat dihapus karena masih terkait dengan: ' . implode(', ', $reasons) . '. Nonaktifkan akun guru sebagai gantinya agar riwayat tetap aman.');
        }

        $this->teachers->delete($teacherId);
        $this->audit->log('delete_teacher', 'teachers', $teacherId, [
            'employee_number' => $teacher['employee_number'] ?? null,
        ]);

        Response::redirect('/admin/teachers?success=Data+guru+berhasil+dihapus');
    }

    public function showImport(): void
    {
        Auth::requireRole('admin');

        Response::view('admin/teachers/import', [
            'title' => 'Import Data Guru',
            'preview' => null,
            'csrf' => Csrf::token(),
        ]);
    }

    public function importPreview(Request $request): void
    {
        Auth::requireRole('admin');
        Csrf::verify($request->csrfToken());

        $file = $request->file('excel');
        if (!$file) {
            throw new HttpException(422, 'Pilih file Excel yang akan diunggah.');
        }

        $previewData = $this->importer->preview($file);

        Response::view('admin/teachers/import', [
            'title' => 'Preview Import Data Guru',
            'preview' => $previewData,
            'csrf' => Csrf::token(),
        ]);
    }

    public function importCommit(Request $request): never
    {
        Auth::requireRole('admin');
        Csrf::verify($request->csrfToken());

        $batchId = (string)$request->input('batch_id');
        $strategy = (string)$request->input('duplicate_strategy', 'skip');

        $result = $this->importer->commit($batchId, $strategy);

        $msg = sprintf(
            'Import selesai: %d guru baru ditambahkan, %d diperbarui, %d dilewati.',
            $result['imported'],
            $result['updated'],
            $result['skipped']
        );

        if (!empty($result['credentials'])) {
            Response::redirect('/admin/teachers/import/credentials?success=' . urlencode($msg));
        }

        Response::redirect('/admin/teachers?success=' . urlencode($msg));
    }

    public function showCredentials(Request $request): void
    {
        Auth::requireRole('admin');

        $rows = $this->importer->credentials();
        if ($rows === []) {
            Response::redirect('/admin/teachers?success=' . urlencode('Tidak ada password awal yang perlu ditampilkan.'));
        }

        Response::view('admin/teachers/credentials', [
            'title' => 'Password Awal Guru',
            'credentials' => $rows,
            'success' => (string)$request->query('success', ''),
            'csrf' => Csrf::token(),
        ]);
    }

    public function downloadCredentials(Request $request): never
    {
        Auth::requireRole('admin');
        Csrf::verify($request->csrfToken());

        $rows = $this->importer->credentials();
        if ($rows === []) {
            throw new HttpException(422, 'Tidak ada password awal untuk diunduh. Jalankan import guru terlebih dahulu.');
        }

        $content = $this->importer->generateCredentialsFile($rows);
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="password-awal-guru-' . date('Ymd-His') . '.xlsx"');
        header('Content-Length: ' . strlen($content));
        header('Cache-Control: private, no-store');
        echo $content;
        exit;
    }

    public function clearCredentials(Request $request): never
    {
        Auth::requireRole('admin');
        Csrf::verify($request->csrfToken());

        $this->importer->clearCredentials();

        Response::redirect('/admin/teachers?success=' . urlencode('Daftar password awal ditutup.'));
    }

    public function downloadTemplate(): never
    {
        Auth::requireRole('admin');

        $content = $this->importer->generateTemplate();
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="template-import-guru.xlsx"');
        header('Content-Length: ' . strlen($content));
        header('Cache-Control: private, no-store');
        echo $content;
        exit;
    }

    public function revealPassword(Request $request, string $id): never
    {
        Auth::requireRole('admin');
        Csrf::verify($request->csrfToken());

        $teacherId = (int)$id;
        $teacher = $this->teachers->find($teacherId);
        if (!$teacher) {
            Response::json(['ok' => false, 'message' => 'Guru tidak ditemukan.'], 404);
        }

        $userId = (int)$teacher['user_id'];
        $plain = $this->teachers->getPasswordRecovery($userId);
        if ($plain === null) {
            Response::json(['ok' => false, 'message' => 'Password awal tidak tersedia.'], 404);
        }

        $this->audit->log('reveal_password', 'users', (int)$teacher['user_id'], [
            'entity' => 'teacher',
            'teacher_id' => $teacherId,
            'username' => $teacher['username'],
        ]);

        Response::json(['ok' => true, 'password' => $plain]);
    }
}

