<?php

declare(strict_types=1);

namespace Voodflow\Vforms\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Voodflow\Vforms\Models\Form;
use Voodflow\Vforms\Support\AfterSubmitRedirect;
use Voodflow\Vforms\Support\Analytics\AnalyticsHooks;
use Voodflow\Vforms\Support\Captcha\CaptchaVerifier;
use Voodflow\Vforms\Support\FormComposableArchitecture;
use Voodflow\Vforms\Support\FormSchemaDefaults;
use Voodflow\Vforms\Support\Rendering\RendererHooks;
use Voodflow\Vforms\Support\Rules\RuleActionRegistry;
use Voodflow\Vforms\Support\RuntimeSecurity;

final class ExtensionRegistriesAndAfterSubmitTest extends TestCase
{
    public function test_rule_action_registry_registers_custom_types(): void
    {
        $registry = new RuleActionRegistry;
        $called = false;
        $registry->register('notify_ops', 'Notify ops', 'pass', function (array $context) use (&$called): void {
            $called = ($context['payload']['email'] ?? null) === 'a@b.c';
        });

        $this->assertTrue($registry->has('notify_ops'));
        $this->assertTrue($registry->isCustom('notify_ops'));
        $this->assertFalse($registry->isCustom('block'));
        $this->assertSame('pass', $registry->severity('notify_ops'));
        $this->assertArrayHasKey('notify_ops', $registry->customOptions());

        $registry->run('notify_ops', ['payload' => ['email' => 'a@b.c']]);
        $this->assertTrue($called);
    }

    public function test_renderer_hooks_concatenate_html(): void
    {
        $hooks = new RendererHooks;
        $hooks->beforeField(fn (array $ctx): string => '<!--' . $ctx['field_name'] . '-->');
        $hooks->afterField(fn (): string => '<!--after-->');

        $this->assertSame(
            '<!--email--><!--after-->',
            $hooks->run(RendererHooks::BEFORE_FIELD, ['field_name' => 'email'])
            . $hooks->run(RendererHooks::AFTER_FIELD, []),
        );
    }

    public function test_analytics_hooks_can_abort(): void
    {
        $hooks = new AnalyticsHooks;
        $hooks->before(fn (): bool => false);
        $this->assertFalse($hooks->runBefore(
            $this->createStub(Form::class),
            'view',
            null,
            [],
            [],
        ));
    }

    public function test_schema_defaults_include_standalone_settings(): void
    {
        $settings = FormSchemaDefaults::settings();
        $this->assertSame(FormComposableArchitecture::AFTER_SUBMIT_RESET, $settings['after_submit']);
        $this->assertArrayHasKey('redirect_url', $settings);
        $this->assertArrayHasKey('thank_you_page', $settings);
        $this->assertFalse($settings['webhook']['enabled']);
        $this->assertFalse($settings['captcha']['enabled']);
        $this->assertFalse($settings['auto_reply']['enabled']);
        $this->assertFalse($settings['prefill']['enabled']);
        $this->assertArrayHasKey(FormComposableArchitecture::AFTER_SUBMIT_REDIRECT, FormComposableArchitecture::afterSubmitOptions());
    }

    public function test_after_submit_redirect_sanitizes_urls(): void
    {
        $this->assertSame('/thanks', AfterSubmitRedirect::sanitize('/thanks'));
        $this->assertNull(AfterSubmitRedirect::sanitize('//evil.example/x'));
        $this->assertNull(AfterSubmitRedirect::sanitize("https://example.com/\r\n"));
        $this->assertSame(
            'https://example.com/thanks',
            AfterSubmitRedirect::urlFromSettings([
                'after_submit' => FormComposableArchitecture::AFTER_SUBMIT_REDIRECT,
                'redirect_url' => 'https://example.com/thanks',
            ]),
        );
        $this->assertSame(
            '/thank-you',
            AfterSubmitRedirect::urlFromSettings([
                'after_submit' => FormComposableArchitecture::AFTER_SUBMIT_REDIRECT,
                'redirect_url' => '',
                'thank_you_page' => 'thank-you',
            ]),
        );
        $this->assertNull(AfterSubmitRedirect::urlFromSettings([
            'after_submit' => FormComposableArchitecture::AFTER_SUBMIT_RESET,
            'redirect_url' => 'https://example.com/thanks',
        ]));
    }

    public function test_captcha_driver_options_include_turnstile(): void
    {
        $options = CaptchaVerifier::driverOptions();
        $this->assertArrayHasKey(CaptchaVerifier::DRIVER_TURNSTILE, $options);
        $this->assertArrayHasKey(CaptchaVerifier::DRIVER_RECAPTCHA_V2, $options);
        $this->assertSame(CaptchaVerifier::RESPONSE_FIELD, '_captcha_response');
    }

    public function test_runtime_handles_redirect_and_captcha(): void
    {
        $path = dirname(__DIR__, 2) . '/resources/js/runtime/form-runtime.js';
        $this->assertFileExists($path);
        $source = (string) file_get_contents($path);
        $this->assertStringContainsString("strategy === 'redirect'", $source);
        $this->assertStringContainsString('redirect_url', $source);
        $this->assertStringContainsString('_captcha_response', $source);
        $this->assertStringContainsString('data-vforms-captcha', $source);
        $this->assertStringContainsString('applyPrefillValues', $source);
        $this->assertStringContainsString('window.location.assign', $source);
    }

    public function test_public_schema_strips_webhook_secrets(): void
    {
        $schema = RuntimeSecurity::publicSchema([
            'fields' => [],
            'settings' => [
                'webhook' => ['enabled' => true, 'url' => 'https://hooks.example/x', 'secret' => 's3cret'],
                'auto_reply' => ['enabled' => true, 'email_field' => 'email'],
                'redirect_url' => '/thanks',
                'submit_label' => 'Send',
            ],
        ]);

        $this->assertArrayNotHasKey('webhook', $schema['settings']);
        $this->assertArrayNotHasKey('auto_reply', $schema['settings']);
        $this->assertSame('/thanks', $schema['settings']['redirect_url']);
        $this->assertSame('Send', $schema['settings']['submit_label']);
    }
}
