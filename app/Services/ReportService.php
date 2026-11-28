<?php

declare(strict_types=1);

namespace App\Services;

use PDO;
use Dompdf\Dompdf;
use Dompdf\Options;
use App\Core\DisplayTime;
use App\Core\HttpException;

final class ReportService
{
    public function __construct(private PDO $db) {}

    public function getExamRecapData(int $examId, ?int $classId = null): array
    {
        $examStmt = $this->db->prepare(
            "SELECT e.*, sub.name AS subject_name, sub.code AS subject_code,
                    u.full_name AS creator_name
             FROM exams e
             JOIN subjects sub ON sub.id = e.subject_id
             JOIN users u ON u.id = e.created_by
             WHERE e.id = ?"
        );
        $examStmt->execute([$examId]);
        $exam = $examStmt->fetch(PDO::FETCH_ASSOC);

        if (!$exam) {
            throw new HttpException(404, 'Ujian tidak ditemukan.');
        }

        $where = ['e.id = ?'];
        $params = [$examId];

        if ($classId !== null && $classId > 0) {
            $where[] = 'c.id = ?';
            $params[] = $classId;
        }

        $whereClause = 'WHERE ' . implode(' AND ', $where);

        $sql = "SELECT s.id AS session_id, s.status AS session_status, s.started_at, s.submitted_at,
                       s.score, s.max_score, s.correct_count, s.answered_count, s.warning_count, s.flagged_for_review,
                       u.full_name AS student_name, st.student_number, st.nisn,
                       c.name AS class_name, c.id AS class_id
                FROM exam_sessions s
                JOIN exams e ON e.id = s.exam_id
                JOIN students st ON st.id = s.student_id
                JOIN users u ON u.id = st.user_id
                LEFT JOIN classes c ON c.id = st.class_id
                {$whereClause}
                ORDER BY c.name ASC, u.full_name ASC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Compute summary metrics (Highest, Lowest, Average, Pass rate)
        $scores = array_filter(array_column($rows, 'score'), fn($s) => $s !== null);
        $scoreValues = array_map('floatval', $scores);

        $summary = [
            'total_students' => count($rows),
            'submitted_count' => count(array_filter($rows, fn($r) => in_array($r['session_status'], ['submitted', 'expired'], true))),
            'highest_score' => !empty($scoreValues) ? max($scoreValues) : 0.0,
            'lowest_score' => !empty($scoreValues) ? min($scoreValues) : 0.0,
            'average_score' => !empty($scoreValues) ? round(array_sum($scoreValues) / count($scoreValues), 2) : 0.0,
        ];

        return [
            'exam' => $exam,
            'students' => $rows,
            'summary' => $summary,
        ];
    }

    public function examResultsHtml(int $examId, ?int $classId = null): string
    {
        $data = $this->getExamRecapData($examId, $classId);
        $exam = $data['exam'];
        $students = $data['students'];
        $summary = $data['summary'];

        // Get school settings
        $settingsStmt = $this->db->query("SELECT setting_key, setting_value FROM school_settings");
        $settings = [];
        while ($row = $settingsStmt->fetch(PDO::FETCH_ASSOC)) {
            $settings[$row['setting_key']] = $row['setting_value'];
        }

        $schoolName = htmlspecialchars($settings['school_name'] ?? "SMA Terpadu Al-Mu'min", ENT_QUOTES, 'UTF-8');
        $examTitle = htmlspecialchars($exam['title'], ENT_QUOTES, 'UTF-8');
        $subjectName = htmlspecialchars($exam['subject_code'] . ' - ' . $exam['subject_name'], ENT_QUOTES, 'UTF-8');
        $printDate = DisplayTime::nowJakarta() . ' Asia/Jakarta';

        $tableRows = '';
        foreach ($students as $idx => $r) {
            $num = $idx + 1;
            $nis = htmlspecialchars($r['student_number'], ENT_QUOTES, 'UTF-8');
            $name = htmlspecialchars($r['student_name'], ENT_QUOTES, 'UTF-8');
            $className = htmlspecialchars((string)($r['class_name'] ?? '-'), ENT_QUOTES, 'UTF-8');
            $status = htmlspecialchars(ucfirst($r['session_status']), ENT_QUOTES, 'UTF-8');
            $scoreText = ($r['score'] !== null) ? number_format((float)$r['score'], 1) : '-';
            $maxScoreText = ($r['max_score'] !== null) ? number_format((float)$r['max_score'], 1) : '-';
            $correctText = ($r['correct_count'] !== null) ? (int)$r['correct_count'] : '-';

            $tableRows .= "
            <tr>
                <td style='text-align:center;'>{$num}</td>
                <td>{$nis}</td>
                <td><strong>{$name}</strong></td>
                <td>{$className}</td>
                <td style='text-align:center;'>{$status}</td>
                <td style='text-align:center;'>{$correctText}</td>
                <td style='text-align:right;'><strong>{$scoreText}</strong> / {$maxScoreText}</td>
            </tr>";
        }

        if (empty($students)) {
            $tableRows = "<tr><td colspan='7' style='text-align:center; padding:15px; color:#666;'>Belum ada data nilai ujian peserta.</td></tr>";
        }

        return "
        <!doctype html>
        <html lang='id'>
        <head>
            <meta charset='utf-8'>
            <title>Laporan Hasil Ujian - {$examTitle}</title>
            <style>
                body { font-family: DejaVu Sans, sans-serif; font-size: 9pt; color: #17212B; margin: 0; padding: 0; }
                .kop { text-align: center; border-bottom: 2px solid #174B38; padding-bottom: 8px; margin-bottom: 12px; }
                .kop h2 { font-size: 14pt; margin: 0 0 4px 0; color: #174B38; text-transform: uppercase; font-weight: bold; }
                .kop p { font-size: 8.5pt; margin: 0; color: #555; }
                .header-info { margin-bottom: 15px; }
                .header-info table { width: 100%; font-size: 8.5pt; }
                .header-info td { padding: 2px 4px; vertical-align: top; }
                .stats-box { width: 100%; border: 1px solid #E5E9EC; background: #F7F9FA; margin-bottom: 15px; font-size: 8.5pt; }
                .stats-box td { padding: 6px 10px; }
                table.data { width: 100%; border-collapse: collapse; font-size: 8pt; }
                table.data th, table.data td { border: 1px solid #D1D5DB; padding: 5px 6px; }
                table.data th { background: #174B38; color: #ffffff; text-align: left; font-weight: bold; }
                table.data tr:nth-child(even) { background: #F9FAFB; }
                .footer { margin-top: 20px; font-size: 8pt; display: flex; justify-content: space-between; }
                .signature-area { width: 220px; text-align: center; margin-left: auto; margin-top: 15px; font-size: 8.5pt; }
                .sign-line { border-bottom: 1px solid #000; height: 50px; margin-bottom: 4px; }
            </style>
        </head>
        <body>
            <div class='kop'>
                <h2>{$schoolName}</h2>
                <p>Laporan Resmi Rekapitulasi Penilaian Computer-Based Test (CBT)</p>
            </div>

            <div class='header-info'>
                <table>
                    <tr>
                        <td style='width:15%; font-weight:bold;'>Nama Ujian</td>
                        <td style='width:45%;'>: {$examTitle}</td>
                        <td style='width:18%; font-weight:bold;'>Tanggal Cetak</td>
                        <td style='width:22%;'>: {$printDate}</td>
                    </tr>
                    <tr>
                        <td style='font-weight:bold;'>Mata Pelajaran</td>
                        <td>: {$subjectName}</td>
                        <td style='font-weight:bold;'>Durasi Ujian</td>
                        <td>: {$exam['duration_minutes']} Menit</td>
                    </tr>
                </table>
            </div>

            <table class='stats-box'>
                <tr>
                    <td>Total Peserta: <strong>{$summary['total_students']}</strong></td>
                    <td>Selesai Dikirim: <strong>{$summary['submitted_count']}</strong></td>
                    <td>Nilai Tertinggi: <strong>{$summary['highest_score']}</strong></td>
                    <td>Nilai Terendah: <strong>{$summary['lowest_score']}</strong></td>
                    <td>Nilai Rata-rata: <strong>{$summary['average_score']}</strong></td>
                </tr>
            </table>

            <table class='data'>
                <thead>
                    <tr>
                        <th style='width:30px; text-align:center;'>No</th>
                        <th style='width:80px;'>NIS</th>
                        <th>Nama Siswa</th>
                        <th style='width:90px;'>Kelas</th>
                        <th style='width:70px; text-align:center;'>Status</th>
                        <th style='width:50px; text-align:center;'>Benar</th>
                        <th style='width:90px; text-align:right;'>Perolehan Nilai</th>
                    </tr>
                </thead>
                <tbody>
                    {$tableRows}
                </tbody>
            </table>

            <div class='signature-area'>
                <p>Mengetahui,<br>Pengawas / Guru Pengampu,</p>
                <div class='sign-line'></div>
                <p><strong>{$exam['creator_name']}</strong></p>
            </div>
        </body>
        </html>";
    }

    public function renderExamPdf(int $examId, ?int $classId = null): string
    {
        $options = new Options();
        $options->set('isRemoteEnabled', false);
        $options->set('defaultFont', 'DejaVu Sans');
        $pdf = new Dompdf($options);
        $pdf->loadHtml($this->examResultsHtml($examId, $classId), 'UTF-8');
        $pdf->setPaper('A4', 'portrait');
        $pdf->render();
        return $pdf->output();
    }

    /** PDF multi-halaman: satu halaman hasil untuk tiap siswa. */
    public function renderStudentsPdf(int $examId, ?int $classId = null): string
    {
        $data = $this->getExamRecapData($examId, $classId);
        $exam = $data['exam'];
        $students = array_values(array_filter(
            $data['students'],
            static fn (array $r): bool => in_array($r['session_status'], ['submitted', 'expired'], true)
        ));

        $settingsStmt = $this->db->query('SELECT setting_key, setting_value FROM school_settings');
        $settings = [];
        while ($row = $settingsStmt->fetch(PDO::FETCH_ASSOC)) {
            $settings[$row['setting_key']] = $row['setting_value'];
        }
        $schoolName = htmlspecialchars($settings['school_name'] ?? "SMA Terpadu Al-Mu'min", ENT_QUOTES, 'UTF-8');
        $examTitle = htmlspecialchars($exam['title'], ENT_QUOTES, 'UTF-8');
        $subjectName = htmlspecialchars($exam['subject_code'] . ' - ' . $exam['subject_name'], ENT_QUOTES, 'UTF-8');

        if ($students === []) {
            throw new HttpException(409, 'Belum ada peserta yang menyelesaikan ujian ini.');
        }

        $pages = '';
        foreach ($students as $idx => $r) {
            $nis = htmlspecialchars($r['student_number'], ENT_QUOTES, 'UTF-8');
            $name = htmlspecialchars($r['student_name'], ENT_QUOTES, 'UTF-8');
            $className = htmlspecialchars((string)($r['class_name'] ?? '-'), ENT_QUOTES, 'UTF-8');
            $status = $r['session_status'] === 'submitted' ? 'Dikirim Siswa' : 'Waktu Habis';
            $scoreText = $r['score'] !== null ? number_format((float)$r['score'], 1) : '-';
            $maxScoreText = $r['max_score'] !== null ? number_format((float)$r['max_score'], 1) : '-';
            $correctText = $r['correct_count'] !== null ? (int)$r['correct_count'] : '-';
            $answeredText = $r['answered_count'] !== null ? (int)$r['answered_count'] : '-';
            $finishAt = $r['submitted_at'] !== null
                ? DisplayTime::jakarta((string)$r['submitted_at'])
                : ($r['started_at'] !== null ? DisplayTime::jakarta((string)$r['started_at']) . ' (mulai)' : '-');

            $pages .= "
            <div class='page" . ($idx < count($students) - 1 ? " page-break" : "") . "'>
                <div class='kop'>
                    <h2>{$schoolName}</h2>
                    <p>Laporan Hasil Ujian Per Siswa</p>
                </div>
                <div class='header-info'>
                    <table>
                        <tr>
                            <td style='width:18%; font-weight:bold;'>Nama Siswa</td>
                            <td>: <strong>{$name}</strong></td>
                            <td style='width:18%; font-weight:bold;'>Kelas</td>
                            <td>: {$className}</td>
                        </tr>
                        <tr>
                            <td style='font-weight:bold;'>NIS</td>
                            <td>: {$nis}</td>
                            <td style='font-weight:bold;'>Waktu Selesai</td>
                            <td>: {$finishAt}</td>
                        </tr>
                    </table>
                </div>
                <div class='header-info'>
                    <table>
                        <tr>
                            <td style='width:18%; font-weight:bold;'>Nama Ujian</td>
                            <td colspan='3'>: {$examTitle}</td>
                        </tr>
                        <tr>
                            <td style='font-weight:bold;'>Mata Pelajaran</td>
                            <td colspan='3'>: {$subjectName}</td>
                        </tr>
                    </table>
                </div>
                <table class='data'>
                    <thead>
                        <tr>
                            <th style='width:45%;'>Keterangan</th>
                            <th>Nilai</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr><td>Status Pengerjaan</td><td>{$status}</td></tr>
                        <tr><td>Jumlah Jawaban Terisi</td><td>{$answeredText}</td></tr>
                        <tr><td>Jumlah Jawaban Benar</td><td>{$correctText}</td></tr>
                        <tr><td><strong>Nilai Akhir</strong></td><td><strong>{$scoreText}</strong> / {$maxScoreText}</td></tr>
                    </tbody>
                </table>
                <div class='signature-area'>
                    <p>Mengetahui,<br>Pengawas / Guru Pengampu,</p>
                    <div class='sign-line'></div>
                    <p><strong>" . htmlspecialchars($exam['creator_name'], ENT_QUOTES, 'UTF-8') . "</strong></p>
                </div>
            </div>";
        }

        $html = "
        <!doctype html>
        <html lang='id'>
        <head>
            <meta charset='utf-8'>
            <title>Hasil Per Siswa - {$examTitle}</title>
            <style>
                body { font-family: DejaVu Sans, sans-serif; font-size: 9pt; color: #17212B; margin: 0; padding: 0; }
                .page-break { page-break-after: always; }
                .kop { text-align: center; border-bottom: 2px solid #174B38; padding-bottom: 8px; margin-bottom: 12px; }
                .kop h2 { font-size: 14pt; margin: 0 0 4px 0; color: #174B38; text-transform: uppercase; font-weight: bold; }
                .kop p { font-size: 8.5pt; margin: 0; color: #555; }
                .header-info { margin-bottom: 12px; }
                .header-info table { width: 100%; font-size: 8.5pt; }
                .header-info td { padding: 2px 4px; vertical-align: top; }
                table.data { width: 100%; border-collapse: collapse; font-size: 9pt; }
                table.data th, table.data td { border: 1px solid #D1D5DB; padding: 6px 8px; }
                table.data th { background: #174B38; color: #ffffff; text-align: left; font-weight: bold; }
                .signature-area { width: 220px; text-align: center; margin-left: auto; margin-top: 30px; font-size: 8.5pt; }
                .sign-line { border-bottom: 1px solid #000; height: 50px; margin-bottom: 4px; }
            </style>
        </head>
        <body>{$pages}</body>
        </html>";

        $options = new Options();
        $options->set('isRemoteEnabled', false);
        $options->set('defaultFont', 'DejaVu Sans');
        $pdf = new Dompdf($options);
        $pdf->loadHtml($html, 'UTF-8');
        $pdf->setPaper('A4', 'portrait');
        $pdf->render();
        return $pdf->output();
    }
}
