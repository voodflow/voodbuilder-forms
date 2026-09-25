<?php

declare(strict_types=1);

namespace Voodflow\Vforms\Tests\Unit;

use Filament\Support\Icons\Heroicon;
use PHPUnit\Framework\TestCase;
use Voodflow\Vforms\Support\FormIcons;
use Voodflow\Vforms\Support\FormSchemaDefaults;

final class FormIconsTest extends TestCase
{
    public function test_default_form_icon_is_normalized(): void
    {
        $this->assertSame(FormIcons::DEFAULT_FORM, FormIcons::normalize(null));
        $this->assertSame(FormIcons::DEFAULT_FORM, FormIcons::normalize(''));
        $this->assertSame('o-envelope', FormIcons::normalize('o-envelope'));
        $this->assertSame(FormIcons::DEFAULT_FORM, FormIcons::normalize('not-a-real-icon'));
    }

    public function test_field_types_map_to_heroicons(): void
    {
        $this->assertSame(Heroicon::OutlinedAtSymbol, FormIcons::forFieldType('email'));
        $this->assertSame(Heroicon::OutlinedChevronUpDown, FormIcons::forFieldType('select'));
        $this->assertSame(Heroicon::OutlinedShieldCheck, FormIcons::forFieldType('verify'));
        $this->assertSame(Heroicon::OutlinedSquares2x2, FormIcons::forFieldType(''));
    }

    public function test_field_collapsed_label_text(): void
    {
        $this->assertSame(
            'Matricola studente · verify',
            FormIcons::fieldCollapsedLabelText([
                'label' => 'Matricola studente',
                'type' => 'verify',
                'name' => 'matricola',
            ]),
        );
        $this->assertSame(
            'Nome',
            FormIcons::fieldCollapsedLabelText(['label' => 'Nome', 'name' => 'nome']),
        );
        $this->assertSame(
            'email_field',
            FormIcons::fieldCollapsedLabelText(['name' => 'email_field', 'type' => 'email']),
        );
        $this->assertNull(FormIcons::fieldCollapsedLabelText([]));
    }

    public function test_schema_defaults_include_icon(): void
    {
        $settings = FormSchemaDefaults::settings();
        $this->assertSame(FormIcons::DEFAULT_FORM, $settings['icon']);
    }

    public function test_form_icon_options_are_curated(): void
    {
        $options = FormIcons::formIconOptions();
        $this->assertArrayHasKey(FormIcons::DEFAULT_FORM, $options);
        $this->assertLessThanOrEqual(24, count($options));
        $this->assertGreaterThanOrEqual(10, count($options));
    }

    /**
     * optionHtml() needs Laravel/Filament runtime (svg helper). Guard the
     * namespaced import so PHP does not resolve generate_icon_html() in
     * Voodflow\Vforms\Support (production fatal).
     */
    public function test_form_icons_imports_filament_generate_icon_html(): void
    {
        $source = (string) file_get_contents(
            dirname(__DIR__, 2) . '/src/Support/FormIcons.php'
        );

        $this->assertStringContainsString(
            'use function Filament\\Support\\generate_icon_html;',
            $source,
        );
        $this->assertTrue(function_exists('Filament\\Support\\generate_icon_html'));
    }
}
