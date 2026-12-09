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

        Response::view('student/tasmi', [
            'title' => 'Tasmi Saya',
            'activeMenu' => 'tasmi',
            'student' => $student,
            'summary' => $this->tasmi->summaryForStudent((int)$student['id']),
            'juzProgress' => $this->tasmi->juzProgressForStudent((int)$student['id']),
            'records' => $this->tasmi->recentForStudent((int)$student['id'], 50),
            'surahs' => Quran::surahs(),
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
        ));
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
        Response::redirect('/student/tasmi?success=' . urlencode('Pengajuan setoran dibatalkan.'));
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
