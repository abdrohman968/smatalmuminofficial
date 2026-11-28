<?php

declare(strict_types=1);

namespace App\Core;

/**
 * ImageCompressor
 *
 * Mengoptimalkan dan mengompresi gambar otomatis (JPEG, PNG, WEBP, GIF)
 * menjaga rasio asli (aspect ratio) gambar, serta merotasi sesuai orientasi EXIF.
 */
final class ImageCompressor
{
    /**
     * Kompres dan ubah ukuran gambar di tempat ($filePath) atau ke tujuan ($destinationPath).
     *
     * @param string $sourcePath Path berkas gambar sumber
     * @param string|null $destinationPath Path tujuan (jika null, menimpa berkas sumber)
     * @param int $maxDimension Batas lebar/tinggi maksimal (default 1920px)
     * @param int $quality Kualitas kompresi (1-100, default 82)
     * @return array{width:int, height:int, bytes:int, mime:string}
     */
    public static function optimize(
        string $sourcePath,
        ?string $destinationPath = null,
        int $maxDimension = 1920,
        int $quality = 82
    ): array {
        if (!is_file($sourcePath)) {
            throw new HttpException(422, 'Berkas gambar tidak ditemukan.');
        }

        $dest = $destinationPath ?? $sourcePath;

        $info = @getimagesize($sourcePath);
        if ($info === false) {
            throw new HttpException(422, 'Berkas bukan gambar yang valid.');
        }

        $origWidth = (int)$info[0];
        $origHeight = (int)$info[1];
        $mime = (string)($info['mime'] ?? '');

        if ($origWidth <= 0 || $origHeight <= 0) {
            throw new HttpException(422, 'Dimensi gambar tidak valid.');
        }

        // Jika animasi GIF, lewati proses GD agar tidak merusak frame animasi
        if ($mime === 'image/gif') {
            if ($sourcePath !== $dest) {
                copy($sourcePath, $dest);
            }
            return [
                'width' => $origWidth,
                'height' => $origHeight,
                'bytes' => (int)filesize($dest),
                'mime' => $mime,
            ];
        }

        // Buat GD image resource berdasarkan format
        $srcImage = match ($mime) {
            'image/jpeg' => @imagecreatefromjpeg($sourcePath),
            'image/png'  => @imagecreatefrompng($sourcePath),
            'image/webp' => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($sourcePath) : null,
            default      => null,
        };

        if (!$srcImage) {
            if ($sourcePath !== $dest) {
                copy($sourcePath, $dest);
            }
            return [
                'width' => $origWidth,
                'height' => $origHeight,
                'bytes' => (int)filesize($dest),
                'mime' => $mime,
            ];
        }

        // Koreksi orientasi EXIF untuk JPEG kamera HP
        if ($mime === 'image/jpeg' && function_exists('exif_read_data')) {
            try {
                $exif = @exif_read_data($sourcePath);
                if (!empty($exif['Orientation'])) {
                    $srcImage = match ((int)$exif['Orientation']) {
                        3 => imagerotate($srcImage, 180, 0),
                        6 => imagerotate($srcImage, -90, 0),
                        8 => imagerotate($srcImage, 90, 0),
                        default => $srcImage,
                    };
                    $origWidth = imagesx($srcImage);
                    $origHeight = imagesy($srcImage);
                }
            } catch (\Throwable) {
                // Abaikan kesalahan pembacaan EXIF jika metadata rusak
            }
        }

        // Hitung proporsi baru tetap menjaga rasio aspek asli (preserve aspect ratio)
        $newWidth = $origWidth;
        $newHeight = $origHeight;

        if ($origWidth > $maxDimension || $origHeight > $maxDimension) {
            if ($origWidth >= $origHeight) {
                $newWidth = $maxDimension;
                $newHeight = (int)round(($origHeight / $origWidth) * $maxDimension);
            } else {
                $newHeight = $maxDimension;
                $newWidth = (int)round(($origWidth / $origHeight) * $maxDimension);
            }
        }

        // Siapkan kanvas baru dengan transparansi jika PNG/WEBP
        $targetImage = imagecreatetruecolor($newWidth, $newHeight);
        if ($mime === 'image/png' || $mime === 'image/webp') {
            imagealphablending($targetImage, false);
            imagesavealpha($targetImage, true);
            $transparent = imagecolorallocatealpha($targetImage, 255, 255, 255, 127);
            imagefilledrectangle($targetImage, 0, 0, $newWidth, $newHeight, $transparent);
        }

        imagecopyresampled(
            $targetImage,
            $srcImage,
            0, 0, 0, 0,
            $newWidth, $newHeight,
            $origWidth, $origHeight
        );

        // Simpan ke tujuan
        switch ($mime) {
            case 'image/jpeg':
                imagejpeg($targetImage, $dest, $quality);
                break;
            case 'image/png':
                // PNG compression level 0-9 (quality 82 -> level 6)
                $pngQuality = (int)round((100 - $quality) / 10);
                $pngQuality = max(0, min(9, $pngQuality));
                imagepng($targetImage, $dest, $pngQuality);
                break;
            case 'image/webp':
                if (function_exists('imagewebp')) {
                    imagewebp($targetImage, $dest, $quality);
                } else {
                    imagejpeg($targetImage, $dest, $quality);
                }
                break;
        }

        imagedestroy($srcImage);
        imagedestroy($targetImage);

        clearstatcache(true, $dest);

        return [
            'width' => $newWidth,
            'height' => $newHeight,
            'bytes' => (int)filesize($dest),
            'mime' => $mime,
        ];
    }
}
