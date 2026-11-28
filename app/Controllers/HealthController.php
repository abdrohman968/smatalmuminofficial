<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Database;
use App\Core\Response;
use App\Services\TurnstileService;

final class HealthController
{
    public function check(): never
    {
        $dbOk = Database::check();
        $base = defined('BASE_PATH') ? BASE_PATH : dirname(__DIR__, 2);

        $storageLogsOk = is_writable($base . '/storage/logs');
        $storageUploadsOk = is_writable($base . '/storage/uploads');

        $turnstile = new TurnstileService();
        $turnstileStatus = $turnstile->required()
            ? ($turnstile->enabled() ? 'enabled' : 'missing')
            : 'not_required';

        $cronStatus = 'never';
        $cronLastRun = null;
        $heartbeatPath = $base . '/storage/logs/schedule.last';
        if (is_file($heartbeatPath)) {
            $raw = @file_get_contents($heartbeatPath);
            $data = is_string($raw) ? json_decode($raw, true) : null;
            if (is_array($data) && isset($data['ran_at'])) {
                $cronLastRun = (int)$data['ran_at'];
                $cronStatus = (time() - $cronLastRun) <= 600 ? 'ok' : 'stale';
            }
        }

        $allOk = $dbOk && $storageLogsOk && $storageUploadsOk;

        $status = $allOk ? 200 : 503;

        // Pengunjung tak terautentikasi hanya melihat status ringkas —
        // detail versi PHP, koneksi DB, dan writable storage tidak dibocorkan.
        $payload = [
            'status' => $allOk ? 'ok' : 'degraded',
            'timestamp' => gmdate('Y-m-d\TH:i:s\Z'),
        ];

        if (Auth::check()) {
            $payload['app'] = 'smatalmuminofficial';
            $payload['checks'] = [
                'database' => $dbOk ? 'connected' : 'unreachable',
                'storage' => [
                    'logs' => $storageLogsOk ? 'writable' : 'read_only',
                    'uploads' => $storageUploadsOk ? 'writable' : 'read_only',
                ],
                'turnstile' => $turnstileStatus,
                'cron' => [
                    'status' => $cronStatus,
                    'last_run' => $cronLastRun !== null ? gmdate('Y-m-d\TH:i:s\Z', $cronLastRun) : null,
                ],
                'php_version' => PHP_MAJOR_VERSION . '.' . PHP_MINOR_VERSION,
            ];
        }

        Response::json($payload, $status);
    }
}

