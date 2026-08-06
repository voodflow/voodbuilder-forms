<?php

declare(strict_types=1);

namespace Voodflow\Vforms\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Voodflow\Vforms\Models\Form;
use Voodflow\Vforms\Support\FormAnalytics;
use Voodflow\Vforms\Support\FormPublicLocale;
use Voodflow\Vforms\Support\FormTranslation;

final class FormTranslationSupportTest extends TestCase
{
    public function test_locale_breakdown_hint_requires_multiple_locales(): void
    {
        $this->assertNull(FormAnalytics::localeBreakdownHint([], 'views'));
        $this->assertNull(FormAnalytics::localeBreakdownHint([
            'en' => [
                'locale' => 'en',
                'label' => 'English',
                'views' => 3,
                'starts' => 2,
                'submissions' => 1,
                'spam' => 0,
                'completion_rate' => 50.0,
            ],
        ], 'views'));

        $hint = FormAnalytics::localeBreakdownHint([
            'en' => [
                'locale' => 'en',
                'label' => 'English',
                'views' => 3,
                'starts' => 2,
                'submissions' => 1,
                'spam' => 0,
                'completion_rate' => 50.0,
            ],
            'it' => [
                'locale' => 'it',
                'label' => 'Italiano',
                'views' => 1,
                'starts' => 1,
                'submissions' => 0,
                'spam' => 0,
                'completion_rate' => null,
            ],
        ], 'views');

        $this->assertSame('EN 3 · IT 1', $hint);
    }

    public function test_unsaved_form_translation_locale_codes_fallback(): void
    {
        $form = new Form([
            'name' => 'Contact',
            'slug' => 'contact',
            'locale' => 'en',
        ]);

        $this->assertSame(['EN'], $form->translationLocaleCodes());
        $this->assertSame([], $form->otherTranslationLocaleCodes());
        $this->assertSame([], $form->translationGroupFormIds());
    }

    public function test_localization_enabled_when_multiple_locales(): void
    {
        $this->assertSame(count(FormPublicLocale::codes()) > 1, FormTranslation::localizationEnabled());
    }

    public function test_create_from_rejects_same_locale(): void
    {
        $form = new Form([
            'name' => 'Contact',
            'slug' => 'contact',
            'locale' => 'en',
            'translation_group_id' => '11111111-1111-1111-1111-111111111111',
            'schema' => [],
        ]);
        $form->exists = true;
        $form->id = '22222222-2222-2222-2222-222222222222';

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Target locale must differ');

        FormTranslation::createFrom($form, 'en');
    }
}
