<?php

declare(strict_types=1);

namespace App\Support;

final class UploadLimits
{
    public static function maxMb(): int
    {
        $mb = (int)($_ENV['MAX_UPLOAD_MB'] ?? 64);
        return max(1, min(512, $mb));
    }

    public static function maxBytes(): int
    {
        return self::maxMb() * 1024 * 1024;
    }

    public static function label(): string
    {
        return self::maxMb() . ' MB';
    }
}
