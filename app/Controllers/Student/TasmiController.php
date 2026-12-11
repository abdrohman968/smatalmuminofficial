<?php

declare(strict_types=1);

namespace App\Controllers\Student;

use App\Core\Auth;
use App\Core\Csrf;
use App\Core\HttpException;
use App\Core\Request;
use App\Core\Response;
use App\Repositories\TasmiRepository;
use App\Support\Quran;

/**
 * Portal Tasmi' untuk siswa: melihat progres dan mengajukan setoran mandiri.
 * Setoran siswa berstatus pending sampai diverifikasi guru.
 */
final class TasmiController
{
    public function __construct(private TasmiRepository $tasmi) {}

    public function index(Request $request): void
    {
        $user = Auth::requireRole('student');
        $student = $this->student($user);

        $classId = isset($student['class_id']) && $student['class_id'] !== null ? (int)$student['class_id'] : null;
        $examSchedules = $this->tasmi->examSchedulesForStudent($classId, 10);
        $registrations = $this->tasmi->registrationsForStudent((int)$student['id']);

        $registrationBySchedule = [];
        foreach ($registrations as $reg) {
            $registrationBySchedule[(int)$reg['schedule_id']] = $reg;
        }

        $now = time();
        $selectable = [];
        foreach ($examSchedules as $scheduleRow) {
            $scheduleId = (int)$scheduleRow['id'];
            $days = [];
            foreach ($this->tasmi->examSlots($scheduleId) as $slot) {
                $slotTs = strtotime((string)$slot['scheduled_at']);
                if ($slotTs === false || $slotTs < $now) {
                    continue;
                }
                $quota = (int)$slot['quota'];
                $registered = (int)$slot['registered'];
                $days[] = [
                    'id' => (int)$slot['id'],
                    'scheduled_at' => (string)$slot['scheduled_at'],
                    'location' => $slot['location'] ?? null,
                    'remaining' => $quota > 0 ? max(0, $quota - $registered) : null,
                ];
            }
            if ($days === []) {
                // Jadwal terbit tanpa hari khusus: tanggal jadwal menjadi hari default.
                $schTs = strtotime((string)$scheduleRow['scheduled_at']);
                if ($schTs !== false && $schTs >= $now) {
                    $days[] = [
                        'id' => 0,
                        'scheduled_at' => (string)$scheduleRow['scheduled_at'],
                        'location' => $scheduleRow['location'] ?? null,
                        'remaining' => null,
                    ];
                }
            }

            $registration = $registrationBySchedule[$scheduleId] ?? null;
            if ($days === [] && $registration === null) {
                continue;
            }

            $evaluatorRows = [];
            foreach ($this->tasmi->scheduleEvaluators($scheduleId) as $ev) {
                $evQuota = (int)$ev['quota'];
                $evFilled = (int)$ev['registered'];
                $evaluatorRows[] = [
                    'id' => (int)$ev['id'],
                    'teacher_name' => (string)$ev['teacher_name'],
                    'quota' => $evQuota,
                    'filled' => $evFilled,
                    'remaining' => $evQuota > 0 ? max(0, $evQuota - $evFilled) : null,
                ];
            }
            $hasOpenEvaluator = $evaluatorRows === [];
            foreach ($evaluatorRows as $evRow) {
                if ($evRow['remaining'] === null || $evRow['remaining'] > 0) {
                    $hasOpenEvaluator = true;
                    break;
                }
            }

            $hasOpenSlot = false;
            foreach ($days as $day) {
                if ($day['remaining'] === null || $day['remaining'] > 0) {
                    $hasOpenSlot = true;
                    break;
                }
            }

            $scheduleRow['days'] = $days;
            $scheduleRow['evaluators'] = $evaluatorRows;
            $scheduleRow['has_open_slot'] = $hasOpenSlot && $hasOpenEvaluator;
            $scheduleRow['registration'] = $registration;
            $selectable[] = $scheduleRow;
        }
        $examSchedules = $selectable;

        Response::view('student/tasmi', [
            'title' => 'Tasmi Saya',
            'activeMenu' => 'tasmi',
            'student' => $student,
            'summary' => $this->tasmi->summaryForStudent((int)$student['id']),
            'juzProgress' => $this->tasmi->juzProgressForStudent((int)$student['id']),
            'records' => $this->tasmi->recentForStudent((int)$student['id'], 50),
            'surahs' => Quran::surahs(),
            'examSchedules' => $examSchedules,
            'registrations' => $registrations,
            'csrf' => Csrf::token(),
        ]);
    }

    public function store(Request $request): never
    {
        $user = Auth::requireRole('student');
        $student = $this->student($user);
        Csrf::verify($request->csrfToken());

        $type = (string)($request->input('type') ?? 'setoran');
        if (!in_array($type, ['setoran', 'murojaah'], true)) {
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

        $submittedAt = trim((string)($request->input('submitted_at') ?? ''));
        if ($submittedAt === '') {
            $submittedAt = date('Y-m-d');
        }
        $date = \DateTime::createFromFormat('Y-m-d', $submittedAt);
        if (!$date || $date->format('Y-m-d') !== $submittedAt) {
            throw new HttpException(422, 'Tanggal setoran tidak valid.');
        }
        if ($submittedAt > date('Y-m-d')) {
            throw new HttpException(422, 'Tanggal setoran tidak boleh di masa depan.');
        }

        $notes = trim((string)($request->input('notes') ?? ''));

        $id = $this->tasmi->createRecord([
            'student_id' => (int)$student['id'],
            'schedule_id' => null,
            'teacher_id' => null,
            'created_by' => (int)$user['id'],
            'source' => 'siswa',
            'type' => $type,
            'surah_number' => $surahNumber,
            'surah_name' => $surah['name'],
            'ayah_start' => $ayahStart,
            'ayah_end' => $ayahEnd,
            'juz' => (int)Quran::juzFor($surahNumber, $ayahStart),
            'score' => null,
            'predicate' => null,
            'notes' => $notes !== '' ? mb_substr($notes, 0, 2000) : null,
            'status' => 'pending',
            'submitted_at' => $date->format('Y-m-d'),
        ]);

        Response::redirect('/student/tasmi?success=' . urlencode(
            'Setoran #' . $id . ' dikirim dan menunggu verifikasi guru.'
        ) . '#riwayat');
    }

    public function delete(Request $request, string $id): never
    {
        $user = Auth::requireRole('student');
        $student = $this->student($user);
        Csrf::verify($request->csrfToken());

        $record = $this->tasmi->findRecord((int)$id);
        if ($record === null || (int)$record['student_id'] !== (int)$student['id']) {
            throw new HttpException(404, 'Setoran tasmi tidak ditemukan.');
        }
        if ((string)$record['status'] !== 'pending') {
            throw new HttpException(422, 'Setoran yang sudah diverifikasi tidak dapat dibatalkan.');
        }

        $this->tasmi->deleteRecord((int)$id);
        Response::redirect('/student/tasmi?success=' . urlencode('Pengajuan setoran dibatalkan.') . '#riwayat');
    }

    public function examRegister(Request $request): never
    {
        $user = Auth::requireRole('student');
        $student = $this->student($user);
        Csrf::verify($request->csrfToken());

        $scheduleId = (int)($request->input('schedule_id') ?? 0);
        $slotId = (int)($request->input('slot_id') ?? 0);
        $evaluatorId = (int)($request->input('evaluator_id') ?? 0);
        $juz = (int)($request->input('juz') ?? 0);

        $schedule = $this->tasmi->findSchedule($scheduleId);
        if ($schedule === null || (string)$schedule['status'] !== 'published' || (string)$schedule['type'] !== 'ujian') {
            throw new HttpException(422, 'Jadwal ujian tidak tersedia untuk didaftarkan.');
        }

        $classId = isset($student['class_id']) && $student['class_id'] !== null ? (int)$student['class_id'] : null;
        $scheduleClass = $schedule['class_id'] !== null ? (int)$schedule['class_id'] : null;
        if ($scheduleClass !== null && $scheduleClass !== $classId) {
            throw new HttpException(403, 'Jadwal ujian ini bukan untuk kelas Anda.');
        }

        if ($juz < 1 || $juz > 30) {
            throw new HttpException(422, 'Pilih juz antara 1 dan 30.');
        }

        if ($evaluatorId <= 0 && $this->tasmi->scheduleEvaluators($scheduleId) !== []) {
            throw new HttpException(422, 'Pilih guru penilai yang tersedia.');
        }

        try {
            $this->tasmi->registerStudent([
                'schedule_id' => $scheduleId,
                'slot_id' => $slotId,
                'evaluator_id' => $evaluatorId,
                'student_id' => (int)$student['id'],
                'juz' => $juz,
            ]);
        } catch (\RuntimeException $e) {
            throw new HttpException(422, $e->getMessage());
        }

        Response::redirect('/student/tasmi?success=' . urlencode('Pendaftaran ujian tasmi berhasil (Juz ' . $juz . ').') . '#ujian');
    }

    public function examCancel(Request $request, string $id): never
    {
        $user = Auth::requireRole('student');
        $student = $this->student($user);
        Csrf::verify($request->csrfToken());

        $ok = $this->tasmi->cancelRegistration((int)$id, (int)$student['id']);
        if (!$ok) {
            throw new HttpException(422, 'Pendaftaran tidak dapat dibatalkan karena sudah dinilai atau tidak ditemukan.');
        }

        Response::redirect('/student/tasmi?success=' . urlencode('Pendaftaran ujian dibatalkan.') . '#ujian');
    }

    /** @param array<string, mixed> $user */
    private function student(array $user): array
    {
        $student = $this->tasmi->findStudentByUserId((int)$user['id']);
        if ($student === null) {
            throw new HttpException(403, 'Akun Anda belum terhubung dengan data siswa.');
        }

        return $student;
    }
}
