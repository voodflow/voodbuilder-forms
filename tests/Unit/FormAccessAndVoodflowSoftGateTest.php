<?php

declare(strict_types=1);

namespace Voodflow\Vforms\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Voodflow\Vforms\Models\Form;
use Voodflow\Vforms\Support\FormAccess;
use Voodflow\Vforms\Support\FormSchemaDefaults;
use Voodflow\Vforms\Support\VoodflowIntegration;

final class FormAccessAndVoodflowSoftGateTest extends TestCase
{
    public function test_defaults_editor_on_admin_fill_off(): void
    {
        $settings = FormSchemaDefaults::settings();
        $this->assertTrue($settings['available_in_editor']);
        $this->assertFalse($settings['fillable_in_admin']);
        $this->assertArrayHasKey('actions', FormSchemaDefaults::schema());
    }

    public function test_voodflow_integration_does_not_throw_without_package(): void
    {
        // Soft-gate: available() is a pure class_exists check.
        $this->assertIsBool(VoodflowIntegration::available());
        $this->assertIsString(VoodflowIntegration::nodesPath());
    }

    public function test_schema_defaults_include_verify_and_notifications(): void
    {
        $field = FormSchemaDefaults::field('email', 'verify');
        $this->assertSame('Check', $field['verify_label']);
        $this->assertTrue($field['verify_run_checks']);
        $this->assertSame('always', $field['visibility']['mode']);

        $tags = FormSchemaDefaults::field('labs', 'tags');
        $this->assertSame('', $tags['verify_label']);
        $this->assertArrayNotHasKey('verify_label', FormSchemaDefaults::field('name', 'text'));

        $settings = FormSchemaDefaults::settings();
        $this->assertArrayHasKey('notifications', $settings);
        $this->assertFalse($settings['notifications']['enabled']);
    }

    public function test_form_access_helpers_read_settings(): void
    {
        $form = new class extends Form
        {
            public $enabled = true;

            /** @var array<string, mixed> */
            public array $fakeSettings = [];

            public function settings(): array
            {
                return $this->fakeSettings;
            }
        };

        $form->fakeSettings = ['available_in_editor' => false, 'fillable_in_admin' => true];
        $this->assertFalse(FormAccess::availableInEditor($form));
        $this->assertTrue(FormAccess::fillableInAdmin($form));
        $this->assertFalse(FormAccess::allowsPublicRuntime($form));
        $this->assertTrue(FormAccess::allowsAdminRuntime($form));
    }
}
