<?php

declare(strict_types=1);

namespace Voodflow\VoodbuilderForms\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Voodflow\VoodbuilderForms\Support\RuntimeSecurity;

final class RuntimeSecurityTest extends TestCase
{
    public function test_blocks_loopback_and_private_urls(): void
    {
        $this->assertFalse(RuntimeSecurity::isSafeHttpUrl('http://127.0.0.1/secret'));
        $this->assertFalse(RuntimeSecurity::isSafeHttpUrl('http://localhost/x'));
        $this->assertFalse(RuntimeSecurity::isSafeHttpUrl('http://10.0.0.5/api'));
        $this->assertFalse(RuntimeSecurity::isSafeHttpUrl('http://192.168.1.1/'));
        $this->assertFalse(RuntimeSecurity::isSafeHttpUrl('file:///etc/passwd'));
        $this->assertFalse(RuntimeSecurity::isSafeHttpUrl('http://169.254.169.254/latest/meta-data'));
    }

    public function test_allows_public_https(): void
    {
        $this->assertTrue(RuntimeSecurity::isSafeHttpUrl('https://example.com/api/users'));
    }

    public function test_sanitize_input_strips_nested_and_control_keys(): void
    {
        $out = RuntimeSecurity::sanitizeInput([
            '_token' => 'x',
            '_resolved' => ['email' => ['meta' => ['access_level' => 99]]],
            'email' => 'a@b.c',
            'evil' => ['nested' => true],
            'bad key' => 'nope',
        ]);

        $this->assertArrayNotHasKey('_token', $out);
        $this->assertArrayNotHasKey('_resolved', $out);
        $this->assertArrayNotHasKey('evil', $out);
        $this->assertArrayNotHasKey('bad key', $out);
        $this->assertSame('a@b.c', $out['email']);
    }

    public function test_public_schema_strips_sensitive_settings(): void
    {
        $schema = RuntimeSecurity::publicSchema([
            'fields' => [
                ['name' => 'email', 'validation' => ['exists:users,email'], 'meta_paths' => ['x' => 'y']],
            ],
            'settings' => [
                'workflow_id' => 'secret-uuid',
                'honeypot_field' => '_gotcha',
                'submit_label' => 'Go',
            ],
        ]);

        $this->assertArrayNotHasKey('workflow_id', $schema['settings']);
        $this->assertArrayNotHasKey('honeypot_field', $schema['settings']);
        $this->assertSame('Go', $schema['settings']['submit_label']);
        $this->assertArrayNotHasKey('validation', $schema['fields'][0]);
        $this->assertArrayNotHasKey('meta_paths', $schema['fields'][0]);
    }
}
