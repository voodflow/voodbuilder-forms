<?php

declare(strict_types=1);

namespace Voodflow\Vforms\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Voodflow\Vforms\Support\DataSources\Drivers\StaticDataSourceDriver;
use Voodflow\Vforms\Support\DataSources\LookupMatch;

final class StaticDataSourceDriverTest extends TestCase
{
    public function test_resolve_filters_by_value_and_query(): void
    {
        $driver = new StaticDataSourceDriver;
        $config = [
            'rows' => [
                ['value' => 'S1', 'label' => 'Student One', 'meta' => ['training_level' => 2]],
                ['value' => 'S2', 'label' => 'Student Two', 'meta' => ['training_level' => 0]],
            ],
            'meta_keys' => ['training_level'],
        ];

        $this->assertSame(['training_level'], $driver->suggestMetaKeys($config));
        $this->assertCount(1, $driver->resolve($config, ['value' => 'S1']));
        $this->assertSame('S1', $driver->resolve($config, ['value' => 'S1'])[0]['value']);
        $this->assertCount(1, $driver->resolve($config, ['query' => 'Two']));
    }

    public function test_exact_lookup_can_match_meta_key(): void
    {
        $driver = new StaticDataSourceDriver;
        $config = [
            'rows' => [
                [
                    'value' => 'u1',
                    'label' => 'Marco Rossi',
                    'meta' => ['nome' => 'marco', 'lastname' => 'rossi', 'professione' => 'cuoco'],
                ],
                [
                    'value' => 'u2',
                    'label' => 'Pino Cuoco',
                    'meta' => ['nome' => 'pino', 'lastname' => 'cuoco', 'professione' => 'elettricista'],
                ],
            ],
        ];

        $byProfession = $driver->resolve($config, [
            'value' => 'cuoco',
            'lookup_key' => 'professione',
        ]);
        $this->assertCount(1, $byProfession);
        $this->assertSame('u1', $byProfession[0]['value']);

        $byLastname = $driver->resolve($config, [
            'value' => 'cuoco',
            'lookup_key' => 'lastname',
        ]);
        $this->assertCount(1, $byLastname);
        $this->assertSame('u2', $byLastname[0]['value']);

        $defaultValue = $driver->resolve($config, ['value' => 'cuoco']);
        $this->assertSame([], $defaultValue);
    }

    public function test_config_default_lookup_key_is_used(): void
    {
        $driver = new StaticDataSourceDriver;
        $config = [
            'lookup_key' => 'email',
            'rows' => [
                ['value' => '1', 'label' => 'A', 'meta' => ['email' => 'a@example.com']],
                ['value' => '2', 'label' => 'B', 'meta' => ['email' => 'b@example.com']],
            ],
        ];

        $hit = $driver->resolve($config, ['value' => 'b@example.com']);
        $this->assertCount(1, $hit);
        $this->assertSame('2', $hit[0]['value']);
    }

    public function test_lookup_match_helpers(): void
    {
        $this->assertTrue(LookupMatch::isValueKey(null));
        $this->assertTrue(LookupMatch::isValueKey('value'));
        $this->assertFalse(LookupMatch::isValueKey('email'));
        $this->assertSame(
            ['value' => 'Value (primary)', 'email' => 'email'],
            LookupMatch::selectOptions(['email', 'value'], 'Value (primary)'),
        );
    }
}
