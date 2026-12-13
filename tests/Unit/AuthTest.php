<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

final class AuthTest extends TestCase
{
    public function testCurrentUserIsNullWithoutSession(): void
    {
        unset($_SESSION['user']);

        $this->assertNull(current_user());
    }

    public function testCurrentUserReturnsSessionUser(): void
    {
        $_SESSION['user'] = [
            'id' => 7,
            'nama' => 'Kasir Uji',
            'role' => 'kasir',
        ];

        $this->assertSame(7, current_user()['id']);
        $this->assertSame('kasir', current_user()['role']);

        unset($_SESSION['user']);
    }
}
