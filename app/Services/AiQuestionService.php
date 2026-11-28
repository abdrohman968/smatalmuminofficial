<?php

declare(strict_types=1);

namespace App\Services;

use RuntimeException;

/**
 * Saran pembahasan via layanan AI yang kompatibel dengan OpenAI Chat
 * Completions.
 *
 * Konfigurasi .env:
 *   AI_API_KEY=...
 *   AI_BASE_URL=https://api.openai.com/v1   (opsional)
 *   AI_MODEL=gpt-4o-mini                    (opsional)
 */
final class AiQuestionService
{
    private string $apiKey;
    private string $baseUrl;
    private string $model;
    private int $timeout;

    public function __construct(?string $apiKey = null, ?string $baseUrl = null, ?string $model = null, int $timeout = 25)
    {
        $this->apiKey = trim((string)($apiKey ?? ($_ENV['AI_API_KEY'] ?? getenv('AI_API_KEY') ?: '')));
        $this->baseUrl = rtrim(trim((string)($baseUrl ?? ($_ENV['AI_BASE_URL'] ?? getenv('AI_BASE_URL') ?: 'https://api.openai.com/v1'))), '/');
        $this->model = trim((string)($model ?? ($_ENV['AI_MODEL'] ?? getenv('AI_MODEL') ?: 'gpt-4o-mini')));
        $this->timeout = max(5, $timeout);
    }

    public function isConfigured(): bool
    {
        return $this->apiKey !== '';
    }

    /**
     * @param array<int, array{key?: string, text?: string, match_text?: string, correct?: bool}> $options
     * @return array{explanation: string}
     */
    public function suggest(string $questionText, string $questionType, array $options = []): array
    {
        if (!$this->isConfigured()) {
            throw new RuntimeException('Layanan AI belum dikonfigurasi. Isi AI_API_KEY pada file .env.');
        }

        $plainQuestion = HtmlSanitizer::toPlainText($questionText);
        if ($plainQuestion === '') {
            throw new RuntimeException('Naskah soal masih kosong.');
        }

        $optionLines = [];
        foreach ($options as $option) {
            $key = trim((string)($option['key'] ?? ''));
            $text = HtmlSanitizer::toPlainText((string)($option['text'] ?? ''));
            $match = HtmlSanitizer::toPlainText((string)($option['match_text'] ?? ''));
            if ($text === '') {
                continue;
            }
            $line = ($key !== '' ? $key . '. ' : '- ') . $text;
            if (!empty($option['correct'])) {
                $line .= ' [KUNCI]';
            }
            if ($match !== '') {
                $line .= ' => ' . $match;
            }
            $optionLines[] = $line;
        }

        $prompt = "Anda adalah guru ahli penyusun bank soal. Analisis butir soal berikut.\n\n"
            . "Tipe soal: {$questionType}\n"
            . "Naskah soal:\n{$plainQuestion}\n\n"
            . ($optionLines !== [] ? "Opsi/pasangan jawaban:\n" . implode("\n", $optionLines) . "\n\n" : '')
            . "Tugas:\n"
            . "Tulis pembahasan/solusi singkat dan mendidik (2-5 kalimat), jelaskan mengapa kunci jawaban benar dan konsep yang diuji. Boleh memakai HTML sederhana <p>, <strong>, <em>, <ul>, <li>.\n\n"
            . "Balas HANYA dengan objek JSON valid tanpa markdown, dengan bentuk:\n"
            . '{"explanation":"<p>...</p>"}';

        $payload = [
            'model' => $this->model,
            'temperature' => 0.3,
            'max_tokens' => 700,
            'messages' => [
                ['role' => 'system', 'content' => 'Anda membantu guru membuat bank soal. Selalu menjawab dengan JSON valid.'],
                ['role' => 'user', 'content' => $prompt],
            ],
        ];

        $raw = $this->request('/chat/completions', $payload);
        $content = $raw['choices'][0]['message']['content'] ?? '';
        if (!is_string($content) || trim($content) === '') {
            throw new RuntimeException('Respons AI kosong.');
        }

        $decoded = $this->decodeJsonObject($content);
        if ($decoded === null) {
            throw new RuntimeException('Respons AI tidak dapat dibaca.');
        }

        $explanation = HtmlSanitizer::sanitize((string)($decoded['explanation'] ?? ''));
        if (HtmlSanitizer::isEmpty($explanation)) {
            throw new RuntimeException('AI tidak menghasilkan pembahasan.');
        }

        return [
            'explanation' => $explanation,
        ];
    }

    private function request(string $path, array $payload): array
    {
        $url = $this->baseUrl . $path;
        $body = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if ($body === false) {
            throw new RuntimeException('Gagal menyiapkan permintaan AI.');
        }

        $headers = [
            'Content-Type: application/json',
            'Authorization: Bearer ' . $this->apiKey,
        ];

        if (function_exists('curl_init')) {
            $ch = curl_init($url);
            if ($ch === false) {
                throw new RuntimeException('Gagal membuka koneksi AI.');
            }
            curl_setopt_array($ch, [
                CURLOPT_POST => true,
                CURLOPT_POSTFIELDS => $body,
                CURLOPT_HTTPHEADER => $headers,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_TIMEOUT => $this->timeout,
                CURLOPT_CONNECTTIMEOUT => 8,
            ]);
            $response = curl_exec($ch);
            $status = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $error = curl_error($ch);
            curl_close($ch);

            if ($response === false) {
                throw new RuntimeException('Koneksi ke layanan AI gagal: ' . ($error ?: 'tanpa respons'));
            }
        } else {
            $context = stream_context_create([
                'http' => [
                    'method' => 'POST',
                    'header' => implode("\r\n", $headers),
                    'content' => $body,
                    'timeout' => $this->timeout,
                ],
            ]);
            $response = @file_get_contents($url, false, $context);
            $status = 0;
            if (isset($http_response_header[0]) && preg_match('/\s(\d{3})\s/', $http_response_header[0], $m)) {
                $status = (int)$m[1];
            }
            if ($response === false) {
                throw new RuntimeException('Koneksi ke layanan AI gagal.');
            }
        }

        $decoded = json_decode((string)$response, true);
        if (!is_array($decoded)) {
            throw new RuntimeException('Layanan AI mengembalikan respons yang tidak valid.');
        }

        if ($status >= 400 || isset($decoded['error'])) {
            $message = is_array($decoded['error'] ?? null)
                ? (string)($decoded['error']['message'] ?? '')
                : (string)($decoded['error'] ?? '');
            throw new RuntimeException('Layanan AI menolak permintaan' . ($message !== '' ? ': ' . mb_substr($message, 0, 240) : '.'));
        }

        return $decoded;
    }

    private function decodeJsonObject(string $content): ?array
    {
        $content = trim($content);
        $content = preg_replace('/^```(?:json)?\s*/i', '', $content) ?? $content;
        $content = preg_replace('/\s*```$/', '', $content) ?? $content;

        $decoded = json_decode($content, true);
        if (is_array($decoded)) {
            return $decoded;
        }

        // Ambil objek JSON pertama jika model menambahkan teks lain.
        if (preg_match('/\{.*\}/s', $content, $m)) {
            $decoded = json_decode($m[0], true);
            if (is_array($decoded)) {
                return $decoded;
            }
        }

        return null;
    }
}
