<?php

declare(strict_types=1);

namespace Voodflow\Vforms\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Voodflow\Vforms\Support\DataSources\Drivers\StaticDataSourceDriver;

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
}
