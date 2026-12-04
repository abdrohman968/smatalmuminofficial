<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Core\HttpException;
use App\Support\QuestionTypes;
use App\Support\SubjectMatcher;
use App\Support\UploadLimits;
use DOMDocument;
use DOMElement;
use DOMNode;
use PDO;
use ZipArchive;

/**
 * Import bank soal dari Word (.docx) dengan deteksi soal otomatis.
 *
 * Mendukung penomoran otomatis Word, opsi A–H (huruf besar/kecil), kunci
 * jawaban inline maupun bagian "KUNCI JAWABAN", format tebal/miring/garis
 * bawah, teks Arab/RTL, tabel, dan rumus OMML.
 */
final class WordQuestionImportService
{
    private const MAX_QUESTIONS = 300;
    private const TEMP_TTL = 6 * 3600;

    private MediaService $media;
    private QuestionImportDuplicateDetector $duplicates;

    public function __construct(
        private PDO $db,
        private AuditService $audit,
        ?MediaService $media = null
    ) {
        $this->media = $media ?? new MediaService();
        $this->duplicates = new QuestionImportDuplicateDetector($db, $this->media->storageDir());
    }

    /**
     * @return array<string, mixed>
     */
    public function preview(array $file, ?int $defaultSubjectId = null, ?int $defaultClassId = null, ?int $userId = null): array
    {
        $this->validateUpload($file);

        return $this->previewValidated($file, $defaultSubjectId, $defaultClassId, $userId);
    }

    /**
     * Baca ulang berkas yang masih tersimpan di server setelah import gagal.
     * Dipakai agar admin/guru tidak perlu mengunggah ulang hanya karena
     * lupa memilih mapel default.
     *
     * @return array<string, mixed>
     */
    public function previewStored(string $path, string $name, ?int $defaultSubjectId = null, ?int $defaultClassId = null, ?int $userId = null): array
    {
        $file = [
            'name' => $name,
            'tmp_name' => $path,
            'error' => UPLOAD_ERR_OK,
            'size' => is_file($path) ? (int)filesize($path) : 0,
        ];
        $this->validateUpload($file, false);

        return $this->previewValidated($file, $defaultSubjectId, $defaultClassId, $userId);
    }

    /**
     * Pratinjau naskah yang ditempel pada halaman import. Teks dibungkus
     * sebagai .docx sementara agar parser Word yang sama tetap dipakai.
     *
     * @return array<string, mixed>
     */
    public function previewText(string $text, ?int $defaultSubjectId = null, ?int $defaultClassId = null, ?int $userId = null): array
    {
        $text = trim(str_replace(["\r\n", "\r"], "\n", $text));
        if ($text === '') {
            throw new HttpException(422, 'Naskah soal masih kosong. Tempel soal lalu coba lagi.');
        }
        if (mb_strlen($text) > 200000) {
            throw new HttpException(422, 'Naskah tempelan terlalu panjang. Maksimal 200.000 karakter per pratinjau.');
        }

        $dir = $this->tempBase();
        if (!is_dir($dir) && !@mkdir($dir, 0775, true) && !is_dir($dir)) {
            throw new HttpException(500, 'Folder sementara import tidak dapat disiapkan.');
        }

        $path = $dir . DIRECTORY_SEPARATOR . 'paste-' . bin2hex(random_bytes(8)) . '.docx';
        $this->writePlainDocx($path, $text);

        try {
            return $this->previewStored($path, 'naskah-tempelan.docx', $defaultSubjectId, $defaultClassId, $userId);
        } catch (HttpException $e) {
            if ($e->statusCode === 422) {
                throw new HttpException(422, str_replace(
                    ['dokumen Word', 'file Word', 'berkas Word'],
                    'naskah tempelan',
                    $e->getMessage()
                ));
            }
            throw $e;
        } finally {
            @unlink($path);
        }
    }

    /**
     * Bungkus teks polos menjadi .docx minimal: satu paragraf per baris.
     * Tanpa styles.xml dan numbering.xml karena DocxReader hanya membaca
     * word/document.xml dan kedua bagian itu opsional.
     */
    private function writePlainDocx(string $path, string $text): void
    {
        $zip = new ZipArchive();
        if ($zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new HttpException(500, 'Naskah tempelan tidak dapat disiapkan untuk dibaca.');
        }

        $escape = static fn (string $value): string => htmlspecialchars($value, ENT_QUOTES | ENT_XML1, 'UTF-8');
        $paragraphs = '';
        foreach (explode("\n", $text) as $line) {
            $paragraphs .= '<w:p><w:r><w:t xml:space="preserve">' . $escape($line) . '</w:t></w:r></w:p>';
        }

        $zip->addFromString(
            '[Content_Types].xml',
            '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            . '<Default Extension="xml" ContentType="application/xml"/>'
            . '<Override PartName="/word/document.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.document.main+xml"/>'
            . '</Types>'
        );
        $zip->addFromString(
            '_rels/.rels',
            '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="word/document.xml"/>'
            . '</Relationships>'
        );
        $zip->addFromString(
            'word/document.xml',
            '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main">'
            . '<w:body>' . $paragraphs . '</w:body>'
            . '</w:document>'
        );
        $zip->close();
    }

    /**
     * @return array<string, mixed>
     */
    private function previewValidated(array $file, ?int $defaultSubjectId, ?int $defaultClassId, ?int $userId = null): array
    {
        $this->cleanupOldTempDirs();

        $batchId = bin2hex(random_bytes(16));
        $tempDir = $this->tempBase() . DIRECTORY_SEPARATOR . $batchId;

        $reader = new DocxReader();
        $blocks = $reader->read((string)$file['tmp_name'], $tempDir);

        $subjects = $this->activeSubjects();
        $subjectNote = '';
        $subject = $this->resolveSubject(
            $blocks,
            $subjects,
            $defaultSubjectId,
            (string)($file['name'] ?? ''),
            (string)($file['tmp_name'] ?? ''),
            $subjectNote
        );
        if ($subject === null) {
            $this->removeDir($tempDir);
            throw new HttpException(
                422,
                'Mata pelajaran tidak terdeteksi. Tulis "Mata Pelajaran: ..." di dokumen, beri nama berkas dengan kode mapel, atau pilih mapel pada formulir upload.'
            );
        }

        $notices = $reader->imageWarnings();
        if ($subjectNote !== '') {
            $notices[] = $subjectNote;
        }

        // Petunjuk pada halaman pertama memakai penomoran 1., 2., 3. seperti
        // soal. Bila dokumen memuat penanda area soal, hanya baca bagian itu.
        $questionBlocks = $this->questionAreaBlocks($blocks);
        $questions = $this->groupQuestions($questionBlocks);
        $fallback = false;
        if ($questions === []) {
            $fallbackWarnings = [];
            $questions = $this->rawTextRows($questionBlocks, $subject, $tempDir, $fallbackWarnings);
            if ($questions !== []) {
                $fallback = true;
                $notices = array_merge($notices, $fallbackWarnings);
            }
        }
        if ($questions === []) {
            $this->removeDir($tempDir);
            throw new HttpException(
                422,
                'Tidak ada teks yang dapat dibaca dari dokumen Word. Periksa isi berkas lalu unggah kembali.'
            );
        }
        if (count($questions) > self::MAX_QUESTIONS) {
            $this->removeDir($tempDir);
            throw new HttpException(422, 'Maksimal ' . self::MAX_QUESTIONS . ' soal per file Word.');
        }

        $keys = $fallback ? [] : $this->parseKeySection($questionBlocks);
        $rows = [];
        $sequence = 0;

        foreach ($questions as $question) {
            $sequence++;
            if ($fallback) {
                $row = $question;
                $row['row_index'] = $sequence;
                $row['question_number'] = $sequence;
            } else {
                $row = $this->buildRow($question, $keys, $subject, $sequence, $tempDir);
            }
            $row['class_id'] = $defaultClassId;
            $rows[] = $row;
        }

        $validRows = [];
        $invalidRows = [];
        foreach ($rows as $row) {
            if ($row['status'] === 'valid') {
                $validRows[] = $row;
            } else {
                $invalidRows[] = $row;
            }
        }

        if ($validRows === [] && $invalidRows === []) {
            $this->removeDir($tempDir);
            throw new HttpException(422, 'Tidak ada butir soal yang dapat dibaca dari dokumen Word.');
        }

        if (session_status() !== PHP_SESSION_ACTIVE) {
            @session_start();
        }

        $allWarnings = array_merge(
            $notices,
            $this->collectWarnings($rows)
        );

        $_SESSION['question_import_batch_' . $batchId] = [
            'user_id' => $userId,
            'source' => 'word',
            'rows' => $rows,
            'valid_rows' => $validRows,
            'subject' => $subject,
            'created_at' => time(),
            'temp_dir' => $tempDir,
            'fallback' => $fallback,
            'warnings' => $allWarnings,
        ];

        return QuestionImportBatchHelper::buildPreviewResult(
            $this->db,
            $this->media->storageDir(),
            $rows,
            [
                'batch_id' => $batchId,
                'source' => 'word',
                'subject' => $subject,
                'fallback' => $fallback,
                'warnings' => $allWarnings,
            ]
        );
    }

    /**
     * Simpan batch hasil preview Word ke bank soal. Gambar dipindahkan dari
     * direktori sementara ke penyimpanan gambar soal permanen.
     */
    public function commit(string $batchId, int $createdBy, array $overwriteRows = []): array
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            @session_start();
        }

        $key = 'question_import_batch_' . $batchId;
        if (!isset($_SESSION[$key])) {
            throw new HttpException(404, 'Sesi preview import tidak ditemukan atau telah kadaluarsa.');
        }

        $batch = $_SESSION[$key];
        $ownerId = (int)($batch['user_id'] ?? 0);
        if ($ownerId > 0 && $ownerId !== $createdBy) {
            throw new HttpException(403, 'Anda tidak memiliki akses ke batch preview import ini.');
        }

        $overwriteMap = array_flip(array_map('intval', $overwriteRows));
        $duplicateOverwriteRows = [];
        if ($overwriteMap !== []) {
            foreach ((array)($batch['rows'] ?? []) as $r) {
                $rIdx = (int)($r['row_index'] ?? 0);
                if (($r['status'] ?? '') === 'duplicate' && isset($overwriteMap[$rIdx]) && (int)($r['duplicate_question_id'] ?? 0) > 0) {
                    $duplicateOverwriteRows[] = $r;
                }
            }
        }
        $validRows = array_values(array_filter(
            (array)($batch['valid_rows'] ?? []),
            static fn(array $r): bool => ($r['status'] ?? 'valid') === 'valid'
        ));
        $tempDir = (string)($batch['temp_dir'] ?? '');

        if ((int)($batch['created_at'] ?? 0) + self::TEMP_TTL < time()) {
            unset($_SESSION[$key]);
            if ($tempDir !== '') {
                $this->removeDir($tempDir);
            }
            throw new HttpException(410, 'Preview import sudah kadaluarsa. Unggah ulang file Word.');
        }

        if ($validRows === [] && $duplicateOverwriteRows === []) {
            throw new HttpException(422, 'Tidak ada baris valid untuk diimpor.');
        }

        $imported = 0;
        $skippedDuplicate = 0;
        $storedImages = [];

        try {
            $lockRows = array_merge($validRows, $duplicateOverwriteRows);
            QuestionImportDuplicateDetector::withImportLocks($this->db, $lockRows, function () use (
                $validRows,
                $duplicateOverwriteRows,
                $createdBy,
                &$imported,
                &$skippedDuplicate,
                &$storedImages
            ): void {
                Database::transaction(function (PDO $db) use (
                    $validRows,
                    $duplicateOverwriteRows,
                    $createdBy,
                    &$imported,
                    &$skippedDuplicate,
                    &$storedImages
                ): void {
                $detector = new QuestionImportDuplicateDetector($db, $this->media->storageDir());
                $classified = $detector->classify($validRows);
                $skippedDuplicate = count($classified['duplicate_rows']);
                $rowsToInsert = $classified['valid_rows'];

                foreach ($duplicateOverwriteRows as $dupRow) {
                    if (QuestionImportBatchHelper::overwriteQuestion($db, (int)($dupRow['duplicate_question_id'] ?? 0), $dupRow)) {
                        $imported++;
                    }
                }

                $insertQ = $db->prepare(
                    "INSERT INTO questions (subject_id, class_id, created_by, question_type, question_text, image_path, explanation, topic, default_points, is_active)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
                );
                $insertO = $db->prepare(
                    "INSERT INTO question_options (question_id, option_key, option_text, match_text, is_correct)
                     VALUES (?, ?, ?, ?, ?)"
                );

                foreach ($rowsToInsert as $row) {
                    $imagePath = null;
                    $imageTemp = (string)($row['image_temp'] ?? '');
                    if ($imageTemp !== '' && is_file($imageTemp)) {
                        $imagePath = $this->media->storeQuestionImageFromPath($imageTemp);
                        $storedImages[] = $imagePath;
                    }

                    $explanation = trim((string)($row['explanation'] ?? ''));
                    $insertQ->execute([
                        (int)$row['subject_id'],
                        !empty($row['class_id']) ? (int)$row['class_id'] : null,
                        $createdBy,
                        (string)$row['question_type'],
                        HtmlSanitizer::sanitize((string)$row['question_text']),
                        $imagePath,
                        $explanation !== '' ? HtmlSanitizer::sanitize($explanation) : null,
                        ($row['topic'] ?? null) ?: null,
                        1.0,
                        1,
                    ]);

                    $questionId = (int)$db->lastInsertId();

                    foreach ((array)($row['options'] ?? []) as $opt) {
                        $matchText = trim((string)($opt['match_text'] ?? ''));
                        $insertO->execute([
                            $questionId,
                            (string)$opt['option_key'],
                            HtmlSanitizer::sanitize((string)$opt['option_text']),
                            $matchText !== '' ? HtmlSanitizer::sanitize($matchText) : null,
                            !empty($opt['is_correct']) ? 1 : 0,
                        ]);
                    }

                    $imported++;
                }
                });
            });
        } catch (\Throwable $exception) {
            foreach ($storedImages as $filename) {
                $this->media->deleteImage($filename);
            }
            throw $exception;
        }

        unset($_SESSION[$key]);
        if ($tempDir !== '') {
            $this->removeDir($tempDir);
        }

        $this->audit->log('questions.import', 'questions', null, [
            'batch_id' => $batchId,
            'source' => 'word',
            'imported_count' => $imported,
            'skipped_duplicate_count' => $skippedDuplicate,
        ]);

        $firstRow = $validRows[array_key_first($validRows)] ?? [];

        $message = "Diimpor {$imported} butir soal dari dokumen Word.";
        if ($skippedDuplicate > 0) {
            $message .= " {$skippedDuplicate} duplikat dilewati.";
        }

        return [
            'imported' => $imported,
            'skipped_duplicate' => $skippedDuplicate,
            'message' => $message,
            'subject_id' => (int)($firstRow['subject_id'] ?? 0),
            'class_id' => !empty($firstRow['class_id']) ? (int)$firstRow['class_id'] : 0,
        ];
    }

    private function validateUpload(array $file, bool $requireUploaded = true): void
    {
        $error = (int)($file['error'] ?? UPLOAD_ERR_NO_FILE);
        if ($error !== UPLOAD_ERR_OK) {
            throw new HttpException(422, $this->uploadErrorMessage($error));
        }
        if (($file['size'] ?? 0) > UploadLimits::maxBytes()) {
            throw new HttpException(
                413,
                'Ukuran file Word maksimal ' . UploadLimits::label()
                . '. Bagi naskah menjadi beberapa berkas bila diperlukan.'
            );
        }
        $ext = strtolower((string)pathinfo((string)($file['name'] ?? ''), PATHINFO_EXTENSION));
        if ($ext !== 'docx') {
            throw new HttpException(422, 'Format file Word harus .docx. Simpan ulang dokumen lama dengan tombol "Save As" atau "Simpan Sebagai" menjadi .docx.');
        }
        if ($requireUploaded && PHP_SAPI !== 'cli' && !is_uploaded_file((string)$file['tmp_name'])) {
            throw new HttpException(422, 'Berkas unggahan tidak valid. Pilih file kembali dari perangkat lalu coba lagi.');
        }
        if (!is_file((string)($file['tmp_name'] ?? ''))) {
            throw new HttpException(422, 'Berkas unggahan tidak ditemukan di server. Coba unggah kembali.');
        }
    }

    /** Penjelasan spesifik untuk setiap kode error unggah PHP. */
    private function uploadErrorMessage(int $error): string
    {
        $limit = (string)ini_get('upload_max_filesize');
        $postLimit = (string)ini_get('post_max_size');

        return match ($error) {
            UPLOAD_ERR_INI_SIZE => 'File terlalu besar untuk server (batas upload_max_filesize '
                . ($limit !== '' ? $limit : 'belum tersedia') . '). Kecilkan berkas atau minta pengelola menaikkan batas unggah.',
            UPLOAD_ERR_FORM_SIZE => 'File melebihi batas formulir (batas post_max_size '
                . ($postLimit !== '' ? $postLimit : 'belum tersedia') . '). Kecilkan berkas atau bagi menjadi beberapa bagian.',
            UPLOAD_ERR_PARTIAL => 'Unggahan terputus. Periksa koneksi lalu pilih berkas dan unggah kembali.',
            UPLOAD_ERR_NO_FILE => 'Belum ada berkas yang dipilih. Pilih file .docx terlebih dahulu.',
            UPLOAD_ERR_NO_TMP_DIR, UPLOAD_ERR_CANT_WRITE => 'Server belum siap menyimpan unggahan sementara. Coba lagi dan laporkan ke pengelola bila tetap gagal.',
            UPLOAD_ERR_EXTENSION => 'Ekstensi PHP menghentikan unggahan. Coba format/ukuran lain atau laporkan ke pengelola.',
            default => 'Berkas gagal dikirim ke server (kode error ' . $error . '). Pilih kembali file .docx dan coba lagi.',
        };
    }

    /**
     * @return array<string, array{id:int, code:string, name:string, normalized_code:string, normalized_name:string}>
     */
    private function activeSubjects(): array
    {
        $subjects = [];
        $stmt = $this->db->query("SELECT id, code, name FROM subjects WHERE is_active = 1 ORDER BY name ASC");
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $subjects[strtoupper((string)$row['code'])] = [
                'id' => (int)$row['id'],
                'code' => (string)$row['code'],
                'name' => (string)$row['name'],
                'normalized_code' => $this->normalizeText((string)$row['code']),
                'normalized_name' => $this->normalizeText((string)$row['name']),
            ];
        }
        return $subjects;
    }

    /**
     * Urutan prioritas: nama berkas -> properti dokumen -> kop dokumen -> judul
     * sebelum soal pertama -> pilihan pada formulir -> satu mapel aktif.
     *
     * Nama berkas didahulukan karena kop dokumen sering tersalin dari mapel lain.
     * Bila keduanya berbeda, mapel dari berkas dipakai dan catatan konflik
     * dikembalikan supaya guru dapat memeriksa pratinjau sebelum menyimpan.
     *
     * @param array<int, array<string, mixed>> $blocks
     * @param array<string, array<string, mixed>> $subjects
     * @return array{id:int, code:string, name:string}|null
     */
    private function resolveSubject(
        array $blocks,
        array $subjects,
        ?int $defaultSubjectId,
        string $fileName,
        string $filePath,
        ?string &$note = null
    ): ?array {
        $note = '';
        $plainSubjects = array_values($subjects);
        $preambleLines = $this->subjectPreamble($blocks);
        $preamble = implode("\n", $preambleLines);

        $fileMatch = SubjectMatcher::match($fileName, $plainSubjects);
        $metaMatch = $filePath !== '' ? SubjectMatcher::match($this->docxSubjectHint($filePath), $plainSubjects) : null;

        $candidate = $this->subjectLabelValue($preambleLines);
        $labelMatch = $candidate !== '' ? SubjectMatcher::match($candidate, $plainSubjects) : null;
        $preambleMatch = SubjectMatcher::match($preamble, $plainSubjects);

        if ($fileMatch !== null) {
            $note = $this->subjectConflictNote('nama berkas', $fileMatch, $labelMatch)
                ?? 'Mapel ' . $fileMatch['subject']['code'] . ' dikenali otomatis dari nama berkas. Periksa pratinjau sebelum menyimpan.';
            return $this->subjectSelection($fileMatch['subject']);
        }

        if ($metaMatch !== null) {
            $note = $this->subjectConflictNote('properti dokumen', $metaMatch, $labelMatch)
                ?? 'Mapel ' . $metaMatch['subject']['code'] . ' dikenali otomatis dari properti dokumen. Periksa pratinjau sebelum menyimpan.';
            return $this->subjectSelection($metaMatch['subject']);
        }

        if ($labelMatch !== null) {
            $note = 'Mapel ' . $labelMatch['subject']['code'] . ' dikenali otomatis dari kop dokumen.';
            return $this->subjectSelection($labelMatch['subject']);
        }

        if ($preambleMatch !== null) {
            $note = 'Mapel ' . $preambleMatch['subject']['code'] . ' dikenali otomatis dari judul dokumen. Periksa pratinjau sebelum menyimpan.';
            return $this->subjectSelection($preambleMatch['subject']);
        }

        if ($defaultSubjectId !== null && $defaultSubjectId > 0) {
            foreach ($subjects as $subject) {
                if ($subject['id'] === $defaultSubjectId) {
                    return $this->subjectSelection($subject);
                }
            }
        }

        // Hanya satu mapel aktif: pakai mapel itu supaya naskah tetap terbaca.
        if (count($subjects) === 1) {
            $subject = reset($subjects);
            $note = 'Hanya satu mapel aktif (' . $subject['code'] . ') yang dipakai.';
            return $this->subjectSelection($subject);
        }

        return null;
    }

    /**
     * @param array{subject:array<string, mixed>, score:int, position:int, needle:string, kind:string} $chosen
     * @param array{subject:array<string, mixed>, score:int, position:int, needle:string, kind:string}|null $document
     */
    private function subjectConflictNote(string $source, array $chosen, ?array $document): ?string
    {
        if ($document === null || (int)$document['subject']['id'] === (int)$chosen['subject']['id']) {
            return null;
        }
        return 'Nama/kop dokumen berbeda: ' . $source . ' menunjukkan '
            . $chosen['subject']['code'] . ', tetapi kop dokumen menyebut '
            . $document['subject']['code'] . '. Mapel ' . $chosen['subject']['code']
            . ' dipakai; periksa pratinjau bila kop dokumen yang benar.';
    }

    /** Baca judul/subjek/kata kunci dari properti bawaan docx. */
    private function docxSubjectHint(string $path): string
    {
        if ($path === '' || !is_file($path)) {
            return '';
        }
        $zip = new ZipArchive();
        if ($zip->open($path) !== true) {
            return '';
        }
        $parts = [];
        foreach (['docProps/core.xml', 'docProps/app.xml'] as $entry) {
            $xml = $zip->getFromName($entry);
            if ($xml === false || $xml === '') {
                continue;
            }
            foreach (['title', 'subject', 'keywords', 'description', 'category', 'company'] as $tag) {
                $pattern = '/<(?:[a-z]+:)?' . $tag . '[^>]*>(.*?)<\/(?:[a-z]+:)?' . $tag . '>/is';
                if (preg_match_all($pattern, $xml, $matches) > 0) {
                    foreach ($matches[1] as $value) {
                        $text = trim(html_entity_decode(strip_tags($value), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
                        if ($text !== '') {
                            $parts[] = $text;
                        }
                    }
                }
            }
        }
        $zip->close();

        return implode(' ', array_unique($parts));
    }

    /**
     * @param array<int, array<string, mixed>> $subjects
     * @return array{id:int, code:string, name:string}
     */
    private function subjectSelection(array $subject): array
    {
        return [
            'id' => (int)$subject['id'],
            'code' => (string)$subject['code'],
            'name' => (string)$subject['name'],
        ];
    }

    /**
     * @param array<int, array<string, mixed>> $blocks
     * @return array<int, string>
     */
    private function subjectPreamble(array $blocks): array
    {
        $lines = [];
        foreach ($blocks as $block) {
            $item = $this->lineItem($block);
            if ($item === null) {
                continue;
            }
            if ($this->matchQuestionStart($item) !== null || $this->matchTypeStart($item) !== null) {
                break;
            }
            $plain = trim((string)$item['plain']);
            $label = trim((string)$item['label']);
            $text = $label !== '' ? $label . ' ' . $plain : $plain;
            foreach (preg_split('/\R+/u', $text) ?: [] as $line) {
                $line = trim((string)$line);
                if ($line !== '' && !$this->looksLikeMetadata($line, false)) {
                    $lines[] = $line;
                }
                if (count($lines) >= 20) {
                    break 2;
                }
            }
        }
        return $lines;
    }

    /**
     * @param array<int, string> $lines
     */
    private function subjectLabelValue(array $lines): string
    {
        $pattern = '/^\s*(?:mata\s*pelajaran|mata\s*ujian|mapel|matpel|pelajaran|subject)\s*[:：=\-]?\s*(.*)$/iu';
        foreach ($lines as $index => $line) {
            if (preg_match($pattern, $line, $m) !== 1) {
                continue;
            }
            $value = trim($m[1]);
            if ($value !== '') {
                return $value;
            }
            for ($next = $index + 1, $count = count($lines); $next < $count && $next <= $index + 3; $next++) {
                $candidate = trim($lines[$next]);
                if ($candidate !== '' && preg_match($pattern, $candidate) !== 1) {
                    return $candidate;
                }
            }
        }
        return '';
    }

    /**
     * Selamatkan naskah tanpa pola penomoran. Potongan dibaca memakai aturan
     * yang sama dengan soal bernomor, sehingga penanda "[PG]", opsi A-H, dan
     * kunci jawaban tetap dikenali. Bila tidak ada, potongan menjadi esai.
     *
     * @param array<int, array<string, mixed>> $blocks
     * @param array{id:int, code:string, name:string} $subject
     * @return array<int, array<string, mixed>>
     */
    private function rawTextRows(array $blocks, array $subject, string $tempDir, array &$warnings): array
    {
        $keySection = $this->findKeySectionIndex($blocks);
        $rows = [];
        $chunk = [];
        $chunkImages = [];
        $plainLength = 0;
        $hasAutoType = false;

        $flush = function () use (&$rows, &$chunk, &$chunkImages, &$plainLength, &$hasAutoType, $subject, $tempDir, &$warnings): void {
            if ($chunk === []) {
                return;
            }
            $first = array_shift($chunk);
            $inner = (string)($first['inner'] ?? ($first['html'] ?? ''));
            $question = [
                'number' => count($rows) + 1,
                'inner' => $inner,
                'parts' => $inner !== '' ? [$inner] : [],
                'items' => $chunk,
                'images' => $chunkImages,
                'explicit_type' => $this->detectExplicitType($inner, $chunk),
            ];
            $row = $this->buildRow($question, [], $subject, count($rows) + 1, $tempDir);
            if ($row['question_type'] !== 'essay') {
                $hasAutoType = true;
            }
            $rows[] = $row;
            $chunk = [];
            $chunkImages = [];
            $plainLength = 0;
        };

        foreach ($blocks as $index => $block) {
            if ($keySection !== null && $index >= $keySection) {
                break;
            }

            $plain = trim((string)($block['plain'] ?? ''));
            $html = trim((string)($block['html'] ?? $block['inner'] ?? ''));
            $blockImages = (array)($block['images'] ?? []);
            if ($plain === '' && $html === '' && $blockImages === []) {
                continue;
            }
            if ($this->looksLikeMetadata($plain)) {
                continue;
            }

            if ($chunk !== [] && QuestionTypes::fromMarker($plain) !== null) {
                $flush();
            }

            $chunk[] = $block;
            $chunkImages = array_merge($chunkImages, $blockImages);
            $plainLength += mb_strlen($plain);

            if ($plainLength < 350 && count($chunk) < 4) {
                continue;
            }
            $flush();
        }

        $flush();

        if (count($rows) > self::MAX_QUESTIONS) {
            $warnings[] = 'Hanya ' . self::MAX_QUESTIONS . ' bagian pertama yang dibaca. Bagi naskah bila ingin menyimpan sisanya.';
            $rows = array_slice($rows, 0, self::MAX_QUESTIONS);
        }
        if ($rows !== []) {
            $detail = $hasAutoType
                ? 'Sebagian tipe soal dikenali otomatis dari penanda/opsi/kunci; periksa pratinjau.'
                : 'Teks dibaca mentah sebagai soal esai; periksa dan edit manual setelah disimpan.';
            $warnings[] = 'Pola penomoran soal tidak dikenali. ' . $detail;
        }

        return $rows;
    }

    private function looksLikeMetadata(string $plain, bool $allowSubjectLabels = true): bool
    {
        $plain = trim($plain);
        if ($plain === '') {
            return false;
        }
        if (preg_match(
            '/^(?:template\s+import|format\s+cepat|contoh\s+di\s+bawah|kunci\s+jawaban)\b/iu',
            $plain
        ) === 1) {
            return true;
        }
        if (!$allowSubjectLabels) {
            return false;
        }
        return (bool)preg_match('/^(?:mata\s+pelajaran|mapel|kelas)\b/iu', $plain);
    }

    /**
     * @param array<int, string> $images
     * @return string|null Path absolut gambar yang siap dipindahkan saat commit.
     */
    private function usableImage(array $images, string $tempDir, array &$warnings): ?string
    {
        if ($images === []) {
            return null;
        }
        if (count($images) > 1) {
            $warnings[] = count($images) . ' gambar terdeteksi; hanya gambar pertama yang dilampirkan.';
        }

        $candidate = $tempDir . DIRECTORY_SEPARATOR . basename((string)$images[0]);
        if (!is_file($candidate)) {
            return null;
        }
        if (filesize($candidate) > 2 * 1024 * 1024) {
            $warnings[] = 'Gambar soal lebih dari 2 MB sehingga tidak dilampirkan. Perkecil gambar lalu unggah manual.';
            return null;
        }
        if (@getimagesize($candidate) === false) {
            $warnings[] = 'Gambar soal tidak dapat dibaca (format tidak didukung) sehingga tidak dilampirkan.';
            return null;
        }

        return $candidate;
    }

    /**
     * Batasi pembacaan soal pada area yang ditandai, misalnya "AREA PENULISAN
     * SOAL" di halaman kedua template. Petunjuk di halaman pertama boleh memakai
     * penomoran sendiri tanpa ikut terimport.
     *
     * @param array<int, array<string, mixed>> $blocks
     * @return array<int, array<string, mixed>>
     */
    private function questionAreaBlocks(array $blocks): array
    {
        foreach ($blocks as $index => $block) {
            $plain = trim((string)($block['plain'] ?? ''));
            if ($plain === '') {
                continue;
            }
            if (preg_match(
                '/^\s*(?:area|bagian|daftar|kumpulan|tempat)\s+(?:penulisan\s+)?soal\b/iu',
                $plain
            ) === 1) {
                return array_values(array_slice($blocks, $index + 1));
            }
        }

        return $blocks;
    }

    /**
     * Tandai daftar bernomor yang menjadi isi satu soal.
     *
     * Pola yang dicari: kalimat pembuka, butir 1), 2), 3) atau a), b), c)
     * berurutan tanpa diselingi nomor soal, lalu area pertanyaan atau kunci.
     * Pola ini berlaku untuk pernyataan, tindakan, pasangan, urutan, dan daftar
     * sejenisnya sehingga deteksi tidak bergantung pada kata pembuka tertentu.
     *
     * @param array<int, array<string, mixed>> $blocks
     * @return array<int, string>
     */
    private function detectStatementLists(array $blocks): array
    {
        $items = [];
        foreach ($blocks as $index => $block) {
            $item = $this->lineItem($block);
            if ($item !== null) {
                $items[$index] = $item;
            }
        }

        $positions = array_keys($items);
        $total = count($positions);
        $roles = [];

        foreach ($positions as $position => $index) {
            $item = $items[$index];
            $plain = trim((string)($item['plain'] ?? ''));
            if ($plain === '') {
                continue;
            }
            if ($this->matchOptionStart($plain, (string)($item['block']['inner'] ?? '')) !== null) {
                continue;
            }
            if (QuestionTypes::fromMarker($plain) !== null) {
                continue;
            }
            if (preg_match('/^\s*(?:kunci(?:\s+jawaban)?|jawaban|answer|key|pembahasan|penjelasan)\b/iu', $plain) === 1) {
                continue;
            }

            $isNumberedQuestion = $this->matchQuestionStart($item) !== null;
            $run = [];
            $expected = 1;
            $runIsNumeric = null;
            for ($next = $position + 1; $next < $total; $next++) {
                $nextItem = $items[$positions[$next]];
                $number = $this->matchSubListItemNumber($nextItem);
                if ($number === null || $number !== $expected) {
                    break;
                }
                $isDigitItem = preg_match('/^\s*\(?\s*\d{1,3}\b/u', (string)($nextItem['plain'] ?? '')) === 1;
                if ($runIsNumeric === null) {
                    $runIsNumeric = $isDigitItem;
                    if ($isNumberedQuestion && !$runIsNumeric) {
                        // Soal bernomor yang langsung diikuti a., b., c. adalah opsi pilihan ganda, bukan sub-daftar pernyataan.
                        break;
                    }
                } elseif ($runIsNumeric !== $isDigitItem) {
                    break;
                }
                $run[$positions[$next]] = true;
                $expected++;
                if ($expected > 25) {
                    break;
                }
            }
            if (count($run) < 2) {
                continue;
            }

            $lastPosition = $position + count($run);
            $hasAnswerArea = $this->looksLikeStatementIntro($item);
            if (!$hasAnswerArea) {
                for ($next = $lastPosition + 1; $next < min($total, $lastPosition + 12); $next++) {
                    $later = $items[$positions[$next]];
                    $laterPlain = (string)($later['plain'] ?? '');
                    if ($this->matchOptionStart($laterPlain, (string)($later['block']['inner'] ?? '')) !== null
                        || preg_match('/^\s*(?:kunci(?:\s+jawaban)?|jawaban|answer|key)\b/iu', $laterPlain) === 1
                    ) {
                        $hasAnswerArea = true;
                        break;
                    }
                    if ($this->matchQuestionStart($later) !== null) {
                        break;
                    }
                }
            }
            if (!$hasAnswerArea) {
                continue;
            }

            $roles[$index] = 'intro';
            foreach ($run as $runIndex => $_) {
                $roles[$runIndex] = 'item';
            }
        }

        return $roles;
    }

    /**
     * @param array<string, mixed> $item
     */
    private function matchSubListItemNumber(array $item): ?int
    {
        $plain = trim((string)($item['plain'] ?? ''));
        if ($plain === '') {
            return null;
        }
        if (preg_match('/^\s*(\d{1,3})\s*[.):-]\s*(?!\d)/u', $plain, $m) === 1) {
            return (int)$m[1];
        }
        if (preg_match('/^\s*\(\s*(\d{1,3})\s*\)\s*(?!\d)/u', $plain, $m) === 1) {
            return (int)$m[1];
        }
        if (preg_match('/^\s*([a-h])\s*[.):-]\s*/u', $plain, $m) === 1) {
            return ord($m[1]) - ord('a') + 1;
        }
        if (preg_match('/^\s*\(\s*([a-h])\s*\)\s*/u', $plain, $m) === 1) {
            return ord($m[1]) - ord('a') + 1;
        }

        return null;
    }

    /**
     * Kelompokkan blok menjadi soal berdasarkan nomor soal.
     *
     * @param array<int, array<string, mixed>> $blocks
     * @return array<int, array<string, mixed>>
     */
    private function groupQuestions(array $blocks): array
    {
        $keySection = $this->findKeySectionIndex($blocks);
        $statementRoles = $this->detectStatementLists($blocks);

        $questions = [];
        $current = null;
        $statementMode = false;
        $currentHasAnswerArea = false;

        foreach ($blocks as $index => $block) {
            if ($keySection !== null && $index >= $keySection) {
                break;
            }

            $item = $this->lineItem($block);
            if ($item === null) {
                continue;
            }

            $role = $statementRoles[$index] ?? null;
            $isIntro = $role === 'intro' || $this->looksLikeStatementIntro($item);
            $isStatementItem = $role === 'item';

            $start = $this->matchQuestionStart($item);
            $isOptionLine = $this->matchOptionStart(
                (string)($item['text'] ?? ''),
                (string)($block['inner'] ?? '')
            ) !== null;
            $isKeyOrExplanationLine = preg_match(
                '/^\s*(?:kunci(?:\s+jawaban)?|jawaban|answer|key|pembahasan|penjelasan|explanation)\b/iu',
                (string)($item['plain'] ?? '')
            ) === 1;
            $endsStatement = $isOptionLine
                || QuestionTypes::fromMarker((string)($item['plain'] ?? '')) !== null
                || $isKeyOrExplanationLine;

            if ($statementMode && $endsStatement) {
                $statementMode = false;
            }
            if (($isStatementItem || ($statementMode && $start !== null)) && $current !== null) {
                // Nomor atau huruf pada daftar di dalam soal bukan nomor soal
                // baru dan bukan opsi jawaban.
                $statementBlock = $block;
                $statementBlock['_statement_item'] = true;
                $current['items'][] = $statementBlock;
                $current['images'] = array_merge($current['images'], (array)($block['images'] ?? []));
                continue;
            }

            $typeStart = $start === null ? $this->matchTypeStart($item) : null;
            if ($start !== null || $typeStart !== null || ($isIntro && ($current === null || $currentHasAnswerArea))) {
                if ($current !== null) {
                    $questions[] = $current;
                }
                $match = $start ?? $typeStart ?? ['inner' => (string)($item['block']['inner'] ?? '')];
                $number = $start !== null
                    ? (int)$start['number']
                    : count($questions) + 1;
                $current = [
                    'number' => $number,
                    'inner' => (string)($match['inner'] ?? ''),
                    'parts' => ($match['inner'] ?? '') !== '' ? [(string)$match['inner']] : [],
                    'items' => [],
                    'images' => (array)($block['images'] ?? []),
                    'rtl' => (bool)($block['rtl'] ?? false),
                    'explicit_type' => $typeStart['type'] ?? null,
                ];
                $statementMode = $isIntro;
                $currentHasAnswerArea = false;
                continue;
            }

            if ($current === null) {
                continue;
            }

            if ($isIntro) {
                $statementMode = true;
            }
            if ($isOptionLine || $isKeyOrExplanationLine) {
                $currentHasAnswerArea = true;
            }
            $current['items'][] = $block;
            $current['images'] = array_merge($current['images'], (array)($block['images'] ?? []));
        }

        if ($current !== null) {
            $questions[] = $current;
        }

        return $questions;
    }

    /**
     * @param array<string, mixed> $block
     * @return array<string, mixed>|null
     */
    private function lineItem(array $block): ?array
    {
        $plain = trim((string)($block['plain'] ?? ''));
        $label = trim((string)($block['label'] ?? ''));
        if ($plain === '' && $label === '' && empty($block['images'])) {
            return null;
        }
        return [
            'block' => $block,
            'text' => $label !== '' ? $label . ' ' . $plain : $plain,
            'label' => $label,
            'plain' => $plain,
        ];
    }

    /**
     * @param array<string, mixed> $item
     * @return array{number:int, inner:string}|null
     */
    private function matchQuestionStart(array $item): ?array
    {
        $text = (string)$item['text'];
        $label = (string)$item['label'];
        $plain = (string)$item['plain'];
        $inner = (string)($item['block']['inner'] ?? '');

        if ($label !== '' && preg_match('/^\s*(\d{1,3})\s*[.):-]\s*/u', $text, $m)) {
            return ['number' => (int)$m[1], 'inner' => $inner];
        }

        // "Nomor 1" sering ditulis pada baris sendiri; teks soal mengikuti di
        // paragraf berikutnya.
        if (preg_match('/^\s*(?:soal|nomor|no\.?)\s*[:.)-]?\s*(\d{1,3})\s*[:.)-]?\s*$/iu', $plain, $m) === 1) {
            return ['number' => (int)$m[1], 'inner' => ''];
        }

        $patterns = [
            '/^\s*(\d{1,3})\s*[.):-](?!\d)\s*(.+)$/u',
            '/^\s*\(\s*(\d{1,3})\s*\)\s*(.+)$/u',
            '/^\s*(?:soal|nomor|no\.?)\s*(\d{1,3})\s*[:.)-]?\s*(.+)$/iu',
            '/^\s*soal\s*ke\s*-?\s*(\d{1,3})\s*[:.)-]?\s*(.+)$/iu',
        ];
        foreach ($patterns as $pattern) {
            if (preg_match($pattern, $plain, $m) !== 1) {
                continue;
            }
            $body = trim($m[2]);
            if ($body === '' || $this->looksLikeSectionHeading($body)) {
                return null;
            }
            $prefixLength = mb_strlen($m[0]) - mb_strlen($body);
            return [
                'number' => (int)$m[1],
                'inner' => $this->stripTextPrefix($inner, $prefixLength),
            ];
        }

        return null;
    }

    /**
     * Kalimat pembuka daftar pernyataan menandai bahwa nomor berikutnya adalah
     * butir pernyataan, bukan nomor soal baru.
     *
     * @param array<string, mixed> $item
     */
    private function looksLikeStatementIntro(array $item): bool
    {
        $plain = trim((string)($item['plain'] ?? ''));
        if ($plain === '') {
            return false;
        }
        $plain = (string)preg_replace(
            '/^\s*(?:\d{1,3}\s*[.):-]\s*|(?:soal|nomor|no\.?)\s*[:.)-]?\s*\d{1,3}\s*[:.)-]?\s*)/iu',
            '',
            $plain
        );

        return preg_match(
            '/^\s*(?:(?:perhatikan|cermatilah|simaklah|bacalah|lihatlah|urutkan(?:lah)?|susun(?:lah)?|rangkaikan(?:lah)?|cocokkan(?:lah)?|pasangkan(?:lah)?|jodohkan(?:lah)?)\s+)?'
            . '(?:pernyataan|data|informasi|tabel|grafik|diagram|teks|bacaan|gambar|'
            . 'tindakan|pasangan|urutan|langkah(?:-langkah)?|tahap(?:an)?|proses|kegiatan|peristiwa|situasi|'
            . 'contoh|bagian|unsur|fakta|kriteria|indikator|daftar|keterangan)\s+'
            . '(?:\p{L}[\p{L}\p{N}\s-]{0,30}\s+)?'
            . '(?:berikut|di\s+bawah|di\s+atas)(?:\s+ini)?\b/iu',
            $plain
        ) === 1;
    }

    /**
     * @param array<string, mixed> $item
     * @return array{type:string, inner:string}|null
     */
    private function matchTypeStart(array $item): ?array
    {
        $plain = trim((string)$item['plain']);
        if ($plain === '') {
            return null;
        }
        $type = QuestionTypes::fromMarker($plain);
        if ($type === null) {
            return null;
        }

        $inner = (string)($item['block']['inner'] ?? '');
        $remainder = preg_replace(
            '/^\s*(?:[\[(]\s*[^\])]+\s*[\])]|(?:tipe|jenis|type)(?:\s*soal)?\s*[:：=-]\s*[^\s]+|\/\/[^\s]+)\s*/iu',
            '',
            $plain
        ) ?? $plain;
        $remainder = trim($remainder);
        $prefixLength = mb_strlen($plain) - mb_strlen($remainder);

        return [
            'type' => $type,
            'inner' => $this->stripTextPrefix($inner, $prefixLength),
        ];
    }

    /**
     * Deteksi penanda tipe dari seluruh naskah satu soal.
     *
     * @param array<int, array<string, mixed>> $items
     */
    private function detectExplicitType(string $inner, array $items): ?string
    {
        $candidates = [$inner];
        foreach ($items as $item) {
            $candidates[] = (string)($item['plain'] ?? '');
        }

        foreach ($candidates as $candidate) {
            $type = QuestionTypes::fromMarker(trim($candidate));
            if ($type !== null) {
                return $type;
            }
        }

        return null;
    }

    private function looksLikeSectionHeading(string $text): bool
    {
        $text = trim($text);
        if ($text === '' || mb_strlen($text) > 70) {
            return false;
        }
        $text = rtrim($text, " \t:：-");

        // Judul petunjuk template boleh memakai huruf biasa dan penomoran.
        if (preg_match(
            '/^(?:identitas(?:\s+dokumen)?|aturan\s+penulisan(?:\s+umum)?'
            . '|cara\s+sistem(?:\s+mengenali(?:\s+bentuk\s+soal)?)?'
            . '|cara\s+penulisan|petunjuk(?:\s+(?:pengisian|penulisan|umum))?'
            . '|area\s+penulisan(?:\s+soal)?|daftar\s+soal|bagian\s+soal'
            . '|contoh\s+penulisan|format\s+(?:word|cepat)|kunci\s+jawaban|pembahasan)\s*[:.]?$/iu',
            $text
        ) === 1) {
            return true;
        }

        $upper = mb_strtoupper($text);
        if ($upper !== $text) {
            return false;
        }
        return (bool)preg_match('/^(pilihan\s*ganda|esai|uraian|isian|benar\s*\/?\s*salah|bagian|petunjuk|instruksi|soal\s+uraian)\b/u', mb_strtolower($text));
    }

    /**
     * @param array<int, array<string, mixed>> $blocks
     */
    private function findKeySectionIndex(array $blocks): ?int
    {
        foreach ($blocks as $index => $block) {
            $plain = trim((string)($block['plain'] ?? ''));
            if ($plain === '') {
                continue;
            }
            if (preg_match('/^\s*(kunci\s+jawaban|kunci|answer\s*key)\s*:?\s*$/iu', $plain)) {
                return $index;
            }
        }
        return null;
    }

    /**
     * @param array<int, array<string, mixed>> $blocks
     * @return array<int, string>
     */
    private function parseKeySection(array $blocks): array
    {
        $start = $this->findKeySectionIndex($blocks);
        if ($start === null) {
            return [];
        }

        $keys = [];
        $sequence = 0;

        for ($i = $start + 1; $i < count($blocks); $i++) {
            $block = $blocks[$i];
            $cells = $block['cells'] ?? null;

            if (is_array($cells)) {
                foreach ($cells as $row) {
                    if (count($row) >= 2) {
                        $number = trim((string)($row[0]['plain'] ?? ''));
                        $key = trim((string)($row[1]['plain'] ?? ''));
                        if (preg_match('/^\d{1,3}$/', $number) && $key !== '') {
                            $keys[(int)$number] = $key;
                            continue;
                        }
                    }
                    $line = trim(implode(' ', array_map(
                        static fn(array $cell): string => (string)($cell['plain'] ?? ''),
                        $row
                    )));
                    $this->parseKeyLine($line, $keys, $sequence);
                }
                continue;
            }

            $plain = trim((string)($block['plain'] ?? ''));
            if ($plain === '') {
                continue;
            }
            foreach (preg_split('/<br\s*\/?>/i', (string)($block['html'] ?? '')) ?: [$plain] as $htmlLine) {
                $line = trim(HtmlSanitizer::toPlainText($htmlLine));
                $this->parseKeyLine($line, $keys, $sequence);
            }
        }

        return $keys;
    }

    /**
     * @param array<int, string> $keys
     */
    private function parseKeyLine(string $line, array &$keys, int &$sequence): void
    {
        if ($line === '') {
            return;
        }

        if (preg_match('/^\s*(\d{1,3})\s*[.)]?\s+(.+)$/u', $line, $m)) {
            $number = (int)$m[1];
            $key = trim($m[2]);
            if ($key !== '') {
                $keys[$number] = $key;
                $sequence = max($sequence, $number);
                return;
            }
        }

        if (preg_match('/^\s*(\d{1,3})\s*[.)]\s*([A-H](?:\s*[,;\/]\s*[A-H])*)\s*$/u', $line, $m)) {
            $keys[(int)$m[1]] = trim($m[2]);
            $sequence = max($sequence, (int)$m[1]);
            return;
        }

        // Satu baris berisi beberapa pasangan: "1. A  2. B  3. C".
        if (preg_match_all('/(\d{1,3})\s*[.)]\s*([A-H](?:\s*[,;\/]\s*[A-H])*)/u', $line, $all, PREG_SET_ORDER)) {
            foreach ($all as $match) {
                $keys[(int)$match[1]] = trim($match[2]);
                $sequence = max($sequence, (int)$match[1]);
            }
        }
    }

    /**
     * @param array<string, mixed> $question
     * @param array<int, string> $keys
     * @param array{id:int, code:string, name:string} $subject
     * @return array<string, mixed>
     */
    private function buildRow(array $question, array $keys, array $subject, int $sequence, string $tempDir): array
    {
        $number = (int)($question['number'] ?? $sequence);
        $errors = [];
        $warnings = [];
        $parts = (array)($question['parts'] ?? []);
        $items = (array)($question['items'] ?? []);
        $images = array_values(array_unique((array)($question['images'] ?? [])));
        $questionType = 'essay';

        $explicitType = (string)($question['explicit_type'] ?? '');
        if ($explicitType === '') {
            $explicitType = (string)($this->detectExplicitType(
                HtmlSanitizer::toPlainText($this->composeHtml($parts)),
                $items
            ) ?? '');
        }
        if ($explicitType !== '') {
            foreach ($parts as &$part) {
                $part = QuestionTypes::stripMarker((string)$part);
            }
            unset($part);
            foreach ($items as &$item) {
                foreach (['inner', 'html', 'plain'] as $field) {
                    if (array_key_exists($field, $item)) {
                        $item[$field] = QuestionTypes::stripMarker((string)$item[$field]);
                    }
                }
            }
            unset($item);
        }

        $inlineKey = '';
        $titleCheck = $this->extractInlineKey((string)end($parts));
        if ($titleCheck !== null) {
            $parts[count($parts) - 1] = $titleCheck['html'];
            $inlineKey = $titleCheck['key'];
        }

        $optionCandidates = [];
        $bodyParts = [];
        $matchingTable = null;
        $explanation = '';

        foreach ($items as $block) {
            $blockPlain = trim((string)($block['plain'] ?? ''));
            $blockInner = (string)($block['inner'] ?? '');
            $blockHtml = (string)($block['html'] ?? $blockInner);
            $blockLabel = trim((string)($block['label'] ?? ''));
            $blockText = $blockLabel !== '' ? $blockLabel . ' ' . $blockPlain : $blockPlain;

            if ($blockPlain === '' && empty($block['images'])) {
                continue;
            }
            if (QuestionTypes::fromMarker($blockPlain) !== null) {
                continue;
            }

            if (($block['kind'] ?? '') === 'table' && is_array($block['cells'] ?? null)) {
                $columns = $this->tableColumnCount($block['cells']);
                $isMatchingContext = $explicitType === QuestionTypes::MATCHING
                    || $this->looksLikeMatching($this->composeHtml($parts));
                if (($columns === 2 || ($columns === 3 && $this->isNumberedMatchingTable($block['cells'])))
                    && $isMatchingContext
                    && $matchingTable === null
                ) {
                    $matchingTable = $block['cells'];
                    continue;
                }
                $bodyParts[] = $blockInner;
                continue;
            }

            // Kunci inline: "Kunci: A" / "Jawaban: ..."
            $keyLine = $this->extractKeyLine($blockText);
            if ($keyLine !== null) {
                $inlineKey = $keyLine;
                continue;
            }

            $explanationLine = $this->extractExplanationLine($blockText);
            if ($explanationLine !== null) {
                $explanation = $explanationLine;
                continue;
            }

            $option = empty($block['_statement_item'])
                ? $this->matchOptionStart($blockText, $blockInner)
                : null;
            if ($option !== null) {
                $optionCandidates[] = [
                    'letter' => $option['letter'],
                    'inner' => $option['inner'],
                    'parts' => $option['inner'] !== '' ? [$option['inner']] : [],
                    'images' => (array)($block['images'] ?? []),
                    'bold' => $this->isFullyStyled($option['inner']),
                ];
                continue;
            }

            if ($optionCandidates !== []) {
                if (!$this->isOptionContinuation($block, $optionCandidates)) {
                    $bodyParts[] = $blockHtml;
                    $keyFromBody = $this->extractInlineKey($blockHtml);
                    if ($keyFromBody !== null) {
                        $bodyParts[count($bodyParts) - 1] = $keyFromBody['html'];
                        $inlineKey = $keyFromBody['key'];
                    }
                    continue;
                }

                $last = count($optionCandidates) - 1;
                $optionCandidates[$last]['parts'][] = $blockInner;
                $optionCandidates[$last]['images'] = array_merge(
                    (array)$optionCandidates[$last]['images'],
                    (array)($block['images'] ?? [])
                );
                if ($this->isFullyStyled($blockInner)) {
                    $optionCandidates[$last]['bold'] = $optionCandidates[$last]['bold'] && true;
                }
                continue;
            }

            $bodyParts[] = $blockHtml;
            $keyFromBody = $this->extractInlineKey($blockHtml);
            if ($keyFromBody !== null) {
                $bodyParts[count($bodyParts) - 1] = $keyFromBody['html'];
                $inlineKey = $keyFromBody['key'];
            }
        }

        // Opsi bisa berupa tabel 2 kolom (atau 3 kolom dengan nomor di kolom pertama) untuk soal menjodohkan.
        $matchingPairs = [];
        if ($matchingTable !== null) {
            $cols = $this->tableColumnCount($matchingTable);
            $leftIdx = $cols === 3 ? 1 : 0;
            $rightIdx = $cols === 3 ? 2 : 1;
            foreach ($matchingTable as $rowIdx => $row) {
                if (count($row) <= $rightIdx) {
                    continue;
                }
                if ($cols === 3 && $rowIdx === 0) {
                    $firstCell = mb_strtolower(trim((string)($row[0]['plain'] ?? '')));
                    if ($firstCell === 'no' || $firstCell === 'no.' || $firstCell === '#') {
                        continue;
                    }
                }
                $left = HtmlSanitizer::sanitize((string)($row[$leftIdx]['html'] ?? ''));
                $right = HtmlSanitizer::sanitize((string)($row[$rightIdx]['html'] ?? ''));
                if (HtmlSanitizer::toPlainText($left) === '' || HtmlSanitizer::toPlainText($right) === '') {
                    continue;
                }
                $matchingPairs[] = ['left' => $left, 'right' => $right];
            }
        }

        if ($explicitType === '') {
            $cueKey = $inlineKey;
            if ($cueKey === '' && isset($keys[$number])) {
                $cueKey = $keys[$number];
            }
            $cueOptions = [];
            foreach ($optionCandidates as $opt) {
                $cueOptions[] = HtmlSanitizer::toPlainText($this->composeHtml((array)($opt['parts'] ?? [])));
            }
            $cueType = $this->detectQuestionCues(
                HtmlSanitizer::toPlainText($this->composeHtml(array_merge($parts, $bodyParts))),
                $cueKey,
                $cueOptions,
                $matchingPairs
            );
            if ($cueType !== null) {
                $explicitType = $cueType;
            }
        }

        $uppercase = array_values(array_filter($optionCandidates, static fn(array $opt): bool => preg_match('/^[A-H]$/', $opt['letter']) === 1));
        $lowercase = array_values(array_filter($optionCandidates, static fn(array $opt): bool => preg_match('/^[a-h]$/', $opt['letter']) === 1));

        $chosenOptions = $uppercase;
        if ($chosenOptions === [] && count($lowercase) >= 2) {
            $stem = HtmlSanitizer::toPlainText($this->composeHtml(array_merge($parts, $bodyParts)));
            if (!$this->looksLikeEssay($stem) || $this->hasExplicitLetterKey($inlineKey)) {
                $chosenOptions = $lowercase;
            }
        }

        // Huruf asli dari naskah dipertahankan. Opsi yang disalin tidak
        // berurutan (misalnya A, C, D) tidak boleh diberi huruf ulang A, B, C.
        $seenLetters = [];
        $orderedOptions = [];
        foreach ($chosenOptions as $opt) {
            $letter = (string)($opt['letter'] ?? '');
            if ($letter === '') {
                continue;
            }
            if (isset($seenLetters[$letter])) {
                $warnings[] = 'Opsi ' . $letter . ' ditemukan lebih dari satu; yang pertama dipakai.';
                continue;
            }
            $seenLetters[$letter] = true;
            $orderedOptions[$letter] = $opt;
        }
        ksort($orderedOptions, SORT_STRING);
        $chosenOptions = array_values($orderedOptions);

        if ($matchingPairs !== [] && $this->looksLikeMatching($this->composeHtml(array_merge($parts, $bodyParts)))) {
            $questionType = 'matching';
            $options = [];
            foreach ($matchingPairs as $index => $pair) {
                $options[] = [
                    'option_key' => chr(65 + $index),
                    'option_text' => $pair['left'],
                    'match_text' => $pair['right'],
                    'is_correct' => 1,
                ];
            }
            $correctDisplay = count($options) . ' pasangan';
        } elseif ($chosenOptions !== []) {
            $options = [];
            foreach ($chosenOptions as $opt) {
                $options[] = [
                    'option_key' => (string)$opt['letter'],
                    'option_text' => HtmlSanitizer::sanitize($this->composeHtml($opt['parts'])),
                    'match_text' => null,
                    'is_correct' => 0,
                ];
            }

            $isTrueFalse = $this->isTrueFalseOptions($options);
            $key = $inlineKey;
            if ($key === '' && isset($keys[$number])) {
                $key = $keys[$number];
            }

            if ($key === '') {
                $boldLetter = null;
                foreach ($chosenOptions as $opt) {
                    if (!empty($opt['bold'])) {
                        if ($boldLetter !== null) {
                            $boldLetter = null;
                            break;
                        }
                        $boldLetter = (string)$opt['letter'];
                    }
                }
                if ($boldLetter !== null) {
                    $key = $boldLetter;
                    $warnings[] = 'Kunci tidak eksplisit; ditebak dari opsi yang ditebalkan/digarisi bawah: ' . $key . '. Periksa kembali.';
                }
            }

            if ($isTrueFalse) {
                $questionType = 'true_false';
                $tf = $this->normalizeTrueFalseKey($key);
                if ($tf === null) {
                    $tf = $this->guessTrueFalseFromText(HtmlSanitizer::toPlainText($this->composeHtml(array_merge($parts, $bodyParts))));
                }
                if ($tf === null) {
                    $errors[] = 'Kunci jawaban benar/salah harus BENAR atau SALAH';
                }
                $options = [
                    ['option_key' => 'BENAR', 'option_text' => 'Benar', 'match_text' => null, 'is_correct' => $tf === 'BENAR' ? 1 : 0],
                    ['option_key' => 'SALAH', 'option_text' => 'Salah', 'match_text' => null, 'is_correct' => $tf === 'SALAH' ? 1 : 0],
                ];
                $correctDisplay = $tf ?? '';
            } else {
                $letters = $this->normalizeKeyLetters($key);
                if ($letters === []) {
                    $errors[] = 'Kunci jawaban tidak ditemukan. Tulis "Kunci: A" setelah soal atau bagian KUNCI JAWABAN.';
                    $correctDisplay = '';
                    $questionType = 'single_choice';
                } else {
                    $questionType = count($letters) > 1 ? 'multiple_choice' : 'single_choice';
                    $available = array_column($options, 'option_key');
                    foreach ($letters as $letter) {
                        if (!in_array($letter, $available, true)) {
                            $errors[] = "Kunci jawaban '{$letter}' tidak sesuai dengan opsi yang tersedia (" . implode(', ', $available) . ')';
                        }
                    }
                    foreach ($options as &$option) {
                        $option['is_correct'] = in_array($option['option_key'], $letters, true) ? 1 : 0;
                    }
                    unset($option);
                    $correctDisplay = implode(', ', $letters);
                }
            }
        } else {
            $key = $inlineKey;
            if ($key === '' && isset($keys[$number])) {
                $key = $keys[$number];
            }
            $stem = HtmlSanitizer::toPlainText($this->composeHtml(array_merge($parts, $bodyParts)));
            $tf = $this->normalizeTrueFalseKey($key);
            if ($tf !== null && $this->looksLikeTrueFalsePrompt($stem)) {
                $questionType = 'true_false';
                $options = [
                    ['option_key' => 'BENAR', 'option_text' => 'Benar', 'match_text' => null, 'is_correct' => $tf === 'BENAR' ? 1 : 0],
                    ['option_key' => 'SALAH', 'option_text' => 'Salah', 'match_text' => null, 'is_correct' => $tf === 'SALAH' ? 1 : 0],
                ];
                $correctDisplay = $tf;
            } elseif ($key !== '' && (!$this->looksLikeEssay($stem) || $this->isShortAnswerKey($key))) {
                $questionType = 'short_answer';
                $alternatives = $this->splitShortAnswers($key);
                if ($alternatives === []) {
                    $errors[] = 'Kunci jawaban isian singkat kosong.';
                }
                $options = [];
                foreach ($alternatives as $index => $answer) {
                    $options[] = [
                        'option_key' => 'A' . ($index + 1),
                        'option_text' => HtmlSanitizer::fromPlainText($answer),
                        'match_text' => null,
                        'is_correct' => 1,
                    ];
                }
                $correctDisplay = implode(' | ', $alternatives);
            } else {
                $questionType = 'essay';
                $options = [];
                $correctDisplay = '';
                if (!$this->looksLikeEssay($stem)) {
                    $warnings[] = 'Tidak ada kunci jawaban; soal dianggap esai (dinilai manual).';
                }
            }
        }

        $questionHtml = HtmlSanitizer::sanitize($this->composeHtml(array_merge($parts, $bodyParts)));

        if (HtmlSanitizer::isEmpty($questionHtml)) {
            $errors[] = 'Teks soal kosong.';
        }

        if ($explicitType !== '') {
            $plainStem = HtmlSanitizer::toPlainText($this->composeHtml(array_merge($parts, $bodyParts)));
            $key = $inlineKey;
            if ($key === '' && isset($keys[$number])) {
                $key = $keys[$number];
            }
            [$options, $correctDisplay] = $this->applyExplicitQuestionType(
                $explicitType,
                $options,
                $matchingPairs,
                $key,
                $plainStem,
                $errors,
                $warnings
            );
            $questionType = $explicitType;
        }

        if (in_array($questionType, ['single_choice', 'multiple_choice'], true) && count($options) < 2) {
            $errors[] = 'Pilihan ganda minimal memiliki 2 opsi.';
        }

        $imageTemp = $this->usableImage($images, $tempDir, $warnings);

        return [
            'row_index' => $sequence,
            'question_number' => $number,
            'subject_id' => $subject['id'],
            'subject_code' => $subject['code'],
            'subject_name' => $subject['name'],
            'question_type' => $questionType,
            'question_text' => $questionHtml,
            'options' => $options,
            'correct_answer' => $correctDisplay,
            'explanation' => $explanation,
            'topic' => null,
            'image_temp' => $imageTemp,
            'warnings' => $warnings,
            'errors' => $errors,
            'needs_fix' => $errors !== [],
            'status' => $errors === [] ? 'valid' : 'needs_fix',
            'status_label' => $errors === [] ? 'Siap diimpor' : 'Perlu perbaikan',
        ];
    }

    /**
     * @param array<int, array<string, mixed>> $rows
     * @return array<int, string>
     */
    private function collectWarnings(array $rows): array
    {
        $warnings = [];
        foreach ($rows as $row) {
            foreach ((array)($row['warnings'] ?? []) as $warning) {
                $warnings[] = 'Soal #' . (int)$row['row_index'] . ': ' . $warning;
            }
        }
        return $warnings;
    }

    /**
     * @param array<string, mixed> $block
     * @return array{html:string, key:string}|null
     */
    private function extractInlineKey(string $html): ?array
    {
        $plain = HtmlSanitizer::toPlainText($html);
        if ($plain === '') {
            return null;
        }
        if (!preg_match('/(?:kunci(?:\s+jawaban)?|jawaban)\s*[:：]\s*(.+)$/iu', $plain, $m)) {
            return null;
        }
        $key = trim($m[1]);
        $suffixLength = mb_strlen($plain) - mb_strpos($plain, $m[0]);
        $clean = $this->stripTextSuffix($html, $suffixLength);
        return ['html' => trim($clean), 'key' => $key];
    }

    private function extractKeyLine(string $text): ?string
    {
        if (preg_match('/^\s*(?:kunci(?:\s+jawaban)?|jawaban|answer|key)\s*[:：=>-]\s*(.+)$/iu', $text, $m)) {
            return trim($m[1]);
        }
        return null;
    }

    private function extractExplanationLine(string $text): ?string
    {
        if (preg_match('/^\s*(?:pembahasan|penjelasan|explanation)\s*[:：]\s*(.+)$/iu', $text, $m)) {
            return trim($m[1]);
        }
        return null;
    }

    /**
     * @return array{letter:string, inner:string}|null
     */
    private function matchOptionStart(string $text, string $inner): ?array
    {
        $patterns = [
            '/^\s*([A-H])\s*[.):=\-]\s*(.+)$/u',
            '/^\s*([a-h])\s*[.):=\-]\s*(.+)$/u',
            '/^\s*[\[(]\s*([A-Ha-h])\s*[\])]\s*(.+)$/u',
        ];
        foreach ($patterns as $pattern) {
            // Huruf opsi bisa berasal dari numbering otomatis Word, bukan isi paragraf.
            foreach ([true, false] as $fromInner) {
                $source = $fromInner ? $inner : $text;
                if (preg_match($pattern, $source, $m) !== 1) {
                    continue;
                }
                $body = trim($m[2]);
                if ($body === '' || $this->looksLikeSectionHeading($body)) {
                    continue;
                }
                $prefixLength = mb_strlen($m[0]) - mb_strlen($body);
                return [
                    'letter' => strtoupper($m[1]),
                    'inner' => $fromInner ? $this->stripTextPrefix($inner, $prefixLength) : $inner,
                ];
            }
        }
        return null;
    }

    /**
     * @param array<int, array<string, mixed>> $parts
     */
    private function composeHtml(array $parts): string
    {
        $html = '';
        $buffer = [];
        foreach ($parts as $part) {
            $part = trim((string)$part);
            if ($part === '') {
                continue;
            }
            if (preg_match('/^<(table|p|ul|ol|blockquote|h[1-4])\b/i', $part)) {
                if ($buffer !== []) {
                    $html .= '<p>' . implode('<br>', $buffer) . '</p>';
                    $buffer = [];
                }
                $html .= $part;
            } else {
                $buffer[] = $part;
            }
        }
        if ($buffer !== []) {
            $html .= '<p>' . implode('<br>', $buffer) . '</p>';
        }
        return $html;
    }

    private function stripTextPrefix(string $html, int $chars): string
    {
        return $this->removeTextChars($html, $chars, true);
    }

    private function stripTextSuffix(string $html, int $chars): string
    {
        return $this->removeTextChars($html, $chars, false);
    }

    private function removeTextChars(string $html, int $chars, bool $fromStart): string
    {
        $html = trim($html);
        if ($html === '' || $chars <= 0) {
            return $html;
        }

        $doc = new DOMDocument();
        $previous = libxml_use_internal_errors(true);
        $ok = $doc->loadHTML(
            '<?xml encoding="UTF-8"><div id="prefix-root">' . $html . '</div>',
            LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD | LIBXML_NONET
        );
        libxml_clear_errors();
        libxml_use_internal_errors($previous);
        if (!$ok) {
            return $html;
        }

        $root = null;
        foreach ($doc->childNodes as $child) {
            if ($child instanceof DOMElement && $child->getAttribute('id') === 'prefix-root') {
                $root = $child;
                break;
            }
        }
        if (!$root instanceof DOMElement) {
            return $html;
        }

        $remaining = $chars;
        $this->removeFromNode($root, $remaining, $fromStart);

        $out = '';
        foreach ($root->childNodes as $child) {
            $out .= $doc->saveHTML($child);
        }
        return trim($out);
    }

    private function removeFromNode(DOMNode $node, int &$remaining, bool $fromStart): void
    {
        if ($remaining <= 0) {
            return;
        }

        $children = [];
        foreach ($node->childNodes as $child) {
            $children[] = $child;
        }
        if (!$fromStart) {
            $children = array_reverse($children);
        }

        foreach ($children as $child) {
            if ($remaining <= 0) {
                return;
            }
            if ($child->nodeType === XML_TEXT_NODE) {
                $text = (string)$child->nodeValue;
                $length = mb_strlen($text);
                if ($length === 0) {
                    continue;
                }
                if ($length <= $remaining) {
                    $child->nodeValue = '';
                    $remaining -= $length;
                } else {
                    $child->nodeValue = $fromStart
                        ? mb_substr($text, $remaining)
                        : mb_substr($text, 0, $length - $remaining);
                    $remaining = 0;
                }
            } elseif ($child->nodeType === XML_ELEMENT_NODE) {
                $this->removeFromNode($child, $remaining, $fromStart);
            }
        }
    }

    private function isFullyStyled(string $html): bool
    {
        $plain = HtmlSanitizer::toPlainText($html);
        if ($plain === '') {
            return false;
        }

        $doc = new DOMDocument();
        $previous = libxml_use_internal_errors(true);
        $ok = $doc->loadHTML(
            '<?xml encoding="UTF-8"><div id="style-root">' . $html . '</div>',
            LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD | LIBXML_NONET
        );
        libxml_clear_errors();
        libxml_use_internal_errors($previous);
        if (!$ok) {
            return false;
        }

        $root = null;
        foreach ($doc->childNodes as $child) {
            if ($child instanceof DOMElement && $child->getAttribute('id') === 'style-root') {
                $root = $child;
                break;
            }
        }
        if (!$root instanceof DOMElement) {
            return false;
        }

        $found = false;
        $allStyled = true;
        foreach ($root->getElementsByTagName('*') as $element) {
            if (!in_array($element->localName, ['strong', 'b', 'u'], true)) {
                continue;
            }
            $found = true;
            foreach ($element->childNodes as $child) {
                if ($child->nodeType === XML_TEXT_NODE && trim((string)$child->nodeValue) !== '') {
                    continue 2;
                }
            }
        }

        // Cek apakah masih ada teks di luar tag strong/b/u.
        $textOutside = '';
        foreach ($root->childNodes as $child) {
            if ($child->nodeType === XML_TEXT_NODE) {
                $textOutside .= $child->nodeValue;
            } elseif ($child->nodeType === XML_ELEMENT_NODE && !in_array($child->localName, ['strong', 'b', 'u'], true)) {
                $textOutside .= HtmlSanitizer::toPlainText($doc->saveHTML($child));
            }
        }

        return $found && $allStyled && trim($textOutside) === '';
    }

    /**
     * @param array<int, array<int, array{html:string, plain:string}>> $cells
     */
    private function tableColumnCount(array $cells): int
    {
        $max = 0;
        foreach ($cells as $row) {
            $max = max($max, count($row));
        }
        return $max;
    }

    private function looksLikeMatching(string $html): bool
    {
        return (bool)preg_match('/jodohkan|pasangkan|hubungkan|cocokkan|tarik\s+garis|match/iu', HtmlSanitizer::toPlainText($html));
    }

    /**
     * @param array<int, array<int, array{html:string, plain:string}>> $cells
     */
    private function isNumberedMatchingTable(array $cells): bool
    {
        $checked = 0;
        foreach ($cells as $rowIdx => $row) {
            if (count($row) < 3) {
                continue;
            }
            $first = trim((string)($row[0]['plain'] ?? ''));
            if ($rowIdx === 0 && preg_match('/^(?:no\.?|#)$/iu', $first) === 1) {
                continue;
            }
            if (preg_match('/^(?:\d{1,3}|[A-Za-z])[.)]?$/u', $first) !== 1) {
                return false;
            }
            $checked++;
        }
        return $checked >= 2;
    }

    /**
     * Tentukan apakah blok setelah opsi masih lanjutan opsi yang sama atau
     * sudah menjadi bagian naskah soal. Paragraf RTL, tabel, dan paragraf
     * panjang diperlakukan sebagai naskah agar tidak menempel ke opsi akhir.
     *
     * @param array<string, mixed> $block
     * @param array<int, array<string, mixed>> $options
     */
    private function isOptionContinuation(array $block, array $options): bool
    {
        if (!empty($block['rtl']) || ($block['kind'] ?? '') === 'table') {
            return false;
        }

        $plain = trim((string)($block['plain'] ?? ''));
        if ($plain === '') {
            return !empty($block['images']);
        }
        if (mb_strlen($plain) > 160) {
            return false;
        }

        $last = end($options);
        $lastText = $last !== false ? HtmlSanitizer::toPlainText($this->composeHtml((array)($last['parts'] ?? []))) : '';
        if (preg_match('/[.!?;:]$/u', trim($lastText)) === 1) {
            return false;
        }

        return true;
    }

    private function looksLikeEssay(string $text): bool
    {
        return (bool)preg_match(
            '/\b(jelaskan|uraikan|sebutkan|tuliskan|bandingkan|analisis|mengapa|bagaimana|deskripsikan|berikan|hitunglah|tentukan|buktikan|simpulkan)\b/iu',
            $text
        );
    }

    private function looksLikeTrueFalsePrompt(string $text): bool
    {
        return (bool)preg_match(
            '/\b(?:benar\s*(?:\/|atau)\s*salah|salah\s*(?:\/|atau)\s*benar'
            . '|true\s*(?:\/|atau)\s*false|false\s*(?:\/|atau)\s*true'
            . '|nyatakan(?:lah)?(?:\s+pernyataan)?'
            . '|pernyataan\s+(?:berikut\s+)?(?:benar|salah)'
            . '|pernyataan\s*[:=]|apakah\s+pernyataan\b)/iu',
            $text
        );
    }

    private function looksLikeSingleChoicePrompt(string $text): bool
    {
        return (bool)preg_match(
            '/\b(?:pilih(?:lah)?\s+(?:satu\s+)?(?:jawaban\s+)?(?:yang\s+)?(?:paling\s+)?tepat'
            . '|jawaban\s+(?:yang\s+)?(?:paling\s+)?tepat'
            . '|pernyataan\s+(?:yang\s+)?(?:paling\s+)?tepat'
            . '|pernyataan\s+tersebut\s+kurang\s+tepat\s+karena'
            . '|yang\s+paling\s+tepat\s+(?:adalah|ialah)|alasan\s+(?:yang\s+)?tepat'
            . '|manakah\s+(?:jawaban|pernyataan)\s+(?:yang\s+)?tepat)\b/iu',
            $text
        );
    }

    private function looksLikeMultipleChoicePrompt(string $text): bool
    {
        return (bool)preg_match(
            '/\b(?:pilih(?:lah)?\s+(?:dua|beberapa|semua|lebih\s+dari\s+satu)'
            . '|(?:dua|beberapa|semua)\s+(?:jawaban|opsi|pernyataan)\s+(?:yang\s+)?(?:benar|tepat|sesuai)'
            . '|jawaban\s+(?:yang\s+)?benar\s+(?:adalah|ialah))\b/iu',
            $text
        );
    }

    /**
     * Petunjuk tambahan dari kalimat soal, kunci, dan bentuk opsi. Dipakai
     * ketika guru tidak menulis penanda tipe secara eksplisit.
     *
     * @param array<int, string> $options
     * @param array<int, array{left:string, right:string}> $pairs
     */
    private function detectQuestionCues(string $stem, string $key, array $options, array $pairs): ?string
    {
        $text = mb_strtolower(trim($stem));
        $key = trim($key);
        $optionCount = count($options);
        $letterKey = $this->normalizeKeyLetters($key);
        $isLetterChoice = $letterKey !== [] && $optionCount >= 2;

        if (preg_match('/jodohkan|pasangkan|hubungkan|pasangan\s+(?:kata|istilah)|match/iu', $text) === 1
            && (count($pairs) >= 2 || $optionCount >= 2)) {
            return QuestionTypes::MATCHING;
        }

        if ($this->areTrueFalseTexts($options)
            || (!$isLetterChoice
                && $this->normalizeTrueFalseKey($key) !== null
                && $this->looksLikeTrueFalsePrompt($text))) {
            return QuestionTypes::TRUE_FALSE;
        }

        if ($this->looksLikeMultipleChoicePrompt($text) && $optionCount >= 2) {
            return QuestionTypes::MULTIPLE_CHOICE;
        }
        if (count($letterKey) > 1 && $optionCount >= 2) {
            return QuestionTypes::MULTIPLE_CHOICE;
        }
        if ($this->looksLikeSingleChoicePrompt($text) && $optionCount >= 2) {
            return QuestionTypes::SINGLE_CHOICE;
        }
        if ($isLetterChoice) {
            return QuestionTypes::SINGLE_CHOICE;
        }

        if ($key !== '' && $optionCount < 2 && $this->isShortAnswerKey($key)
            && preg_match('/isi\s+(?:titik|tempat)|lengkapi|jawaban\s+singkat|jawablah\s+singkat/iu', $text) === 1) {
            return QuestionTypes::SHORT_ANSWER;
        }

        if ($key === '' && $optionCount < 2
            && preg_match('/jelaskan|uraikan|analisis|bandingkan|buktikan|simpulkan|deskripsikan/iu', $text) === 1) {
            return QuestionTypes::ESSAY;
        }

        return null;
    }

    /**
     * @param array<int, string> $texts
     */
    private function areTrueFalseTexts(array $texts): bool
    {
        if (count($texts) !== 2) {
            return false;
        }
        $values = array_map(
            static fn(string $text): string => strtoupper(trim($text)),
            $texts
        );
        sort($values);
        return $values === ['B', 'S']
            || $values === ['BENAR', 'SALAH']
            || $values === ['FALSE', 'TRUE'];
    }

    private function hasExplicitLetterKey(string $key): bool
    {
        return $this->normalizeKeyLetters($key) !== [];
    }

    /**
     * @return array<int, string>
     */
    private function normalizeKeyLetters(string $key): array
    {
        $key = strtoupper(trim($key));
        $key = rtrim($key, " .:;,)");
        $key = preg_replace('/\s+/u', ' ', $key) ?? $key;

        // Hanya terima bentuk kunci huruf: "A", "A, C", "A dan C", "A/C".
        if (preg_match('/^[A-H](?:\s*(?:,|;|\/|&|\+|DAN|AND|ATAU|OR)?\s*[A-H])*$/u', $key) !== 1) {
            return [];
        }
        if (!preg_match_all('/[A-H]/', $key, $matches)) {
            return [];
        }
        return array_values(array_unique($matches[0]));
    }

    private function isShortAnswerKey(string $key): bool
    {
        $alternatives = $this->splitShortAnswers($key);
        if (count($alternatives) > 1) {
            return true;
        }
        return mb_strlen(trim($key)) <= 80;
    }

    private function normalizeTrueFalseKey(string $key): ?string
    {
        $value = strtoupper(trim($key));
        if ($value === '') {
            return null;
        }
        if (in_array($value, ['BENAR', 'TRUE', 'B', '1', 'T', 'YA'], true)) {
            return 'BENAR';
        }
        if (in_array($value, ['SALAH', 'FALSE', 'S', '0', 'F', 'TIDAK'], true)) {
            return 'SALAH';
        }
        return null;
    }

    private function guessTrueFalseFromText(string $text): ?string
    {
        if ($this->normalizeTrueFalseKey($text) !== null) {
            return $this->normalizeTrueFalseKey($text);
        }
        return null;
    }

    /**
     * Terapkan tipe yang dinyatakan eksplisit guru, misalnya "[PG]",
     * "(Esai)", atau "Tipe: Isian Singkat".
     *
     * @param array<int, array<string, mixed>> $options
     * @param array<int, array{left:string, right:string}> $pairs
     * @return array{0:array<int, array<string, mixed>>, 1:string}
     */
    private function applyExplicitQuestionType(
        string $type,
        array $options,
        array $pairs,
        string $key,
        string $stem,
        array &$errors,
        array &$warnings
    ): array {
        // Kunci dikelola ulang sesuai tipe eksplisit, jadi hapus error kunci
        // dari klasifikasi umum yang sudah tidak relevan.
        $errors = array_values(array_filter(
            $errors,
            static fn(string $message): bool => !str_contains($message, 'Kunci jawaban tidak ditemukan. Tulis "Kunci: A"')
                && !str_contains($message, 'Kunci jawaban benar/salah harus BENAR atau SALAH')
        ));

        if ($type === QuestionTypes::ESSAY) {
            $warnings = array_values(array_filter(
                $warnings,
                static fn(string $message): bool => !str_contains($message, 'Tidak ada kunci jawaban; soal dianggap esai')
            ));
            return [[], ''];
        }

        if ($type === QuestionTypes::TRUE_FALSE) {
            $tf = $this->normalizeTrueFalseKey($key) ?? $this->guessTrueFalseFromText($stem);
            if ($tf === null) {
                $errors[] = 'Tipe Benar/Salah memerlukan kunci BENAR atau SALAH.';
            }
            return [[
                ['option_key' => 'BENAR', 'option_text' => 'Benar', 'match_text' => null, 'is_correct' => $tf === 'BENAR' ? 1 : 0],
                ['option_key' => 'SALAH', 'option_text' => 'Salah', 'match_text' => null, 'is_correct' => $tf === 'SALAH' ? 1 : 0],
            ], $tf ?? ''];
        }

        if ($type === QuestionTypes::SHORT_ANSWER) {
            $answers = $this->splitShortAnswers($key);
            if ($answers === []) {
                $errors[] = 'Tipe isian singkat memerlukan kunci jawaban setelah "Jawaban:".';
            }
            $built = [];
            foreach ($answers as $index => $answer) {
                $built[] = [
                    'option_key' => 'A' . ($index + 1),
                    'option_text' => HtmlSanitizer::fromPlainText($answer),
                    'match_text' => null,
                    'is_correct' => 1,
                ];
            }
            return [$built, implode(' | ', $answers)];
        }

        if ($type === QuestionTypes::MATCHING) {
            if ($pairs === []) {
                $pairs = $this->parseMatchingPairs($options, $stem);
            }
            if (count($pairs) < 2) {
                $errors[] = 'Tipe menjodohkan memerlukan minimal 2 pasangan, misalnya "A. Ibadah = Penyembahan".';
            }
            $built = [];
            foreach ($pairs as $index => $pair) {
                $built[] = [
                    'option_key' => chr(65 + $index),
                    'option_text' => HtmlSanitizer::sanitize($pair['left']),
                    'match_text' => HtmlSanitizer::sanitize($pair['right']),
                    'is_correct' => 1,
                ];
            }
            return [$built, count($built) . ' pasangan'];
        }

        if ($options === [] && $pairs !== []) {
            foreach ($pairs as $index => $pair) {
                $options[] = [
                    'option_key' => chr(65 + $index),
                    'option_text' => HtmlSanitizer::sanitize($pair['left']),
                    'match_text' => null,
                    'is_correct' => 0,
                ];
            }
        }
        if ($options === []) {
            $errors[] = 'Tipe pilihan ganda memerlukan opsi A, B, C, dan seterusnya.';
            return [[], ''];
        }

        $letters = $this->normalizeKeyLetters($key);
        if ($letters === []) {
            $errors[] = 'Kunci jawaban tidak ditemukan. Tulis "Kunci: A" atau "Kunci: A, C".';
            return [$options, ''];
        }
        if ($type === QuestionTypes::SINGLE_CHOICE && count($letters) > 1) {
            $warnings[] = 'Tipe Pilihan Ganda hanya memakai kunci pertama. Ubah ke PG Kompleks bila semua kunci benar.';
            $letters = [$letters[0]];
        }
        $available = array_map(static fn(array $option): string => (string)($option['option_key'] ?? ''), $options);
        foreach ($letters as $letter) {
            if (!in_array($letter, $available, true)) {
                $errors[] = "Kunci jawaban '{$letter}' tidak sesuai dengan opsi yang tersedia (" . implode(', ', $available) . ')';
            }
        }
        foreach ($options as &$option) {
            $option['is_correct'] = in_array((string)$option['option_key'], $letters, true) ? 1 : 0;
        }
        unset($option);

        return [$options, implode(', ', $letters)];
    }

    /**
     * @param array<int, array<string, mixed>> $options
     * @return array<int, array{left:string, right:string}>
     */
    private function parseMatchingPairs(array $options, string $stem): array
    {
        $lines = [];
        foreach ($options as $option) {
            $lines[] = HtmlSanitizer::toPlainText((string)($option['option_text'] ?? ''));
        }
        foreach (preg_split('/\R+/u', $stem) ?: [] as $line) {
            $lines[] = (string)$line;
        }

        $pairs = [];
        foreach ($lines as $line) {
            $trimmed = trim($line);
            $parts = preg_split('/\s*(?:=>|->|::)\s*/u', $trimmed, 2);
            if (!is_array($parts) || count($parts) !== 2) {
                $parts = preg_split('/\s*=\s*/u', $trimmed, 2);
            }
            if (!is_array($parts) || count($parts) !== 2) {
                continue;
            }
            $left = trim($parts[0]);
            $right = trim($parts[1]);
            if ($left === '' || $right === '') {
                continue;
            }
            $pairs[] = ['left' => $left, 'right' => $right];
        }

        return $pairs;
    }

    /**
     * @param array<int, array{option_key:string, option_text:string, match_text:?string, is_correct:int}> $options
     */
    private function isTrueFalseOptions(array $options): bool
    {
        if (count($options) !== 2) {
            return false;
        }
        $texts = array_map(
            static fn(array $opt): string => strtoupper(trim(HtmlSanitizer::toPlainText($opt['option_text']))),
            $options
        );
        sort($texts);
        return $texts === ['BENAR', 'SALAH']
            || $texts === ['B', 'S']
            || $texts === ['FALSE', 'TRUE'];
    }

    /**
     * @return array<int, string>
     */
    private function splitShortAnswers(string $key): array
    {
        $parts = preg_split('/\r\n|\r|\n|\||;|(?:\s+atau\s+|\s+\/\s+)/iu', $key) ?: [];
        $answers = [];
        foreach ($parts as $part) {
            $part = trim($part);
            if ($part !== '') {
                $answers[] = $part;
            }
        }
        if ($answers === [] && trim($key) !== '') {
            $answers[] = trim($key);
        }
        return array_values(array_unique($answers));
    }

    /**
     * Generate Word template dengan contoh yang lolos preview apa adanya.
     */
    public function generateTemplate(): string
    {
        $subjects = $this->activeSubjects();
        $first = $subjects[array_key_first($subjects)] ?? null;
        $subjectLabel = $first !== null
            ? $first['name'] . ' (' . $first['code'] . ')'
            : 'Matematika (MAT)';

        $paragraphs = [
            ['text' => 'TEMPLATE PENULISAN SOAL CBT', 'bold' => true],
            ['text' => 'Format Word otomatis — tanpa penanda jenis/tipe soal.'],
            ['text' => 'Mata Pelajaran: ' . $subjectLabel],
            ['text' => 'Kelas: [X / XI / XII]'],
            ['text' => 'Simpan berkas dengan nama yang memuat kode/alias mapel, misalnya SOAL PSAS PJOK KELAS 10.docx.'],
            ['text' => 'Petunjuk ini tidak ikut diimpor. Tulis soal pada halaman kedua setelah AREA PENULISAN SOAL.'],
            ['text' => '1. Identitas dokumen'],
            ['text' => 'Isi kop di atas. Mapel juga dikenali dari nama berkas atau properti dokumen.'],
            ['text' => '2. Aturan penulisan'],
            ['text' => '• Satu soal untuk setiap nomor. Tulis 1. soal atau Nomor 1 pada baris sendiri; boleh memakai numbering otomatis Word.'],
            ['text' => '• Opsi diawali A. sampai H. pada baris terpisah.'],
            ['text' => '• Kunci ditulis tepat setelah soal: Kunci: B, Kunci: A, C, atau Jawaban: Kelvin.'],
            ['text' => '• Teks soal dengan daftar pernyataan (misal 1), 2), 3)) akan utuh sebagai satu soal utama dan tidak terpecah.'],
            ['text' => '• Gambar, tabel, rumus matematika (OMML), dan teks Arab/harakat (RTL) didukung penuh.'],
            ['text' => '• Hapus atau timpa contoh di halaman kedua dengan soal Anda.'],
            ['text' => '3. Cara sistem mengenali tipe tanpa penanda'],
            ['text' => '• PG: beberapa opsi dengan satu huruf kunci.'],
            ['text' => '• PG kompleks: kunci beberapa huruf dipisah koma, misalnya A, C.'],
            ['text' => '• Benar/Salah: opsi A. Benar dan B. Salah; kunci BENAR atau SALAH.'],
            ['text' => '• Menjodohkan: kata Pasangkan/Jodohkan, lalu pasangan A. istilah = arti.'],
            ['text' => '• Isian singkat: Jawaban: nilai setelah pertanyaan; alternatif dipisah |.'],
            ['text' => '• Esai: pertanyaan terbuka tanpa opsi dan tanpa kunci.'],
            ['text' => 'Periksa hasil deteksi pada Lihat Pratinjau sebelum menyimpan.'],
            ['pageBreak' => true],
            ['text' => 'Mata Pelajaran: ' . $subjectLabel . ' | Kelas: [X / XI / XII]'],
            ['text' => 'AREA PENULISAN SOAL', 'bold' => true],
            ['text' => 'Nomor 1'],
            ['text' => 'Rukun Islam yang kedua adalah ...'],
            ['text' => 'A. Membayar zakat'],
            ['text' => 'B. Mendirikan shalat'],
            ['text' => 'C. Berpuasa di bulan Ramadhan'],
            ['text' => 'D. Melaksanakan ibadah haji'],
            ['text' => 'Kunci: B'],
            ['text' => 'Nomor 2'],
            ['text' => 'Pilih dua pernyataan yang benar tentang air.'],
            ['text' => 'A. Air membeku pada 0 derajat Celsius'],
            ['text' => 'B. Air mendidih pada 50 derajat Celsius'],
            ['text' => 'C. Air adalah senyawa H2O'],
            ['text' => 'D. Air tidak dapat melarutkan garam'],
            ['text' => 'Kunci: A, C'],
            ['text' => 'Nomor 3'],
            ['text' => 'Shalat Subuh terdiri dari empat rakaat.'],
            ['text' => 'A. Benar'],
            ['text' => 'B. Salah'],
            ['text' => 'Kunci: SALAH'],
            ['text' => 'Nomor 4'],
            ['text' => 'Pasangkan istilah dengan artinya.'],
            ['text' => 'A. Ibadah = Penyembahan'],
            ['text' => 'B. Zakat = Harta yang wajib dikeluarkan'],
            ['text' => 'Nomor 5'],
            ['text' => 'Satuan SI untuk suhu adalah ...'],
            ['text' => 'Jawaban: Kelvin'],
            ['text' => 'Nomor 6'],
            ['text' => 'Jelaskan perbedaan teks eksposisi dan teks argumentasi!'],
        ];

        $body = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main"'
            . ' xmlns:m="http://schemas.openxmlformats.org/officeDocument/2006/math"><w:body>';
        foreach ($paragraphs as $paragraph) {
            if (!empty($paragraph['pageBreak'])) {
                $body .= '<w:p><w:r><w:br w:type="page"/></w:r></w:p>';
                continue;
            }
            $runProps = !empty($paragraph['bold']) ? '<w:rPr><w:b/></w:rPr>' : '';
            $text = htmlspecialchars((string)$paragraph['text'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
            $body .= '<w:p><w:r>' . $runProps . '<w:t xml:space="preserve">' . $text . '</w:t></w:r></w:p>';
        }
        $body .= '<w:sectPr><w:pgSz w:w="11906" w:h="16838"/>'
            . '<w:pgMar w:top="1134" w:right="1134" w:bottom="1134" w:left="1134"/></w:sectPr>'
            . '</w:body></w:document>';

        $tmp = tempnam(sys_get_temp_dir(), 'tpl_w_');
        if ($tmp === false) {
            throw new HttpException(500, 'Gagal membuat berkas template Word.');
        }
        $path = $tmp . '.docx';
        @unlink($tmp);

        $zip = new ZipArchive();
        if ($zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new HttpException(500, 'Gagal menulis berkas template Word.');
        }
        $zip->addFromString(
            '[Content_Types].xml',
            '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            . '<Default Extension="xml" ContentType="application/xml"/>'
            . '<Override PartName="/word/document.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.document.main+xml"/>'
            . '<Override PartName="/word/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.styles+xml"/>'
            . '</Types>'
        );
        $zip->addFromString(
            '_rels/.rels',
            '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="word/document.xml"/>'
            . '</Relationships>'
        );
        $zip->addFromString(
            'word/_rels/document.xml.rels',
            '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
            . '</Relationships>'
        );
        $zip->addFromString(
            'word/styles.xml',
            '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<w:styles xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main">'
            . '<w:docDefaults><w:rPrDefault><w:rPr><w:rFonts w:ascii="Calibri" w:hAnsi="Calibri"/>'
            . '<w:sz w:val="22"/></w:rPr></w:rPrDefault></w:docDefaults>'
            . '<w:style w:type="paragraph" w:default="1" w:styleId="Normal"><w:name w:val="Normal"/></w:style>'
            . '</w:styles>'
        );
        $zip->addFromString('word/document.xml', $body);
        $zip->close();

        return $path;
    }

    private function normalizeText(string $text): string
    {
        $text = mb_strtolower(trim($text), 'UTF-8');
        return preg_replace('/[^\p{L}\p{N}]+/u', '', $text) ?? $text;
    }

    private function tempBase(): string
    {
        $base = defined('BASE_PATH') ? BASE_PATH : dirname(__DIR__, 2);
        $path = $base . '/storage/tmp/question-import';
        if (!is_dir($path)) {
            @mkdir($path, 0755, true);
        }
        return $path;
    }

    private function cleanupOldTempDirs(): void
    {
        $base = $this->tempBase();
        $entries = @scandir($base);
        if ($entries === false) {
            return;
        }
        $limit = time() - self::TEMP_TTL;
        foreach ($entries as $entry) {
            if ($entry === '.' || $entry === '..') {
                continue;
            }
            $path = $base . DIRECTORY_SEPARATOR . $entry;
            if (is_dir($path) && @filemtime($path) !== false && @filemtime($path) < $limit) {
                $this->removeDir($path);
            }
        }
    }

    private function removeDir(string $dir): void
    {
        if (!is_dir($dir)) {
            return;
        }
        $items = @scandir($dir);
        if ($items === false) {
            return;
        }
        foreach ($items as $item) {
            if ($item === '.' || $item === '..') {
                continue;
            }
            $path = $dir . DIRECTORY_SEPARATOR . $item;
            if (is_dir($path)) {
                $this->removeDir($path);
            } else {
                @unlink($path);
            }
        }
        @rmdir($dir);
    }
}
