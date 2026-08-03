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
}
