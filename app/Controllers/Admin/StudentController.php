<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Auth;
use App\Core\Csrf;
use App\Core\HttpException;
use App\Core\Password;
use App\Core\Request;
use App\Core\Response;
use App\Repositories\ClassRepository;
use App\Repositories\MajorRepository;
use App\Repositories\StudentRepository;
use App\Services\AuditService;
use App\Services\StudentImportService;

final class StudentController
{
    public function __construct(
        private StudentRepository $students,
        private ClassRepository $classes,
        private MajorRepository $majors,
        private StudentImportService $importer,
        private AuditService $audit
    ) {}

    public function index(Request $request): void
    {
        Auth::requireRole('admin', 'teacher');

        $page = max(1, (int)$request->input('page', 1));
        $search = $request->input('search');
        $classId = $request->input('class_id') ? (int)$request->input('class_id') : null;
        $majorId = $request->input('major_id') ? (int)$request->input('major_id') : null;
        $isActive = $request->input('status') !== null && $request->input('status') !== ''
            ? (int)$request->input('status')
            : null;

        $pagination = $this->students->paginate(
            $page,
            15,
            $search ? (string)$search : null,
            $classId,
            $isActive,
            $majorId
        );

        $createdCredentials = $_SESSION['student_created_credentials'] ?? null;
        unset($_SESSION['student_created_credentials']);

        Response::view('admin/students/index', [
            'title' => 'Data Siswa',
            'pagination' => $pagination,
            'classes' => $this->classes->allActive(),
            'majors' => $this->majors->allActive(),
            'search' => (string)($search ?? ''),
            'classFilter' => $classId,
            'majorFilter' => $majorId,
            'statusFilter' => $isActive,
            'createdCredentials' => is_array($createdCredentials) ? $createdCredentials : null,
            'canRevealPassword' => Auth::role() === 'admin',
            'csrf' => Csrf::token(),
        ]);
    }

    public function store(Request $request): never
    {
        Auth::requireRole('admin');
        Csrf::verify($request->csrfToken());

        $fullName = trim((string)$request->input('full_name', ''));
        $classId = (int)$request->input('class_id', 0);
        $nisn = trim((string)$request->input('nisn', ''));
        $nis = trim((string)($request->input('student_number') ?? $nisn));

        if ($fullName === '' || $nis === '' || $classId <= 0) {
            throw new HttpException(422, 'NISN, nama lengkap, dan kelas wajib diisi.');
        }

        $username = trim((string)$request->input('username', '')) ?: $nis;
        $passwordInput = (string)$request->input('password', '');
        $passwordGenerated = trim($passwordInput) === '';
        $password = $passwordGenerated ? Password::temporary() : $passwordInput;

        if (!$passwordGenerated && mb_strlen($password) < 6) {
            throw new HttpException(422, 'Password minimal 6 karakter atau kosongkan agar dibuat otomatis.');
        }

        if ($this->students->findByStudentNumber($nis)) {
            throw new HttpException(422, "NISN '{$nis}' sudah terdaftar.");
        }

        if ($nisn !== '' && $this->students->findByNisn($nisn)) {
            throw new HttpException(422, "NISN '{$nisn}' sudah terdaftar.");
        }

        if ($this->students->findByUsername($username)) {
            throw new HttpException(422, "Username '{$username}' sudah digunakan.");
        }

        $id = $this->students->create([
            'username' => $username,
            'email' => $request->input('email') ?: null,
            'full_name' => $fullName,
            'password' => $password,
            'is_active' => (int)$request->input('is_active', 1),
        ], [
            'student_number' => $nis,
            'nisn' => $nisn !== '' ? $nisn : $nis,
            'class_id' => $classId,
            'gender' => $request->input('gender') ?: 'M',
        ]);

        $this->audit->log('create_student', 'students', $id, ['nis' => $nis, 'username' => $username]);

        if ($passwordGenerated) {
            $_SESSION['student_created_credentials'] = [
                'name' => $fullName,
                'username' => $username,
                'password' => $password,
            ];
        }

        if (str_starts_with($request->path(), '/api/')) {
            Response::json(['ok' => true, 'id' => $id, 'message' => 'Data siswa ditambahkan.']);
        }
        Response::redirect('/admin/students?success=Data+siswa+ditambahkan');
    }

    public function update(Request $request, string $id): never
    {
        Auth::requireRole('admin');
        Csrf::verify($request->csrfToken());

        $studentId = (int)$id;
        $student = $this->students->find($studentId);
        if (!$student) {
            throw new HttpException(404, 'Data siswa tidak ditemukan.');
        }

        $fullName = trim((string)$request->input('full_name', ''));
        $classId = (int)$request->input('class_id', 0);
        $nisn = trim((string)$request->input('nisn', ''));
        $nis = trim((string)($request->input('student_number') ?? $nisn));
        $username = trim((string)$request->input('username', '')) ?: $nis;

        if ($fullName === '' || $nis === '' || $classId <= 0) {
            throw new HttpException(422, 'NISN, nama lengkap, dan kelas wajib diisi.');
        }

        if ($this->students->findByStudentNumber($nis, $studentId)) {
            throw new HttpException(422, "NISN '{$nis}' sudah terdaftar pada siswa lain.");
        }

        if ($nisn !== '' && $this->students->findByNisn($nisn, $studentId)) {
            throw new HttpException(422, "NISN '{$nisn}' sudah terdaftar pada siswa lain.");
        }

        if ($this->students->findByUsername($username, (int)$student['user_id'])) {
            throw new HttpException(422, "Username '{$username}' sudah digunakan oleh pengguna lain.");
        }

        $this->students->update($studentId, [
            'username' => $username,
            'email' => $request->input('email') ?: null,
            'full_name' => $fullName,
            'is_active' => (int)$request->input('is_active', 1),
        ], [
            'student_number' => $nis,
            'nisn' => $nisn !== '' ? $nisn : $nis,
            'class_id' => $classId,
            'gender' => $request->input('gender') ?: 'M',
        ]);

        $this->audit->log('update_student', 'students', $studentId, ['nis' => $nis]);

        if (str_starts_with($request->path(), '/api/')) {
            Response::json(['ok' => true, 'message' => 'Data siswa diperbarui.']);
        }
        Response::redirect('/admin/students?success=Data+siswa+diperbarui');
    }

    public function resetPassword(Request $request, string $id): never
    {
        Auth::requireRole('admin');
        Csrf::verify($request->csrfToken());

        $studentId = (int)$id;
        $student = $this->students->find($studentId);
        if (!$student) {
            throw new HttpException(404, 'Data siswa tidak ditemukan.');
        }

        $validated = $request->validate([
            'password' => 'required|string|min:6',
        ]);

        $this->students->resetPassword((int)$student['user_id'], (string)$validated['password']);
        $this->audit->log('reset_password_student', 'students', $studentId);

        Response::redirect('/admin/students?success=Password+siswa+direset');
    }

    public function toggleStatus(Request $request, string $id): never
    {
        Auth::requireRole('admin');
        Csrf::verify($request->csrfToken());

        $studentId = (int)$id;
        $student = $this->students->find($studentId);
        if (!$student) {
            throw new HttpException(404, 'Data siswa tidak ditemukan.');
        }

        $this->students->toggleStatus((int)$student['user_id']);
        $this->audit->log('toggle_status_student', 'students', $studentId);

        Response::redirect('/admin/students?success=Status+siswa+diubah');
    }

    public function delete(Request $request, string $id): never
    {
        Auth::requireRole('admin');
        Csrf::verify($request->csrfToken());

        $studentId = (int)$id;
        $student = $this->students->find($studentId);
        if (!$student) {
            throw new HttpException(404, 'Data siswa tidak ditemukan.');
        }

        $reasons = $this->students->dependencyReasons($studentId);
        if ($reasons !== []) {
            throw new HttpException(422, 'Siswa tidak dapat dihapus karena masih terkait dengan: ' . implode(', ', $reasons) . '. Nonaktifkan akun siswa sebagai gantinya agar riwayat tetap aman.');
        }

        $this->students->delete($studentId);
        $this->audit->log('delete_student', 'students', $studentId, [
            'username' => $student['username'] ?? null,
        ]);

        Response::redirect('/admin/students?success=Data+siswa+dihapus');
    }

    public function showImport(Request $request): void
    {
        Auth::requireRole('admin');

        Response::view('admin/students/import', [
            'title' => 'Import Siswa',
            'preview' => null,
            'classes' => $this->classes->allActive(),
            'targetClassId' => $request->input('class_id') ? (int)$request->input('class_id') : null,
            'csrf' => Csrf::token(),
        ]);
    }

    public function downloadTemplate(): never
    {
        Auth::requireRole('admin');

        $content = $this->importer->generateTemplate();
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="template-import-siswa.xlsx"');
        header('Content-Length: ' . strlen($content));
        header('Cache-Control: private, no-store');
        echo $content;
        exit;
    }

    public function importPreview(Request $request): void
    {
        Auth::requireRole('admin');
        Csrf::verify($request->csrfToken());

        $file = $request->file('excel');
        if (!$file) {
            throw new HttpException(422, 'Pilih file Excel yang akan diunggah.');
        }

        $targetClassId = $request->input('class_id') ? (int)$request->input('class_id') : null;
        $previewData = $this->importer->preview($file, $targetClassId);

        Response::view('admin/students/import', [
            'title' => 'Preview Import Siswa',
            'preview' => $previewData,
            'classes' => $this->classes->allActive(),
            'targetClassId' => $targetClassId,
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
            'Import selesai: %d siswa baru ditambahkan, %d diperbarui, %d dilewati.',
            $result['imported'],
            $result['updated'],
            $result['skipped']
        );

        if (!empty($result['credentials'])) {
            Response::redirect('/admin/students/import/credentials?success=' . urlencode($msg));
        }

        Response::redirect('/admin/students?success=' . urlencode($msg));
    }

    public function showCredentials(Request $request): void
    {
        Auth::requireRole('admin');

        $rows = $this->importer->credentials();
        if ($rows === []) {
            Response::redirect('/admin/students?success=' . urlencode('Tidak ada password awal yang perlu ditampilkan.'));
        }

        Response::view('admin/students/credentials', [
            'title' => 'Password Awal Siswa',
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
            throw new HttpException(422, 'Tidak ada password awal untuk diunduh. Jalankan import siswa terlebih dahulu.');
        }

        $content = $this->importer->generateCredentialsFile($rows);
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="password-awal-siswa-' . date('Ymd-His') . '.xlsx"');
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

        Response::redirect('/admin/students?success=' . urlencode('Daftar password awal ditutup.'));
    }

    public function revealPassword(Request $request, string $id): never
    {
        Auth::requireRole('admin');
        Csrf::verify($request->csrfToken());

        $studentId = (int)$id;
        $student = $this->students->find($studentId);
        if (!$student) {
            Response::json(['ok' => false, 'message' => 'Siswa tidak ditemukan.'], 404);
        }

        $userId = (int)$student['user_id'];
        $plain = $this->students->getPasswordRecovery($userId);
        if ($plain === null) {
            Response::json(['ok' => false, 'message' => 'Password awal tidak tersedia.'], 404);
        }

        $this->audit->log('reveal_password', 'users', (int)$student['user_id'], [
            'entity' => 'student',
            'student_id' => $studentId,
            'username' => $student['username'],
        ]);

        Response::json(['ok' => true, 'password' => $plain]);
    }
}
