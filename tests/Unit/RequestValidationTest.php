<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use App\Core\Request;
use App\Core\HttpException;

final class RequestValidationTest extends TestCase
{
    public function testExtractsInputsCorrectly(): void
    {
        $server = ['REQUEST_METHOD' => 'POST', 'REQUEST_URI' => '/submit'];
        $post = ['username' => 'ahmad', 'age' => '17'];
        $get = ['page' => '1'];

        $request = new Request($server, $get, $post);

        $this->assertSame('ahmad', $request->input('username'));
        $this->assertSame('17', $request->input('age'));
        $this->assertSame('1', $request->input('page'));
        $this->assertSame('default', $request->input('missing', 'default'));
    }

    public function testValidatesRequiredFieldsSuccessfully(): void
    {
        $request = new Request(
            ['REQUEST_METHOD' => 'POST', 'REQUEST_URI' => '/'],
            [],
            ['title' => 'Ujian Akhir', 'score' => 85]
        );

        $validated = $request->validate([
            'title' => 'required|string',
            'score' => 'required|numeric',
        ]);

        $this->assertSame('Ujian Akhir', $validated['title']);
        $this->assertSame(85, $validated['score']);
    }

    public function testThrows422WhenRequiredFieldIsMissing(): void
    {
        $request = new Request(
            ['REQUEST_METHOD' => 'POST', 'REQUEST_URI' => '/'],
            [],
            ['title' => '']
        );

        $this->expectException(HttpException::class);
        $this->expectExceptionMessage('Kolom title wajib diisi.');

        $request->validate(['title' => 'required']);
    }

    public function testValidatesMinLength(): void
    {
        $request = new Request(
            ['REQUEST_METHOD' => 'POST', 'REQUEST_URI' => '/'],
            [],
            ['password' => 'short']
        );

        $this->expectException(HttpException::class);
        $this->expectExceptionMessage('Panjang password minimal 8 karakter.');

        $request->validate(['password' => 'min:8']);
    }

    public function testValidatesInList(): void
    {
        $request = new Request(
            ['REQUEST_METHOD' => 'POST', 'REQUEST_URI' => '/'],
            [],
            ['role' => 'superuser']
        );

        $this->expectException(HttpException::class);
        $this->expectExceptionMessage('Pilihan pada role tidak valid.');

        $request->validate(['role' => 'in:admin,teacher,student']);
    }
}

