<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use App\Core\Database;
use App\Services\MediaService;
use App\Core\HttpException;

final class MediaServiceTest extends TestCase
{
    private string $tempDir;
    private MediaService $media;

    protected function setUp(): void
    {
        $this->tempDir = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'cbt_media_test_' . bin2hex(random_bytes(4));
        mkdir($this->tempDir, 0755, true);
        $this->media = new MediaService($this->tempDir);
    }

    protected function tearDown(): void
    {
        if (is_dir($this->tempDir)) {
            $files = glob($this->tempDir . DIRECTORY_SEPARATOR . '*');
            foreach ($files as $file) {
                if (is_file($file)) {
                    unlink($file);
                }
            }
            rmdir($this->tempDir);
        }
    }

    public function testStoresValidJpegImageWithRandomizedName(): void
    {
        // Create 1x1 dummy jpeg
        $sourceFile = tempnam(sys_get_temp_dir(), 'img_') . '.jpg';
        $im = imagecreatetruecolor(10, 10);
        imagejpeg($im, $sourceFile);
        imagedestroy($im);

        $fakeUpload = [
            'name' => 'diagram_soal.jpg',
            'type' => 'image/jpeg',
            'tmp_name' => $sourceFile,
            'error' => UPLOAD_ERR_OK,
            'size' => filesize($sourceFile),
        ];

        $savedName = $this->media->storeQuestionImage($fakeUpload);

        $this->assertNotEmpty($savedName);
        $this->assertStringStartsWith('q_', $savedName);
        $this->assertStringEndsWith('.jpg', $savedName);
        $this->assertFileExists($this->tempDir . DIRECTORY_SEPARATOR . $savedName);

        // Delete test
        $deleted = $this->media->deleteImage($savedName);
        $this->assertTrue($deleted);
        $this->assertFileDoesNotExist($this->tempDir . DIRECTORY_SEPARATOR . $savedName);

        if (file_exists($sourceFile)) {
            unlink($sourceFile);
        }
    }

    public function testRejectsDisallowedFileTypeExecutable(): void
    {
        $this->expectException(HttpException::class);
        $this->expectExceptionCode(415);

        $phpFile = tempnam(sys_get_temp_dir(), 'exploit_') . '.php';
        file_put_contents($phpFile, '<?php echo "evil"; ?>');

        $fakeUpload = [
            'name' => 'malicious.php',
            'type' => 'text/x-php',
            'tmp_name' => $phpFile,
            'error' => UPLOAD_ERR_OK,
            'size' => filesize($phpFile),
        ];

        try {
            $this->media->storeQuestionImage($fakeUpload);
        } finally {
            if (file_exists($phpFile)) {
                unlink($phpFile);
            }
        }
    }

    public function testCopyImageDuplicatesFileForJpg(): void
    {
        // Regresi: dulu copyImage selalu gagal karena membandingkan ekstensi
        // ('jpg') terhadap kunci array yang berisi MIME ('image/jpeg').
        $sourceFile = tempnam(sys_get_temp_dir(), 'img_') . '.jpg';
        $im = imagecreatetruecolor(10, 10);
        imagejpeg($im, $sourceFile);
        imagedestroy($im);

        $original = $this->media->storeQuestionImage([
            'name' => 'soal.jpg',
            'type' => 'image/jpeg',
            'tmp_name' => $sourceFile,
            'error' => UPLOAD_ERR_OK,
            'size' => filesize($sourceFile),
        ]);
        unlink($sourceFile);

        $copy = $this->media->copyImage($original);

        $this->assertNotNull($copy, 'copyImage() harus berhasil untuk gambar JPG.');
        $this->assertNotSame($original, $copy, 'Nama file salinan harus berbeda dari aslinya.');
        $this->assertFileExists($this->tempDir . DIRECTORY_SEPARATOR . $copy);
        $this->assertFileEquals(
            $this->tempDir . DIRECTORY_SEPARATOR . $original,
            $this->tempDir . DIRECTORY_SEPARATOR . $copy
        );
    }

    public function testCopyImageReturnsNullForMissingFile(): void
    {
        $this->assertNull($this->media->copyImage('q_tidak_ada.png'));
        $this->assertNull($this->media->copyImage(null));
        $this->assertNull($this->media->copyImage(''));
    }
}

