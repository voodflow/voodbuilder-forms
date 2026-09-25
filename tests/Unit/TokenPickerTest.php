<?php

declare(strict_types=1);

namespace Voodflow\Vforms\Tests\Unit;

use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use PHPUnit\Framework\TestCase;
use Voodflow\Vforms\Filament\Forms\TokenPicker;
use Voodflow\Vforms\Support\FormSchemaDefaults;

final class TokenPickerTest extends TestCase
{
    public function test_normalize_token_wraps_bare_paths(): void
    {
        $this->assertSame('{{today}}', TokenPicker::normalizeToken('today'));
        $this->assertSame('{{resolved.x.meta.y}}', TokenPicker::normalizeToken('{{resolved.x.meta.y}}'));
        $this->assertSame('', TokenPicker::normalizeToken('  '));
    }

    public function test_action_toggles_panel_via_alpine(): void
    {
        $action = TokenPicker::action();

        $this->assertInstanceOf(Action::class, $action);
        $this->assertTrue($action->isIconButton());
        $this->assertSame('vformsTokOpen = !vformsTokOpen', $action->getCustomAlpineClickHandler());
    }

    public function test_attach_uses_suffix_on_text_input_and_hint_on_textarea(): void
    {
        $input = TokenPicker::attach(TextInput::make('compare_left'));
        $this->assertInstanceOf(TextInput::class, $input);
        $this->assertNotEmpty($input->getSuffixActions());
        $this->assertStringContainsString(
            'data-vforms-token-picker-host',
            (string) json_encode($input->getExtraFieldWrapperAttributes()),
        );

        $area = TokenPicker::attach(Textarea::make('display_template'));
        $this->assertInstanceOf(Textarea::class, $area);
        $this->assertNotEmpty($area->getHintActions());
    }

    public function test_comparison_extras_include_item_tokens(): void
    {
        $extras = TokenPicker::comparisonExtras();

        $this->assertArrayHasKey('{{item.label}}', $extras);
        $this->assertArrayHasKey('{{left}}', $extras);
    }

    public function test_field_defaults_include_display_template(): void
    {
        $field = FormSchemaDefaults::field('summary', 'textarea');

        $this->assertArrayHasKey('display_template', $field);
        $this->assertNull($field['display_template']);
    }

    public function test_renderer_emits_display_template_attribute(): void
    {
        $src = (string) file_get_contents(
            dirname(__DIR__, 2) . '/src/Support/FormRenderer.php'
        );

        $this->assertStringContainsString('data-vforms-display-template', $src);
        $this->assertStringContainsString('data-vforms-display-template-b64', $src);
        $this->assertStringContainsString("\$field['display_template']", $src);
    }

    public function test_field_editor_exposes_display_template_and_token_picker(): void
    {
        $src = (string) file_get_contents(
            dirname(__DIR__, 2) . '/src/Filament/Resources/FormResource/Schemas/FormFieldEditorSchema.php'
        );

        $this->assertStringContainsString("Textarea::make('display_template')", $src);
        $this->assertStringContainsString('TokenPicker::attach', $src);
        $this->assertStringContainsString('fieldSupportsDisplayTemplate', $src);
    }

    public function test_grouped_options_collapse_by_field(): void
    {
        $groups = TokenPicker::groupedOptions([
            'today' => 'Today',
            '{{form.slug}}' => 'Form · slug',
            '{{fields.student_matricola}}' => 'Matricola studente',
            '{{resolved.student_matricola.value}}' => 'Matricola studente · value',
            '{{resolved.student_matricola.meta.training_level}}' => 'Matricola studente · Training Level',
            '{{fields.notes}}' => 'Note',
        ]);

        $this->assertSame('general', $groups[0]['id']);
        $this->assertFalse($groups[0]['open']);
        $this->assertTrue($groups[0]['accordion']);
        $this->assertCount(2, $groups[0]['items']);

        // 3 tokens (< 4) → merged into Fields, not a dedicated accordion.
        $this->assertNull(collect($groups)->firstWhere('id', 'field.student_matricola'));

        $fieldsGroup = collect($groups)->firstWhere('id', 'fields');
        $this->assertNotNull($fieldsGroup, 'Small field groups must merge into Fields');
        $this->assertFalse($fieldsGroup['open']);
        $this->assertTrue($fieldsGroup['accordion']);
        $labels = array_column($fieldsGroup['items'], 'label');
        $this->assertTrue(collect($labels)->contains(fn (string $l): bool => str_contains($l, 'Matricola') || str_contains($l, 'Note')));
    }

    public function test_rich_lookup_field_stays_accordion(): void
    {
        $tokens = [
            'today' => 'Today',
            '{{fields.student_matricola}}' => 'Matricola studente',
            '{{resolved.student_matricola.value}}' => 'value',
            '{{resolved.student_matricola.label}}' => 'label',
        ];
        foreach (['a', 'b', 'c', 'd'] as $meta) {
            $tokens['{{resolved.student_matricola.meta.' . $meta . '}}'] = $meta;
        }

        $groups = TokenPicker::groupedOptions($tokens);
        $student = collect($groups)->firstWhere('id', 'field.student_matricola');
        $this->assertNotNull($student);
        $this->assertTrue($student['accordion']);
        $this->assertFalse($student['open']);
        $this->assertGreaterThanOrEqual(4, count($student['items']));
    }

    public function test_copy_panel_view_exists(): void
    {
        $path = dirname(__DIR__, 2) . '/resources/views/filament/token-picker-panel.blade.php';
        $this->assertFileExists($path);
        $src = (string) file_get_contents($path);
        $this->assertStringContainsString('vformsTokOpen', $src);
        $this->assertStringContainsString('vformsTokMatchCount', $src);
        $this->assertStringContainsString('navigator.clipboard', $src);
        $this->assertStringContainsString('FilamentNotification', $src);
        $this->assertStringContainsString('rounded-full', $src);
        $this->assertStringContainsString('border-gray-400', $src);
        $this->assertStringContainsString('width:100%', $src);
        $this->assertStringContainsString('grid-cols-6', $src);
        $this->assertStringContainsString('open:col-span-6', $src);
        $this->assertStringContainsString('<details', $src);
        $this->assertStringContainsString('data-vforms-token-picker', $src);
    }
}
