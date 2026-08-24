<?php

declare(strict_types=1);

namespace Voodflow\Vforms\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Voodflow\Vforms\Enums\FormFieldType;
use Voodflow\Vforms\Support\FormSubmissionService;

final class FormTypeValidationDefaultsTest extends TestCase
{
    public function test_default_rules_for_common_types(): void
    {
        $method = new \ReflectionMethod(FormSubmissionService::class, 'defaultRulesForType');
        $method->setAccessible(true);

        $this->assertSame(['email', 'max:255'], $method->invoke(null, FormFieldType::Email));
        $this->assertSame(['url', 'max:2000'], $method->invoke(null, FormFieldType::Url));
        $this->assertSame(['numeric'], $method->invoke(null, FormFieldType::Number));
        $this->assertSame(['date'], $method->invoke(null, FormFieldType::Date));
        $this->assertSame(['date'], $method->invoke(null, FormFieldType::Datetime));
        $this->assertSame([], $method->invoke(null, FormFieldType::Text));
    }

    public function test_resource_tabs_put_general_before_overview(): void
    {
        $src = (string) file_get_contents(
            dirname(__DIR__, 2).'/src/Filament/Resources/FormResource.php',
        );
        $general = strpos($src, "Tab::make(__('vforms::forms.tabs.general'))");
        $overview = strpos($src, "FormsLang::get('tabs.overview'");
        $this->assertNotFalse($general);
        $this->assertNotFalse($overview);
        $this->assertLessThan($overview, $general);
    }

    public function test_checks_trigger_fields_follow_when_and_hide_unless_on_change(): void
    {
        $src = (string) file_get_contents(
            dirname(__DIR__, 2).'/src/Filament/Resources/FormResource/Schemas/FormChecksEditorSchema.php',
        );
        $when = strpos($src, "Select::make('when')");
        $trigger = strpos($src, "Select::make('trigger_fields')");
        $this->assertNotFalse($when);
        $this->assertNotFalse($trigger);
        $this->assertLessThan($trigger, $when);
        $this->assertStringContainsString('CheckTrigger::OnChange->value', $src);
        $this->assertStringContainsString('dehydratedWhenHidden()', $src);
    }
}
