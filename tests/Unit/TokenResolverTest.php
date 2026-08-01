<?php

declare(strict_types=1);

namespace Voodflow\VoodbuilderForms\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Voodflow\VoodbuilderForms\Support\TokenResolver;

final class TokenResolverTest extends TestCase
{
    public function test_full_token_returns_raw_value(): void
    {
        $value = TokenResolver::resolve('{{resolved.email.meta.access_level}}', [
            'resolved' => [
                'email' => ['meta' => ['access_level' => 4]],
            ],
        ]);

        $this->assertSame(4, $value);
    }

    public function test_inline_interpolation(): void
    {
        $value = TokenResolver::resolve('Level {{resolved.email.meta.access_level}}', [
            'resolved' => [
                'email' => ['meta' => ['access_level' => 2]],
            ],
        ]);

        $this->assertSame('Level 2', $value);
    }
}
