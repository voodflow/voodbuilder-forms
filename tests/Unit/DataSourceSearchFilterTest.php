<?php

declare(strict_types=1);

namespace Voodflow\Vforms\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Voodflow\Vforms\Support\DataSources\DataSourceSearchFilter;

final class DataSourceSearchFilterTest extends TestCase
{
    public function test_filters_by_label_and_stops_at_limit(): void
    {
        $rows = [
            ['value' => 1, 'label' => 'Leanne Graham', 'meta' => []],
            ['value' => 2, 'label' => 'Ervin Howell', 'meta' => []],
            ['value' => 3, 'label' => 'Clementine Bauch', 'meta' => ['email' => 'a@b.c']],
            ['value' => 4, 'label' => 'Clementina DuBuque', 'meta' => []],
            ['value' => 5, 'label' => 'Patricia Lebsack', 'meta' => []],
        ];

        $out = DataSourceSearchFilter::apply($rows, 'Clem', 10);

        $this->assertCount(2, $out);
        $this->assertSame(3, $out[0]['value']);
        $this->assertSame(4, $out[1]['value']);
    }

    public function test_matches_meta_values(): void
    {
        $rows = [
            ['value' => 1, 'label' => 'User', 'meta' => ['email' => 'sincere@april.biz']],
            ['value' => 2, 'label' => 'Other', 'meta' => ['email' => 'x@y.z']],
        ];

        $out = DataSourceSearchFilter::apply($rows, 'sincere', 5);

        $this->assertCount(1, $out);
        $this->assertSame(1, $out[0]['value']);
    }

    public function test_empty_term_only_slices(): void
    {
        $rows = [
            ['value' => 1, 'label' => 'A', 'meta' => []],
            ['value' => 2, 'label' => 'B', 'meta' => []],
            ['value' => 3, 'label' => 'C', 'meta' => []],
        ];

        $out = DataSourceSearchFilter::apply($rows, '', 2);

        $this->assertCount(2, $out);
        $this->assertSame([1, 2], array_column($out, 'value'));
    }
}
