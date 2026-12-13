<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

final class ConfigTest extends TestCase
{
    /**
     * @dataProvider parseMoneyProvider
     */
    public function testParseMoney(string $input, float $expected): void
    {
        $this->assertEqualsWithDelta($expected, parse_money($input), 0.00001);
    }

    /**
     * @return array<string, array{0: string, 1: float}>
     */
    public function parseMoneyProvider(): array
    {
        return [
            'kosong'                 => ['', 0.0],
            'angka bulat'            => ['15000', 15000.0],
            'desimal titik'          => ['10.5', 10.5],
            'desimal koma'           => ['10,5', 10.5],
            'ribuan titik + desimal' => ['1.000,50', 1000.5],
            'ribuan koma + desimal'  => ['1,000.50', 1000.5],
            'spasi ribuan'           => ['12 345', 12345.0],
            'bukan angka'            => ['abc', 0.0],
            'satu pemisah titik'     => ['1.000', 1.0],
            'satu pemisah koma'      => ['1,000', 1.0],
        ];
    }

    public function testEscapeHtml(): void
    {
        $this->assertSame('', e(null));
        $this->assertSame(
            '&lt;script&gt;&quot;x&quot; &amp; &#039;y&#039;&lt;/script&gt;',
            e('<script>"x" & \'y\'</script>')
        );
    }

    public function testCsrfTokenIsStableAndValidated(): void
    {
        unset($_SESSION['csrf']);
        $token = csrf_token();

        $this->assertMatchesRegularExpression('/^[a-f0-9]{64}$/', $token);
        $this->assertSame($token, csrf_token());

        $_POST['csrf'] = $token;
        $this->assertTrue(csrf_check());

        $_POST['csrf'] = str_repeat('0', 64);
        $this->assertFalse(csrf_check());

        unset($_POST['csrf']);
        $this->assertFalse(csrf_check());
    }
}
