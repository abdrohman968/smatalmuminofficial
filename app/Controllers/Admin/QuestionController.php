<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use PDO;
use RuntimeException;
use App\Core\Auth;
use App\Core\Csrf;
use App\Core\HttpException;
use App\Core\Request;
use App\Core\Response;
use App\Core\SubjectGroup;
use App\Repositories\QuestionRepository;
use App\Repositories\SubjectRepository;
use App\Repositories\ClassRepository;
use App\Services\AiQuestionService;
use App\Services\HtmlSanitizer;
use App\Services\MediaService;
use App\Services\QuestionImportService;
use App\Services\QuestionImportBatchHelper;
use App\Services\WordQuestionImportService;
use App\Services\QuestionExportService;
use App\Services\AuditService;
use App\Support\QuestionTypes;
use App\Support\SubjectLabel;

final class QuestionController
{
    private ?AiQuestionService $aiService = null;
    private ?array $classMetaCache = null;

    public function __construct(
        private PDO $db,
        private QuestionRepository $questions,
        private SubjectRepository $subjects,
        private ClassRepository $classes,
        private MediaService $media,
        private QuestionImportService $imports,
        private WordQuestionImportService $wordImports,
        private QuestionExportService $exports,
        private AuditService $audit
    ) {}

    /**
     * Cek apakah file gambar soal masih direferensikan snapshot sesi ujian
     * yang sedang berjalan (status in_progress dan belum melewati ends_at).
     * Bila ya, file fisik tidak boleh dihapus agar sesi berjalan tidak
     * kehilangan gambarnya (snapshot hanya menyimpan path, bukan isi file).
     */
    private function imageUsedByActiveSession(string $imagePath): bool
    {
        $stmt = $this->db->prepare(
            "SELECT 1
             FROM exam_session_questions sq
             JOIN exam_sessions s ON s.id = sq.session_id
             WHERE sq.image_path_snapshot = ?
               AND s.status = 'in_progress'
               AND s.ends_at > NOW()
             LIMIT 1"
        );
        $stmt->execute([$imagePath]);

        return (bool)$stmt->fetchColumn();
    }

    public function index(Request $request): void
    {
        $user = Auth::requireRole('admin', 'teacher');
        $createdBy = ($user['role'] === 'teacher') ? (int)$user['id'] : null;

        $subjectId = $request->query('subject_id') !== null && $request->query('subject_id') !== ''
            ? (int)$request->query('subject_id')
            : null;
        $subjectId = $subjectId !== null && $subjectId > 0 ? $subjectId : null;

        // Halaman utama Bank Soal menampilkan folder mata pelajaran.
        if ($subjectId === null) {
            $search = trim((string)($request->query('search') ?? ''));
            $mapelId = (int)($request->query('mapel_id') ?? 0);
            $classId = (int)($request->query('class_id') ?? 0);
            $groupRaw = trim((string)($request->query('group') ?? ''));
            $groupFilter = SubjectGroup::isValid($groupRaw) && $groupRaw !== ''
                ? SubjectGroup::normalize($groupRaw)
                : null;

            Response::view('admin/questions/folders', [
                'user' => $user,
                'folders' => $this->questions->subjectSummaries(
                    $createdBy,
                    $search,
                    $mapelId > 0 ? $mapelId : null,
                    $classId > 0 ? $this->parallelClassIds($classId) : null,
                    $groupFilter
                ),
                'subjects' => $this->subjects->allActive(),
                'classOptions' => $this->groupedClassOptions(
                    $this->classOptionsForPrefill($classId),
                    $classId > 0 ? $classId : null
                ),
                'csrf' => Csrf::token(),
                'groupLabels' => SubjectGroup::labels(),
                'filters' => [
                    'search' => $search,
                    'mapel_id' => $mapelId,
                    'class_id' => $classId,
                    'group' => $groupFilter,
                ],
            ]);
            return;
        }

        $subject = $this->subjects->find($subjectId);
        if (!$subject) {
            throw new HttpException(404, 'Mata pelajaran tidak ditemukan.');
        }

        $rawClassId = $request->query('class_id');
        if ($rawClassId === null || $rawClassId === '') {
            $classFolders = $this->questions->classSummaries($subjectId, $createdBy);

            Response::view('admin/questions/class_folders', [
                'user' => $user,
                'subject' => $subject,
                'classFolders' => $classFolders,
                'classGroups' => $this->buildClassGroups($classFolders),
                'csrf' => Csrf::token(),
            ]);
            return;
        }

        $classIdFilter = $rawClassId === 'all' ? null : (int)$rawClassId;
        $selectedClass = ($classIdFilter !== null && $classIdFilter > 0) ? $this->classes->find($classIdFilter) : null;

        // Folder gabungan: menyaring satu kelas ikut menampilkan soal seluruh
        // kelas sejajar (jenjang + tahun ajaran sama), misalnya XII A dan XII B.
        $classFilter = $classIdFilter;
        if ($classIdFilter !== null && $classIdFilter > 0) {
            $groupIds = $this->parallelClassIds($classIdFilter);
            if (count($groupIds) > 1) {
                $classFilter = $groupIds;
                if ($selectedClass !== null) {
                    $selectedClass['name'] = $this->parallelClassNames($groupIds);
                }
            }
        }

        $page = max(1, (int)($request->query('page') ?? 1));
        $search = $request->query('search') ?: null;
        $questionType = QuestionTypes::normalize($request->query('type') ?: null);
        $isActive = $request->query('status') !== null && $request->query('status') !== '' ? (int)$request->query('status') : null;

        $pagination = $this->questions->paginate(
            $page,
            15,
            $search,
            $subjectId,
            $questionType,
            null,
            $isActive,
            $createdBy,
            null,
            $classFilter
        );

        Response::view('admin/questions/index', [
            'user' => $user,
            'questions' => $pagination['data'],
            'pagination' => $pagination,
            'subject' => $subject,
            'selectedClass' => $selectedClass,
            'classFolders' => $this->mergeParallelClassRows($this->questions->classSummaries($subjectId, $createdBy)),
            'filters' => [
                'search' => $search ?? '',
                'subject_id' => $subjectId,
                'class_id' => (string)$rawClassId,
                'type' => $questionType ?? '',
                'status' => $isActive ?? '',
            ],
            'csrf' => Csrf::token(),
        ]);
    }

    /**
     * Lengkapi ringkasan kelas yang punya soal dengan kelas aktif yang masih kosong.
     * Baris "Umum" hanya tampil bila masih menyimpan soal tanpa kelas.
     * Kelas sejajar (jenjang + tahun ajaran sama, misalnya XII A dan XII B)
     * digabung menjadi satu sub folder.
     *
     * @param array<int, array<string, mixed>> $summaries
     * @return array<int, array<string, mixed>>
     */
    private function buildClassGroups(array $summaries): array
    {
        $meta = $this->classMeta();
        $withQuestions = [];
        foreach ($summaries as $row) {
            $classId = (int)($row['class_id'] ?? 0);
            if ($classId > 0) {
                $withQuestions[$classId] = $row;
            }
        }

        $rows = [];
        foreach ($summaries as $row) {
            if ((int)($row['class_id'] ?? 0) === 0) {
                $rows[] = $row; // Umum tetap di urutan pertama.
            }
        }

        // Kelas aktif selalu tampil, dengan atau tanpa soal.
        foreach ($meta as $classId => $info) {
            if ((int)$info['is_active'] !== 1) {
                continue;
            }
            $rows[] = $withQuestions[$classId] ?? [
                'class_id' => $classId,
                'class_name' => $info['name'],
                'question_count' => 0,
                'active_count' => 0,
                'last_updated' => null,
            ];
        }

        // Kelas nonaktif yang masih menyimpan soal tetap tampil.
        foreach ($withQuestions as $classId => $row) {
            if (isset($meta[$classId]) && (int)$meta[$classId]['is_active'] === 1) {
                continue;
            }
            $rows[] = $row;
        }

        return $this->mergeParallelClassRows($rows);
    }

    /**
     * Seluruh kelas: id => nama, jenjang, tahun ajaran, status aktif.
     *
     * @return array<int, array{name:string, grade_level:int, academic_year:string, is_active:int}>
     */
    private function classMeta(): array
    {
        if ($this->classMetaCache !== null) {
            return $this->classMetaCache;
        }

        $stmt = $this->db->query(
            'SELECT id, name, grade_level, academic_year, is_active FROM classes ORDER BY grade_level ASC, name ASC'
        );
        $meta = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $meta[(int)$row['id']] = [
                'name' => (string)$row['name'],
                'grade_level' => (int)$row['grade_level'],
                'academic_year' => trim((string)$row['academic_year']),
                'is_active' => (int)$row['is_active'],
            ];
        }

        $this->classMetaCache = $meta;

        return $meta;
    }

    /**
     * Gabungkan baris per kelas menjadi baris per kelompok kelas sejajar.
     * Nama folder memuat seluruh kelas sejajar (termasuk yang belum punya
     * soal), jumlah dijumlahkan, dan class_id memakai kelas terkecil sebagai
     * tautan representatif.
     *
     * @param array<int, array<string, mixed>> $rows
     * @return array<int, array<string, mixed>>
     */
    private function mergeParallelClassRows(array $rows): array
    {
        $meta = $this->classMeta();
        $umum = [];
        $groups = [];

        foreach ($rows as $row) {
            $classId = (int)($row['class_id'] ?? 0);
            if ($classId <= 0) {
                $umum[] = $row;
                continue;
            }

            $info = $meta[$classId] ?? null;
            $grade = $info !== null ? (int)$info['grade_level'] : 0;
            $year = $info !== null ? (string)$info['academic_year'] : '';
            $key = ($grade > 0 && $year !== '') ? "g:{$grade}:{$year}" : 'c:' . $classId;

            if (!isset($groups[$key])) {
                $groups[$key] = [
                    'grade' => $grade,
                    'year' => $year,
                    'ids' => [],
                    'count' => 0,
                    'active' => 0,
                    'last' => null,
                    'row_name' => (string)($row['class_name'] ?? ''),
                ];
            }
            $groups[$key]['ids'][$classId] = true;
            $groups[$key]['count'] += (int)($row['question_count'] ?? 0);
            $groups[$key]['active'] += (int)($row['active_count'] ?? 0);
            $last = trim((string)($row['last_updated'] ?? ''));
            if ($last !== '' && ($groups[$key]['last'] === null || strcmp($last, (string)$groups[$key]['last']) > 0)) {
                $groups[$key]['last'] = $last;
            }
        }

        $merged = [];
        foreach ($groups as $key => $group) {
            $ids = array_keys($group['ids']);
            $names = [];

            if (str_starts_with($key, 'g:')) {
                // Satukan nama seluruh kelas sejajar, termasuk yang belum
                // menyimpan soal, agar label mencerminkan isi folder gabungan.
                foreach ($meta as $id => $info) {
                    if ((int)$info['grade_level'] === $group['grade']
                        && (string)$info['academic_year'] === (string)$group['year']
                    ) {
                        $ids[] = (int)$id;
                        $names[] = (string)$info['name'];
                    }
                }
            }

            $ids = array_values(array_unique($ids));
            sort($ids, SORT_NUMERIC);

            // Kelompok multi-rombel cukup memakai nama jenjang (mis. "XII");
            // nama rombel per kelas tetap terlihat di menu Data Kelas.
            if (count($ids) > 1 && $group['grade'] > 0) {
                $className = $this->gradeLabel((int)$group['grade']);
            } else {
                if ($names === []) {
                    $classId = (int)substr($key, 2);
                    $names[] = (string)($meta[$classId]['name'] ?? $group['row_name'] ?? ('Kelas ' . $classId));
                }
                sort($names, SORT_NATURAL | SORT_FLAG_CASE);
                $className = implode(', ', $names);
            }

            $merged[] = [
                'class_id' => min($ids),
                'class_name' => $className,
                'question_count' => $group['count'],
                'active_count' => $group['active'],
                'last_updated' => $group['last'],
                'class_ids' => $ids,
                'grade_level' => $group['grade'],
            ];
        }

        usort($merged, static function (array $a, array $b): int {
            $gradeA = (int)($a['grade_level'] ?? 0);
            $gradeB = (int)($b['grade_level'] ?? 0);
            if ($gradeA !== $gradeB) {
                return $gradeA <=> $gradeB;
            }

            return strnatcasecmp((string)$a['class_name'], (string)$b['class_name']);
        });

        return array_merge($umum, $merged);
    }

    /**
     * ID seluruh kelas sejajar dengan kelas tertentu (jenjang + tahun ajaran
     * sama), termasuk kelas itu sendiri. Bila tidak ada kelompok, kembalikan
     * kelas itu saja.
     *
     * @return array<int, int>
     */
    private function parallelClassIds(int $classId): array
    {
        $stmt = $this->db->prepare(
            'SELECT c2.id
             FROM classes c1
             JOIN classes c2 ON c2.grade_level = c1.grade_level AND c2.academic_year = c1.academic_year
             WHERE c1.id = ? AND c1.grade_level > 0 AND c1.academic_year <> \'\''
        );
        $stmt->execute([$classId]);
        $ids = array_values(array_unique(array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN))));

        return $ids === [] ? [$classId] : $ids;
    }

    /**
     * Nama gabungan untuk satu kelompok kelas sejajar. Kelompok dengan lebih
     * dari satu kelas memakai nama jenjang saja (mis. "XII"), bukan daftar
     * nama rombel; data kelas tetap mengikuti menu Data Kelas.
     *
     * @param array<int, int> $classIds
     */
    private function parallelClassNames(array $classIds): string
    {
        $meta = $this->classMeta();
        $names = [];
        $grade = 0;
        foreach ($classIds as $classId) {
            if (isset($meta[$classId])) {
                $names[] = $meta[$classId]['name'];
                $grade = max($grade, (int)$meta[$classId]['grade_level']);
            }
        }
        if ($names === []) {
            return '';
        }
        if (count($names) > 1 && $grade > 0) {
            return $this->gradeLabel($grade);
        }

        sort($names, SORT_NATURAL | SORT_FLAG_CASE);

        return implode(', ', $names);
    }

    /**
     * Label jenjang dalam angka romawi (10 → X, 12 → XII).
     */
    private function gradeLabel(int $grade): string
    {
        return \App\Support\GradeLabel::roman($grade);
    }

    /**
     * Kelas nonaktif yang masih menyimpan soal tetap bisa dipilih saat menambah atau
     * mengimpor soal dari sub folder tersebut.
     *
     * @return array<int, array<string, mixed>>
     */
    private function classOptionsForPrefill(int $classId): array
    {
        $classes = $this->classes->allActive();
        if ($classId <= 0) {
            return $classes;
        }

        foreach ($classes as $class) {
            if ((int)$class['id'] === $classId) {
                return $classes;
            }
        }

        $class = $this->classes->find($classId);
        if ($class !== null) {
            $classes[] = $class;
        }

        return $classes;
    }

    /**
     * Opsi dropdown kelas untuk halaman import dan form soal: kelas sejajar
     * (jenjang + tahun ajaran sama) digabung menjadi SATU opsi berlabel
     * nama jenjang (mis. "XII"), selaras dengan sub folder gabungan. Data
     * kelas sendiri tetap mengikuti menu Data Kelas.
     *
     * Nilai opsi memakai id kelas tujuan (prefill) bila termasuk anggota
     * kelompok — sehingga edit soal tidak memindahkan kelas diam-diam —
     * atau id terkecil dalam kelompok sebagai representatif.
     *
     * @param array<int, array<string, mixed>> $classes
     * @return array<int, array{value:int, label:string, ids: array<int, int>}>
     */
    private function groupedClassOptions(array $classes, ?int $preferredId = null): array
    {
        $groups = [];
        foreach ($classes as $class) {
            $classId = (int)$class['id'];
            $grade = (int)($class['grade_level'] ?? 0);
            $year = trim((string)($class['academic_year'] ?? ''));
            $key = ($grade > 0 && $year !== '') ? "g:{$grade}:{$year}" : 'c:' . $classId;

            if (!isset($groups[$key])) {
                $groups[$key] = ['grade' => $grade, 'ids' => [], 'names' => []];
            }
            $groups[$key]['ids'][] = $classId;
            $groups[$key]['names'][] = (string)$class['name'];
        }

        $options = [];
        foreach ($groups as $group) {
            $ids = $group['ids'];
            sort($ids, SORT_NUMERIC);
            $names = $group['names'];
            sort($names, SORT_NATURAL | SORT_FLAG_CASE);
            $value = ($preferredId !== null && in_array($preferredId, $ids, true))
                ? $preferredId
                : min($ids);
            $options[] = [
                'value' => $value,
                'label' => count($ids) > 1 && $group['grade'] > 0
                    ? $this->gradeLabel((int)$group['grade'])
                    : implode(', ', $names),
                'ids' => $ids,
            ];
        }

        return $options;
    }

    /**
     * Mapel nonaktif tetap tampil di form edit bila soal masih memakainya.
     *
     * @return array<int, array<string, mixed>>
     */
    private function subjectOptionsForQuestion(int $subjectId): array
    {
        $subjects = $this->subjects->allActive();
        if ($subjectId <= 0) {
            return $subjects;
        }

        foreach ($subjects as $subject) {
            if ((int)$subject['id'] === $subjectId) {
                return $subjects;
            }
        }

        $subject = $this->subjects->find($subjectId);
        if ($subject !== null) {
            $subjects[] = $subject;
        }

        return $subjects;
    }

    public function showCreate(Request $request): void
    {
        $user = Auth::requireRole('admin', 'teacher');
        $allSubjects = $this->subjects->allActive();
        [$draft, $formError] = $this->pullFormDraft('create');
        $draft = is_array($draft) ? $draft : [];

        // Saat dibuka dari folder mapel/kelas, langsung pilih mapel & kelas tersebut.
        $prefillSubjectId = (int)($request->query('subject_id') ?? 0);
        if ($prefillSubjectId > 0 && empty($draft['subject_id'])) {
            $draft['subject_id'] = $prefillSubjectId;
        }
        $prefillClassId = (int)($request->query('class_id') ?? 0);
        if ($prefillClassId > 0 && empty($draft['class_id'])) {
            $draft['class_id'] = $prefillClassId;
        }

        Response::view('admin/questions/create', [
            'user' => $user,
            'question' => $draft,
            'subjects' => $allSubjects,
            'classOptions' => $this->groupedClassOptions(
                $this->classOptionsForPrefill($prefillClassId),
                $prefillClassId > 0 ? $prefillClassId : null
            ),
            'csrf' => Csrf::token(),
            'ai_enabled' => $this->ai()->isConfigured(),
            'form_error' => $formError,
        ]);
    }

    public function store(Request $request): void
    {
        $user = Auth::requireRole('admin', 'teacher');

        try {
            Csrf::verify($request->input('_csrf'));
            $payload = $this->buildPayload($request);

            // Image upload handling
            $imagePath = null;
            if (!empty($_FILES['image']) && ($_FILES['image']['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK) {
                $imagePath = $this->media->storeQuestionImage($_FILES['image']);
            }

            $questionId = $this->questions->create([
                'subject_id' => $payload['subject_id'],
                'class_id' => $payload['class_id'],
                'created_by' => (int)$user['id'],
                'question_type' => $payload['question_type'],
                'question_text' => $payload['question_text'],
                'image_path' => $imagePath,
                'explanation' => $payload['explanation'] ?: null,
                'topic' => $payload['topic'],
                'is_active' => 1,
            ], $payload['options']);
        } catch (HttpException $e) {
            // Formulir belum lengkap: kembalikan ke form yang sama bersama
            // draf yang sudah diketik, jangan lempar ke halaman error/dashboard.
            if (!in_array($e->statusCode, [419, 422], true)) {
                throw $e;
            }
            $this->rememberFormDraft($request, $e->getMessage(), 'create');
            Response::redirect('/admin/questions/create');
        }

        $this->audit->log('questions.create', 'questions', $questionId, [
            'subject_id' => $payload['subject_id'],
            'type' => $payload['question_type'],
        ]);

        $_SESSION['flash_success'] = 'Butir soal ditambahkan.';
        Response::redirect($this->questionsUrl((int)$payload['subject_id'], $payload['class_id'] ?? 0));
    }

    public function showEdit(Request $request, string $id): void
    {
        $user = Auth::requireRole('admin', 'teacher');
        $question = $this->questions->find((int)$id);

        if (!$question) {
            throw new HttpException(404, 'Soal tidak ditemukan.');
        }

        // Teacher permission: can only edit own questions
        if ($user['role'] === 'teacher' && (int)$question['created_by'] !== (int)$user['id']) {
            throw new HttpException(403, 'Anda hanya dapat mengubah soal yang Anda buat.');
        }

        [$draft, $formError] = $this->pullFormDraft('edit:' . (int)$id);
        // Draf hanya mengisi kembali input yang diketik, bukan mengganti identitas soal.
        $formQuestion = is_array($draft) ? array_merge($question, $draft) : $question;
        $subjectId = (int)($question['subject_id'] ?? 0);
        $classId = (int)($question['class_id'] ?? 0);

        Response::view('admin/questions/edit', [
            'user' => $user,
            'question' => $formQuestion,
            'subjects' => $this->subjectOptionsForQuestion($subjectId),
            'classOptions' => $this->groupedClassOptions(
                $this->classOptionsForPrefill($classId),
                $classId > 0 ? $classId : null
            ),
            'csrf' => Csrf::token(),
            'ai_enabled' => $this->ai()->isConfigured(),
            'form_error' => $formError,
        ]);
    }

    public function update(Request $request, string $id): void
    {
        $user = Auth::requireRole('admin', 'teacher');

        $question = $this->questions->find((int)$id);
        if (!$question) {
            throw new HttpException(404, 'Soal tidak ditemukan.');
        }

        if ($user['role'] === 'teacher' && (int)$question['created_by'] !== (int)$user['id']) {
            throw new HttpException(403, 'Anda hanya dapat mengubah soal yang Anda buat.');
        }

        try {
            Csrf::verify($request->input('_csrf'));
            $payload = $this->buildPayload($request);

            $imagePath = $question['image_path'];
            // Gambar lama tidak boleh dihapus bila masih direferensikan snapshot
            // sesi ujian yang sedang berjalan (image_path_snapshot) — siswa yang
            // sedang ujian tetap harus bisa memuat gambarnya.
            $imageInUse = $imagePath !== null && $this->imageUsedByActiveSession((string)$imagePath);

            // Remove image requested
            if ($request->input('remove_image') === '1') {
                if (!$imageInUse) {
                    $this->media->deleteImage($imagePath);
                }
                $imagePath = null;
            }

            // New image uploaded
            if (!empty($_FILES['image']) && ($_FILES['image']['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK) {
                // Delete old image if exists — kecuali masih dipakai sesi aktif
                if (!$imageInUse) {
                    $this->media->deleteImage($imagePath);
                }
                $imagePath = $this->media->storeQuestionImage($_FILES['image']);
            }

            $this->questions->update((int)$id, [
                'subject_id' => $payload['subject_id'],
                'class_id' => $payload['class_id'],
                'question_type' => $payload['question_type'],
                'question_text' => $payload['question_text'],
                'image_path' => $imagePath,
                'explanation' => $payload['explanation'] ?: null,
                'topic' => $payload['topic'],
            ], $payload['options']);
        } catch (HttpException $e) {
            if (!in_array($e->statusCode, [419, 422], true)) {
                throw $e;
            }
            $this->rememberFormDraft($request, $e->getMessage(), 'edit:' . (int)$id);
            Response::redirect('/admin/questions/' . (int)$id . '/edit');
        }

        $this->audit->log('questions.update', 'questions', (int)$id, [
            'subject_id' => $payload['subject_id'],
            'type' => $payload['question_type'],
        ]);

        $_SESSION['flash_success'] = 'Perubahan soal disimpan.';
        Response::redirect($this->questionsUrl((int)$payload['subject_id'], $payload['class_id'] ?? 0));
    }

    /**
     * Saran pembahasan via AI.
     * Dipakai tombol "Saran AI" pada form tambah/edit soal.
     */
    public function aiSuggest(Request $request): never
    {
        Auth::requireRole('admin', 'teacher');
        Csrf::verify($request->header('X-CSRF-TOKEN') ?? $request->input('_csrf'));

        $questionText = HtmlSanitizer::toHtml((string)$request->input('question_text'));
        $questionType = QuestionTypes::normalize((string)$request->input('question_type')) ?? QuestionTypes::SINGLE_CHOICE;

        if (HtmlSanitizer::isEmpty($questionText)) {
            Response::json(['ok' => false, 'message' => 'Tulis naskah soal terlebih dahulu.'], 422);
        }

        $options = $this->optionDescriptors($request, $questionType);

        try {
            $suggestion = $this->ai()->suggest($questionText, $questionType, $options);
        } catch (RuntimeException $e) {
            Response::json(['ok' => false, 'message' => $e->getMessage()], 422);
        }

        Response::json(['ok' => true, 'suggestion' => $suggestion]);
    }

    public function toggleStatus(Request $request, string $id): void
    {
        $user = Auth::requireRole('admin', 'teacher');
        Csrf::verify($request->input('_csrf'));

        $question = $this->questions->find((int)$id);
        if (!$question) {
            throw new HttpException(404, 'Soal tidak ditemukan.');
        }

        if ($user['role'] === 'teacher' && (int)$question['created_by'] !== (int)$user['id']) {
            throw new HttpException(403, 'Akses ditolak.');
        }

        $isActive = (int)($question['is_active'] ?? 0) === 1;
        if ($isActive) {
            $conflicts = $this->questions->findPublishedExamConflicts([(int)$id], $user['role'] === 'teacher' ? (int)$user['id'] : null);
            if ($conflicts !== []) {
                $titles = array_slice(array_map(static fn(array $e): string => (string)$e['title'], $conflicts[0]['exams']), 0, 3);
                $examLabel = $titles !== [] ? implode(', ', $titles) : 'ujian terbit';
                throw new HttpException(422, 'Soal tidak dapat dinonaktifkan karena masih terpasang di ujian berstatus TERBIT: ' . $examLabel . '. Ubah status ujian ke Draft/Arsip atau keluarkan soal dari bank soal ujian terlebih dahulu.');
            }
        }

        $this->questions->toggleStatus((int)$id);

        $this->audit->log('questions.toggle_status', 'questions', (int)$id);

        $_SESSION['flash_success'] = 'Status soal diperbarui.';
        Response::redirect($this->questionsUrl((int)$question['subject_id']));
    }

    public function delete(Request $request, string $id): void
    {
        $user = Auth::requireRole('admin', 'teacher');
        Csrf::verify($request->input('_csrf'));

        $question = $this->questions->find((int)$id);
        if (!$question) {
            throw new HttpException(404, 'Soal tidak ditemukan.');
        }

        if ($user['role'] === 'teacher' && (int)$question['created_by'] !== (int)$user['id']) {
            throw new HttpException(403, 'Akses ditolak.');
        }

        $action = $this->questions->deleteOrDeactivate((int)$id);

        $this->audit->log('questions.delete', 'questions', (int)$id, ['action' => $action]);

        if ($action === 'deactivated') {
            $_SESSION['flash_success'] = 'Soal dipakai di ujian; status diubah ke nonaktif.';
        } else {
            if ($question['image_path']) {
                $this->media->deleteImage($question['image_path']);
            }
            $_SESSION['flash_success'] = 'Soal dihapus permanen.';
        }

        Response::redirect($this->questionsUrl((int)$question['subject_id']));
    }

    /**
     * Data pratinjau satu soal dalam format JSON untuk modal di Bank Soal.
     */
    public function preview(Request $request, string $id): never
    {
        $user = Auth::requireRole('admin', 'teacher');
        $question = $this->questions->find((int)$id);

        if (!$question) {
            Response::json(['ok' => false, 'message' => 'Soal tidak ditemukan.'], 404);
        }
        if ($user['role'] === 'teacher' && (int)$question['created_by'] !== (int)$user['id']) {
            Response::json(['ok' => false, 'message' => 'Anda tidak dapat melihat soal milik guru lain.'], 403);
        }

        Response::json(['ok' => true, 'question' => $this->previewPayload($question)]);
    }

    /**
     * Aksi massal dari Bank Soal: aktifkan, nonaktifkan, atau hapus.
     */
    public function bulk(Request $request): void
    {
        $user = Auth::requireRole('admin', 'teacher');
        Csrf::verify($request->input('_csrf'));

        $ids = $request->input('ids');
        $ids = is_array($ids) ? $ids : [];
        $ids = array_values(array_unique(array_filter(array_map('intval', $ids), static fn(int $value): bool => $value > 0)));
        $ids = array_slice($ids, 0, 200);
        $action = (string)$request->input('action');
        $returnSubjectId = (int)($request->input('subject_id') ?? 0);

        if ($ids === []) {
            $_SESSION['flash_error'] = 'Pilih minimal satu soal terlebih dahulu.';
            Response::redirect($this->questionsUrl($returnSubjectId));
        }

        $ownerId = $user['role'] === 'teacher' ? (int)$user['id'] : null;

        if ($action === 'activate' || $action === 'deactivate') {
            $targetActive = $action === 'activate' ? 1 : 0;
            if ($targetActive === 0) {
                $conflicts = $this->questions->findPublishedExamConflicts($ids, $ownerId);
                if ($conflicts !== []) {
                    $titles = [];
                    foreach ($conflicts as $conflict) {
                        foreach ($conflict['exams'] as $exam) {
                            $titles[(int)$exam['id']] = (string)$exam['title'];
                        }
                    }
                    $titles = array_slice(array_values($titles), 0, 3);
                    $more = count($conflicts) > 3 ? ' dan lainnya' : '';
                    $examLabel = $titles !== [] ? implode(', ', $titles) : 'ujian terbit';
                    $_SESSION['flash_error'] = count($conflicts) . ' soal tidak dapat dinonaktifkan karena masih terpasang di ujian berstatus TERBIT: ' . $examLabel . '. Ubah status ujian ke Draft/Arsip atau keluarkan soal dari bank soal ujian terlebih dahulu.' . $more;
                    Response::redirect($this->questionsUrl($returnSubjectId));
                }
            }

            $count = $this->questions->setActiveMany($ids, $targetActive, $ownerId);
            $this->audit->log('questions.bulk', 'questions', null, [
                'action' => $action,
                'count' => $count,
                'ids' => $ids,
            ]);
            $_SESSION['flash_success'] = $action === 'activate'
                ? "{$count} soal diaktifkan."
                : "{$count} soal dinonaktifkan.";
            Response::redirect($this->questionsUrl($returnSubjectId));
        }

        if ($action === 'delete') {
            $result = $this->questions->deleteMany($ids, $ownerId);
            $this->audit->log('questions.bulk', 'questions', null, [
                'action' => 'delete',
                'count' => $result['deleted'] + $result['deactivated'],
                'ids' => $ids,
            ]);

            $parts = [];
            if ($result['deleted'] > 0) {
                $parts[] = "{$result['deleted']} dihapus permanen";
            }
            if ($result['deactivated'] > 0) {
                $parts[] = "{$result['deactivated']} diarsipkan karena sudah dipakai ujian";
            }
            if ($result['skipped'] > 0) {
                $parts[] = "{$result['skipped']} dilewati";
            }
            $_SESSION['flash_success'] = 'Hapus selesai: ' . implode(', ', $parts) . '.';
            Response::redirect($this->questionsUrl($returnSubjectId));
        }

        $_SESSION['flash_error'] = 'Aksi massal tidak dikenali.';
        Response::redirect($this->questionsUrl($returnSubjectId));
    }

    /**
     * Ekspor bank soal (semua hasil filter atau ID terpilih) ke Excel.
     */
    public function export(Request $request): never
    {
        $user = Auth::requireRole('admin', 'teacher');

        $search = $request->query('search') ?: null;
        $subjectId = $request->query('subject_id') !== null && $request->query('subject_id') !== '' ? (int)$request->query('subject_id') : null;
        $questionType = QuestionTypes::normalize($request->query('type') ?: null);
        $isActive = $request->query('status') !== null && $request->query('status') !== '' ? (int)$request->query('status') : null;
        $createdBy = $user['role'] === 'teacher' ? (int)$user['id'] : null;

        $idsParam = trim((string)($request->query('ids') ?? ''));
        $ids = null;
        if ($idsParam !== '') {
            $ids = array_values(array_unique(array_filter(array_map('intval', explode(',', $idsParam)), static fn(int $value): bool => $value > 0)));
        }

        $rows = $this->questions->exportRows($search, $subjectId, $questionType, $isActive, $createdBy, $ids);
        $file = $this->exports->generate($rows);

        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="bank_soal_' . date('Ymd_His') . '.xlsx"');
        header('Content-Length: ' . filesize($file));
        header('Cache-Control: private, no-store');
        readfile($file);
        unlink($file);
        exit;
    }

    /**
     * Duplikat satu soal beserta opsi dan gambarnya.
     */
    public function duplicate(Request $request, string $id): void
    {
        $user = Auth::requireRole('admin', 'teacher');
        Csrf::verify($request->input('_csrf'));

        $question = $this->questions->find((int)$id);
        if (!$question) {
            throw new HttpException(404, 'Soal tidak ditemukan.');
        }
        if ($user['role'] === 'teacher' && (int)$question['created_by'] !== (int)$user['id']) {
            throw new HttpException(403, 'Akses ditolak.');
        }

        $newId = $this->questions->create([
            'subject_id' => (int)$question['subject_id'],
            'class_id' => $question['class_id'] ?? null,
            'created_by' => (int)$user['id'],
            'question_type' => (string)$question['question_type'],
            'question_text' => (string)$question['question_text'],
            'image_path' => $this->media->copyImage($question['image_path'] ?? null),
            'explanation' => $question['explanation'] ?: null,
            'topic' => $question['topic'] ?? null,
            'default_points' => $question['default_points'] ?? 1.0,
            'difficulty' => $question['difficulty'] ?? null,
            'is_active' => 1,
        ], $question['options']);

        $this->audit->log('questions.duplicate', 'questions', $newId, [
            'source_id' => (int)$id,
        ]);

        $_SESSION['flash_success'] = 'Salinan soal dibuat.';
        Response::redirect('/admin/questions/' . $newId . '/edit');
    }

    /**
     * @return array<string, mixed>
     */
    private function questionsUrl(?int $subjectId = null, ?int $classId = null): string
    {
        if ($subjectId === null || $subjectId <= 0) {
            return '/admin/questions';
        }
        $url = '/admin/questions?subject_id=' . $subjectId;
        if ($classId !== null) {
            $url .= '&class_id=' . $classId;
        }
        return $url;
    }

    private function previewPayload(array $question): array
    {
        $type = (string)($question['question_type'] ?? QuestionTypes::SINGLE_CHOICE);
        $rawOptions = is_array($question['options'] ?? null) ? $question['options'] : [];

        $options = [];
        $correctKeys = [];
        foreach ($rawOptions as $option) {
            $isCorrect = (int)($option['is_correct'] ?? 0) === 1;
            if ($isCorrect) {
                $correctKeys[] = (string)($option['option_key'] ?? '');
            }
            $options[] = [
                'key' => (string)($option['option_key'] ?? ''),
                'text' => HtmlSanitizer::toHtml((string)($option['option_text'] ?? '')),
                'match_text' => ($option['match_text'] ?? null) !== null
                    ? HtmlSanitizer::toHtml((string)$option['match_text'])
                    : null,
                'is_correct' => $isCorrect,
            ];
        }

        $correctSummary = match ($type) {
            QuestionTypes::SINGLE_CHOICE => $correctKeys[0] ?? '',
            QuestionTypes::MULTIPLE_CHOICE => implode(', ', array_filter($correctKeys)),
            QuestionTypes::TRUE_FALSE => strtoupper((string)($correctKeys[0] ?? 'BENAR')),
            QuestionTypes::MATCHING => count($options) . ' pasang',
            QuestionTypes::SHORT_ANSWER => count($options) . ' alternatif diterima',
            default => 'Dinilai manual',
        };

        return [
            'id' => (int)($question['id'] ?? 0),
            'subject' => SubjectLabel::of($question['subject_code'] ?? '', $question['subject_name'] ?? ''),
            'type' => $type,
            'type_label' => QuestionTypes::label($type),
            'type_badge' => QuestionTypes::badge($type),
            'question_text' => HtmlSanitizer::toHtml((string)($question['question_text'] ?? '')),
            'image_url' => !empty($question['image_path']) ? '/media/question/' . rawurlencode((string)$question['image_path']) : null,
            'options' => $options,
            'correct_summary' => $correctSummary,
            'explanation' => HtmlSanitizer::isEmpty((string)($question['explanation'] ?? ''))
                ? null
                : HtmlSanitizer::toHtml((string)$question['explanation']),
            'creator' => (string)($question['creator_name'] ?? ''),
            'usage_count' => (int)($question['usage_count'] ?? 0),
            'is_active' => (int)($question['is_active'] ?? 1) === 1,
            'updated_at' => !empty($question['updated_at']) ? date('d/m/Y', strtotime((string)$question['updated_at'])) : '',
        ];
    }

    // Import Two-Stage Handlers
    public function showImport(Request $request): void
    {
        $user = Auth::requireRole('admin', 'teacher');

        $importError = $this->pullImportFailure();
        $this->cleanupStaleImportRetry();

        $prefillSubjectId = (int)($request->query('subject_id') ?? ($importError['subject_id'] ?? 0));
        $prefillClassId = (int)($request->query('class_id') ?? ($importError['class_id'] ?? 0));

        Response::view('admin/questions/import', [
            'user' => $user,
            'subjects' => $this->subjects->allActive(),
            'classOptions' => $this->groupedClassOptions(
                $this->classOptionsForPrefill($prefillClassId),
                $prefillClassId > 0 ? $prefillClassId : null
            ),
            'prefill_subject_id' => $prefillSubjectId > 0 ? $prefillSubjectId : null,
            'prefill_class_id' => $prefillClassId > 0 ? $prefillClassId : null,
            'import_error' => $importError,
            'csrf' => Csrf::token(),
        ]);
    }

    public function importPreview(Request $request): void
    {
        $user = Auth::requireRole('admin', 'teacher');

        $defaultSubjectId = (int)$request->input('subject_id', 0);
        $defaultSubjectId = $defaultSubjectId > 0 ? $defaultSubjectId : null;
        $defaultClassId = (int)$request->input('class_id', 0);
        $defaultClassId = $defaultClassId > 0 ? $defaultClassId : null;
        $retryToken = trim((string)$request->input('retry_token'));
        $pastedText = trim((string)$request->input('pasted_text'));
        $mode = trim((string)$request->input('mode'));
        if ($mode === '') {
            $mode = $pastedText !== '' ? 'paste' : 'file';
        }

        $retryFile = null;
        try {
            Csrf::verify($request->input('_csrf'));

            if ($retryToken !== '') {
                $retryFile = $this->takeImportRetry($retryToken);
                $extension = strtolower((string)pathinfo($retryFile['name'], PATHINFO_EXTENSION));
                if ($extension !== 'docx') {
                    throw new HttpException(422, 'Berkas tersimpan bukan .docx. Unggah ulang dokumen dengan format .docx.');
                }
                $result = $this->wordImports->previewStored(
                    $retryFile['path'],
                    $retryFile['name'],
                    $defaultSubjectId,
                    $defaultClassId,
                    (int)$user['id']
                );
                $this->clearImportRetry();
            } elseif ($mode === 'paste') {
                $result = $this->wordImports->previewText(
                    $pastedText,
                    $defaultSubjectId,
                    $defaultClassId,
                    (int)$user['id']
                );
            } else {
                $file = $_FILES['excel'] ?? [];
                $extension = strtolower((string)pathinfo((string)($file['name'] ?? ''), PATHINFO_EXTENSION));
                if ($extension === 'docx') {
                    $result = $this->wordImports->preview($file, $defaultSubjectId, $defaultClassId, (int)$user['id']);
                } elseif ($extension === 'doc') {
                    throw new HttpException(422, 'Format Word lama (.doc) belum didukung. Simpan ulang dokumen sebagai .docx lalu unggah kembali.');
                } else {
                    $result = $this->imports->preview($file, $defaultSubjectId, $defaultClassId, (int)$user['id']);
                }
            }
        } catch (HttpException $e) {
            // Kegagalan import bukan halaman error: kembali ke formulir dengan
            // alasan yang spesifik dan, bila mungkin, berkas yang masih bisa
            // dibaca ulang tanpa mengunggah lagi.
            if (!in_array($e->statusCode, [413, 419, 422], true)) {
                throw $e;
            }
            $this->rememberImportFailure($request, $e, $defaultSubjectId, $defaultClassId, $retryFile);
            Response::redirect($this->importUrl($defaultSubjectId, $defaultClassId));
        }

        Response::view('admin/questions/import_preview', [
            'user' => $user,
            'result' => $result,
            'prefill_subject_id' => $defaultSubjectId,
            'prefill_class_id' => $defaultClassId,
            'csrf' => Csrf::token(),
        ]);
    }

    public function importDeleteRows(Request $request): void
    {
        $user = Auth::requireRole('admin', 'teacher');
        Csrf::verify($request->input('_csrf'));

        $batchId = trim((string)$request->input('batch_id'));
        $mode = trim((string)$request->input('mode', 'selected'));
        if ($batchId === '') {
            throw new HttpException(422, 'Parameter batch tidak valid.');
        }

        $deleteAll = $mode === 'all';
        $rawIndices = $request->input('row_indices', []);
        if (is_string($rawIndices)) {
            $rawIndices = array_filter(array_map('trim', explode(',', $rawIndices)), static fn ($v) => $v !== '');
        }
        $rowIndices = array_values(array_unique(array_filter(array_map('intval', (array)$rawIndices), static fn ($v) => $v > 0)));

        if (!$deleteAll && $rowIndices === []) {
            throw new HttpException(422, 'Pilih minimal satu soal yang akan dihapus.');
        }

        $updated = QuestionImportBatchHelper::deleteRows(
            $this->db,
            $batchId,
            (int)$user['id'],
            $rowIndices,
            $deleteAll,
            $this->media->storageDir()
        );

        Response::json([
            'success' => true,
            'deleted_all' => $deleteAll,
            'deleted_indices' => $rowIndices,
            'source_count' => $updated['source_count'] ?? 0,
            'valid_count' => $updated['valid_count'] ?? 0,
            'needs_fix_count' => $updated['needs_fix_count'] ?? 0,
            'duplicate_count' => $updated['duplicate_count'] ?? 0,
        ]);
    }

    public function importUpdateRow(Request $request): void
    {
        $user = Auth::requireRole('admin', 'teacher');
        Csrf::verify($request->input('_csrf'));

        $batchId = trim((string)$request->input('batch_id'));
        $rowIndex = (int)$request->input('row_index', 0);
        if ($batchId === '' || $rowIndex <= 0) {
            throw new HttpException(422, 'Parameter batch atau nomor baris tidak valid.');
        }

        $input = [
            'question_type' => (string)$request->input('question_type', ''),
            'question_text' => (string)$request->input('question_text', ''),
            'options_text' => (string)$request->input('options_text', ''),
            'correct_answer' => (string)$request->input('correct_answer', ''),
            'explanation' => (string)$request->input('explanation', ''),
            'topic' => (string)$request->input('topic', ''),
        ];

        $updatedResult = QuestionImportBatchHelper::updateRow(
            $this->db,
            $batchId,
            (int)$user['id'],
            $rowIndex,
            $input,
            $this->media->storageDir()
        );

        $accept = (string)$request->header('Accept');
        $isJson = str_contains($accept, 'application/json') || $request->input('_format') === 'json';
        if ($isJson) {
            $updatedRow = null;
            foreach ((array)($updatedResult['rows'] ?? []) as $r) {
                if ((int)($r['row_index'] ?? 0) === $rowIndex) {
                    $updatedRow = $r;
                    break;
                }
            }
            Response::json([
                'success' => true,
                'row' => $updatedRow,
                'result' => [
                    'source_count' => $updatedResult['source_count'] ?? count($updatedResult['rows'] ?? []),
                    'total_rows' => $updatedResult['total_rows'] ?? count($updatedResult['rows'] ?? []),
                    'valid_count' => $updatedResult['valid_count'],
                    'duplicate_count' => $updatedResult['duplicate_count'],
                    'needs_fix_count' => $updatedResult['needs_fix_count'] ?? $updatedResult['invalid_count'],
                ],
            ]);
            return;
        }

        $_SESSION['flash_success'] = "Baris #{$rowIndex} berhasil diperbarui.";
        Response::view('admin/questions/import_preview', [
            'user' => $user,
            'result' => $updatedResult,
            'prefill_subject_id' => (int)$request->input('subject_id', 0) ?: null,
            'prefill_class_id' => (int)$request->input('class_id', 0) ?: null,
            'csrf' => Csrf::token(),
        ]);
    }

    public function importCommit(Request $request): void
    {
        $user = Auth::requireRole('admin', 'teacher');
        Csrf::verify($request->input('_csrf'));

        $batchId = (string)$request->input('batch_id');
        $source = (string)$request->input('source');
        $rawOverwrite = trim((string)$request->input('overwrite_rows', ''));
        $overwriteRows = $rawOverwrite !== ''
            ? array_values(array_unique(array_filter(array_map('intval', explode(',', $rawOverwrite)), static fn ($v) => $v > 0)))
            : [];
        $result = $source === 'word'
            ? $this->wordImports->commit($batchId, (int)$user['id'], $overwriteRows)
            : $this->imports->commit($batchId, (int)$user['id'], $overwriteRows);

        $_SESSION['flash_success'] = $result['message'];
        Response::redirect($this->importDestination($result));
    }

    /** Arahkan setelah import ke kelas tujuan atau ke sub folder mapelnya. */
    private function importDestination(array $result): string
    {
        $subjectId = (int)($result['subject_id'] ?? 0);
        if ($subjectId <= 0) {
            return '/admin/questions';
        }

        $query = ['subject_id' => $subjectId];
        $classId = (int)($result['class_id'] ?? 0);
        if ($classId > 0) {
            $query['class_id'] = $classId;
        }

        return '/admin/questions?' . http_build_query($query);
    }

    public function downloadTemplate(): never
    {
        Auth::requireRole('admin', 'teacher');
        $file = $this->imports->generateTemplate();

        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="template_bank_soal.xlsx"');
        header('Content-Length: ' . filesize($file));
        header('Cache-Control: private, no-store');
        readfile($file);
        unlink($file);
        exit;
    }

    public function downloadWordTemplate(): never
    {
        Auth::requireRole('admin', 'teacher');
        $file = $this->wordImports->generateTemplate();

        header('Content-Type: application/vnd.openxmlformats-officedocument.wordprocessingml.document');
        header('Content-Disposition: attachment; filename="template_bank_soal.docx"');
        header('Content-Length: ' . filesize($file));
        header('Cache-Control: private, no-store');
        readfile($file);
        unlink($file);
        exit;
    }

    /** URL halaman import beserta pilihan mapel/kelas yang sedang dipakai. */
    private function importUrl(?int $subjectId, ?int $classId): string
    {
        $query = [];
        if ($subjectId !== null && $subjectId > 0) {
            $query['subject_id'] = $subjectId;
        }
        if ($classId !== null && $classId > 0) {
            $query['class_id'] = $classId;
        }

        return '/admin/questions/import' . ($query !== [] ? '?' . http_build_query($query) : '');
    }

    /**
     * Simpan kegagalan import ke session supaya halaman import dapat
     * menampilkan alasannya, bukan halaman error 422 generik.
     */
    private function rememberImportFailure(
        Request $request,
        HttpException $e,
        ?int $subjectId,
        ?int $classId,
        ?array $retryFile = null
    ): void {
        $upload = $_FILES['excel'] ?? [];
        $fileName = trim((string)($upload['name'] ?? ''));
        $retry = null;

        if (is_array($retryFile)) {
            $token = trim((string)$request->input('retry_token'));
            $_SESSION['question_import_retry'] = [
                'token' => $token,
                'path' => (string)$retryFile['path'],
                'name' => (string)$retryFile['name'],
                'created_at' => time(),
            ];
            $retry = ['token' => $token, 'name' => (string)$retryFile['name']];
        } elseif (trim((string)$request->input('retry_token')) !== '') {
            $retry = $this->importRetryForForm();
        } elseif (($upload['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK
            && strtolower(pathinfo($fileName, PATHINFO_EXTENSION)) === 'docx') {
            $tmp = (string)($upload['tmp_name'] ?? '');
            $usable = PHP_SAPI === 'cli' ? is_file($tmp) : is_uploaded_file($tmp);
            if ($usable && is_file($tmp)) {
                $retry = $this->storeImportRetry($tmp, $fileName);
            }
        }

        $_SESSION['question_import_error'] = [
            'message' => $e->getMessage(),
            'status' => $e->statusCode,
            'file_name' => $fileName !== '' ? $fileName : (string)($retry['name'] ?? ''),
            'subject_id' => $subjectId,
            'class_id' => $classId,
            'retry' => $retry,
            'hints' => $this->importErrorHints($e, $retry !== null),
        ];
        $_SESSION['flash_error'] = 'Import soal tidak dapat diproses. Lihat keterangan pada halaman import.';
    }

    /** Ambil dan hapus pesan kegagalan import setelah ditampilkan sekali. */
    private function pullImportFailure(): array
    {
        $error = $_SESSION['question_import_error'] ?? null;
        unset($_SESSION['question_import_error']);

        if (!is_array($error)) {
            return [];
        }
        $message = trim((string)($error['message'] ?? ''));
        if ($message === '') {
            return [];
        }
        $error['message'] = $message;
        $error['hints'] = array_values(array_filter((array)($error['hints'] ?? []), 'is_string'));
        $error['retry'] = $this->importRetryForForm();

        return $error;
    }

    /** @return array<int, string> */
    private function importErrorHints(HttpException $e, bool $canRetry): array
    {
        $message = $e->getMessage();
        $hints = [];

        if ($e->statusCode === 413) {
            $hints[] = 'Kurangi ukuran berkas atau bagi naskah menjadi beberapa file.';
        }
        if (str_contains($message, 'terlalu besar') || str_contains($message, 'melebihi batas')) {
            $hints[] = 'Perkecil berkas, atau minta pengelola menaikkan batas unggah PHP.';
        }
        if (str_contains($message, 'terputus')) {
            $hints[] = 'Periksa koneksi internet lalu pilih kembali berkasnya.';
        }
        if (str_contains($message, '.doc')) {
            $hints[] = 'Buka di Word, lalu Simpan Sebagai menjadi .docx sebelum diunggah.';
        }
        if (str_contains($message, 'Mata pelajaran')) {
            $hints[] = 'Tulis "Mata Pelajaran: Kode/Nama" di awal dokumen, atau pilih mapel default sebelum mengunggah.';
        }
        if (str_contains($message, 'tidak dapat dibuka') || str_contains($message, 'Struktur file')) {
            $hints[] = 'Pastikan berkas benar-benar .docx dan tidak rusak. Coba buka kembali di Word.';
        }
        if ($canRetry) {
            $hints[] = 'Berkas masih tersimpan di server. Isi mapel pada formulir "Baca ulang" di bawah untuk mencoba tanpa mengunggah lagi.';
        }
        if ($hints === []) {
            $hints[] = 'Perbaiki isi berkas sesuai keterangan lalu unggah kembali.';
        }

        return array_values(array_unique($hints));
    }

    /** Salin unggahan .docx yang masih bisa dibaca untuk pencobaan ulang. */
    private function storeImportRetry(string $source, string $name): ?array
    {
        $token = bin2hex(random_bytes(12));
        $dir = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'question_import_retry';
        if (!is_dir($dir) && !@mkdir($dir, 0700, true)) {
            return null;
        }
        $path = $dir . DIRECTORY_SEPARATOR . $token . '.docx';
        if (!@copy($source, $path)) {
            return null;
        }

        $_SESSION['question_import_retry'] = [
            'token' => $token,
            'path' => $path,
            'name' => $name,
            'created_at' => time(),
        ];

        return ['token' => $token, 'name' => $name];
    }

    /** @return array{token:string, name:string}|null */
    private function importRetryForForm(): ?array
    {
        $entry = $_SESSION['question_import_retry'] ?? null;
        if (!is_array($entry) || !is_file((string)($entry['path'] ?? ''))) {
            return null;
        }

        return [
            'token' => (string)($entry['token'] ?? ''),
            'name' => (string)($entry['name'] ?? ''),
        ];
    }

    /** @return array{path:string, name:string} */
    private function takeImportRetry(string $token): array
    {
        $entry = $_SESSION['question_import_retry'] ?? null;
        if (!is_array($entry)
            || !hash_equals((string)($entry['token'] ?? ''), $token)
            || !is_file((string)($entry['path'] ?? ''))) {
            throw new HttpException(422, 'Berkas sementara tidak ditemukan. Pilih file lalu unggah kembali.');
        }
        if ((int)($entry['created_at'] ?? 0) + 6 * 3600 < time()) {
            @unlink((string)$entry['path']);
            unset($_SESSION['question_import_retry']);
            throw new HttpException(422, 'Berkas sementara sudah kedaluwarsa. Pilih file lalu unggah kembali.');
        }

        return ['path' => (string)$entry['path'], 'name' => (string)$entry['name']];
    }

    private function cleanupStaleImportRetry(): void
    {
        $entry = $_SESSION['question_import_retry'] ?? null;
        if (!is_array($entry)) {
            return;
        }
        $path = (string)($entry['path'] ?? '');
        if ((int)($entry['created_at'] ?? 0) + 6 * 3600 < time() || ($path !== '' && !is_file($path))) {
            if ($path !== '' && is_file($path)) {
                @unlink($path);
            }
            unset($_SESSION['question_import_retry']);
        }
    }

    private function clearImportRetry(): void
    {
        $entry = $_SESSION['question_import_retry'] ?? null;
        if (is_array($entry)) {
            $path = (string)($entry['path'] ?? '');
            if ($path !== '' && is_file($path)) {
                @unlink($path);
            }
        }
        unset($_SESSION['question_import_retry']);
    }

    /**
     * Simpan pesan validasi dan isi formulir yang sudah diketik ke session.
     * Scope memastikan draf edit tidak terbawa ke soal lain atau ke form tambah.
     */
    private function rememberFormDraft(Request $request, string $message, string $scope): void
    {
        $_SESSION['question_form_error'] = ['scope' => $scope, 'message' => $message];
        $_SESSION['question_form_draft'] = [
            'scope' => $scope,
            'question' => $this->draftQuestion($request),
        ];
    }

    /**
     * Ambil dan bersihkan draf untuk satu scope formulir (jika ada).
     *
     * @return array{0: array<string, mixed>|null, 1: string|null}
     */
    private function pullFormDraft(string $scope): array
    {
        $draft = $_SESSION['question_form_draft'] ?? null;
        $error = $_SESSION['question_form_error'] ?? null;
        unset($_SESSION['question_form_draft'], $_SESSION['question_form_error']);

        $question = null;
        if (is_array($draft) && ($draft['scope'] ?? null) === $scope && is_array($draft['question'] ?? null)) {
            $question = $draft['question'];
        }

        $message = null;
        if (is_array($error) && ($error['scope'] ?? null) === $scope && is_string($error['message'] ?? null)) {
            $message = trim($error['message']) !== '' ? $error['message'] : null;
        }

        return [$question, $message];
    }

    /**
     * Bangun kembali struktur soal (seperti hasil QuestionRepository::find)
     * dari input mentah, tanpa validasi, agar draf tetap tampil di form.
     *
     * @return array<string, mixed>
     */
    private function draftQuestion(Request $request): array
    {
        $type = QuestionTypes::normalize((string)$request->input('question_type')) ?? QuestionTypes::SINGLE_CHOICE;
        $options = [];

        if ($type === QuestionTypes::TRUE_FALSE) {
            $raw = strtolower(trim((string)$request->input('true_false_answer', 'benar')));
            $isBenar = in_array($raw, ['benar', 'true', '1'], true);
            $options = [
                ['option_key' => 'BENAR', 'option_text' => 'Benar', 'match_text' => null, 'is_correct' => $isBenar ? 1 : 0],
                ['option_key' => 'SALAH', 'option_text' => 'Salah', 'match_text' => null, 'is_correct' => $isBenar ? 0 : 1],
            ];
        } elseif ($type === QuestionTypes::SHORT_ANSWER) {
            $lines = preg_split('/\r\n|\r|\n|\|/', (string)$request->input('short_answers', '')) ?: [];
            $index = 0;
            foreach ($lines as $line) {
                $answer = trim((string)$line);
                if ($answer === '') {
                    continue;
                }
                $index++;
                $options[] = [
                    'option_key' => 'A' . $index,
                    'option_text' => $answer,
                    'match_text' => null,
                    'is_correct' => 1,
                ];
            }
        } elseif ($type === QuestionTypes::MATCHING) {
            $left = $request->input('match_left');
            $right = $request->input('match_right');
            $left = is_array($left) ? $left : [];
            $right = is_array($right) ? $right : [];
            foreach ($left as $key => $leftText) {
                $keyUpper = strtoupper(trim((string)$key));
                if ($keyUpper === '') {
                    continue;
                }
                $options[] = [
                    'option_key' => $keyUpper,
                    'option_text' => (string)$leftText,
                    'match_text' => (string)($right[$key] ?? ''),
                    'is_correct' => 1,
                ];
            }
        } elseif ($type === QuestionTypes::SINGLE_CHOICE || $type === QuestionTypes::MULTIPLE_CHOICE) {
            $rawOptions = $request->input('options');
            $rawOptions = is_array($rawOptions) ? $rawOptions : [];
            $isMultiple = $type === QuestionTypes::MULTIPLE_CHOICE;
            $correctSingle = strtoupper(trim((string)$request->input('correct_answer')));
            $correctMulti = $request->input('correct_answers');
            $correctMulti = is_array($correctMulti)
                ? array_map(static fn($value): string => strtoupper(trim((string)$value)), $correctMulti)
                : [];

            foreach ($rawOptions as $key => $text) {
                $keyUpper = strtoupper(trim((string)$key));
                if ($keyUpper === '') {
                    continue;
                }
                $isCorrect = $isMultiple
                    ? in_array($keyUpper, $correctMulti, true)
                    : ($keyUpper === $correctSingle);
                $options[] = [
                    'option_key' => $keyUpper,
                    'option_text' => (string)$text,
                    'match_text' => null,
                    'is_correct' => $isCorrect ? 1 : 0,
                ];
            }
        }

        return [
            'subject_id' => (int)$request->input('subject_id'),
            'class_id' => (int)$request->input('class_id', 0),
            'question_type' => $type,
            'question_text' => (string)$request->input('question_text'),
            'explanation' => (string)$request->input('explanation'),
            'topic' => (string)$request->input('topic'),
            'options' => $options,
        ];
    }

    private function buildPayload(Request $request): array
    {
        $subjectId = (int)$request->input('subject_id');
        $classId = (int)$request->input('class_id', 0);
        $classId = $classId > 0 ? $classId : null;
        $questionType = QuestionTypes::normalize((string)$request->input('question_type'));
        $questionText = HtmlSanitizer::toHtml((string)$request->input('question_text'));
        $explanation = HtmlSanitizer::toHtml((string)$request->input('explanation'));

        if ($subjectId <= 0) {
            throw new HttpException(422, 'Pilih mata pelajaran terlebih dahulu.');
        }
        if ($this->subjects->find($subjectId) === null) {
            throw new HttpException(422, 'Mata pelajaran tidak ditemukan.');
        }
        if ($classId !== null && $this->classes->find($classId) === null) {
            throw new HttpException(422, 'Kelompok kelas tidak ditemukan.');
        }
        if ($questionType === null) {
            throw new HttpException(422, 'Pilih tipe soal terlebih dahulu.');
        }
        if (HtmlSanitizer::isEmpty($questionText)) {
            throw new HttpException(422, 'Naskah soal belum diisi.');
        }

        $options = $this->buildOptions($request, $questionType);
        if (QuestionTypes::isManual($questionType)) {
            $options = [];
        }

        return [
            'subject_id' => $subjectId,
            'class_id' => $classId,
            'question_type' => $questionType,
            'question_text' => $questionText,
            'explanation' => $explanation,
            'topic' => trim(strip_tags((string)$request->input('topic'))) ?: null,
            'options' => $options,
        ];
    }

    /**
     * @return array<int, array{option_key: string, option_text: string, match_text?: string|null, is_correct: int}>
     */
    private function buildOptions(Request $request, string $questionType): array
    {
        if ($questionType === QuestionTypes::TRUE_FALSE) {
            $raw = strtolower(trim((string)$request->input('true_false_answer', 'benar')));
            $isBenar = in_array($raw, ['benar', 'true', '1'], true);

            return [
                ['option_key' => 'BENAR', 'option_text' => 'Benar', 'match_text' => null, 'is_correct' => $isBenar ? 1 : 0],
                ['option_key' => 'SALAH', 'option_text' => 'Salah', 'match_text' => null, 'is_correct' => $isBenar ? 0 : 1],
            ];
        }

        if ($questionType === QuestionTypes::SHORT_ANSWER) {
            $raw = (string)$request->input('short_answers', '');
            $lines = preg_split('/\r\n|\r|\n|\|/', $raw) ?: [];
            $answers = [];
            $seen = [];
            foreach ($lines as $line) {
                $answer = trim(html_entity_decode(strip_tags((string)$line), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
                $answer = preg_replace('/\s+/u', ' ', $answer) ?? $answer;
                if ($answer === '') {
                    continue;
                }
                $key = mb_strtolower($answer);
                if (isset($seen[$key])) {
                    continue;
                }
                $seen[$key] = true;
                $answers[] = $answer;
            }

            if ($answers === []) {
                throw new HttpException(422, 'Isian singkat minimal memiliki satu kunci jawaban yang diterima.');
            }

            $options = [];
            foreach ($answers as $index => $answer) {
                $options[] = [
                    'option_key' => 'A' . ($index + 1),
                    'option_text' => $answer,
                    'match_text' => null,
                    'is_correct' => 1,
                ];
            }
            return $options;
        }

        if ($questionType === QuestionTypes::MATCHING) {
            $left = $request->input('match_left');
            $right = $request->input('match_right');
            $left = is_array($left) ? $left : [];
            $right = is_array($right) ? $right : [];

            $options = [];
            $seenKeys = [];
            foreach ($left as $key => $leftText) {
                $keyUpper = strtoupper(trim((string)$key));
                if ($keyUpper === '' || !preg_match('/^[A-Z0-9]{1,10}$/', $keyUpper) || isset($seenKeys[$keyUpper])) {
                    continue;
                }
                $leftHtml = HtmlSanitizer::toHtml((string)$leftText);
                $rightHtml = HtmlSanitizer::toHtml((string)($right[$key] ?? ''));
                if (HtmlSanitizer::isEmpty($leftHtml) || HtmlSanitizer::isEmpty($rightHtml)) {
                    continue;
                }
                $seenKeys[$keyUpper] = true;
                $options[] = [
                    'option_key' => $keyUpper,
                    'option_text' => $leftHtml,
                    'match_text' => $rightHtml,
                    'is_correct' => 1,
                ];
            }

            if (count($options) < 2) {
                throw new HttpException(422, 'Soal menjodohkan minimal memiliki 2 pasangan yang lengkap (kiri dan kanan).');
            }
            return $options;
        }

        if ($questionType === QuestionTypes::SINGLE_CHOICE || $questionType === QuestionTypes::MULTIPLE_CHOICE) {
            $rawOptions = $request->input('options');
            $rawOptions = is_array($rawOptions) ? $rawOptions : [];

            $isMultiple = $questionType === QuestionTypes::MULTIPLE_CHOICE;
            $correctSingle = strtoupper(trim((string)$request->input('correct_answer')));
            $correctMulti = $request->input('correct_answers');
            $correctMulti = is_array($correctMulti) ? array_map(static fn($v): string => strtoupper(trim((string)$v)), $correctMulti) : [];

            $options = [];
            $validKeys = [];
            $seenKeys = [];
            foreach ($rawOptions as $key => $text) {
                $keyUpper = strtoupper(trim((string)$key));
                if ($keyUpper === '' || !preg_match('/^[A-Z0-9]{1,10}$/', $keyUpper) || isset($seenKeys[$keyUpper])) {
                    continue;
                }
                $html = HtmlSanitizer::toHtml((string)$text);
                if (HtmlSanitizer::isEmpty($html)) {
                    continue;
                }
                $seenKeys[$keyUpper] = true;
                $validKeys[] = $keyUpper;
                $isCorrect = $isMultiple
                    ? in_array($keyUpper, $correctMulti, true)
                    : ($keyUpper === $correctSingle);
                $options[] = [
                    'option_key' => $keyUpper,
                    'option_text' => $html,
                    'match_text' => null,
                    'is_correct' => $isCorrect ? 1 : 0,
                ];
            }

            if (count($options) < 2) {
                throw new HttpException(422, 'Soal pilihan ganda minimal memiliki 2 opsi jawaban yang terisi.');
            }

            if ($isMultiple) {
                $hasCorrect = false;
                foreach ($options as $option) {
                    if ((int)$option['is_correct'] === 1) {
                        $hasCorrect = true;
                        break;
                    }
                }
                if (!$hasCorrect) {
                    throw new HttpException(422, 'Pilih minimal satu kunci jawaban pada soal pilihan ganda kompleks.');
                }
            } elseif ($correctSingle === '' || !in_array($correctSingle, $validKeys, true)) {
                throw new HttpException(422, 'Tepat satu kunci jawaban harus dipilih dari opsi yang diisi.');
            }

            return $options;
        }

        return [];
    }

    /**
     * @return array<int, array{key: string, text: string, match_text?: string, correct?: bool}>
     */
    private function optionDescriptors(Request $request, string $questionType): array
    {
        $descriptors = [];

        if ($questionType === QuestionTypes::MATCHING) {
            $left = $request->input('match_left');
            $right = $request->input('match_right');
            $left = is_array($left) ? $left : [];
            $right = is_array($right) ? $right : [];
            foreach ($left as $key => $text) {
                $descriptors[] = [
                    'key' => (string)$key,
                    'text' => HtmlSanitizer::toPlainText(HtmlSanitizer::toHtml((string)$text)),
                    'match_text' => HtmlSanitizer::toPlainText(HtmlSanitizer::toHtml((string)($right[$key] ?? ''))),
                    'correct' => true,
                ];
            }
            return $descriptors;
        }

        if ($questionType === QuestionTypes::TRUE_FALSE) {
            $raw = strtolower(trim((string)$request->input('true_false_answer', 'benar')));
            $isBenar = in_array($raw, ['benar', 'true', '1'], true);
            return [
                ['key' => 'BENAR', 'text' => 'Benar', 'correct' => $isBenar],
                ['key' => 'SALAH', 'text' => 'Salah', 'correct' => !$isBenar],
            ];
        }

        if ($questionType === QuestionTypes::SHORT_ANSWER) {
            $raw = (string)$request->input('short_answers', '');
            foreach (preg_split('/\r\n|\r|\n|\|/', $raw) ?: [] as $line) {
                $answer = trim(strip_tags((string)$line));
                if ($answer !== '') {
                    $descriptors[] = ['key' => '', 'text' => $answer, 'correct' => true];
                }
            }
            return $descriptors;
        }

        if ($questionType === QuestionTypes::SINGLE_CHOICE || $questionType === QuestionTypes::MULTIPLE_CHOICE) {
            $rawOptions = $request->input('options');
            $rawOptions = is_array($rawOptions) ? $rawOptions : [];
            $correctSingle = strtoupper(trim((string)$request->input('correct_answer')));
            $correctMulti = $request->input('correct_answers');
            $correctMulti = is_array($correctMulti) ? array_map(static fn($v): string => strtoupper(trim((string)$v)), $correctMulti) : [];

            foreach ($rawOptions as $key => $text) {
                $plain = HtmlSanitizer::toPlainText(HtmlSanitizer::toHtml((string)$text));
                if ($plain === '') {
                    continue;
                }
                $keyUpper = strtoupper(trim((string)$key));
                $correct = $questionType === QuestionTypes::MULTIPLE_CHOICE
                    ? in_array($keyUpper, $correctMulti, true)
                    : ($keyUpper === $correctSingle);
                $descriptors[] = ['key' => $keyUpper, 'text' => $plain, 'correct' => $correct];
            }
            return $descriptors;
        }

        return [];
    }

    private function ai(): AiQuestionService
    {
        return $this->aiService ??= new AiQuestionService();
    }
}
