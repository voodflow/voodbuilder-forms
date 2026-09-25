<?php

declare(strict_types=1);

namespace Voodflow\Vforms\Tests\Unit;

use PHPUnit\Framework\TestCase;
use ReflectionClass;
use Voodflow\Vforms\Models\Form;
use Voodflow\Vforms\Models\FormDataSource;
use Voodflow\Vforms\Models\FormEvent;
use Voodflow\Vforms\Models\FormSubmission;
use Voodflow\Vforms\Support\RuntimeSecurity;
use Voodflow\Vforms\Support\UploadGuard;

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
        $this->assertFalse(RuntimeSecurity::isSafeHttpUrl('http://[::1]/'));
        $this->assertFalse(RuntimeSecurity::isSafeHttpUrl("http://example.com/path\0evil"));
        $this->assertFalse(RuntimeSecurity::isSafeHttpUrl('ftp://example.com/file'));
        $this->assertFalse(RuntimeSecurity::isSafeHttpUrl('javascript:alert(1)'));
        $this->assertFalse(RuntimeSecurity::isSafeHttpUrl('https://user:pass@example.com/api'));
        $this->assertFalse(RuntimeSecurity::isSafeHttpUrl('http://evil@127.0.0.1/'));
        $this->assertFalse(RuntimeSecurity::isSafeHttpUrl('http://metadata.google.internal/'));
        $this->assertFalse(RuntimeSecurity::isSafeHttpUrl('http://svc.internal/health'));
    }

    public function test_allows_public_https(): void
    {
        $this->assertTrue(RuntimeSecurity::isSafeHttpUrl('https://example.com/api/users'));
    }

    public function test_sanitize_input_strips_nested_and_control_keys(): void
    {
        $out = RuntimeSecurity::sanitizeInput([
            '_token' => 'x',
            '_method' => 'PUT',
            '_resolved' => ['email' => ['meta' => ['access_level' => 99]]],
            'resolved' => ['spoof' => true],
            'email' => 'a@b.c',
            'evil' => ['nested' => true],
            'labs' => ['LAB-A', 'LAB-B', ['nested' => 1]],
            'guests' => [['name' => 'Guest', 'email' => 'g@example.com'], ['bad' => ['nested' => 1]]],
            'bad key' => 'nope',
            '<script>' => 'xss',
            'ok_field' => str_repeat('A', 50),
        ]);

        $this->assertArrayNotHasKey('_token', $out);
        $this->assertArrayNotHasKey('_method', $out);
        $this->assertArrayNotHasKey('_resolved', $out);
        $this->assertArrayNotHasKey('resolved', $out);
        $this->assertArrayNotHasKey('evil', $out);
        $this->assertArrayNotHasKey('bad key', $out);
        $this->assertArrayNotHasKey('<script>', $out);
        $this->assertSame('a@b.c', $out['email']);
        $this->assertSame(['LAB-A', 'LAB-B'], $out['labs']);
        $this->assertSame(str_repeat('A', 50), $out['ok_field']);
        $this->assertSame([
            ['name' => 'Guest', 'email' => 'g@example.com'],
        ], $out['guests']);
    }

    public function test_sanitize_input_truncates_oversized_strings_and_key_count(): void
    {
        $payload = ['keep' => str_repeat('B', 20)];
        for ($i = 0; $i < 120; $i++) {
            $payload['f' . $i] = 'v';
        }

        $out = RuntimeSecurity::sanitizeInput($payload, maxKeys: 10, maxString: 5);

        $this->assertLessThanOrEqual(10, count($out));
        $this->assertSame('BBBBB', $out['keep']);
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
                'allowed_embed_origins' => ['https://partner.example'],
                'submit_label' => 'Go',
            ],
        ]);

        $this->assertArrayNotHasKey('workflow_id', $schema['settings']);
        $this->assertArrayNotHasKey('honeypot_field', $schema['settings']);
        $this->assertArrayNotHasKey('allowed_embed_origins', $schema['settings']);
        $this->assertSame('Go', $schema['settings']['submit_label']);
        $this->assertArrayNotHasKey('validation', $schema['fields'][0]);
        $this->assertArrayNotHasKey('meta_paths', $schema['fields'][0]);
    }

    public function test_public_resolved_only_exposes_safe_shape(): void
    {
        $out = RuntimeSecurity::publicResolved([
            'email' => [
                'value' => 'a@b.c',
                'label' => 'Alice',
                'meta' => ['role' => 'user'],
                'secret' => 'should-drop',
            ],
            'labs' => [
                'value' => ['L1'],
                'label' => 'Lab 1',
                'meta' => ['required_level' => [1]],
                'items' => [
                    ['value' => 'L1', 'label' => 'Lab 1', 'meta' => ['required_level' => 1], 'secret' => 'x'],
                ],
                'secret' => 'should-drop',
            ],
            'broken' => 'not-an-array',
        ]);

        $this->assertSame([
            'email' => [
                'value' => 'a@b.c',
                'label' => 'Alice',
                'meta' => ['role' => 'user'],
            ],
            'labs' => [
                'value' => ['L1'],
                'label' => 'Lab 1',
                'meta' => ['required_level' => [1]],
                'items' => [
                    ['value' => 'L1', 'label' => 'Lab 1', 'meta' => ['required_level' => 1]],
                ],
            ],
        ], $out);
    }

    public function test_upload_guard_rejects_dangerous_extensions_and_names(): void
    {
        $allowed = ['jpg', 'png', 'pdf'];

        $this->assertTrue(UploadGuard::isAllowedExtension('PNG', $allowed));
        $this->assertFalse(UploadGuard::isAllowedExtension('php', $allowed));
        $this->assertFalse(UploadGuard::isAllowedExtension('jpg.php', $allowed));
        $this->assertFalse(UploadGuard::isAllowedExtension('', $allowed));
        $this->assertFalse(UploadGuard::isAllowedExtension('png', []));

        $this->assertTrue(UploadGuard::isSafeFieldName('avatar'));
        $this->assertFalse(UploadGuard::isSafeFieldName('../etc/passwd'));
        $this->assertFalse(UploadGuard::isSafeFieldName('a b'));
        $this->assertFalse(UploadGuard::isSafeFieldName(str_repeat('a', 65)));
    }

    public function test_upload_guard_parses_signature_data_url_safely(): void
    {
        $png = 'data:image/png;base64,' . base64_encode('fakepng');
        $parsed = UploadGuard::parseSignatureDataUrl($png);
        $this->assertNotNull($parsed);
        $this->assertSame('png', $parsed['ext']);
        $this->assertSame('image/png', $parsed['mime']);

        $this->assertNull(UploadGuard::parseSignatureDataUrl('data:text/html;base64,PHhzcw=='));
        $this->assertNull(UploadGuard::parseSignatureDataUrl('data:image/svg+xml;base64,YQ=='));
        $this->assertNull(UploadGuard::parseSignatureDataUrl("data:image/png;base64,abc\0def"));
        $this->assertFalse(UploadGuard::isWithinSizeLimit(10_000, 1));
        $this->assertTrue(UploadGuard::isWithinSizeLimit(100, 1));
    }

    public function test_models_use_explicit_fillable_allowlists(): void
    {
        foreach ([Form::class, FormSubmission::class, FormDataSource::class, FormEvent::class] as $class) {
            $fillable = (new ReflectionClass($class))->getDefaultProperties()['fillable'] ?? null;
            $this->assertIsArray($fillable, $class);
            $this->assertNotContains('id', $fillable, $class);
            $this->assertNotContains('*', $fillable, $class);
        }

        $formFillable = (new ReflectionClass(Form::class))->getDefaultProperties()['fillable'];
        $this->assertSame(
            ['name', 'slug', 'locale', 'translation_group_id', 'description', 'enabled', 'schema', 'workflow_id'],
            $formFillable,
        );
    }
}
