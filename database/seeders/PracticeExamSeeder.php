<?php

declare(strict_types=1);

namespace Database\Seeders;

use DateTimeImmutable;
use DateTimeZone;
use PDO;

/**
 * Seeder untuk ujian latihan minimal (PG 5, BS 3, Esai 2) untuk kelas XI.
 * Hanya dijalankan di environment non-production atau bila SEED_PRACTICE_EXAM=true.
 */
final class PracticeExamSeeder
{
    public static function run(PDO $db): void
    {
        $env = (string)($_ENV['APP_ENV'] ?? 'production');
        $withPractice = $env !== 'production'
            || filter_var($_ENV['SEED_PRACTICE_EXAM'] ?? false, FILTER_VALIDATE_BOOL);

        if (!$withPractice) {
            return;
        }

        $now = new DateTimeImmutable('now', new DateTimeZone('Asia/Jakarta'));
        $opens = $now->modify('-1 hour');
        $closes = $now->modify('+30 days');

        // Subject untuk latihan - gunakan yang sudah ada (PAI atau buat baru)
        $subjectId = (int)$db->query("SELECT id FROM subjects WHERE code = 'LATIHAN' LIMIT 1")->fetchColumn();
        if (!$subjectId) {
            $stmt = $db->prepare("INSERT INTO subjects (code, name, is_active) VALUES ('LATIHAN', 'Latihan Soal', 1)");
            $stmt->execute();
            $subjectId = (int)$db->lastInsertId();
        }

        // Kelas XI (id=4) sudah ada dari seeder utama
        $classId = 4;

        // Admin creator
        $adminId = (int)$db->query("SELECT id FROM users WHERE username = 'admin' LIMIT 1")->fetchColumn();
        if (!$adminId) {
            $adminId = 1;
        }

        // Cek apakah ujian latihan sudah ada
        $stmtCheck = $db->prepare("SELECT id FROM exams WHERE title = 'Ujian Latihan XI' AND is_practice = 1 LIMIT 1");
        $stmtCheck->execute();
        if ($stmtCheck->fetchColumn()) {
            return; // Sudah ada
        }

        // 1. Buat ujian latihan
        $stmtExam = $db->prepare("
            INSERT INTO exams (subject_id, created_by, title, instructions, status, opens_at, closes_at,
                duration_minutes, max_attempts, question_limit, randomize_questions, randomize_options,
                show_result, show_explanation, is_practice, max_tab_warnings, proctor_camera)
            VALUES (?, ?, ?, ?, 'published', ?, ?, 60, 3, 10, 1, 1, 1, 1, 1, 3, 0)
        ");
        $stmtExam->execute([
            $subjectId,
            $adminId,
            'Ujian Latihan XI',
            'Ujian latihan untuk mempersiapkan ujian sekolah. Kerjakan dengan jujur dan tanpa bantuan.',
            $opens->format('Y-m-d H:i:s'),
            $closes->format('Y-m-d H:i:s'),
        ]);
        $examId = (int)$db->lastInsertId();

        // Assign ke kelas XI
        $db->prepare("INSERT INTO exam_classes (exam_id, class_id) VALUES (?, ?)")->execute([$examId, 4]);

        // 2. Buat soal latihan
        $questions = [
            // PG 1
            ['type' => 'single_choice', 'text' => 'Ibu kota Indonesia adalah...', 'points' => 1, 'topic' => 'PKN', 'explanation' => 'Jakarta adalah ibu kota negara Indonesia.',
                'options' => [
                    ['key' => 'A', 'text' => 'Jakarta', 'correct' => true],
                    ['key' => 'B', 'text' => 'Bandung', 'correct' => false],
                    ['key' => 'C', 'text' => 'Surabaya', 'correct' => false],
                    ['key' => 'D', 'text' => 'Medan', 'correct' => false],
                ]],
            // PG 2
            ['type' => 'single_choice', 'text' => '2 + 3 = ...', 'points' => 1, 'topic' => 'Matematika', 'explanation' => '2 + 3 = 5.',
                'options' => [
                    ['key' => 'A', 'text' => '4', 'correct' => false],
                    ['key' => 'B', 'text' => '5', 'correct' => true],
                    ['key' => 'C', 'text' => '6', 'correct' => false],
                    ['key' => 'D', 'text' => '7', 'correct' => false],
                ]],
            // PG 3
            ['type' => 'single_choice', 'text' => 'Planet ketiga dari Matahari adalah...', 'points' => 1, 'topic' => 'IPA', 'explanation' => 'Bumi adalah planet ketiga dari Matahari.',
                'options' => [
                    ['key' => 'A', 'text' => 'Mars', 'correct' => false],
                    ['key' => 'B', 'text' => 'Bumi', 'correct' => true],
                    ['key' => 'C', 'text' => 'Venus', 'correct' => false],
                    ['key' => 'D', 'text' => 'Merkurius', 'correct' => false],
                ]],
            // PG 4
            ['type' => 'single_choice', 'text' => 'Rumus luas persegi panjang adalah...', 'points' => 1, 'topic' => 'Matematika', 'explanation' => 'Luas = panjang × lebar.',
                'options' => [
                    ['key' => 'A', 'text' => 'panjang + lebar', 'correct' => false],
                    ['key' => 'B', 'text' => 'panjang × lebar', 'correct' => true],
                    ['key' => 'C', 'text' => '2 × (panjang + lebar)', 'correct' => false],
                    ['key' => 'D', 'text' => 'panjang - lebar', 'correct' => false],
                ]],
            // PG 5
            ['type' => 'single_choice', 'text' => 'Hewan yang bernapas dengan insang adalah...', 'points' => 1, 'topic' => 'IPA', 'explanation' => 'Ikan bernapas dengan insang.',
                'options' => [
                    ['key' => 'A', 'text' => 'Ikan', 'correct' => true],
                    ['key' => 'B', 'text' => 'Kucing', 'correct' => false],
                    ['key' => 'C', 'text' => 'Burung', 'correct' => false],
                    ['key' => 'D', 'text' => 'Kadal', 'correct' => false],
                ]],
            // BS 1 (True/False)
            ['type' => 'true_false', 'text' => 'Matahari terbit di barat.', 'points' => 1, 'topic' => 'IPA', 'explanation' => 'Matahari terbit di timur dan terbenam di barat.',
                'options' => [
                    ['key' => 'A', 'text' => 'Benar', 'correct' => false],
                    ['key' => 'B', 'text' => 'Salah', 'correct' => true],
                ]],
            // BS 2
            ['type' => 'true_false', 'text' => 'Air mendidih pada suhu 100 derajat Celcius pada tekanan normal.', 'points' => 1, 'topic' => 'Fisika', 'explanation' => 'Titik didih air pada tekanan 1 atm adalah 100°C.',
                'options' => [
                    ['key' => 'A', 'text' => 'Benar', 'correct' => true],
                    ['key' => 'B', 'text' => 'Salah', 'correct' => false],
                ]],
            // BS 3
            ['type' => 'true_false', 'text' => 'Semua mamalia melahirkan.', 'points' => 1, 'topic' => 'Biologi', 'explanation' => 'Platipus dan echidna adalah mamalia yang bertelur.',
                'options' => [
                    ['key' => 'A', 'text' => 'Benar', 'correct' => false],
                    ['key' => 'B', 'text' => 'Salah', 'correct' => true],
                ]],
            // Esai 1
            ['type' => 'essay', 'text' => 'Jelaskan mengapa daun berwarna hijau!', 'points' => 5, 'topic' => 'Biologi', 'explanation' => 'Daun hijau karena mengandung klorofil yang menyerap cahaya matahari untuk fotosintesis.',
                'options' => []],
            // Esai 2
            ['type' => 'essay', 'text' => 'Sebutkan tiga cara menjaga kebersihan lingkungan!', 'points' => 5, 'topic' => 'PKN', 'explanation' => 'Contoh: membuang sampah pada tempatnya, mendaur ulang, menanam pohon.',
                'options' => []],
        ];

        $db->beginTransaction();
        try {
            $questionIds = [];
            foreach ($questions as $idx => $q) {
                $stmtQ = $db->prepare("INSERT INTO questions (subject_id, created_by, question_type, question_text, explanation, default_points, is_active) VALUES (?, ?, ?, ?, ?, ?, 1)");
                $stmtQ->execute([$subjectId, 1, $q['type'], $q['text'], $q['explanation'], $q['points']]);
                $qId = (int)$db->lastInsertId();
                $questionIds[] = $qId;

                // Opsi jawaban
                if (!empty($q['options'])) {
                    $optStmt = $db->prepare("INSERT INTO question_options (question_id, option_key, option_text, is_correct) VALUES (?, ?, ?, ?)");
                    foreach ($q['options'] as $opt) {
                        $optStmt->execute([$qId, $opt['key'], $opt['text'], $opt['correct'] ? 1 : 0]);
                    }
                }
            }
            $db->commit();
        } catch (\Throwable $e) {
            $db->rollBack();
            throw $e;
        }

        // 3. Masukkan ke pool ujian
        $poolStmt = $db->prepare("INSERT INTO exam_question_pool (exam_id, question_id, points) VALUES (?, ?, ?)");
        foreach ($questionIds as $qId) {
            $poolStmt->execute([$examId, $qId, 1.00]);
        }

        // 4. Buat token latihan (opsional, untuk testing)
        $tokenHash = hash('sha256', 'LATIHAN123');
        $db->prepare("INSERT INTO exam_tokens (exam_id, token_hash, token_encrypted, status, created_by)
            VALUES (?, ?, ?, 'active', ?)")->execute([$examId, $tokenHash, 'LATIHAN123', 1]);

        echo "Practice exam created: ID $examId with " . count($questionIds) . " questions.\n";
        echo "Token latihan: LATIHAN123\n";
    }
}