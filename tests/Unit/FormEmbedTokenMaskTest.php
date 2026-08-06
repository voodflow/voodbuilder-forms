<?php

declare(strict_types=1);

namespace Voodflow\Vforms\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Voodflow\Vforms\Models\FormEmbedToken;

final class FormEmbedTokenMaskTest extends TestCase
{
    public function test_masked_token_hides_prefix_and_keeps_last_four(): void
    {
        $token = new FormEmbedToken([
            'token' => 'abcdefghijklmnop',
        ]);

        $this->assertSame('••••••••••••mnop', $token->maskedToken());
    }

    public function test_masked_token_empty_when_missing(): void
    {
        $token = new FormEmbedToken(['token' => '']);

        $this->assertSame('', $token->maskedToken());
    }

    public function test_uses_count_is_cast_to_integer(): void
    {
        $token = new FormEmbedToken([
            'uses_count' => '7',
        ]);

        $this->assertSame(7, $token->uses_count);
    }
}
