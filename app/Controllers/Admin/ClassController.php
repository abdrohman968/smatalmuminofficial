<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Auth;
use App\Core\Csrf;
use App\Core\HttpException;
use App\Core\Request;
use App\Core\Response;
use App\Core\Settings;
use App\Repositories\ClassRepository;
use App\Repositories\MajorRepository;
use App\Services\AuditService;
use App\Services\MasterDataImportService;

final class ClassController
{
    public function __construct(
        private \PDO $db,
        private ClassRepository $classes,
        private MajorRepository $majors,
        private AuditService $audit,
        private MasterDataImportService $importer
    ) {}

    public function index(Request $request): void
    {
        Auth::requireRole('admin');

        $page = max(1, (int)$request->input('page', 1));
        $search = $request->input('search');
        $majorId = $request->input('major_id') ? (int)$request->input('major_id') : null;
        $academicYear = $request->input('year');
        $isActive = $request->input('status') !== null && $request->input('status') !== ''
            ? (int)$request->input('status')
            : null;

        $pagination = $this->classes->paginate(
            $page,
            15,
            $search ? (string)$search : null,
            $majorId,
            $academicYear ? (string)$academicYear : null,
            $isActive
        );

        Response::view('admin/classes/index', [
            'title' => 'Data Kelas',
            'pagination' => $pagination,
            'majors' => $this->majors->allActive(),
            'teachers' => $this->homeroomOptions(),
            'academicYears' => $this->classes->getAcademicYears(),
            'search' => (string)($search ?? ''),
            'majorFilter' => $majorId,
            'yearFilter' => (string)($academicYear ?? ''),
            'statusFilter' => $isActive,
            'csrf' => Csrf::token(),
        ]);
    }

    /** Daftar guru untuk pilihan wali kelas. */
    private function homeroomOptions(): array
    {
        return $this->db->query(
            "SELECT t.id, u.full_name
             FROM teachers t
             JOIN users u ON u.id = t.user_id
             WHERE u.is_active = 1
             ORDER BY u.full_name ASC"
        )->fetchAll(\PDO::FETCH_ASSOC);
    }

    /** Validasi id wali kelas: 0/kosong = tidak ada; selain itu harus guru aktif. */
    private function homeroomId(Request $request): ?int
    {
        $id = (int)($request->input('homeroom_teacher_id') ?? 0);
        if ($id <= 0) {
            return null;
        }
        $stmt = $this->db->prepare(
            'SELECT COUNT(*) FROM teachers t JOIN users u ON u.id = t.user_id WHERE t.id = ? AND u.is_active = 1'
        );
        $stmt->execute([$id]);
        if ((int)$stmt->fetchColumn() === 0) {
            throw new HttpException(422, 'Wali kelas tidak valid.');
        }
        return $id;
    }

    public function store(Request $request): never
    {
        Auth::requireRole('admin');
        Csrf::verify($request->csrfToken());

        $validated = $request->validate([
            'name' => 'required|string|max:80',
        ]);

        $name = trim((string)$validated['name']);
        $majorId = (int)($request->input('major_id') ?? 0);
        if ($majorId <= 0) {
            throw new HttpException(422, 'Jurusan wajib dipilih.');
        }

        $year = (string)Settings::get('academic_year_active', date('Y') . '/' . ((int)date('Y') + 1));

        if ($this->classes->findByNameAndYear($name, $year)) {
            throw new HttpException(422, "Kelas '{$name}' untuk tahun ajaran '{$year}' sudah terdaftar.");
        }

        $id = $this->classes->create([
            'major_id' => $majorId,
            'name' => $name,
            'academic_year' => $year,
            'grade_level' => $this->deriveGrade($name),
            'is_active' => (int)$request->input('is_active', 1),
            'homeroom_teacher_id' => $this->homeroomId($request),
        ]);

        $this->audit->log('create_class', 'classes', $id, ['name' => $name, 'year' => $year]);

        if (str_starts_with($request->path(), '/api/')) {
            Response::json(['ok' => true, 'id' => $id, 'message' => 'Kelas ditambahkan.']);
        }
        Response::redirect('/admin/classes?success=Kelas+ditambahkan');
    }

    public function update(Request $request, string $id): never
    {
        Auth::requireRole('admin');
        Csrf::verify($request->csrfToken());

        $classId = (int)$id;
        $class = $this->classes->find($classId);
        if (!$class) {
            throw new HttpException(404, 'Kelas tidak ditemukan.');
        }

        $validated = $request->validate([
            'name' => 'required|string|max:80',
        ]);

        $name = trim((string)$validated['name']);
        $majorId = (int)($request->input('major_id') ?? 0);
        if ($majorId <= 0) {
            throw new HttpException(422, 'Jurusan wajib dipilih.');
        }

        $year = (string)$class['academic_year'];

        if ($this->classes->findByNameAndYear($name, $year, $classId)) {
            throw new HttpException(422, "Kelas '{$name}' untuk tahun ajaran '{$year}' sudah terdaftar.");
        }

        $this->classes->update($classId, [
            'major_id' => $majorId,
            'name' => $name,
            'academic_year' => $year,
            'grade_level' => $this->deriveGrade($name),
            'is_active' => (int)$request->input('is_active', 1),
            'homeroom_teacher_id' => $this->homeroomId($request),
        ]);

        $this->audit->log('update_class', 'classes', $classId, ['name' => $name, 'year' => $year]);

        if (str_starts_with($request->path(), '/api/')) {
            Response::json(['ok' => true, 'message' => 'Kelas diperbarui.']);
        }
        Response::redirect('/admin/classes?success=Kelas+diperbarui');
    }

    public function toggleStatus(Request $request, string $id): never
    {
        Auth::requireRole('admin');
        Csrf::verify($request->csrfToken());

        $classId = (int)$id;
        $this->classes->toggleStatus($classId);
        $this->audit->log('toggle_status_class', 'classes', $classId);

        Response::redirect('/admin/classes?success=Status+kelas+diubah');
    }

    public function delete(Request $request, string $id): never
    {
        Auth::requireRole('admin');
        Csrf::verify($request->csrfToken());

        $classId = (int)$id;
        $class = $this->classes->find($classId);
        if (!$class) {
            throw new HttpException(404, 'Kelas tidak ditemukan.');
        }

        if ($this->classes->studentCount($classId) > 0) {
            throw new HttpException(422, 'Kelas tidak dapat dihapus karena masih memiliki siswa.');
        }

        if ($this->classes->examAssignmentCount($classId) > 0) {
            throw new HttpException(422, 'Kelas tidak dapat dihapus karena masih digunakan pada jadwal ujian.');
        }

        $this->classes->delete($classId);
        $this->audit->log('delete_class', 'classes', $classId, ['name' => $class['name']]);

        Response::redirect('/admin/classes?success=Kelas+dihapus');
    }

    public function showImport(): void
    {
        Auth::requireRole('admin');

        Response::view('admin/import/master', [
            'title' => 'Import Kelas',
            'entity' => 'classes',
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

        Response::view('admin/import/master', [
            'title' => 'Preview Import Kelas',
            'entity' => 'classes',
            'preview' => $this->importer->previewClasses($file),
            'csrf' => Csrf::token(),
        ]);
    }

    public function importCommit(Request $request): never
    {
        Auth::requireRole('admin');
        Csrf::verify($request->csrfToken());

        $result = $this->importer->commitClasses(
            (string)$request->input('batch_id'),
            (string)$request->input('duplicate_strategy', 'skip')
        );

        $msg = sprintf(
            'Import selesai: %d kelas baru, %d diperbarui, %d dilewati.',
            $result['imported'],
            $result['updated'],
            $result['skipped']
        );

        Response::redirect('/admin/classes?success=' . urlencode($msg));
    }

    public function downloadTemplate(): never
    {
        Auth::requireRole('admin');

        $content = $this->importer->templateClasses();
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="template-import-kelas.xlsx"');
        header('Content-Length: ' . strlen($content));
        echo $content;
        exit;
    }

    private function deriveGrade(string $name): int
    {
        $name = trim($name);

        if (preg_match('/^(XII|XI|X)(?![A-Za-z])/i', $name, $m)) {
            return ['X' => 10, 'XI' => 11, 'XII' => 12][strtoupper($m[1])];
        }

        if (preg_match('/^(\d{1,2})(?!\d)/', $name, $m)) {
            $grade = (int)$m[1];
            if ($grade >= 7 && $grade <= 13) {
                return $grade;
            }
        }

        return 10;
    }
}

