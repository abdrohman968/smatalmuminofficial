<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Core\Password;
use PHPUnit\Framework\TestCase;

final class PasswordTest extends TestCase
{
    public function testTemporaryPasswordIsStrongEnoughAndUnambiguous(): void
    {
        $passwords = [];

        for ($i = 0; $i < 50; $i++) {
            $password = Password::temporary();

            $this->assertSame(10, strlen($password));
            $this->assertMatchesRegularExpression('/[a-z]/', $password);
            $this->assertMatchesRegularExpression('/[A-Z]/', $password);
            $this->assertMatchesRegularExpression('/\d/', $password);
            $this->assertDoesNotMatchRegularExpression('/[0O1Il]/', $password);

            $passwords[] = $password;
        }

        $this->assertCount(50, array_unique($passwords));
    }

    public function testLengthIsClampedToSafeRange(): void
    {
        $this->assertSame(8, strlen(Password::temporary(1)));
        $this->assertSame(64, strlen(Password::temporary(500)));
    }
}
