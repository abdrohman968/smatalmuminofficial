<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Core\Database;
use App\Core\HttpException;
use App\Services\QuestionImportBatchHelper;
use App\Support\QuestionTypes;
use PDO;
use PHPUnit\Framework\TestCase;

final class QuestionImportBatchHelperTest extends TestCase
{
    private PDO $db;

    protected function setUp(): void
    {
        parent::setUp();
        $this->db = Database::connection();
        if (session_status() !== PHP_SESSION_ACTIVE) {
            @session_start();
        }
    }

    public function testBuildPreviewResultPreservesSourceOrderAndUnifiedKeys(): void
    {
        $allRows = [
            [
                'row_index' => 1,
                'question_number' => 1,
                'subject_id' => 1,
                'class_id' => null,
                'question_type' => QuestionTypes::SINGLE_CHOICE,
                'question_text' => 'Soal 1 teks unik ' . bin2hex(random_bytes(4)),
                'options' => [
                    ['option_key' => 'A', 'option_text' => 'Opsi A', 'match_text' => null, 'is_correct' => 1],
                    ['option_key' => 'B', 'option_text' => 'Opsi B', 'match_text' => null, 'is_correct' => 0],
                ],
                'correct_answer' => 'A',
                'explanation' => '',
                'topic' => null,
                'status' => 'valid',
                'errors' => [],
            ],
            [
                'row_index' => 2,
                'question_number' => 2,
                'subject_id' => 1,
                'class_id' => null,
                'question_type' => QuestionTypes::SINGLE_CHOICE,
                'question_text' => 'Soal 2 belum ada opsi',
                'options' => [],
                'correct_answer' => '',
                'explanation' => '',
                'topic' => null,
                'status' => 'needs_fix',
                'errors' => ['Kunci jawaban belum diisi'],
            ],
            [
                'row_index' => 3,
                'question_number' => 3,
                'subject_id' => 1,
                'class_id' => null,
                'question_type' => QuestionTypes::SINGLE_CHOICE,
                'question_text' => 'Soal 3 teks unik ' . bin2hex(random_bytes(4)),
                'options' => [
                    ['option_key' => 'A', 'option_text' => 'Opsi A', 'match_text' => null, 'is_correct' => 1],
                    ['option_key' => 'B', 'option_text' => 'Opsi B', 'match_text' => null, 'is_correct' => 0],
                ],
                'correct_answer' => 'A',
                'explanation' => '',
                'topic' => null,
                'status' => 'valid',
                'errors' => [],
            ],
        ];

        $storageDir = sys_get_temp_dir();
        $result = QuestionImportBatchHelper::buildPreviewResult($this->db, $storageDir, $allRows, [
            'batch_id' => 'test_batch_preview',
            'source' => 'excel',
        ]);

        $this->assertSame(3, $result['source_count']);
        $this->assertSame(3, $result['total_rows']);
        $this->assertSame(2, $result['valid_count']);
        $this->assertSame(1, $result['needs_fix_count']);
        $this->assertCount(3, $result['rows']);

        // Check sequential source ordering
        $this->assertSame(1, (int)$result['rows'][0]['row_index']);
        $this->assertSame('valid', $result['rows'][0]['status']);
        $this->assertSame(2, (int)$result['rows'][1]['row_index']);
        $this->assertSame('needs_fix', $result['rows'][1]['status']);
        $this->assertSame(3, (int)$result['rows'][2]['row_index']);
        $this->assertSame('valid', $result['rows'][2]['status']);
    }

    public function testUpdateRowTransitionsNeedsFixToValid(): void
    {
        $batchId = 'batch_update_' . bin2hex(random_bytes(6));
        $userId = 42;

        $_SESSION['question_import_batch_' . $batchId] = [
            'user_id' => $userId,
            'source' => 'excel',
            'rows' => [
                [
                    'row_index' => 1,
                    'subject_id' => 1,
                    'class_id' => null,
                    'question_type' => 'single_choice',
                    'question_text' => 'Soal rusak',
                    'options' => [],
                    'correct_answer' => '',
                    'explanation' => '',
                    'topic' => null,
                    'status' => 'needs_fix',
                    'errors' => ['Kunci kosong'],
                ],
            ],
            'valid_rows' => [],
            'created_at' => time(),
        ];

        $updated = QuestionImportBatchHelper::updateRow(
            $this->db,
            $batchId,
            $userId,
            1,
            [
                'question_type' => 'single_choice',
                'question_text' => 'Berapa hasil 5 + 5?',
                'options_text' => "A. 8\nB. 10\nC. 12",
                'correct_answer' => 'B',
                'explanation' => 'Penjumlahan dasar',
                'topic' => 'Aritmatika',
            ]
        );

        $this->assertSame(1, $updated['valid_count']);
        $this->assertSame(0, $updated['needs_fix_count']);

        $row = $updated['rows'][0];
        $this->assertSame('valid', $row['status']);
        $this->assertSame('Berapa hasil 5 + 5?', $row['question_text']);
        $this->assertSame('B', $row['correct_answer']);
        $this->assertCount(3, $row['options']);
        $this->assertSame(1, $row['options'][1]['is_correct']);
        $this->assertSame('Aritmatika', $row['topic']);

        // Verify session batch is synchronized
        $sessionBatch = $_SESSION['question_import_batch_' . $batchId];
        $this->assertCount(1, $sessionBatch['valid_rows']);
        $this->assertSame('valid', $sessionBatch['valid_rows'][0]['status']);
    }

    public function testUpdateRowSupportsMatchingFormat(): void
    {
        $batchId = 'batch_matching_' . bin2hex(random_bytes(6));
        $userId = 10;

        $_SESSION['question_import_batch_' . $batchId] = [
            'user_id' => $userId,
            'source' => 'excel',
            'rows' => [
                [
                    'row_index' => 1,
                    'subject_id' => 1,
                    'class_id' => null,
                    'question_type' => 'matching',
                    'question_text' => 'Jodohkan ibukota negara berikut:',
                    'options' => [],
                    'correct_answer' => '',
                    'explanation' => '',
                    'topic' => null,
                    'status' => 'needs_fix',
                    'errors' => ['Pasangan kosong'],
                ],
            ],
            'valid_rows' => [],
            'created_at' => time(),
        ];

        $updated = QuestionImportBatchHelper::updateRow(
            $this->db,
            $batchId,
            $userId,
            1,
            [
                'question_type' => 'matching',
                'question_text' => 'Jodohkan ibukota negara berikut:',
                'options_text' => "Indonesia => Jakarta\nJepang => Tokyo\nInggris => London",
                'correct_answer' => '',
                'explanation' => 'Geografi dunia',
                'topic' => 'Geografi',
            ]
        );

        $this->assertSame(1, $updated['valid_count']);
        $row = $updated['rows'][0];
        $this->assertSame('valid', $row['status']);
        $this->assertCount(3, $row['options']);
        $this->assertSame('Indonesia', $row['options'][0]['option_text']);
        $this->assertSame('Jakarta', $row['options'][0]['match_text']);
    }

    public function testUpdateRowEnforcesOwnership(): void
    {
        $batchId = 'batch_owner_' . bin2hex(random_bytes(6));
        $ownerId = 101;
        $strangerId = 999;

        $_SESSION['question_import_batch_' . $batchId] = [
            'user_id' => $ownerId,
            'source' => 'excel',
            'rows' => [
                [
                    'row_index' => 1,
                    'status' => 'valid',
                ],
            ],
            'created_at' => time(),
        ];

        $this->expectException(HttpException::class);
        $this->expectExceptionCode(403);

        QuestionImportBatchHelper::updateRow(
            $this->db,
            $batchId,
            $strangerId,
            1,
            ['question_text' => 'Hacked']
        );
    }

    public function testUpdateRowRejectsExpiredBatch(): void
    {
        $batchId = 'batch_expired_' . bin2hex(random_bytes(6));
        $userId = 1;

        $_SESSION['question_import_batch_' . $batchId] = [
            'user_id' => $userId,
            'source' => 'excel',
            'rows' => [
                [
                    'row_index' => 1,
                    'status' => 'valid',
                ],
            ],
            'created_at' => time() - 86400, // 24 hours ago (TTL is 6 hours)
        ];

        $this->expectException(HttpException::class);
        $this->expectExceptionCode(410);

        QuestionImportBatchHelper::updateRow(
            $this->db,
            $batchId,
            $userId,
            1,
            ['question_text' => 'Too late']
        );
    }
}
