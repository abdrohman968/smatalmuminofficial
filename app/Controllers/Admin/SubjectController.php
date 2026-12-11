<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Auth;
use App\Core\Csrf;
use App\Core\HttpException;
use App\Core\Request;
use App\Core\Response;
use App\Core\SubjectGroup;
use App\Repositories\ClassRepository;
use App\Repositories\MajorRepository;
use App\Repositories\SubjectRepository;
use App\Services\AuditService;
use App\Services\MasterDataImportService;

final class SubjectController
{
    public function __construct(
        private SubjectRepository $subjects,
        private MajorRepository $majors,
        private ClassRepository $classes,
        private AuditService $audit,
        private MasterDataImportService $importer
    ) {}

    public function index(Request $request): void
    {
        Auth::requireRole('admin', 'teacher');

        $page = max(1, (int)$request->input('page', 1));
        $search = $request->input('search');
        $isActive = $request->input('status') !== null && $request->input('status') !== ''
            ? (int)$request->input('status')
            : null;
        $majorFilter = $request->input('major_id') ? (int)$request->input('major_id') : null;
        $classFilter = $request->input('class_id') ? (int)$request->input('class_id') : null;
        $groupFilterRaw = trim((string)($request->input('group') ?? ''));
        $groupFilter = SubjectGroup::isValid($groupFilterRaw) && $groupFilterRaw !== ''
            ? SubjectGroup::normalize($groupFilterRaw)
            : null;

        $pagination = $this->subjects->paginate(
            $page,
            15,
            $search ? (string)$search : null,
            $isActive,
            $majorFilter,
            $classFilter,
            $groupFilter
        );

        Response::view('admin/subjects/index', [
            'title' => 'Mata Pelajaran',
            'pagination' => $pagination,
            'majors' => $this->majors->allActive(),
            'classes' => $this->classes->allActive(),
            'search' => (string)($search ?? ''),
            'statusFilter' => $isActive,
            'majorFilter' => $majorFilter,
            'classFilter' => $classFilter,
            'groupFilter' => $groupFilter,
            'groupLabels' => SubjectGroup::labels(),
            'csrf' => Csrf::token(),
        ]);
    }

    public function store(Request $request): never
    {
        Auth::requireRole('admin');
        Csrf::verify($request->csrfToken());

        $validated = $request->validate([
            'name' => 'required|string|max:120',
        ]);

        $name = trim((string)$validated['name']);
        $code = $this->generateCode($name);
        $group = SubjectGroup::parse(trim((string)($request->input('curriculum_group') ?? '')));
        if ($group === null) {
            throw new HttpException(422, 'Grup kurikulum tidak valid.');
        }

        $id = $this->subjects->create([
            'code' => $code,
            'name' => $name,
            'curriculum_group' => $group,
            'major_id' => $request->input('major_id') ?: null,
            'class_id' => $request->input('class_id') ?: null,
            'is_active' => (int)$request->input('is_active', 1),
        ]);

        $this->audit->log('create_subject', 'subjects', $id, [
            'code' => $code,
            'curriculum_group' => $group,
        ]);

        if (str_starts_with($request->path(), '/api/')) {
            Response::json(['ok' => true, 'id' => $id, 'message' => 'Mata pelajaran ditambahkan.']);
        }
        Response::redirect('/admin/subjects?success=Mata+pelajaran+ditambahkan');
    }

    public function update(Request $request, string $id): never
    {
        Auth::requireRole('admin');
        Csrf::verify($request->csrfToken());

        $subjectId = (int)$id;
        $subject = $this->subjects->find($subjectId);
        if (!$subject) {
            throw new HttpException(404, 'Mata pelajaran tidak ditemukan.');
        }

        $validated = $request->validate([
            'name' => 'required|string|max:120',
        ]);

        $name = trim((string)$validated['name']);
        $group = SubjectGroup::parse(trim((string)($request->input('curriculum_group') ?? '')));
        if ($group === null) {
            throw new HttpException(422, 'Grup kurikulum tidak valid.');
        }

        $this->subjects->update($subjectId, [
            'code' => (string)$subject['code'],
            'name' => $name,
            'curriculum_group' => $group,
            'major_id' => $request->input('major_id') ?: null,
            'class_id' => $request->input('class_id') ?: null,
            'is_active' => (int)$request->input('is_active', 1),
        ]);

        $this->audit->log('update_subject', 'subjects', $subjectId, [
            'code' => $subject['code'],
            'curriculum_group' => $group,
        ]);

        if (str_starts_with($request->path(), '/api/')) {
            Response::json(['ok' => true, 'message' => 'Mata pelajaran diperbarui.']);
        }
        Response::redirect('/admin/subjects?success=Mata+pelajaran+diperbarui');
    }

    public function toggleStatus(Request $request, string $id): never
    {
        Auth::requireRole('admin');
        Csrf::verify($request->csrfToken());

        $subjectId = (int)$id;
        $this->subjects->toggleStatus($subjectId);
        $this->audit->log('toggle_status_subject', 'subjects', $subjectId);

        Response::redirect('/admin/subjects?success=Status+mapel+diubah');
    }

    public function delete(Request $request, string $id): never
    {
        Auth::requireRole('admin');
        Csrf::verify($request->csrfToken());

        $subjectId = (int)$id;
        $subject = $this->subjects->find($subjectId);
        if (!$subject) {
            throw new HttpException(404, 'Mata pelajaran tidak ditemukan.');
        }

        $reasons = $this->subjects->dependencyReasons($subjectId);
        if ($reasons !== []) {
            throw new HttpException(422, 'Mata pelajaran tidak dapat dihapus karena masih terkait dengan: ' . implode(', ', $reasons) . '. Nonaktifkan mata pelajaran sebagai gantinya agar riwayat tetap aman.');
        }

        $this->subjects->delete($subjectId);
        $this->audit->log('delete_subject', 'subjects', $subjectId, ['code' => $subject['code']]);

        Response::redirect('/admin/subjects?success=Mata+pelajaran+dihapus');
    }

    public function showImport(): void
    {
        Auth::requireRole('admin');

        Response::view('admin/import/master', [
            'title' => 'Import Mata Pelajaran',
            'entity' => 'subjects',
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
            'title' => 'Preview Import Mata Pelajaran',
            'entity' => 'subjects',
            'preview' => $this->importer->previewSubjects($file),
            'csrf' => Csrf::token(),
        ]);
    }

    public function importCommit(Request $request): never
    {
        Auth::requireRole('admin');
        Csrf::verify($request->csrfToken());

        $result = $this->importer->commitSubjects(
            (string)$request->input('batch_id'),
            (string)$request->input('duplicate_strategy', 'skip')
        );

        $msg = sprintf(
            'Import selesai: %d mata pelajaran baru, %d diperbarui, %d dilewati.',
            $result['imported'],
            $result['updated'],
            $result['skipped']
        );

        Response::redirect('/admin/subjects?success=' . urlencode($msg));
    }

    public function downloadTemplate(): never
    {
        Auth::requireRole('admin');

        $content = $this->importer->templateSubjects();
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="template-import-mapel.xlsx"');
        header('Content-Length: ' . strlen($content));
        header('Cache-Control: private, no-store');
        echo $content;
        exit;
    }

    private function generateCode(string $name): string
    {
        $base = strtoupper(trim(preg_replace('/[^A-Za-z0-9]+/', '-', $name) ?? ''));
        $base = trim($base, '-');
        $base = substr($base, 0, 24);
        if ($base === '') {
            $base = 'MPL';
        }

        $code = $base;
        $counter = 1;
        while ($this->subjects->findByCode($code)) {
            $code = substr($base, 0, 21) . '-' . (++$counter);
        }

        return $code;
    }
}