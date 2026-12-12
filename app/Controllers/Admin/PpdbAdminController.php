<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Auth;
use App\Core\Csrf;
use App\Core\Database;
use App\Core\HttpException;
use App\Core\Request;
use App\Core\Response;
use App\Core\Settings;
use App\Core\Password;
use App\Repositories\PpdbRepository;
use App\Repositories\StudentRepository;
use App\Services\AuditService;
use App\Services\PpdbDocService;
use Dompdf\Dompdf;
use Dompdf\Options;
use PDO;

/**
 * Panel admin PPDB/SPMB dengan 8 sub-halaman:
 * dashboard, pendaftar, verifikasi berkas, seleksi, periode,
 * halaman publik, laporan, dan pengaturan formulir/dokumen.
 */
final class PpdbAdminController
{
    /** Kolom dokumen + label untuk form/verifikasi. */
    private const DOC_FIELDS = [
        'kk' => 'Kartu Keluarga',
        'akta' => 'Akta Kelahiran',
        'ijazah' => 'Ijazah / SKL',
        'foto' => 'Pas Foto',
    ];

    public function __construct(
        private PDO $db,
        private PpdbRepository $registrants,
        private StudentRepository $students,
        private PpdbDocService $docs,
        private AuditService $audit
    ) {}

    // ── 1. Dashboard PPDB ────────────────────────────────────────────────

    public function dashboard(Request $request): void
    {
        Auth::requireRole('admin');

        Response::view('admin/ppdb/dashboard', [
            'title' => 'Dashboard PPDB',
            'counts' => $this->registrants->statusCounts(),
            'perDay' => $this->registrants->countsPerDay(14),
            'period' => $this->periodSummary(),
        ]);
    }

    // ── 2. Data Pendaftar ────────────────────────────────────────────────

    public function index(Request $request): void
    {
        Auth::requireRole('admin');

        $page = max(1, (int)$request->input('page', 1));
        $search = $request->input('search');
        $status = $request->input('status');

        $pagination = $this->registrants->paginate(
            $page,
            15,
            $search ? (string)$search : null,
            $status !== null ? (string)$status : null
        );

        Response::view('admin/ppdb/pendaftar', [
            'title' => 'Data Pendaftar PPDB',
            'pagination' => $pagination,
            'counts' => $this->registrants->statusCounts(),
            'search' => (string)($search ?? ''),
            'statusFilter' => $status !== null ? (string)$status : '',
            'csrf' => Csrf::token(),
        ]);
    }

    // ── 3. Verifikasi Berkas ─────────────────────────────────────────────

    public function verification(Request $request): void
    {
        Auth::requireRole('admin');

        $page = max(1, (int)$request->input('page', 1));
        $search = $request->input('search');

        $pagination = $this->registrants->paginate(
            $page,
            15,
            $search ? (string)$search : null,
            'pending'
        );

        $required = $this->requiredDocs();

        Response::view('admin/ppdb/verifikasi', [
            'title' => 'Verifikasi Berkas PPDB',
            'pagination' => $pagination,
            'docFields' => self::DOC_FIELDS,
            'requiredDocs' => $required,
            'search' => (string)($search ?? ''),
            'csrf' => Csrf::token(),
        ]);
    }

    // ── 4. Seleksi & Kelulusan ───────────────────────────────────────────

    public function selection(Request $request): void
    {
        Auth::requireRole('admin');

        $page = max(1, (int)$request->input('page', 1));
        $search = $request->input('search');
        $status = $request->input('status');

        $pagination = $this->registrants->paginate(
            $page,
            15,
            $search ? (string)$search : null,
            $status !== null && $status !== '' ? (string)$status : null
        );

        Response::view('admin/ppdb/seleksi', [
            'title' => 'Seleksi & Kelulusan PPDB',
            'pagination' => $pagination,
            'search' => (string)($search ?? ''),
            'statusFilter' => $status !== null ? (string)$status : '',
            'csrf' => Csrf::token(),
        ]);
    }

    // ── 5. Pengaturan Periode ────────────────────────────────────────────

    public function showPeriode(Request $request): void
    {
        Auth::requireRole('admin');

        Response::view('admin/ppdb/periode', [
            'title' => 'Periode PPDB / SPMB',
            'settings' => [
                'ppdb_active' => Settings::get('ppdb_active', '0'),
                'ppdb_start' => Settings::get('ppdb_start', ''),
                'ppdb_end' => Settings::get('ppdb_end', ''),
                'ppdb_year' => Settings::get('ppdb_year', (string)date('Y')),
            ],
            'academicYear' => (string)Settings::get('academic_year_active', ''),
            'counts' => $this->registrants->statusCounts(),
            'csrf' => Csrf::token(),
        ]);
    }

    public function updatePeriode(Request $request): void
    {
        Auth::requireRole('admin');
        Csrf::verify($request->csrfToken());

        $start = trim((string)$request->input('ppdb_start'));
        $end = trim((string)$request->input('ppdb_end'));

        if ($start !== '' && $end !== '' && $end < $start) {
            throw new HttpException(422, 'Tanggal tutup tidak boleh sebelum tanggal buka.');
        }

        $year = trim((string)$request->input('ppdb_year'));
        if ($year !== '' && !preg_match('/^\d{4}$/', $year)) {
            throw new HttpException(422, 'Tahun ajaran penerimaan berupa 4 digit, mis. 2026.');
        }

        Settings::setMany([
            'ppdb_active' => $request->input('ppdb_active') !== null ? '1' : '0',
            'ppdb_start' => $start,
            'ppdb_end' => $end,
            'ppdb_year' => $year !== '' ? $year : (string)date('Y'),
        ]);

        $this->audit->log('update_ppdb_periode', 'school_settings', null, []);
        $_SESSION['flash_success'] = 'Periode PPDB disimpan.';
        Response::redirect('/admin/ppdb/periode');
    }

    // ── 6. Halaman Publik ────────────────────────────────────────────────

    public function showHalaman(Request $request): void
    {
        Auth::requireRole('admin');

        Response::view('admin/ppdb/halaman', [
            'title' => 'Halaman Publik PPDB',
            'settings' => [
                'ppdb_active' => Settings::get('ppdb_active', '0'),
                'ppdb_title' => Settings::get('ppdb_title', ''),
                'ppdb_info' => Settings::get('ppdb_info', ''),
                'ppdb_start' => Settings::get('ppdb_start', ''),
                'ppdb_end' => Settings::get('ppdb_end', ''),
            ],
            'csrf' => Csrf::token(),
        ]);
    }

    public function updateHalaman(Request $request): void
    {
        Auth::requireRole('admin');
        Csrf::verify($request->csrfToken());

        Settings::setMany([
            'ppdb_title' => trim((string)$request->input('ppdb_title')),
            'ppdb_info' => trim((string)$request->input('ppdb_info')),
        ]);

        $this->audit->log('update_ppdb_halaman', 'school_settings', null, []);
        $_SESSION['flash_success'] = 'Konten halaman publik disimpan.';
        Response::redirect('/admin/ppdb/halaman');
    }

    // ── 7. Laporan PPDB ──────────────────────────────────────────────────

    public function laporan(Request $request): void
    {
        Auth::requireRole('admin');

        Response::view('admin/ppdb/laporan', [
            'title' => 'Laporan PPDB / SPMB',
            'counts' => $this->registrants->statusCounts(),
            'perDay' => $this->registrants->countsPerDay(30),
            'csrf' => Csrf::token(),
        ]);
    }

    public function export(Request $request): void
    {
        Auth::requireRole('admin');

        $status = $request->input('status');
        $rows = $this->registrants->allForExport($status !== null ? (string)$status : null);

        $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Pendaftar PPDB');

        $headers = ['Nomor Pendaftaran', 'Nama Lengkap', 'NISN', 'Jenis Kelamin', 'Tanggal Lahir',
            'Tempat Lahir', 'Agama', 'Asal Sekolah', 'Alamat', 'Nama Orang Tua/Wali',
            'Nomor HP Orang Tua', 'Email Orang Tua', 'Status', 'Catatan Admin', 'Tanggal Daftar'];
        $sheet->fromArray($headers, null, 'A1');
        $sheet->getStyle('A1:O1')->getFont()->setBold(true);

        $rowNum = 2;
        foreach ($rows as $row) {
            $sheet->fromArray([
                $row['registration_number'],
                $row['full_name'],
                $row['nisn'],
                $row['gender'] === 'M' ? 'Laki-laki' : ($row['gender'] === 'F' ? 'Perempuan' : ''),
                $row['birth_date'],
                $row['birth_place'],
                $row['religion'],
                $row['previous_school'],
                $row['address'],
                $row['parent_name'],
                $row['parent_phone'],
                $row['parent_email'],
                $row['status'],
                $row['admin_note'],
                $row['created_at'],
            ], null, 'A' . $rowNum);
            $rowNum++;
        }

        foreach (range('A', 'O') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="pendaftar-ppdb-' . date('Ymd-His') . '.xlsx"');
        header('Cache-Control: no-store');
        (new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet))->save('php://output');

        if (!Response::$exitOnSend) {
            return;
        }
        exit;
    }

    public function exportPdf(Request $request): void
    {
        Auth::requireRole('admin');

        $rows = $this->registrants->allForExport(null);
        $counts = $this->registrants->statusCounts();
        $school = (string)Settings::get('school_name', '');

        $rowsHtml = '';
        foreach ($rows as $row) {
            $gender = $row['gender'] === 'M' ? 'L' : ($row['gender'] === 'F' ? 'P' : '-');
            $rowsHtml .= '<tr><td>' . htmlspecialchars((string)$row['registration_number'], ENT_QUOTES, 'UTF-8')
                . '</td><td>' . htmlspecialchars((string)$row['full_name'], ENT_QUOTES, 'UTF-8')
                . '</td><td>' . htmlspecialchars((string)($row['nisn'] ?? '-'), ENT_QUOTES, 'UTF-8')
                . '</td><td style="text-align:center;">' . $gender
                . '</td><td>' . htmlspecialchars((string)$row['birth_date'], ENT_QUOTES, 'UTF-8')
                . '</td><td>' . htmlspecialchars((string)$row['parent_name'], ENT_QUOTES, 'UTF-8')
                . '</td><td>' . htmlspecialchars((string)$row['parent_phone'], ENT_QUOTES, 'UTF-8')
                . '</td><td style="text-align:center;">' . strtoupper((string)$row['status'])
                . '</td><td>' . htmlspecialchars((string)date('d/m/Y', strtotime((string)$row['created_at'])), ENT_QUOTES, 'UTF-8')
                . '</td></tr>';
        }
        if ($rowsHtml === '') {
            $rowsHtml = '<tr><td colspan="9" style="text-align:center;padding:12px;">Belum ada pendaftar.</td></tr>';
        }

        $html = '<html><body style="font-family:DejaVu Sans, sans-serif;font-size:9px;color:#17212B;">'
            . '<h1 style="font-size:16px;margin:0 0 2px;">Laporan PPDB / SPMB</h1>'
            . '<p style="margin:0 0 8px;color:#4B5B6B;">' . htmlspecialchars($school, ENT_QUOTES, 'UTF-8') . ' - dicetak ' . date('d M Y H:i') . '</p>'
            . '<p style="margin:0 0 10px;">Menunggu: ' . (int)$counts['pending']
            . ' - Terverifikasi: ' . (int)$counts['verified']
            . ' - Diterima: ' . (int)$counts['accepted']
            . ' - Ditolak: ' . (int)$counts['rejected']
            . ' - Total: ' . array_sum($counts) . '</p>'
            . '<table border="0" cellpadding="4" cellspacing="0" width="100%" style="border-collapse:collapse;">'
            . '<thead><tr style="background:#E8F3EE;font-weight:bold;">'
            . '<th style="border:0.5px solid #99A;">Nomor</th><th style="border:0.5px solid #99A;">Nama</th>'
            . '<th style="border:0.5px solid #99A;">NISN</th><th style="border:0.5px solid #99A;">L/P</th>'
            . '<th style="border:0.5px solid #99A;">Tgl Lahir</th>'
            . '<th style="border:0.5px solid #99A;">Orang Tua</th><th style="border:0.5px solid #99A;">HP</th>'
            . '<th style="border:0.5px solid #99A;">Status</th><th style="border:0.5px solid #99A;">Daftar</th>'
            . '</tr></thead><tbody>' . $rowsHtml . '</tbody></table></body></html>';

        $options = new Options();
        $options->set('isRemoteEnabled', false);
        $pdf = new Dompdf($options);
        $pdf->loadHtml($html);
        $pdf->setPaper('A4', 'landscape');
        $pdf->render();

        header('Content-Type: application/pdf');
        header('Content-Disposition: attachment; filename="laporan-ppdb-' . date('Ymd-His') . '.pdf"');
        header('Cache-Control: no-store');
        echo $pdf->output();

        if (!Response::$exitOnSend) {
            return;
        }
        exit;
    }

    // ── 8. Pengaturan (formulir, dokumen, notifikasi) ────────────────────

    public function showPengaturan(Request $request): void
    {
        Auth::requireRole('admin');

        $required = [];
        foreach (self::DOC_FIELDS as $field => $label) {
            $required[$field] = Settings::get('ppdb_doc_required_' . $field, '0') === '1';
        }

        Response::view('admin/ppdb/pengaturan', [
            'title' => 'Pengaturan PPDB / SPMB',
            'docFields' => self::DOC_FIELDS,
            'requiredDocs' => $required,
            'adminName' => (string)Settings::get('admin_name', ''),
            'adminWhatsapp' => (string)Settings::get('admin_whatsapp', ''),
            'turnstileRequired' => (new \App\Services\TurnstileService())->required(),
            'turnstileEnabled' => (new \App\Services\TurnstileService())->enabled(),
            'csrf' => Csrf::token(),
        ]);
    }

    public function updatePengaturan(Request $request): void
    {
        Auth::requireRole('admin');
        Csrf::verify($request->csrfToken());

        foreach (self::DOC_FIELDS as $field => $label) {
            Settings::set('ppdb_doc_required_' . $field, $request->input('doc_required_' . $field) !== null ? '1' : '0');
        }

        $whatsapp = trim((string)$request->input('admin_whatsapp'));
        if ($whatsapp !== '' && !preg_match('/^[0-9+\-\s()]{5,30}$/', $whatsapp)) {
            throw new HttpException(422, 'Nomor WhatsApp tidak valid.');
        }
        Settings::set('admin_whatsapp', $whatsapp);

        $this->audit->log('update_ppdb_pengaturan', 'school_settings', null, []);
        $_SESSION['flash_success'] = 'Pengaturan PPDB disimpan.';
        Response::redirect('/admin/ppdb/pengaturan');
    }

    // ── Aksi pendaftar ───────────────────────────────────────────────────

    public function show(Request $request, string $id): void
    {
        Auth::requireRole('admin');

        $registrant = $this->requireRegistrant((int)$id);

        Response::view('admin/ppdb/show', [
            'title' => 'Pendaftar: ' . $registrant['full_name'],
            'r' => $registrant,
            'docFields' => self::DOC_FIELDS,
            'csrf' => Csrf::token(),
        ]);
    }

    /** Ubah status: pending / verified / rejected + catatan admin. */
    public function updateStatus(Request $request, string $id): void
    {
        Auth::requireRole('admin');
        Csrf::verify($request->csrfToken());

        $registrant = $this->requireRegistrant((int)$id);
        $status = (string)$request->input('status');

        if (!in_array($status, ['pending', 'verified', 'rejected'], true)) {
            throw new HttpException(422, 'Status tidak valid.');
        }

        if ($registrant['status'] === 'accepted') {
            throw new HttpException(409, 'Pendaftar sudah diterima sebagai siswa.');
        }

        $note = (string)$request->input('admin_note');
        $this->registrants->updateStatus((int)$id, $status, $note);
        $this->audit->log('ppdb_status_' . $status, 'ppdb_registrants', (int)$id, ['to' => $status]);

        $_SESSION['flash_success'] = 'Status pendaftar diperbarui.';
        Response::redirect($this->backTarget($request, '/admin/ppdb/' . (int)$id));
    }

    /**
     * Verifikasi per-dokumen (Fase 3): admin menandai tiap dokumen
     * valid/invalid/pending + catatan. Status keseluruhan otomatis naik ke
     * 'verified' bila semua dokumen wajib ada dan sudah ditandai valid
     * (bukan sekadar terunggah) tanpa ada dokumen invalid; selain itu status
     * tidak berubah (tolak tetap via form Status).
     */
    public function verifyDocs(Request $request, string $id): void
    {
        Auth::requireRole('admin');
        Csrf::verify($request->csrfToken());

        $registrant = $this->requireRegistrant((int)$id);
        if ($registrant['status'] === 'accepted') {
            throw new HttpException(409, 'Pendaftar sudah diterima sebagai siswa.');
        }

        $docStatuses = (array)$request->input('doc_status', []);
        $docNotes = (array)$request->input('doc_note', []);

        $doc = [];
        foreach (self::DOC_FIELDS as $field => $label) {
            $status = (string)($docStatuses[$field] ?? '');
            if ($status === '' && !isset($docNotes[$field])) {
                continue; // dokumen tidak disentuh
            }
            $doc[$field] = [
                'status' => in_array($status, ['valid', 'invalid', 'pending'], true) ? $status : 'pending',
                'note' => (string)($docNotes[$field] ?? ''),
            ];
        }

        if ($doc !== []) {
            $this->registrants->updateDocVerification((int)$id, $doc);
        }

        // Aturan auto-status: semua dokumen wajib ada & valid, tidak ada
        // dokumen invalid → berkas lengkap terverifikasi.
        $verification = PpdbRepository::decodeDocVerification((string)($registrant['doc_verification'] ?? ''));
        $verification = array_map(
            static fn(array $entry): array => ['status' => (string)($entry['status'] ?? 'pending'), 'note' => (string)($entry['note'] ?? '')],
            array_merge($verification, $doc)
        );

        $required = $this->requiredDocs();
        $allRequiredValid = true;
        foreach (self::DOC_FIELDS as $field => $label) {
            $entry = $verification[$field] ?? null;
            $hasFile = !empty($registrant['doc_' . $field]);
            $isRequired = (bool)($required[$field] ?? false);
            if ($hasFile && $entry !== null && $entry['status'] === 'invalid') {
                $allRequiredValid = false;
                break;
            }
            // Dokumen wajib: harus ada berkas DAN sudah ditandai valid
            // oleh admin (bukan sekadar terunggah tanpa ditinjau).
            if ($isRequired && (!$hasFile || $entry === null || $entry['status'] !== 'valid')) {
                $allRequiredValid = false;
            }
        }

        if ($allRequiredValid && $registrant['status'] === 'pending') {
            $this->registrants->updateStatus((int)$id, 'verified', (string)($registrant['admin_note'] ?? ''));
            $this->audit->log('ppdb_status_verified', 'ppdb_registrants', (int)$id, ['to' => 'verified', 'auto' => true]);
        }

        $this->audit->log('ppdb_docs_verification', 'ppdb_registrants', (int)$id, [
            'fields' => array_keys($doc),
            'doc' => $doc,
        ]);

        $_SESSION['flash_success'] = 'Verifikasi dokumen disimpan.';
        Response::redirect($this->backTarget($request, '/admin/ppdb/' . (int)$id));
    }

    /** Terima pendaftar: buat akun login + data siswa. */
    public function accept(Request $request, string $id): void
    {
        Auth::requireRole('admin');
        Csrf::verify($request->csrfToken());

        $registrant = $this->requireRegistrant((int)$id);

        if ($registrant['status'] === 'accepted') {
            throw new HttpException(409, 'Pendaftar sudah diterima sebagai siswa.');
        }

        $username = trim((string)($registrant['nisn'] ?? '')) ?: (string)$registrant['registration_number'];
        if ($this->usernameTaken($username)) {
            throw new HttpException(409, 'Username ' . $username . ' sudah dipakai akun lain. Ganti NISN atau proses manual.');
        }

        $password = Password::temporary();

        $studentId = Database::transaction(function (PDO $pdo) use ($id, $registrant, $username, $password): int {
            $stmt = $pdo->prepare('SELECT id, status, admin_note FROM ppdb_registrants WHERE id = ? FOR UPDATE');
            $stmt->execute([(int)$id]);
            $lockedRegistrant = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$lockedRegistrant) {
                throw new HttpException(404, 'Data pendaftar tidak ditemukan.');
            }
            if ((string)$lockedRegistrant['status'] === 'accepted') {
                throw new HttpException(409, 'Pendaftar sudah diterima sebagai siswa.');
            }

            $studentId = $this->students->create(
                [
                    'username' => $username,
                    'email' => $registrant['parent_email'] ?? null,
                    'password' => $password,
                    'full_name' => $registrant['full_name'],
                    'is_active' => 1,
                ],
                [
                    'class_id' => null,
                    'student_number' => (string)$registrant['registration_number'],
                    'nisn' => !empty($registrant['nisn']) ? $registrant['nisn'] : null,
                    'gender' => $registrant['gender'],
                ]
            );

            $studentLock = $pdo->prepare('SELECT id FROM students WHERE id = ? FOR UPDATE');
            $studentLock->execute([$studentId]);
            if (!$studentLock->fetchColumn()) {
                throw new HttpException(409, 'Data siswa tidak dapat dikaitkan karena sudah berubah. Coba lagi atau nonaktifkan siswa bila diperlukan.');
            }

            $upd = $pdo->prepare('UPDATE ppdb_registrants SET status = ?, admin_note = ?, accepted_student_id = ? WHERE id = ?');
            $upd->execute([
                'accepted',
                $lockedRegistrant['admin_note'] !== null && trim((string)$lockedRegistrant['admin_note']) !== '' ? trim((string)$lockedRegistrant['admin_note']) : null,
                $studentId,
                (int)$id,
            ]);

            return $studentId;
        });

        $this->audit->log('ppdb_accept', 'ppdb_registrants', (int)$id, ['student_id' => $studentId, 'username' => $username]);

        $_SESSION['flash_success'] = 'Pendaftar diterima. Akun siswa: ' . $username . ' / ' . $password
            . '. Simpan dan bagikan sandi awal ini; sandi tidak ditampilkan lagi. Atur kelas via menu Data Master - Siswa.';
        Response::redirect($this->backTarget($request, '/admin/ppdb/seleksi'));
    }

    private function usernameTaken(string $username): bool
    {
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM users WHERE username = ?');
        $stmt->execute([trim($username)]);
        return (int)$stmt->fetchColumn() > 0;
    }

    public function delete(Request $request, string $id): void
    {
        Auth::requireRole('admin');
        Csrf::verify($request->csrfToken());

        $registrant = $this->requireRegistrant((int)$id);

        foreach (['doc_kk', 'doc_akta', 'doc_ijazah', 'doc_foto'] as $field) {
            $this->docs->delete($registrant[$field] ?? null);
        }

        $this->registrants->delete((int)$id);
        $this->audit->log('delete_ppdb_registrant', 'ppdb_registrants', (int)$id, ['registration_number' => $registrant['registration_number']]);

        $_SESSION['flash_success'] = 'Pendaftar dihapus.';
        Response::redirect($this->backTarget($request, '/admin/ppdb'));
    }

    /** Unduh dokumen pendaftar (admin saja). */
    public function serveDoc(Request $request, string $filename): void
    {
        Auth::requireRole('admin');

        $filename = basename($filename);
        if ($filename === '' || !preg_match('/^[a-zA-Z0-9._-]+$/', $filename)) {
            throw new HttpException(404, 'File tidak ditemukan.');
        }

        $path = $this->docs->path($filename);
        $base = realpath($this->docs->dir());
        $real = realpath($path);

        if (!$real || $base === false || !str_starts_with($real, $base . DIRECTORY_SEPARATOR) || !is_file($real)) {
            throw new HttpException(404, 'File tidak ditemukan.');
        }

        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($real);
        if (!in_array($mime, ['image/jpeg', 'image/png', 'image/webp', 'application/pdf'], true)) {
            throw new HttpException(415, 'Jenis file tidak diizinkan.');
        }

        header('Content-Type: ' . $mime);
        header('Content-Length: ' . filesize($real));
        header('Content-Disposition: inline; filename="' . $filename . '"');
        header('X-Content-Type-Options: nosniff');
        header('Cache-Control: private, max-age=600');
        readfile($real);

        if (!Response::$exitOnSend) {
            return;
        }
        exit;
    }

    // ── Helper ───────────────────────────────────────────────────────────

    /** Target kembali: hanya izinkan path di dalam /admin/ppdb. */
    private function backTarget(Request $request, string $fallback): string
    {
        $to = trim((string)$request->input('redirect_to'));
        if ($to !== '' && str_starts_with($to, '/admin/ppdb')) {
            return $to;
        }
        return $fallback;
    }

    private function requireRegistrant(int $id): array
    {
        $registrant = $this->registrants->find($id);
        if ($registrant === null) {
            throw new HttpException(404, 'Pendaftar tidak ditemukan.');
        }
        return $registrant;
    }

    /** Dokumen wajib menurut pengaturan (kunci kolom: kk/akta/ijazah/foto). */
    private function requiredDocs(): array
    {
        $out = [];
        foreach (self::DOC_FIELDS as $field => $label) {
            $out[$field] = Settings::get('ppdb_doc_required_' . $field, '0') === '1';
        }
        return $out;
    }

    private function periodSummary(): array
    {
        return [
            'active' => Settings::get('ppdb_active', '0') === '1',
            'start' => (string)Settings::get('ppdb_start', ''),
            'end' => (string)Settings::get('ppdb_end', ''),
        ];
    }
}
