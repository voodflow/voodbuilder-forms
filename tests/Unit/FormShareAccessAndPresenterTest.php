<?php

declare(strict_types=1);

namespace Voodflow\Vforms\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Voodflow\Vforms\Models\Form;
use Voodflow\Vforms\Models\FormSubmission;
use Voodflow\Vforms\Support\FormAnalytics;
use Voodflow\Vforms\Support\FormAvailability;
use Voodflow\Vforms\Support\FormSchemaDefaults;
use Voodflow\Vforms\Support\FormSubmissionPresenter;

final class FormShareAccessAndPresenterTest extends TestCase
{
    public function test_schema_defaults_include_availability(): void
    {
        $settings = FormSchemaDefaults::settings();

        $this->assertSame(FormAvailability::defaults(), $settings['availability']);
        $this->assertFalse($settings['availability']['one_per_person']);
        $this->assertNull($settings['availability']['max_submissions']);
    }

    public function test_field_defaults_include_optional_validation_flags(): void
    {
        $field = FormSchemaDefaults::field('email', 'email');

        $this->assertFalse($field['unique']);
        $this->assertNull($field['min_length']);
        $this->assertNull($field['max_length']);
    }

    public function test_availability_for_reads_schema_settings(): void
    {
        $form = new Form([
            'schema' => [
                'settings' => [
                    'availability' => [
                        'one_per_person' => true,
                        'starts_at' => '2030-01-01 10:00:00',
                        'ends_at' => null,
                        'max_submissions' => 25,
                    ],
                ],
            ],
        ]);

        $availability = FormAvailability::for($form);

        $this->assertTrue($availability['one_per_person']);
        $this->assertSame(25, $availability['max_submissions']);
        $this->assertNotNull($availability['starts_at']);
        $this->assertNull($availability['ends_at']);
    }

    public function test_submission_presenter_groups_by_step(): void
    {
        $form = new Form([
            'schema' => [
                'steps' => [
                    ['id' => 'subscription', 'label' => 'Subscription'],
                    ['id' => 'address', 'label' => 'Address'],
                ],
                'fields' => [
                    ['name' => 'full_name', 'label' => 'Name', 'type' => 'text', 'step' => 'subscription'],
                    ['name' => 'email', 'label' => 'Email Address', 'type' => 'email', 'step' => 'subscription'],
                    ['name' => 'street', 'label' => 'Street', 'type' => 'text', 'step' => 'address'],
                    ['name' => 'city', 'label' => 'City', 'type' => 'text', 'step' => 'address'],
                ],
                'settings' => FormSchemaDefaults::settings(),
            ],
        ]);

        $submission = new FormSubmission([
            'payload' => [
                'full_name' => 'Maria',
                'email' => 'updates@company.org',
                'street' => '',
                'city' => null,
            ],
        ]);
        $submission->setRelation('form', $form);

        $sections = FormSubmissionPresenter::sections($submission);

        $this->assertCount(2, $sections);
        $this->assertSame('Subscription', $sections[0]['title']);
        $this->assertSame('Maria', $sections[0]['rows'][0]['value']);
        $this->assertSame('updates@company.org', $sections[0]['rows'][1]['value']);
        $this->assertSame('Address', $sections[1]['title']);
        $this->assertSame('—', $sections[1]['rows'][0]['value']);
    }

    public function test_analytics_format_duration(): void
    {
        $this->assertSame('—', FormAnalytics::formatDuration(null));
        $this->assertSame('12s', FormAnalytics::formatDuration(12));
        $this->assertSame('3m 36s', FormAnalytics::formatDuration(216));
    }
}
