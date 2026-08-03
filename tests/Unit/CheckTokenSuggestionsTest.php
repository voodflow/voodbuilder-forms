<?php

declare(strict_types=1);

namespace Voodflow\Vforms\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Voodflow\Vforms\Support\CheckTokenSuggestions;
use Voodflow\Vforms\Support\DataSources\Contracts\SuggestsMetaKeys;
use Voodflow\Vforms\Support\DataSources\Drivers\CallbackDataSourceDriver;
use Voodflow\Vforms\Support\DataSources\Drivers\HttpDataSourceDriver;

final class CheckTokenSuggestionsTest extends TestCase
{
    public function test_builds_field_and_resolved_tokens_from_schema(): void
    {
        $tokens = CheckTokenSuggestions::forSchemaFields([
            ['name' => 'notes', 'type' => 'textarea'],
            [
                'name' => 'student_matricola',
                'type' => 'verify',
                'data_source' => 'lab-access-students',
                'meta_paths' => ['training_level' => 'training_level'],
            ],
        ], static fn (string $source): array => $source === 'lab-access-students'
            ? ['training_valid', 'training_level']
            : []);

        $this->assertContains('{{form.slug}}', $tokens);
        $this->assertContains('{{fields.notes}}', $tokens);
        $this->assertContains('{{payload.notes}}', $tokens);
        $this->assertContains('{{fields.student_matricola}}', $tokens);
        $this->assertContains('{{resolved.student_matricola.value}}', $tokens);
        $this->assertContains('{{resolved.student_matricola.label}}', $tokens);
        $this->assertContains('{{resolved.student_matricola.meta.training_level}}', $tokens);
        $this->assertContains('{{resolved.student_matricola.meta.training_valid}}', $tokens);
        $this->assertNotContains('{{resolved.notes.value}}', $tokens);
    }

    public function test_skips_invalid_field_names(): void
    {
        $tokens = CheckTokenSuggestions::forSchemaFields([
            ['name' => 'bad-name', 'data_source' => 'x'],
            ['name' => '', 'data_source' => 'x'],
        ], static fn (): array => ['a']);

        $this->assertSame(
            ['{{form.slug}}', '{{form.name}}', '{{form.id}}'],
            $tokens,
        );
    }

    public function test_http_driver_suggests_meta_path_keys(): void
    {
        $keys = (new HttpDataSourceDriver)->suggestMetaKeys([
            'meta_paths' => [
                'access_level' => 'level',
                'dept' => 'department',
            ],
        ]);

        $this->assertSame(['access_level', 'dept'], $keys);
    }

    public function test_callback_driver_delegates_to_suggests_meta_keys(): void
    {
        $lookup = new class implements SuggestsMetaKeys
        {
            public function suggestMetaKeys(array $config = []): array
            {
                return ['training_level', 'training_valid'];
            }

            /**
             * @param  array<string, mixed>  $params
             * @param  array<string, mixed>  $config
             * @return list<array{value: mixed, label: string, meta: array<string, mixed>}>
             */
            public function __invoke(array $params, array $config = []): array
            {
                return [];
            }
        };

        $driver = new CallbackDataSourceDriver([
            'lab-access-users' => $lookup,
        ]);

        $this->assertSame(
            ['training_level', 'training_valid'],
            $driver->suggestMetaKeys(['callback' => 'lab-access-users']),
        );
        $this->assertSame([], $driver->suggestMetaKeys(['callback' => 'missing']));
    }
}
