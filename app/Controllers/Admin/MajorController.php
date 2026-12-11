<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Auth;
use App\Core\Csrf;
use App\Core\HttpException;
use App\Core\Request;
use App\Core\Response;
use App\Repositories\MajorRepository;
use App\Services\AuditService;
use App\Services\MasterDataImportService;

final class MajorController
{
    public function __construct(
        private MajorRepository $majors,
        private AuditService $audit,
        private MasterDataImportService $importer
    ) {}

    public function index(Request $request): void
    {
        Auth::requireRole('admin');

        $page = max(1, (int)$request->input('page', 1));
        $search = $request->input('search');
        $isActive = $request->input('status') !== null && $request->input('status') !== ''
            ? (int)$request->input('status')
            : null;

        $pagination = $this->majors->paginate($page, 15, $search ? (string)$search : null, $isActive);

        Response::view('admin/majors/index', [
            'title' => 'Jurusan / Program Keahlian',
            'pagination' => $pagination,
            'search' => (string)($search ?? ''),
            'statusFilter' => $isActive,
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

        $id = $this->majors->create([
            'code' => $code,
            'name' => $name,
            'is_active' => (int)$request->input('is_active', 1),
        ]);

        $this->audit->log('create_major', 'majors', $id, ['code' => $code]);

        if (str_starts_with($request->path(), '/api/')) {
            Response::json(['ok' => true, 'id' => $id, 'message' => 'Jurusan ditambahkan.']);
        }
        Response::redirect('/admin/majors?success=Jurusan+ditambahkan');
    }

    public function update(Request $request, string $id): never
    {
        Auth::requireRole('admin');
        Csrf::verify($request->csrfToken());

        $majorId = (int)$id;
        $major = $this->majors->find($majorId);
        if (!$major) {
            throw new HttpException(404, 'Jurusan tidak ditemukan.');
        }

        $validated = $request->validate([
            'name' => 'required|string|max:120',
        ]);

        $name = trim((string)$validated['name']);

        $this->majors->update($majorId, [
            'code' => (string)$major['code'],
            'name' => $name,
            'is_active' => (int)$request->input('is_active', 1),
        ]);

        $this->audit->log('update_major', 'majors', $majorId, ['code' => $major['code']]);

        if (str_starts_with($request->path(), '/api/')) {
            Response::json(['ok' => true, 'message' => 'Jurusan diperbarui.']);
        }
        Response::redirect('/admin/majors?success=Jurusan+diperbarui');
    }

    public function toggleStatus(Request $request, string $id): never
    {
        Auth::requireRole('admin');
        Csrf::verify($request->csrfToken());

        $majorId = (int)$id;
        $this->majors->toggleStatus($majorId);
        $this->audit->log('toggle_status_major', 'majors', $majorId);

        Response::redirect('/admin/majors?success=Status+jurusan+diubah');
    }

    public function delete(Request $request, string $id): never
    {
        Auth::requireRole('admin');
        Csrf::verify($request->csrfToken());

        $majorId = (int)$id;
        $major = $this->majors->find($majorId);
        if (!$major) {
            throw new HttpException(404, 'Jurusan tidak ditemukan.');
        }

        $reasons = $this->majors->dependencyReasons($majorId);
        if ($reasons !== []) {
            throw new HttpException(422, 'Jurusan tidak dapat dihapus karena masih terkait dengan: ' . implode(', ', $reasons) . '. Nonaktifkan jurusan sebagai gantinya agar riwayat tetap aman.');
        }

        $this->majors->delete($majorId);
        $this->audit->log('delete_major', 'majors', $majorId, ['code' => $major['code']]);

        Response::redirect('/admin/majors?success=Jurusan+dihapus');
    }

    public function showImport(): void
    {
        Auth::requireRole('admin');

        Response::view('admin/import/master', [
            'title' => 'Import Jurusan',
            'entity' => 'majors',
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
            'title' => 'Preview Import Jurusan',
            'entity' => 'majors',
            'preview' => $this->importer->previewMajors($file),
            'csrf' => Csrf::token(),
        ]);
    }

    public function importCommit(Request $request): never
    {
        Auth::requireRole('admin');
        Csrf::verify($request->csrfToken());

        $result = $this->importer->commitMajors(
            (string)$request->input('batch_id'),
            (string)$request->input('duplicate_strategy', 'skip')
        );

        $msg = sprintf(
            'Import selesai: %d jurusan baru, %d diperbarui, %d dilewati.',
            $result['imported'],
            $result['updated'],
            $result['skipped']
        );

        Response::redirect('/admin/majors?success=' . urlencode($msg));
    }

    public function downloadTemplate(): never
    {
        Auth::requireRole('admin');

        $content = $this->importer->templateMajors();
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="template-import-jurusan.xlsx"');
        header('Content-Length: ' . strlen($content));
        header('Cache-Control: private, no-store');
        echo $content;
        exit;
    }

    private function generateCode(string $name): string
    {
        $base = strtoupper(trim(preg_replace('/[^A-Za-z0-9]+/', '-', $name) ?? ''));
        $base = trim($base, '-');
        $base = substr($base, 0, 16);
        if ($base === '') {
            $base = 'JRS';
        }

        $code = $base;
        $counter = 1;
        while ($this->majors->findByCode($code)) {
            $code = substr($base, 0, 13) . '-' . (++$counter);
        }

        return $code;
    }
}

