<?php

declare(strict_types=1);

namespace App\Services;

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use App\Support\QuestionTypes;

/**
 * Ekspor bank soal ke spreadsheet dengan kolom yang sama seperti template
 * import, sehingga hasil ekspor dapat diimpor kembali.
 */
final class QuestionExportService
{
    private const MAX_OPTION_COLUMNS = 8;

    /**
     * @param array<int, array<string, mixed>> $rows
     */
    public function generate(array $rows): string
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Bank Soal');

        $optionColumns = $this->optionColumnCount($rows);
        $headers = ['kode_mapel', 'tipe_soal', 'teks_soal'];
        foreach (range(0, $optionColumns - 1) as $index) {
            $headers[] = 'opsi_' . strtolower(chr(65 + $index));
        }
        $headers[] = 'kunci_jawaban';
        $headers[] = 'pembahasan';
        $headers[] = 'topik';

        $sheet->fromArray([$headers], null, 'A1');
        $lastColumn = chr(65 + count($headers) - 1);
        $sheet->getStyle('A1:' . $lastColumn . '1')->getFont()->setBold(true);
        $sheet->getStyle('A1:' . $lastColumn . '1')->getFill()
            ->setFillType(Fill::FILL_SOLID)
            ->getStartColor()->setARGB('FFE8F5EE');

        $rowIndex = 2;
        foreach ($rows as $row) {
            $type = (string)($row['question_type'] ?? QuestionTypes::SINGLE_CHOICE);
            $options = is_array($row['options'] ?? null) ? $row['options'] : [];

            $values = [
                (string)($row['subject_code'] ?? ''),
                $type,
                $this->plain((string)($row['question_text'] ?? '')),
            ];

            $optionTexts = $this->optionTexts($type, $options);
            for ($i = 0; $i < $optionColumns; $i++) {
                $values[] = $optionTexts[$i] ?? '';
            }

            $values[] = $this->correctAnswer($type, $options);
            $values[] = $this->plain((string)($row['explanation'] ?? ''));
            $values[] = $this->plain((string)($row['topic'] ?? ''));

            $this->writeRow($sheet, $values, $rowIndex);
            $rowIndex++;
        }

        foreach (range('A', $lastColumn) as $column) {
            $sheet->getColumnDimension($column)->setAutoSize(true);
        }
        $sheet->freezePane('A2');

        $tempFile = tempnam(sys_get_temp_dir(), 'q_export_') . '.xlsx';
        (new Xlsx($spreadsheet))->save($tempFile);

        return $tempFile;
    }

    /**
     * @param array<int, array<string, mixed>> $rows
     */
    private function optionColumnCount(array $rows): int
    {
        $max = 5;
        foreach ($rows as $row) {
            $type = (string)($row['question_type'] ?? '');
            if (!in_array($type, [QuestionTypes::SINGLE_CHOICE, QuestionTypes::MULTIPLE_CHOICE, QuestionTypes::MATCHING], true)) {
                continue;
            }
            $count = is_array($row['options'] ?? null) ? count($row['options']) : 0;
            $max = max($max, $count);
        }

        return max(5, min(self::MAX_OPTION_COLUMNS, $max));
    }

    /**
     * Susun teks opsi menurut huruf kuncinya (A–H) agar kolom opsi_a…opsi_h
     * tidak bergantung pada urutan id baris di database. Tipe yang kuncinya
     * bukan satu huruf (mis. isian singkat A1, A2) diisi berurutan.
     *
     * @param array<int, array<string, mixed>> $options
     * @return array<int, string>
     */
    private function optionTexts(string $type, array $options): array
    {
        $texts = [];
        $nextIndex = 0;

        foreach ($options as $option) {
            $text = '';
            if ($type === QuestionTypes::MATCHING) {
                $left = $this->plain((string)($option['option_text'] ?? ''));
                $right = $this->plain((string)($option['match_text'] ?? ''));
                if ($left !== '' || $right !== '') {
                    $text = $left . ' => ' . $right;
                }
            } else {
                $text = $this->plain((string)($option['option_text'] ?? ''));
            }

            if ($text === '') {
                continue;
            }

            $key = strtoupper(trim((string)($option['option_key'] ?? '')));
            $index = (strlen($key) === 1 && $key >= 'A' && $key <= 'H')
                ? ord($key) - 65
                : $nextIndex;

            while (isset($texts[$index])) {
                $index++;
            }
            $texts[$index] = $text;
            $nextIndex = max($nextIndex, $index + 1);
        }

        return $texts;
    }

    /**
     * @param array<int, array<string, mixed>> $options
     */
    private function correctAnswer(string $type, array $options): string
    {
        if ($type === QuestionTypes::TRUE_FALSE) {
            foreach ($options as $option) {
                if ((int)($option['is_correct'] ?? 0) === 1) {
                    return strtoupper((string)($option['option_key'] ?? 'BENAR'));
                }
            }

            return 'BENAR';
        }

        if ($type === QuestionTypes::MULTIPLE_CHOICE) {
            $keys = [];
            foreach ($options as $option) {
                if ((int)($option['is_correct'] ?? 0) === 1) {
                    $keys[] = (string)($option['option_key'] ?? '');
                }
            }

            return implode(', ', array_filter($keys, static fn(string $key): bool => $key !== ''));
        }

        if ($type === QuestionTypes::SINGLE_CHOICE) {
            foreach ($options as $option) {
                if ((int)($option['is_correct'] ?? 0) === 1) {
                    return (string)($option['option_key'] ?? '');
                }
            }

            return '';
        }

        if ($type === QuestionTypes::SHORT_ANSWER) {
            $answers = [];
            foreach ($options as $option) {
                $answer = $this->plain((string)($option['option_text'] ?? ''));
                if ($answer !== '') {
                    $answers[] = $answer;
                }
            }

            return implode(' | ', $answers);
        }

        return '';
    }

    /**
     * @param array<int, string> $values
     */
    private function writeRow(\PhpOffice\PhpSpreadsheet\Worksheet\Worksheet $sheet, array $values, int $rowIndex): void
    {
        $column = 'A';
        foreach ($values as $value) {
            // Cegah formula injection saat file dibuka di Excel.
            if ($value !== '' && in_array($value[0], ['=', '+', '-', '@'], true)) {
                $value = "'" . $value;
            }
            $sheet->setCellValue($column . $rowIndex, $value);
            $column++;
        }
    }

    private function plain(string $html): string
    {
        return HtmlSanitizer::toPlainText($html);
    }
}
