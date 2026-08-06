<?php

declare(strict_types=1);

namespace Voodflow\Vforms\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Voodflow\Vforms\Support\TokenResolver;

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

    public function test_if_else_chooses_branch_by_eq(): void
    {
        $tpl = '{{#if resolved.s.meta.training_status eq expired}}scaduta il {{resolved.s.meta.training_expires_at}}{{else}}scade il {{resolved.s.meta.training_expires_at}}{{/if}}';

        $expired = TokenResolver::resolve($tpl, [
            'resolved' => [
                's' => ['meta' => [
                    'training_status' => 'expired',
                    'training_expires_at' => '2026-04-10',
                ]],
            ],
        ]);
        $this->assertSame('scaduta il 2026-04-10', $expired);

        $valid = TokenResolver::resolve($tpl, [
            'resolved' => [
                's' => ['meta' => [
                    'training_status' => 'valid',
                    'training_expires_at' => '2026-12-01',
                ]],
            ],
        ]);
        $this->assertSame('scade il 2026-12-01', $valid);
    }

    public function test_if_truthy_without_operator(): void
    {
        $tpl = '{{#if resolved.s.meta.training_valid}}ok{{else}}ko{{/if}}';

        $this->assertSame('ok', TokenResolver::resolve($tpl, [
            'resolved' => ['s' => ['meta' => ['training_valid' => true]]],
        ]));
        $this->assertSame('ko', TokenResolver::resolve($tpl, [
            'resolved' => ['s' => ['meta' => ['training_valid' => false]]],
        ]));
    }

    public function test_nested_if_blocks(): void
    {
        $tpl = '{{#if resolved.s.meta.training_status eq expired}}E{{else}}{{#if resolved.s.meta.training_status eq none}}N{{else}}V{{/if}}{{/if}}';

        $this->assertSame('E', TokenResolver::resolve($tpl, [
            'resolved' => ['s' => ['meta' => ['training_status' => 'expired']]],
        ]));
        $this->assertSame('N', TokenResolver::resolve($tpl, [
            'resolved' => ['s' => ['meta' => ['training_status' => 'none']]],
        ]));
        $this->assertSame('V', TokenResolver::resolve($tpl, [
            'resolved' => ['s' => ['meta' => ['training_status' => 'valid']]],
        ]));
    }

    public function test_resolve_display_collapses_newlines_into_one_sentence(): void
    {
        $tpl = <<<'TPL'
La formazione di {{resolved.s.meta.first_name}},
{{#if resolved.s.meta.training_status eq none}}
non risulta registrata.
{{else}}
è valida.
{{/if}}
TPL;

        $out = TokenResolver::resolveDisplay($tpl, [
            'resolved' => [
                's' => ['meta' => [
                    'first_name' => 'Chiara',
                    'training_status' => 'none',
                ]],
            ],
        ]);

        $this->assertSame('La formazione di Chiara, non risulta registrata.', $out);
        $this->assertStringNotContainsString("\n", $out);
    }
}
