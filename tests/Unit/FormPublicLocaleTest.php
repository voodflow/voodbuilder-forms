<?php

declare(strict_types=1);

namespace Voodflow\Vforms\Tests\Unit;

use Illuminate\Config\Repository;
use Illuminate\Container\Container;
use PHPUnit\Framework\TestCase;
use Voodflow\Vforms\Support\FormPublicLocale;

final class FormPublicLocaleTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $container = new Container;
        $container->instance('config', new Repository([
            'app' => ['locales' => 'en,it', 'default_locale' => 'en'],
        ]));
        Container::setInstance($container);
    }

    protected function tearDown(): void
    {
        Container::setInstance(null);

        parent::tearDown();
    }

    public function test_sanitize_accepts_whitelisted_codes(): void
    {
        $this->assertSame('en', FormPublicLocale::sanitize('en'));
        $this->assertSame('it', FormPublicLocale::sanitize('it'));
        $this->assertSame('en', FormPublicLocale::sanitize('EN'));
    }

    public function test_sanitize_rejects_path_traversal_and_garbage(): void
    {
        $this->assertNull(FormPublicLocale::sanitize('../etc/passwd'));
        $this->assertNull(FormPublicLocale::sanitize('en/../../x'));
        $this->assertNull(FormPublicLocale::sanitize('en\\it'));
        $this->assertNull(FormPublicLocale::sanitize('not a locale'));
        $this->assertNull(FormPublicLocale::sanitize(''));
        $this->assertNull(FormPublicLocale::sanitize(str_repeat('a', 40)));
        $this->assertNull(FormPublicLocale::sanitize(null));
        $this->assertNull(FormPublicLocale::sanitize(['en']));
    }

    public function test_sanitize_rejects_unknown_but_shaped_codes(): void
    {
        // zz is shaped correctly but not in the host whitelist (APP_LOCALES=en,it).
        $this->assertNull(FormPublicLocale::sanitize('zz'));
    }

    public function test_append_query_skips_default_and_invalid(): void
    {
        $base = 'https://example.test/forms/demo/view';
        $default = FormPublicLocale::default();

        $this->assertSame($base, FormPublicLocale::appendQuery($base, ['lang' => $default]));
        $this->assertSame($base, FormPublicLocale::appendQuery($base, ['lang' => '../x']));

        $other = $default === 'en' ? 'it' : 'en';
        if (FormPublicLocale::isValid($other)) {
            $this->assertSame(
                $base . '?lang=' . $other,
                FormPublicLocale::appendQuery($base, ['lang' => $other]),
            );
        }
    }
}
