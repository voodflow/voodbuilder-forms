<?php

declare(strict_types=1);

namespace Voodflow\Vforms\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Voodflow\Vforms\Support\DataSources\ModelIntegrationLookup;

final class ModelIntegrationLookupTest extends TestCase
{
    public function test_essential_field_names_normalize_list_and_map(): void
    {
        $names = ModelIntegrationLookup::essentialFieldNames([
            'id',
            'name' => 'Name',
            'email',
        ]);

        $this->assertSame(['id', 'name', 'email'], $names);
    }

    public function test_columns_prefer_name_for_label_and_put_rest_in_meta(): void
    {
        $columns = ModelIntegrationLookup::columnsFor('App\\Models\\User', [
            'id',
            'name',
            'email',
            'password',
        ]);

        $this->assertSame('id', $columns['value_column']);
        $this->assertSame('name', $columns['label_column']);
        $this->assertContains('name', $columns['search_columns']);
        $this->assertContains('email', $columns['search_columns']);
        $this->assertSame(['email' => 'email'], $columns['meta_columns']);
    }

    public function test_label_falls_back_to_first_non_key_essential(): void
    {
        $this->assertSame(
            'sku',
            ModelIntegrationLookup::guessLabelColumn(['id', 'sku', 'qty'], 'id')
        );
    }
}
