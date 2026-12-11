<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Auth;
use App\Core\Csrf;
use App\Core\HttpException;
use App\Core\Request;
use App\Core\Response;
use App\Repositories\TasmiRepository;
use App\Services\AuditService;
use App\Support\Notify;
use App\Support\Quran;
use App\Support\TasmiRubric;

/**
 * Modul Tasmi' untuk admin dan guru.
 *
 * Admin bebas mengelola semua data. Guru boleh mencatat setoran semua siswa
 * aktif dan memverifikasi setoran siswa, tetapi hanya boleh menghapus catatan
 * yang ia buat sendiri. Aturan itu dijaga di sini, bukan di view.
 */
final class TasmiController
{
    private const TYPES = ['setoran', 'murojaah', 'ujian'];
    private const SCHEDULE_STATUSES = ['draft', 'published', 'done', 'cancelled'];

    public function __construct(
        private TasmiRepository $tasmi,
        private AuditService $audit
    ) {}

    public function index(Request $request): void
    {
        $user = Auth::requireRole('admin', 'teacher');

        $page = max(1, (int)$request->input('page', 1));
        $filters = [
            'search' => trim((string)($request->input('search') ?? '')),
            'class_id' => $request->input('class_id') !== null && $request->input('class_id') !== ''
                ? (int)$request->input('class_id')
                : null,
            'status' => (string)($request->input('status') ?? ''),
            'type' => (string)($request->input('type') ?? ''),
            'from' => (string)($request->input('from') ?? ''),
            'to' => (string)($request->input('to') ?? ''),
        ];

        $scope = $this->scopeClassIds($user);
        if ($scope !== null) {
            $filters['class_ids'] = $scope;
        }
        $classes = $this->tasmi->classes();
        if ($scope !== null) {
            $classes = array_values(array_filter($classes, static fn (array $class): bool => in_array((int)$class['id'], $scope, true)));
        }

        Response::view('admin/tasmi/index', [
            'title' => 'Setoran Tasmi',
            'activeMenu' => 'tasmi',
            'userRole' => (string)($user['role'] ?? 'teacher'),
            'pagination' => $this->tasmi->paginateRecords($page, 15, $filters),
            'filters' => $filters,
            'classes' => $classes,
            'students' => $this->tasmi->activeStudents(),
            'schedules' => $this->tasmi->paginateSchedules(1, 50, ['status' => 'published'])['data'],
            'typeOptions' => self::TYPES,
            'surahs' => Quran::surahs(),
            'juzStarts' => Quran::juzStarts(),
            'csrf' => Csrf::token(),
        ]);
    }

    public function store(Request $request): never
    {
        $user = Auth::requireRole('admin', 'teacher');
        Csrf::verify($request->csrfToken());

        $payload = $this->recordPayload($request);
        $teacherId = $this->tasmi->findTeacherIdByUserId((int)$user['id']);

        $id = $this->tasmi->createRecord([
            'student_id' => $payload['student_id'],
            'schedule_id' => $payload['schedule_id'],
            'teacher_id' => $teacherId,
            'created_by' => (int)$user['id'],
            'source' => 'guru',
            'type' => $payload['type'],
            'surah_number' => $payload['surah_number'],
            'surah_name' => $payload['surah_name'],
            'ayah_start' => $payload['ayah_start'],
            'ayah_end' => $payload['ayah_end'],
            'juz' => $payload['juz'],
            'score' => $payload['score'],
            'predicate' => Quran::predicate($payload['score']),
            'notes' => $payload['notes'],
            'status' => 'verified',
            'submitted_at' => $payload['submitted_at'],
            'verified_by' => (int)$user['id'],
            'verified_at' => date('Y-m-d H:i:s'),
        ]);

        $this->audit->log('create_tasmi_record', 'tasmi_records', $id, [
            'student_id' => $payload['student_id'],
            'juz' => $payload['juz'],
            'type' => $payload['type'],
        ]);

        $target = $payload['schedule_id'] !== null
            ? '/admin/tasmi/jadwal/' . $payload['schedule_id'] . '?success=' . urlencode('Setoran tasmi berhasil dicatat.')
            : '/admin/tasmi?success=' . urlencode('Setoran tasmi berhasil dicatat.');

        Response::redirect($target);
    }

    public function update(Request $request, string $id): never
    {
        $user = Auth::requireRole('admin', 'teacher');
        Csrf::verify($request->csrfToken());

        $recordId = (int)$id;
        $record = $this->tasmi->findRecord($recordId);
        if ($record === null) {
            throw new HttpException(404, 'Setoran tasmi tidak ditemukan.');
        }
        $this->assertCanManage($user, $record);

        if ((string)$record['status'] !== 'verified') {
            throw new HttpException(422, 'Setoran yang masih menunggu verifikasi tidak dapat diedit. Gunakan verifikasi atau penolakan.');
        }

        $payload = $this->recordPayload($request);
        $this->tasmi->updateRecord($recordId, [
            'student_id' => $payload['student_id'],
            'schedule_id' => $payload['schedule_id'],
            'teacher_id' => $this->tasmi->findTeacherIdByUserId((int)$user['id']),
            'type' => $payload['type'],
            'surah_number' => $payload['surah_number'],
            'surah_name' => $payload['surah_name'],
            'ayah_start' => $payload['ayah_start'],
            'ayah_end' => $payload['ayah_end'],
            'juz' => $payload['juz'],
            'score' => $payload['score'],
            'predicate' => Quran::predicate($payload['score']),
            'notes' => $payload['notes'],
            'submitted_at' => $payload['submitted_at'],
        ]);

        $this->audit->log('update_tasmi_record', 'tasmi_records', $recordId, [
            'student_id' => $payload['student_id'],
            'juz' => $payload['juz'],
            'type' => $payload['type'],
        ]);

        Response::redirect('/admin/tasmi?success=' . urlencode('Setoran tasmi diperbarui.'));
    }

    public function verify(Request $request, string $id): never
    {
        $user = Auth::requireRole('admin', 'teacher');
        Csrf::verify($request->csrfToken());

        $recordId = (int)$id;
        $record = $this->tasmi->findRecord($recordId);
        if ($record === null) {
            throw new HttpException(404, 'Setoran tasmi tidak ditemukan.');
        }
        $this->assertRecordInScope($user, $record);
        if ((string)$record['status'] !== 'pending') {
            throw new HttpException(422, 'Setoran ini sudah diverifikasi sebelumnya.');
        }

        $score = $this->score($request->input('score'));
        $verificationNote = mb_substr(trim((string)($request->input('verification_note') ?? '')), 0, 255);
        $teacherId = $this->tasmi->findTeacherIdByUserId((int)$user['id']);

        $this->tasmi->updateRecordVerification($recordId, [
            'status' => 'verified',
            'score' => $score,
            'predicate' => Quran::predicate($score),
            'notes' => $record['notes'],
            'verification_note' => $verificationNote !== '' ? $verificationNote : null,
            'teacher_id' => $teacherId,
            'verified_by' => (int)$user['id'],
        ]);

        $this->audit->log('verify_tasmi_record', 'tasmi_records', $recordId, [
            'score' => $score,
            'student_id' => (int)$record['student_id'],
        ]);

        Notify::push(
            (int)($record['student_user_id'] ?? 0),
            'tasmi_setoran',
            'Setoran diverifikasi',
            'Setoran ' . (string)$record['surah_name'] . ' ' . (int)$record['ayah_start'] . '–' . (int)$record['ayah_end']
                . ' diverifikasi. Nilai ' . number_format($score, 0, ',', '.') . ' (' . Quran::predicate($score) . ').',
            '/student/tasmi#riwayat'
        );

        Response::redirect('/admin/tasmi?success=' . urlencode('Setoran tasmi diverifikasi.'));
    }

    public function reject(Request $request, string $id): never
    {
        $user = Auth::requireRole('admin', 'teacher');
        Csrf::verify($request->csrfToken());

        $recordId = (int)$id;
        $record = $this->tasmi->findRecord($recordId);
        if ($record === null) {
            throw new HttpException(404, 'Setoran tasmi tidak ditemukan.');
        }
        $this->assertRecordInScope($user, $record);
        if ((string)$record['status'] !== 'pending') {
            throw new HttpException(422, 'Hanya setoran yang menunggu verifikasi yang dapat ditolak.');
        }

        $reason = trim((string)($request->input('verification_note') ?? ''));
        if ($reason === '') {
            throw new HttpException(422, 'Alasan penolakan wajib diisi agar siswa tahu yang harus diperbaiki.');
        }
        if (mb_strlen($reason) > 255) {
            throw new HttpException(422, 'Alasan penolakan maksimal 255 karakter.');
        }

        $this->tasmi->updateRecordVerification($recordId, [
            'status' => 'rejected',
            'score' => null,
            'predicate' => null,
            'notes' => $record['notes'],
            'verification_note' => $reason,
            'teacher_id' => $this->tasmi->findTeacherIdByUserId((int)$user['id']),
            'verified_by' => (int)$user['id'],
        ]);

        $this->audit->log('reject_tasmi_record', 'tasmi_records', $recordId, [
            'student_id' => (int)$record['student_id'],
        ]);

        Notify::push(
            (int)($record['student_user_id'] ?? 0),
            'tasmi_setoran',
            'Setoran ditolak',
            'Setoran ' . (string)$record['surah_name'] . ' ditolak: ' . $reason,
            '/student/tasmi#riwayat'
        );

        Response::redirect('/admin/tasmi?success=' . urlencode('Setoran tasmi ditolak.'));
    }

    public function delete(Request $request, string $id): never
    {
        $user = Auth::requireRole('admin', 'teacher');
        Csrf::verify($request->csrfToken());

        $recordId = (int)$id;
        $record = $this->tasmi->findRecord($recordId);
        if ($record === null) {
            throw new HttpException(404, 'Setoran tasmi tidak ditemukan.');
        }

        $this->assertCanManage($user, $record);

        $this->tasmi->deleteRecord($recordId);
        $this->audit->log('delete_tasmi_record', 'tasmi_records', $recordId, [
            'student_id' => (int)$record['student_id'],
        ]);

        Response::redirect('/admin/tasmi?success=' . urlencode('Setoran tasmi dihapus.'));
    }

    // -----------------------------------------------------------------
    // Jadwal / ujian tasmi'
    // -----------------------------------------------------------------

    public function schedules(Request $request): void
    {
        Auth::requireRole('admin', 'teacher');

        $filters = [
            'status' => (string)($request->input('status') ?? ''),
            'type' => (string)($request->input('type') ?? ''),
            'search' => trim((string)($request->input('search') ?? '')),
        ];

        Response::view('admin/tasmi/jadwal', [
            'title' => 'Jadwal Tasmi',
            'activeMenu' => 'tasmi_jadwal',
            'pagination' => $this->tasmi->paginateSchedules(max(1, (int)$request->input('page', 1)), 15, $filters),
            'filters' => $filters,
            'classes' => $this->tasmi->classes(),
            'teachers' => $this->tasmi->teachers(),
            'csrf' => Csrf::token(),
        ]);
    }

    public function scheduleShow(Request $request, string $id): void
    {
        $user = Auth::requireRole('admin', 'teacher');

        $scheduleId = (int)$id;
        $schedule = $this->tasmi->findSchedule($scheduleId);
        if ($schedule === null) {
            throw new HttpException(404, 'Jadwal tasmi tidak ditemukan.');
        }

        $isExam = (string)$schedule['type'] === 'ujian';
        $unregisteredSearch = trim((string)($request->input('q') ?? ''));
        $participantFilters = [
            'q' => trim((string)($request->input('f_q') ?? '')),
            'attendance' => (string)($request->input('f_attendance') ?? ''),
            'graded' => (string)($request->input('f_graded') ?? ''),
        ];
        if (!in_array($participantFilters['attendance'], ['', 'pending', 'present', 'absent', 'cancelled'], true)) {
            $participantFilters['attendance'] = '';
        }
        if (!in_array($participantFilters['graded'], ['', '0', '1'], true)) {
            $participantFilters['graded'] = '';
        }
        $unregistered = ['total' => 0, 'data' => []];
        $unregisteredRestricted = false;
        if ($isExam) {
            $scope = $this->scopeClassIds($user);
            $scheduleClassId = $schedule['class_id'] !== null && (int)$schedule['class_id'] > 0
                ? (int)$schedule['class_id']
                : null;
            if ($scope !== null && $scheduleClassId !== null && !in_array($scheduleClassId, $scope, true)) {
                $unregisteredRestricted = true;
            } else {
                $unregistered = $this->tasmi->unregisteredStudentsForSchedule(
                    $scheduleId,
                    $scheduleClassId,
                    $scheduleClassId === null ? $scope : null,
                    $unregisteredSearch
                );
            }
        }

        Response::view('admin/tasmi/jadwal-show', [
            'title' => 'Detail Jadwal Tasmi',
            'activeMenu' => 'tasmi_jadwal',
            'schedule' => $schedule,
            'pagination' => $this->tasmi->paginateRecords(1, 100, ['schedule_id' => $scheduleId]),
            'students' => $this->tasmi->activeStudents(),
            'typeOptions' => self::TYPES,
            'surahs' => Quran::surahs(),
            'juzStarts' => Quran::juzStarts(),
            'csrf' => Csrf::token(),
            'examSlots' => $this->tasmi->examSlots($scheduleId),
            'evaluators' => $this->tasmi->scheduleEvaluators($scheduleId),
            'teachers' => $this->tasmi->teachers(),
            'registrations' => $this->tasmi->registrationsForSchedule($scheduleId, $participantFilters),
            'registrationTotal' => $this->tasmi->registrationCountForSchedule($scheduleId),
            'participantFilters' => $participantFilters,
            'viewerRole' => (string)($user['role'] ?? ''),
            'unregistered' => $unregistered,
            'unregisteredSearch' => $unregisteredSearch,
            'unregisteredRestricted' => $unregisteredRestricted,
        ]);
    }

    public function scheduleStore(Request $request): never
    {
        $user = Auth::requireRole('admin', 'teacher');
        Csrf::verify($request->csrfToken());

        $payload = $this->schedulePayload($request);
        $payload['created_by'] = (int)$user['id'];
        $evaluators = (string)$payload['type'] === 'ujian' ? $this->evaluatorInputs($request) : [];

        $id = $this->tasmi->createSchedule($payload);
        foreach ($evaluators as $teacherId => $quota) {
            $this->tasmi->createOrUpdateEvaluator($id, $teacherId, $quota);
        }

        $this->audit->log('create_tasmi_schedule', 'tasmi_schedules', $id, [
            'title' => $payload['title'],
            'scheduled_at' => $payload['scheduled_at'],
            'evaluators' => count($evaluators),
        ]);

        Response::redirect('/admin/tasmi/jadwal?success=' . urlencode('Jadwal tasmi dibuat.'));
    }

    public function scheduleUpdate(Request $request, string $id): never
    {
        Auth::requireRole('admin', 'teacher');
        Csrf::verify($request->csrfToken());

        $scheduleId = (int)$id;
        if ($this->tasmi->findSchedule($scheduleId) === null) {
            throw new HttpException(404, 'Jadwal tasmi tidak ditemukan.');
        }

        $payload = $this->schedulePayload($request);
        $this->tasmi->updateSchedule($scheduleId, $payload);
        $this->audit->log('update_tasmi_schedule', 'tasmi_schedules', $scheduleId, [
            'title' => $payload['title'],
        ]);

        Response::redirect('/admin/tasmi/jadwal/' . $scheduleId . '?success=' . urlencode('Jadwal tasmi diperbarui.'));
    }

    public function schedulePublish(Request $request, string $id): never
    {
        Auth::requireRole('admin', 'teacher');
        Csrf::verify($request->csrfToken());

        $scheduleId = (int)$id;
        $schedule = $this->tasmi->findSchedule($scheduleId);
        if ($schedule === null) {
            throw new HttpException(404, 'Jadwal tasmi tidak ditemukan.');
        }

        $next = (string)$schedule['status'] === 'published' ? 'draft' : 'published';
        if (!in_array((string)$schedule['status'], ['draft', 'published'], true)) {
            throw new HttpException(422, 'Jadwal yang sudah selesai atau dibatalkan tidak dapat dipublikasikan ulang.');
        }
        $this->tasmi->updateSchedule($scheduleId, [
            'title' => (string)$schedule['title'],
            'type' => (string)$schedule['type'],
            'scheduled_at' => (string)$schedule['scheduled_at'],
            'location' => $schedule['location'],
            'class_id' => $schedule['class_id'],
            'examiner_teacher_id' => $schedule['examiner_teacher_id'],
            'is_public' => (int)$schedule['is_public'],
            'status' => $next,
            'notes' => $schedule['notes'],
        ]);

        $this->audit->log('publish_tasmi_schedule', 'tasmi_schedules', $scheduleId, ['status' => $next]);

        Response::redirect('/admin/tasmi/jadwal?success=' . urlencode(
            $next === 'published' ? 'Jadwal tasmi dipublikasikan.' : 'Jadwal tasmi dikembalikan ke draf.'
        ));
    }

    public function scheduleDelete(Request $request, string $id): never
    {
        Auth::requireRole('admin', 'teacher');
        Csrf::verify($request->csrfToken());

        $scheduleId = (int)$id;
        if ($this->tasmi->findSchedule($scheduleId) === null) {
            throw new HttpException(404, 'Jadwal tasmi tidak ditemukan.');
        }

        $this->tasmi->deleteSchedule($scheduleId);
        $this->audit->log('delete_tasmi_schedule', 'tasmi_schedules', $scheduleId);

        Response::redirect('/admin/tasmi/jadwal?success=' . urlencode('Jadwal tasmi dihapus.'));
    }

    // -----------------------------------------------------------------
    // Hari pelaksanaan (slot berkuota) & hasil pendaftaran ujian
    // -----------------------------------------------------------------

    public function slotStore(Request $request, string $id): never
    {
        Auth::requireRole('admin', 'teacher');
        Csrf::verify($request->csrfToken());

        $scheduleId = (int)$id;
        $schedule = $this->tasmi->findSchedule($scheduleId);
        if ($schedule === null) {
            throw new HttpException(404, 'Jadwal tasmi tidak ditemukan.');
        }
        if ((string)$schedule['type'] !== 'ujian') {
            throw new HttpException(422, 'Hari pelaksanaan hanya untuk jadwal ujian tasmi.');
        }

        $raw = trim((string)($request->input('scheduled_at') ?? ''));
        $date = \DateTime::createFromFormat('Y-m-d\TH:i', $raw)
            ?: \DateTime::createFromFormat('Y-m-d H:i:s', $raw)
            ?: \DateTime::createFromFormat('Y-m-d H:i', $raw);
        if (!$date) {
            throw new HttpException(422, 'Tanggal dan waktu hari ujian tidak valid.');
        }

        $quota = (int)($request->input('quota') ?? 0);
        if ($quota < 0) {
            throw new HttpException(422, 'Kuota tidak boleh negatif.');
        }

        $location = trim((string)($request->input('location') ?? ''));
        $slotId = $this->tasmi->createSlot($scheduleId, [
            'scheduled_at' => $date->format('Y-m-d H:i:s'),
            'quota' => $quota,
            'location' => $location !== '' ? mb_substr($location, 0, 160) : null,
        ]);

        $this->audit->log('create_tasmi_slot', 'tasmi_exam_slots', $slotId, ['schedule_id' => $scheduleId]);

        Response::redirect('/admin/tasmi/jadwal/' . $scheduleId . '?success=' . urlencode('Hari pelaksanaan ditambahkan.'));
    }

    public function slotDelete(Request $request, string $id): never
    {
        Auth::requireRole('admin', 'teacher');
        Csrf::verify($request->csrfToken());

        $slotId = (int)$id;
        $slot = $this->tasmi->findSlot($slotId);
        if ($slot === null) {
            throw new HttpException(404, 'Hari pelaksanaan tidak ditemukan.');
        }

        $count = $this->tasmi->slotRegistrationCount($slotId);
        $force = (string)($request->input('force') ?? '') === '1';
        if ($count > 0 && !$force) {
            throw new HttpException(422, 'Hari ini memiliki ' . $count . ' peserta terdaftar. Hapus hanya dengan konfirmasi eksplisit.');
        }

        $userIds = $count > 0 ? $this->tasmi->slotRegistrantUserIds($slotId) : [];

        $this->tasmi->deleteSlot($slotId);
        $this->audit->log('delete_tasmi_slot', 'tasmi_exam_slots', $slotId, [
            'schedule_id' => (int)$slot['schedule_id'],
            'registrations' => $count,
        ]);

        if ($count > 0) {
            $slotTs = strtotime((string)$slot['scheduled_at']);
            $when = $slotTs !== false ? date('d/m/Y H:i', $slotTs) : '-';
            foreach ($userIds as $uid) {
                Notify::push(
                    $uid,
                    'tasmi_ujian',
                    'Jadwal ujian dibatalkan',
                    "Hari pelaksanaan ujian tasmi' " . $when . ' dibatalkan. Silakan daftar ulang pada jadwal yang tersedia.',
                    '/student/tasmi#ujian'
                );
            }
        }

        Response::redirect('/admin/tasmi/jadwal/' . (int)$slot['schedule_id'] . '?success=' . urlencode('Hari pelaksanaan dihapus.'));
    }

    // -----------------------------------------------------------------
    // Guru penilai berkuota pada jadwal ujian
    // -----------------------------------------------------------------

    public function evaluatorStore(Request $request, string $id): never
    {
        Auth::requireRole('admin', 'teacher');
        Csrf::verify($request->csrfToken());

        $scheduleId = (int)$id;
        $schedule = $this->tasmi->findSchedule($scheduleId);
        if ($schedule === null) {
            throw new HttpException(404, 'Jadwal tasmi tidak ditemukan.');
        }
        if ((string)$schedule['type'] !== 'ujian') {
            throw new HttpException(422, 'Guru penilai hanya untuk jadwal ujian tasmi.');
        }

        $teacherId = (int)($request->input('teacher_id') ?? 0);
        if ($teacherId <= 0 || !$this->teacherExists($teacherId)) {
            throw new HttpException(422, 'Guru penilai tidak ditemukan.');
        }
        $quota = (int)($request->input('quota') ?? 0);
        if ($quota < 0) {
            throw new HttpException(422, 'Kuota tidak boleh negatif.');
        }

        $evaluatorId = $this->tasmi->createOrUpdateEvaluator($scheduleId, $teacherId, $quota);
        $this->audit->log('create_tasmi_evaluator', 'tasmi_schedule_evaluators', $evaluatorId, [
            'schedule_id' => $scheduleId,
            'teacher_id' => $teacherId,
            'quota' => $quota,
        ]);

        Response::redirect('/admin/tasmi/jadwal/' . $scheduleId . '?success=' . urlencode('Guru penilai disimpan.'));
    }

    public function evaluatorUpdate(Request $request, string $id): never
    {
        Auth::requireRole('admin', 'teacher');
        Csrf::verify($request->csrfToken());

        $evaluatorId = (int)$id;
        $evaluator = $this->tasmi->findEvaluator($evaluatorId);
        if ($evaluator === null) {
            throw new HttpException(404, 'Guru penilai tidak ditemukan.');
        }

        $quota = (int)($request->input('quota') ?? 0);
        if ($quota < 0) {
            throw new HttpException(422, 'Kuota tidak boleh negatif.');
        }

        $this->tasmi->updateEvaluatorQuota($evaluatorId, $quota);
        $this->audit->log('update_tasmi_evaluator', 'tasmi_schedule_evaluators', $evaluatorId, [
            'schedule_id' => (int)$evaluator['schedule_id'],
            'quota' => $quota,
        ]);

        Response::redirect(
            '/admin/tasmi/jadwal/' . (int)$evaluator['schedule_id'] . '?success=' . urlencode('Kuota guru penilai diperbarui.')
        );
    }

    public function evaluatorDelete(Request $request, string $id): never
    {
        Auth::requireRole('admin', 'teacher');
        Csrf::verify($request->csrfToken());

        $evaluatorId = (int)$id;
        $evaluator = $this->tasmi->findEvaluator($evaluatorId);
        if ($evaluator === null) {
            throw new HttpException(404, 'Guru penilai tidak ditemukan.');
        }

        $count = $this->tasmi->evaluatorRegistrationCount($evaluatorId);
        $force = (string)($request->input('force') ?? '') === '1';
        if ($count > 0 && !$force) {
            throw new HttpException(
                422,
                'Guru penilai ini memiliki ' . $count . ' peserta. Hapus hanya dengan konfirmasi eksplisit.'
            );
        }

        $userIds = $count > 0 ? $this->tasmi->evaluatorRegistrantUserIds($evaluatorId) : [];
        if ($count > 0) {
            $this->tasmi->deleteRegistrationsForEvaluator($evaluatorId);
        }

        $this->tasmi->deleteEvaluator($evaluatorId);
        $this->audit->log('delete_tasmi_evaluator', 'tasmi_schedule_evaluators', $evaluatorId, [
            'schedule_id' => (int)$evaluator['schedule_id'],
            'registrations' => $count,
        ]);

        foreach ($userIds as $uid) {
            Notify::push(
                $uid,
                'tasmi_ujian',
                'Guru penilai ujian diubah',
                "Penugasan guru penilai untuk ujian tasmi' dibatalkan admin. Silakan daftar ulang pada jadwal yang tersedia.",
                '/student/tasmi#ujian'
            );
        }

        Response::redirect(
            '/admin/tasmi/jadwal/' . (int)$evaluator['schedule_id'] . '?success=' . urlencode('Guru penilai dihapus.')
        );
    }

    public function gradeRegistration(Request $request, string $id): never
    {
        $user = Auth::requireRole('admin', 'teacher');
        Csrf::verify($request->csrfToken());

        $regId = (int)$id;
        $registration = $this->tasmi->findRegistrationById($regId);
        if ($registration === null) {
            throw new HttpException(404, 'Pendaftaran ujian tidak ditemukan.');
        }
        $this->assertRegistrationInScope($user, $registration);

        if ((string)($registration['attendance'] ?? 'pending') === 'cancelled') {
            throw new HttpException(422, 'Peserta berstatus batal tidak dapat dinilai.');
        }

        /* Hasil yang sudah final hanya boleh diubah admin; guru tetap boleh
           memberi nilai pertama kali. */
        $isRegrade = (string)($registration['status'] ?? '') === 'graded';
        if ($isRegrade && (string)($user['role'] ?? '') !== 'admin') {
            throw new HttpException(403, 'Hasil yang sudah dinilai hanya dapat diubah oleh admin.');
        }

        $oldSnapshot = [
            'score' => $registration['score'] !== null ? round((float)$registration['score'], 2) : null,
            'attitude_score' => $registration['attitude_score'] !== null ? round((float)$registration['attitude_score'], 2) : null,
            'notes' => $registration['notes'] !== null ? trim((string)$registration['notes']) : null,
            'rubric' => [],
        ];
        foreach (TasmiRubric::columns() as $key => $column) {
            $oldSnapshot['rubric'][$key] = $registration[$column] !== null ? round((float)$registration[$column], 2) : null;
        }

        $scoreRaw = $request->input('score');
        $scoreInput = null;
        if ($scoreRaw !== null && $scoreRaw !== '') {
            if (!is_numeric($scoreRaw)) {
                throw new HttpException(422, 'Nilai angka harus berupa angka.');
            }
            $scoreInput = (float)$scoreRaw;
        }

        $rubric = [];
        foreach (TasmiRubric::ASPECTS as $key => $aspect) {
            $value = $request->input('rubric_' . $key);
            $rubric[$key] = ($value === null || $value === '') ? null : $value;
        }

        $filled = array_filter($rubric, static fn($value): bool => $value !== null);
        if ($filled !== [] && count($filled) < count(TasmiRubric::ASPECTS)) {
            throw new HttpException(422, 'Rubrik harus diisi lengkap: kelancaran, tajwid, makhraj, dan adab.');
        }

        if ($filled === []) {
            if ($scoreInput === null) {
                throw new HttpException(422, 'Nilai angka wajib diisi.');
            }
            $score = $scoreInput;
            $rubric = array_fill_keys(array_keys(TasmiRubric::ASPECTS), null);
        } else {
            $values = [];
            foreach ($rubric as $key => $value) {
                if (!is_numeric($value) || (float)$value < 0 || (float)$value > 100) {
                    throw new HttpException(422, 'Nilai rubrik ' . TasmiRubric::ASPECTS[$key]['label'] . ' harus berada di antara 0 dan 100.');
                }
                $values[$key] = (float)$value;
            }
            $score = (float)TasmiRubric::score($values);
            $rubric = $values;
        }

        if ($score < 0 || $score > 100) {
            throw new HttpException(422, 'Nilai angka harus berada di antara 0 dan 100.');
        }

        $attitude = $request->input('attitude_score');
        $attitude = ($attitude === null || $attitude === '') ? null : (float)$attitude;
        if ($attitude !== null && ($attitude < 0 || $attitude > 100)) {
            throw new HttpException(422, 'Nilai sikap harus berada di antara 0 dan 100.');
        }

        $notes = trim((string)($request->input('notes') ?? ''));
        $notes = $notes !== '' ? mb_substr($notes, 0, 2000) : null;
        $this->tasmi->gradeRegistration($regId, [
            'score' => $score,
            'attitude_score' => $attitude,
            'predicate' => Quran::predicate($score),
            'notes' => $notes,
            'graded_by' => (int)$user['id'],
            'rubric' => $rubric,
        ]);

        $newSnapshot = [
            'score' => round($score, 2),
            'attitude_score' => $attitude !== null ? round($attitude, 2) : null,
            'notes' => $notes,
            'rubric' => array_map(
                static fn($value): ?float => $value !== null && $value !== '' ? round((float)$value, 2) : null,
                array_merge(array_fill_keys(array_keys(TasmiRubric::ASPECTS), null), $rubric)
            ),
        ];
        $sameValue = static function ($a, $b): bool {
            if ($a === null || $b === null) {
                return $a === null && $b === null;
            }
            if (is_numeric($a) && is_numeric($b)) {
                return abs((float)$a - (float)$b) < 0.005;
            }

            return (string)$a === (string)$b;
        };
        $changed = !$sameValue($oldSnapshot['score'], $newSnapshot['score'])
            || !$sameValue($oldSnapshot['attitude_score'], $newSnapshot['attitude_score'])
            || !$sameValue($oldSnapshot['notes'], $newSnapshot['notes']);
        foreach ($oldSnapshot['rubric'] as $aspectKey => $oldValue) {
            if (!$sameValue($oldValue, $newSnapshot['rubric'][$aspectKey] ?? null)) {
                $changed = true;
                break;
            }
        }

        $this->audit->log(
            $isRegrade ? 'update_tasmi_registration' : 'grade_tasmi_registration',
            'tasmi_registrations',
            $regId,
            $isRegrade
                ? ['old' => $oldSnapshot, 'new' => $newSnapshot, 'changed' => $changed]
                : $newSnapshot
        );

        $studentUserId = (int)($registration['student_user_id'] ?? 0);
        $juz = (int)$registration['juz'];
        if (!$isRegrade) {
            Notify::push(
                $studentUserId,
                'tasmi_ujian',
                "Hasil ujian tasmi' keluar",
                "Hasil ujian tasmi' Juz " . $juz . ': nilai ' . number_format($score, 0, ',', '.')
                    . ($attitude !== null ? ', sikap ' . number_format($attitude, 0, ',', '.') : '') . '.',
                '/student/tasmi#ujian'
            );
        } elseif ($changed) {
            $oldScore = $oldSnapshot['score'];
            $scoreChange = $oldScore !== null
                ? number_format($oldScore, 0, ',', '.') . ' → ' . number_format($score, 0, ',', '.')
                : number_format($score, 0, ',', '.');
            Notify::push(
                $studentUserId,
                'tasmi_ujian',
                "Nilai ujian tasmi' diperbarui",
                "Nilai ujian tasmi' Juz " . $juz . ' diperbarui: ' . $scoreChange
                    . ($attitude !== null ? ', sikap ' . number_format($attitude, 0, ',', '.') : '') . '.',
                '/student/tasmi#ujian'
            );
        }

        $success = $isRegrade ? 'Hasil ujian tasmi diperbarui.' : 'Hasil ujian tasmi disimpan.';
        Response::redirect('/admin/tasmi/jadwal/' . (int)$registration['schedule_id'] . '?success=' . urlencode($success));
    }

    public function registrationAttendance(Request $request, string $id): never
    {
        $user = Auth::requireRole('admin', 'teacher');
        Csrf::verify($request->csrfToken());

        $regId = (int)$id;
        $registration = $this->tasmi->findRegistrationById($regId);
        if ($registration === null) {
            throw new HttpException(404, 'Pendaftaran ujian tidak ditemukan.');
        }
        $this->assertRegistrationInScope($user, $registration);

        $attendance = (string)($request->input('attendance') ?? '');
        if (!in_array($attendance, ['pending', 'present', 'absent', 'cancelled'], true)) {
            throw new HttpException(422, 'Status kehadiran tidak valid.');
        }

        $this->tasmi->markAttendance($regId, $attendance);
        $this->audit->log('mark_tasmi_attendance', 'tasmi_registrations', $regId, ['attendance' => $attendance]);

        Response::redirect('/admin/tasmi/jadwal/' . (int)$registration['schedule_id'] . '?success=' . urlencode('Kehadiran peserta diperbarui.'));
    }

    // -----------------------------------------------------------------
    // Laporan / rekap Tasmi'
    // -----------------------------------------------------------------

    public function report(Request $request): void
    {
        $user = Auth::requireRole('admin', 'teacher');

        $filters = $this->reportFilters($request);
        $scope = $this->scopeClassIds($user);
        if ($scope !== null) {
            $filters['class_ids'] = $scope;
        }
        $classes = $this->tasmi->classes();
        if ($scope !== null) {
            $classes = array_values(array_filter($classes, static fn (array $class): bool => in_array((int)$class['id'], $scope, true)));
        }
        $page = max(1, (int)$request->input('page', 1));

        Response::view('admin/tasmi/laporan', [
            'title' => 'Laporan Tasmi',
            'activeMenu' => 'tasmi_laporan',
            'pagination' => $this->tasmi->reportStudents($filters, $page, 25),
            'summary' => $this->tasmi->reportSummary($filters),
            'filters' => $filters,
            'classes' => $classes,
            'csrf' => Csrf::token(),
        ]);
    }

    public function reportExport(Request $request): never
    {
        $user = Auth::requireRole('admin', 'teacher');

        $filters = $this->reportFilters($request);
        $scope = $this->scopeClassIds($user);
        if ($scope !== null) {
            $filters['class_ids'] = $scope;
        }
        $rows = $this->tasmi->reportStudentsAll($filters);

        $handle = fopen('php://temp', 'r+');
        fputcsv($handle, [
            'Kelas', 'NIS', 'Nama', 'Setoran Terverifikasi', 'Menunggu', 'Ditolak',
            'Juz Tercatat', 'Rata-rata Setoran', 'Ujian Dinilai', 'Hadir', 'Tidak Hadir', 'Rata-rata Nilai Ujian', 'Rata-rata Sikap',
        ]);
        foreach ($rows as $row) {
            fputcsv($handle, [
                (string)($row['class_name'] ?? '-'),
                (string)$row['student_number'],
                (string)$row['student_name'],
                (int)$row['verified_setoran'],
                (int)$row['pending_setoran'],
                (int)$row['rejected_setoran'],
                (int)$row['juz_count'],
                $row['avg_setoran_score'] ?? '',
                (int)$row['graded_exams'],
                (int)($row['present_exams'] ?? 0),
                (int)($row['absent_exams'] ?? 0),
                $row['avg_exam_score'] ?? '',
                $row['avg_attitude_score'] ?? '',
            ]);
        }
        rewind($handle);
        $csv = (string)stream_get_contents($handle);
        fclose($handle);

        $this->audit->log('export_tasmi_report', 'tasmi_records', 0, ['class_id' => $filters['class_id']]);

        Response::download('laporan-tasmi-' . date('Ymd-His') . '.csv', "\xEF\xBB\xBF" . $csv);
    }

    /**
     * @return array{class_id:int|null, from:string, to:string}
     */
    private function reportFilters(Request $request): array
    {
        $filters = [
            'class_id' => $request->input('class_id') !== null && $request->input('class_id') !== ''
                ? (int)$request->input('class_id')
                : null,
            'from' => (string)($request->input('from') ?? ''),
            'to' => (string)($request->input('to') ?? ''),
        ];
        if ($filters['from'] !== '' && $filters['to'] !== '' && $filters['from'] > $filters['to']) {
            [$filters['from'], $filters['to']] = [$filters['to'], $filters['from']];
        }

        return $filters;
    }

    // -----------------------------------------------------------------
    // Validasi bersama
    // -----------------------------------------------------------------

    /**
     * @return array{student_id:int, schedule_id:?int, type:string, surah_number:int, surah_name:string, ayah_start:int, ayah_end:int, juz:int, score:?float, notes:?string, submitted_at:string}
     */
    private function recordPayload(Request $request): array
    {
        $studentId = (int)($request->input('student_id') ?? 0);
        $student = $this->tasmi->findStudent($studentId);
        if ($student === null || (int)($student['is_active'] ?? 0) !== 1) {
            throw new HttpException(422, 'Siswa tidak ditemukan atau sudah tidak aktif.');
        }

        $type = (string)($request->input('type') ?? 'setoran');
        if (!in_array($type, self::TYPES, true)) {
            throw new HttpException(422, 'Jenis setoran tidak valid.');
        }

        $surahNumber = (int)($request->input('surah_number') ?? 0);
        $ayahStart = (int)($request->input('ayah_start') ?? 0);
        $ayahEnd = (int)($request->input('ayah_end') ?? 0);
        $surah = Quran::surah($surahNumber);
        if ($surah === null) {
            throw new HttpException(422, 'Surah tidak valid.');
        }
        if (!Quran::isValidPosition($surahNumber, $ayahStart) || !Quran::isValidPosition($surahNumber, $ayahEnd)) {
            throw new HttpException(422, 'Rentang ayat tidak valid untuk surah yang dipilih.');
        }
        if ($ayahStart > $ayahEnd) {
            throw new HttpException(422, 'Ayat awal tidak boleh lebih besar dari ayat akhir.');
        }

        $score = $this->score($request->input('score'));
        $submittedAt = $this->validDate((string)($request->input('submitted_at') ?? ''));
        if ($submittedAt === null) {
            throw new HttpException(422, 'Tanggal setoran tidak valid.');
        }
        if ($submittedAt > date('Y-m-d')) {
            throw new HttpException(422, 'Tanggal setoran tidak boleh di masa depan.');
        }

        $scheduleId = null;
        if (!empty($request->input('schedule_id'))) {
            $scheduleId = (int)$request->input('schedule_id');
            if ($this->tasmi->findSchedule($scheduleId) === null) {
                throw new HttpException(422, 'Jadwal tasmi tidak ditemukan.');
            }
        }

        $notes = trim((string)($request->input('notes') ?? ''));

        return [
            'student_id' => $studentId,
            'schedule_id' => $scheduleId,
            'type' => $type,
            'surah_number' => $surahNumber,
            'surah_name' => $surah['name'],
            'ayah_start' => $ayahStart,
            'ayah_end' => $ayahEnd,
            'juz' => (int)Quran::juzFor($surahNumber, $ayahStart),
            'score' => $score,
            'notes' => $notes !== '' ? mb_substr($notes, 0, 2000) : null,
            'submitted_at' => $submittedAt,
        ];
    }

    /**
     * @return array{title:string, type:string, scheduled_at:string, location:?string, class_id:?int, examiner_teacher_id:?int, is_public:int, status:string, notes:?string}
     */
    private function schedulePayload(Request $request): array
    {
        $title = trim((string)($request->input('title') ?? ''));
        if ($title === '' || mb_strlen($title) > 160) {
            throw new HttpException(422, 'Judul jadwal wajib diisi dan maksimal 160 karakter.');
        }

        $type = (string)($request->input('type') ?? 'tasmi');
        if (!in_array($type, ['tasmi', 'ujian'], true)) {
            throw new HttpException(422, 'Jenis jadwal tidak valid.');
        }

        $rawDate = trim((string)($request->input('scheduled_at') ?? ''));
        $date = \DateTime::createFromFormat('Y-m-d\TH:i', $rawDate)
            ?: \DateTime::createFromFormat('Y-m-d H:i:s', $rawDate)
            ?: \DateTime::createFromFormat('Y-m-d H:i', $rawDate);
        if (!$date) {
            throw new HttpException(422, 'Tanggal dan waktu jadwal tidak valid.');
        }

        $status = (string)($request->input('status') ?? 'draft');
        if (!in_array($status, self::SCHEDULE_STATUSES, true)) {
            throw new HttpException(422, 'Status jadwal tidak valid.');
        }

        $classId = (int)($request->input('class_id') ?? 0);
        if ($classId > 0 && !$this->classExists($classId)) {
            throw new HttpException(422, 'Kelas tidak ditemukan.');
        }

        $examinerId = (int)($request->input('examiner_teacher_id') ?? 0);
        if ($examinerId > 0 && !$this->teacherExists($examinerId)) {
            throw new HttpException(422, 'Guru penilai tidak ditemukan.');
        }

        $location = trim((string)($request->input('location') ?? ''));
        $notes = trim((string)($request->input('notes') ?? ''));

        return [
            'title' => $title,
            'type' => $type,
            'scheduled_at' => $date->format('Y-m-d H:i:s'),
            'location' => $location !== '' ? mb_substr($location, 0, 160) : null,
            'class_id' => $classId > 0 ? $classId : null,
            'examiner_teacher_id' => $examinerId > 0 ? $examinerId : null,
            'is_public' => $request->input('is_public') ? 1 : 0,
            'status' => $status,
            'notes' => $notes !== '' ? mb_substr($notes, 0, 2000) : null,
        ];
    }

    /**
     * Baris guru penilai dari form jadwal: evaluators[i][teacher_id] & [quota].
     *
     * @return array<int, int> teacher_id => quota
     */
    private function evaluatorInputs(Request $request): array
    {
        $rows = $request->input('evaluators');
        if (!is_array($rows)) {
            return [];
        }

        $evaluators = [];
        foreach ($rows as $row) {
            if (!is_array($row)) {
                continue;
            }
            $teacherId = (int)($row['teacher_id'] ?? 0);
            if ($teacherId <= 0) {
                continue;
            }
            if (!$this->teacherExists($teacherId)) {
                throw new HttpException(422, 'Guru penilai tidak ditemukan.');
            }
            $quota = (int)($row['quota'] ?? 0);
            if ($quota < 0) {
                throw new HttpException(422, 'Kuota guru penilai tidak boleh negatif.');
            }
            $evaluators[$teacherId] = $quota;
        }

        return $evaluators;
    }

    /** @param array<string, mixed> $user @param array<string, mixed> $record */
    private function assertCanManage(array $user, array $record): void
    {
        if ((string)($user['role'] ?? '') === 'admin') {
            return;
        }

        if ((int)($record['created_by'] ?? 0) !== (int)($user['id'] ?? 0)) {
            throw new HttpException(403, 'Anda hanya dapat mengubah atau menghapus catatan tasmi yang Anda buat sendiri.');
        }
    }

    private function score(mixed $value): float
    {
        if ($value === null || $value === '') {
            throw new HttpException(422, 'Nilai setoran wajib diisi.');
        }
        if (!is_numeric($value)) {
            throw new HttpException(422, 'Nilai setoran harus berupa angka.');
        }
        $score = (float)$value;
        if ($score < 0 || $score > 100) {
            throw new HttpException(422, 'Nilai setoran harus berada di antara 0 dan 100.');
        }

        return $score;
    }

    private function validDate(string $value): ?string
    {
        $value = trim($value);
        if ($value === '') {
            return date('Y-m-d');
        }
        $date = \DateTime::createFromFormat('Y-m-d', $value);
        if (!$date || $date->format('Y-m-d') !== $value) {
            return null;
        }

        return $value;
    }

    private function classExists(int $id): bool
    {
        return $this->tasmi->classExists($id);
    }

    private function teacherExists(int $id): bool
    {
        return $this->tasmi->teacherExists($id);
    }

    /**
     * Batas kelas yang boleh diakses. null = tanpa batas.
     * Guru dibatasi ke kelas homeroom-nya; bila belum punya kelas homeroom,
     * tidak dibatasi agar tidak mengunci akses (dapat diatur lewat admin).
     *
     * @param array<string,mixed> $user
     * @return array<int,int>|null
     */
    private function scopeClassIds(array $user): ?array
    {
        if ((string)($user['role'] ?? '') === 'admin') {
            return null;
        }
        $teacherId = $this->tasmi->findTeacherIdByUserId((int)($user['id'] ?? 0));
        if ($teacherId === null) {
            return null;
        }
        $classIds = $this->tasmi->homeroomClassIds($teacherId);

        return $classIds === [] ? null : $classIds;
    }

    /** @param array<string,mixed> $user @param array<string,mixed> $record */
    private function assertRecordInScope(array $user, array $record): void
    {
        $scope = $this->scopeClassIds($user);
        if ($scope !== null && !in_array((int)($record['class_id'] ?? 0), $scope, true)) {
            throw new HttpException(403, 'Anda hanya dapat mengelola setoran kelas yang Anda ampu.');
        }
    }

    /** @param array<string,mixed> $user @param array<string,mixed> $registration */
    private function assertRegistrationInScope(array $user, array $registration): void
    {
        if ((string)($user['role'] ?? '') === 'admin') {
            return;
        }
        // Guru penilai yang ditugaskan pada peserta ini boleh menilai walau
        // bukan wali kelasnya.
        if ((int)($registration['evaluator_user_id'] ?? 0) === (int)($user['id'] ?? 0)) {
            return;
        }

        $scope = $this->scopeClassIds($user);
        if ($scope !== null && !in_array((int)($registration['class_id'] ?? 0), $scope, true)) {
            throw new HttpException(403, 'Anda hanya dapat menilai peserta ujian kelas yang Anda ampu.');
        }
    }
}
