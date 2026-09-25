<?php

declare(strict_types=1);

namespace Voodflow\Vforms\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Voodflow\Vforms\Support\FormAccessControl;
use Voodflow\Vforms\Support\FormSchemaDefaults;

final class FormAccessControlTest extends TestCase
{
    public function test_defaults_block_delete_when_submissions_exist(): void
    {
        $defaults = FormAccessControl::defaults();
        $this->assertSame(FormAccessControl::ON_DELETE_BLOCK, $defaults['on_delete']);
        $this->assertSame(FormAccessControl::FILL_PUBLIC, $defaults['fill']);
        $this->assertSame(FormAccessControl::ON_DELETE_BLOCK, FormSchemaDefaults::settings()['access']['on_delete']);
    }

    public function test_sanitize_role_list_rejects_weird_values(): void
    {
        $this->assertSame(
            ['editor', 'admin'],
            FormAccessControl::sanitizeRoleList(['editor', '../hack', 'admin', '', str_repeat('x', 80)]),
        );
    }

    public function test_access_fill_partial_render_targets_a_keyed_grid(): void
    {
        $source = (string) file_get_contents(
            dirname(__DIR__, 2) . '/src/Filament/Resources/FormResource.php',
        );

        $this->assertStringContainsString("->key('vformsAccessFill')", $source);
        $this->assertStringContainsString('getParentComponent()?->partiallyRender()', $source);
    }

    public function test_role_select_options_is_array(): void
    {
        $options = FormAccessControl::roleSelectOptions();
        $this->assertIsArray($options);
        foreach ($options as $key => $label) {
            $this->assertIsString($key);
            $this->assertIsString($label);
            $this->assertSame($key, $label);
        }
    }
}
