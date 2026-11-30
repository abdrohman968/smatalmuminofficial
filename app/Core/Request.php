<?php

declare(strict_types=1);

namespace App\Core;

final class Request
{
    private array $server;
    private array $get;
    private array $post;
    private array $files;
    private ?string $rawBody;
    private ?array $decodedJson = null;

    public function __construct(
        ?array $server = null,
        ?array $get = null,
        ?array $post = null,
        ?array $files = null,
        ?string $rawBody = null
    ) {
        $this->server = $server ?? $_SERVER;
        $this->get = $get ?? $_GET;
        $this->post = $post ?? $_POST;
        $this->files = $files ?? $_FILES;
        $this->rawBody = $rawBody;
    }

    public function method(): string
    {
        return strtoupper((string)($this->server['REQUEST_METHOD'] ?? 'GET'));
    }

    public function path(): string
    {
        $uri = $this->server['REQUEST_URI'] ?? '/';
        $path = parse_url($uri, PHP_URL_PATH) ?: '/';

        // 1. Strip script dirname (e.g. /ujiantadz.v2/public)
        $base = rtrim(str_replace('\\', '/', dirname($this->server['SCRIPT_NAME'] ?? '')), '/');
        if ($base !== '' && $base !== '/' && str_starts_with($path, $base)) {
            $path = substr($path, strlen($base));
        }

        // 2. Strip parent directory when accessed directly without virtual host (e.g. /ujiantadz.v2)
        $parentBase = rtrim(dirname($base), '/');
        if ($parentBase !== '' && $parentBase !== '/' && str_starts_with($path, $parentBase)) {
            $path = substr($path, strlen($parentBase));
        }

        return '/' . trim($path, '/');
    }

    public function input(string $key, mixed $default = null): mixed
    {
        $data = $this->json() ?? $this->post;
        return $data[$key] ?? $this->get[$key] ?? $default;
    }

    public function query(?string $key = null, mixed $default = null): mixed
    {
        if ($key === null) {
            return $this->get;
        }
        return $this->get[$key] ?? $default;
    }

    public function all(): array
    {
        return array_merge($this->get, $this->json() ?? $this->post);
    }

    public function json(): ?array
    {
        if ($this->decodedJson !== null) {
            return $this->decodedJson;
        }

        $type = $this->server['CONTENT_TYPE'] ?? $this->server['HTTP_CONTENT_TYPE'] ?? '';
        if (!str_contains($type, 'application/json')) {
            return null;
        }

        $body = $this->rawBody ?? (file_get_contents('php://input') ?: '');
        $decoded = json_decode($body, true);
        $this->decodedJson = is_array($decoded) ? $decoded : [];
        return $this->decodedJson;
    }

    public function header(string $name): ?string
    {
        $key = 'HTTP_' . strtoupper(str_replace('-', '_', $name));
        return $this->server[$key] ?? null;
    }

    /**
     * Alamat IP klien.
     *
     * X-Forwarded-For HANYA dipercaya bila REMOTE_ADDR terdaftar di
     * TRUSTED_PROXIES (.env, dipisah koma). Di luar itu (mis. hosting langsung
     * atau CDN yang tidak dikelola), XFF bisa dipalsukan klien, jadi selalu
     * pakai REMOTE_ADDR agar rate-limit dan log tidak bisa di-bypass.
     */
    public function ip(): string
    {
        $remote = (string)($this->server['REMOTE_ADDR'] ?? '127.0.0.1');
        if ($remote === '') {
            $remote = '127.0.0.1';
        }

        $trusted = array_values(array_filter(array_map('trim', explode(',', (string)($_ENV['TRUSTED_PROXIES'] ?? '')))));
        if ($trusted === [] || !in_array($remote, $trusted, true)) {
            return $remote;
        }

        $xff = trim((string)($this->server['HTTP_X_FORWARDED_FOR'] ?? ''));
        if ($xff === '') {
            return $remote;
        }

        // Hop paling kanan yang BUKAN proxy tepercaya = klien asli.
        $parts = array_map('trim', explode(',', $xff));
        for ($i = count($parts) - 1; $i >= 0; $i--) {
            $candidate = $parts[$i];
            if ($candidate !== '' && filter_var($candidate, FILTER_VALIDATE_IP) && !in_array($candidate, $trusted, true)) {
                return $candidate;
            }
        }

        return $remote;
    }

    public function userAgent(): string
    {
        return (string)($this->server['HTTP_USER_AGENT'] ?? '');
    }

    public function csrfToken(): ?string
    {
        return $this->header('X-CSRF-TOKEN') ?? $this->input('_csrf');
    }

    public function file(string $key): ?array
    {
        return $this->files[$key] ?? null;
    }

    public function has(string $key): bool
    {
        $data = $this->json() ?? $this->post;
        return array_key_exists($key, $data) || array_key_exists($key, $this->get);
    }

    /**
     * Validasi input terpusat berdasarkan aturan sederhana.
     * Aturan yang didukung: required, string, email, int, numeric, min:x, max:x, in:a,b,c
     */
    public function validate(array $rules): array
    {
        $data = $this->all();
        $validated = [];
        $errors = [];

        foreach ($rules as $field => $fieldRules) {
            $value = $data[$field] ?? null;
            $ruleList = is_string($fieldRules) ? explode('|', $fieldRules) : $fieldRules;

            foreach ($ruleList as $rule) {
                $ruleName = $rule;
                $ruleParam = null;
                if (str_contains($rule, ':')) {
                    [$ruleName, $ruleParam] = explode(':', $rule, 2);
                }

                switch ($ruleName) {
                    case 'required':
                        if ($value === null || $value === '' || (is_array($value) && empty($value))) {
                            $errors[$field][] = "Kolom {$field} wajib diisi.";
                        }
                        break;

                    case 'string':
                        if ($value !== null && !is_string($value)) {
                            $errors[$field][] = "Kolom {$field} harus berupa teks.";
                        }
                        break;

                    case 'int':
                    case 'integer':
                        if ($value !== null && filter_var($value, FILTER_VALIDATE_INT) === false) {
                            $errors[$field][] = "Kolom {$field} harus berupa angka bulat.";
                        }
                        break;

                    case 'numeric':
                        if ($value !== null && !is_numeric($value)) {
                            $errors[$field][] = "Kolom {$field} harus berupa angka.";
                        }
                        break;

                    case 'email':
                        if ($value !== null && !filter_var($value, FILTER_VALIDATE_EMAIL)) {
                            $errors[$field][] = "Format email pada {$field} tidak valid.";
                        }
                        break;

                    case 'in':
                        $allowed = explode(',', (string)$ruleParam);
                        if ($value !== null && !in_array((string)$value, $allowed, true)) {
                            $errors[$field][] = "Pilihan pada {$field} tidak valid.";
                        }
                        break;

                    case 'min':
                        $min = (int)$ruleParam;
                        if (is_string($value) && mb_strlen($value) < $min) {
                            $errors[$field][] = "Panjang {$field} minimal {$min} karakter.";
                        } elseif (is_numeric($value) && (float)$value < $min) {
                            $errors[$field][] = "Nilai {$field} minimal {$min}.";
                        }
                        break;

                    case 'max':
                        $max = (int)$ruleParam;
                        if (is_string($value) && mb_strlen($value) > $max) {
                            $errors[$field][] = "Panjang {$field} maksimal {$max} karakter.";
                        } elseif (is_numeric($value) && (float)$value > $max) {
                            $errors[$field][] = "Nilai {$field} maksimal {$max}.";
                        }
                        break;
                }
            }

            if (!isset($errors[$field]) && array_key_exists($field, $data)) {
                $validated[$field] = $value;
            }
        }

        if (!empty($errors)) {
            $firstError = reset($errors)[0];
            throw new HttpException(422, $firstError);
        }

        return $validated;
    }
}
