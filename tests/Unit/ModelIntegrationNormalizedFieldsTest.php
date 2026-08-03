<?php

declare(strict_types=1);

namespace Voodflow\Vforms\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Voodflow\Vforms\Models\ModelIntegration;

final class ModelIntegrationNormalizedFieldsTest extends TestCase
{
    public function test_normalizes_essential_and_relations(): void
    {
        $integration = new ModelIntegration([
            'name' => 'Users',
            'model_class' => 'App\\Models\\User',
            'fields' => [
                'essential' => ['id', 'name', 'email'],
                'relations' => [
                    [
                        'name' => 'roles',
                        'alias' => 'roles',
                        'fields' => ['id', 'name'],
                        'nested_relations' => [
                            ['relation' => 'permissions', 'fields' => ['slug']],
                        ],
                    ],
                ],
            ],
        ]);

        $normalized = $integration->getNormalizedFields();

        $this->assertSame(['id', 'name', 'email'], $normalized['essential']);
        $this->assertArrayHasKey('roles', $normalized['relations']);
        $this->assertSame(['permissions'], $normalized['relations']['roles']['expand']);
        $this->assertSame(['permissions' => ['slug']], $normalized['relations']['roles']['expand_fields']);
    }
}
