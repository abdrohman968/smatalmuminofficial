<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use App\Controllers\QuestionMediaController;
use App\Core\Request;
use ReflectionMethod;

/**
 * Regresi Fase 0: signature lama `show(string $filename)` memicu TypeError
 * karena Router::invokeHandler selalu meneruskan objek Request sebagai
 * argumen pertama sebelum parameter route — route /media/question/{filename}
 * gagal 500 dan gambar soal tidak tampil di halaman ujian siswa.
 */
final class QuestionMediaControllerSignatureTest extends TestCase
{
    public function testShowAcceptsRequestAsFirstParameter(): void
    {
        $reflector = new ReflectionMethod(QuestionMediaController::class, 'show');
        $parameters = $reflector->getParameters();

        $this->assertCount(2, $parameters, 'show() harus menerima (Request $request, string $filename).');

        $type = $parameters[0]->getType();
        $this->assertNotNull($type);
        $this->assertSame(Request::class, $type->getName(), 'Parameter pertama harus bertipe App\Core\Request.');

        $secondType = $parameters[1]->getType();
        $this->assertNotNull($secondType);
        $this->assertSame('string', $secondType->getName(), 'Parameter kedua harus string (nama file).');
    }
}
