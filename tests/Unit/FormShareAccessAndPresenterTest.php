<?php

declare(strict_types=1);

namespace Voodflow\Vforms\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Voodflow\Vforms\Filament\Resources\FormResource;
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
        $this->assertSame('scalar', $sections[0]['rows'][0]['kind']);
        $this->assertSame('updates@company.org', $sections[0]['rows'][1]['value']);
        $this->assertSame('Address', $sections[1]['title']);
        $this->assertSame('—', $sections[1]['rows'][0]['value']);
    }

    public function test_submission_presenter_formats_repeater_with_subfield_labels(): void
    {
        $form = new Form([
            'schema' => [
                'fields' => [
                    ['name' => 'company', 'label' => 'Company', 'type' => 'text'],
                    [
                        'name' => 'team_members',
                        'label' => 'Additional contacts',
                        'type' => 'repeater',
                        'item_label' => 'Contact',
                        'subfields' => [
                            ['name' => 'name', 'type' => 'text', 'label' => 'Name'],
                            ['name' => 'email', 'type' => 'email', 'label' => 'Email'],
                            ['name' => 'role', 'type' => 'text', 'label' => 'Role'],
                        ],
                    ],
                    [
                        'name' => 'total',
                        'label' => 'Estimated total',
                        'type' => 'calculated',
                        'formula' => '1',
                    ],
                ],
                'settings' => FormSchemaDefaults::settings(),
            ],
        ]);

        $submission = new FormSubmission([
            'payload' => [
                'company' => 'Acme',
                'team_members' => [
                    ['name' => 'pino', 'email' => 'pino@acme.com', 'role' => 'CEO'],
                    ['name' => 'gina', 'email' => 'gina@acme.com', 'role' => 'CTO'],
                ],
                'total' => '42',
            ],
        ]);
        $submission->setRelation('form', $form);

        $sections = FormSubmissionPresenter::sections($submission);
        $rows = $sections[0]['rows'];

        $this->assertSame('scalar', $rows[0]['kind']);
        $this->assertSame('Acme', $rows[0]['value']);

        $this->assertSame('repeater', $rows[1]['kind']);
        $this->assertSame('Additional contacts', $rows[1]['label']);
        $this->assertCount(2, $rows[1]['items']);
        $this->assertSame('Contact 1', $rows[1]['items'][0]['title']);
        $this->assertSame('Name', $rows[1]['items'][0]['cells'][0]['label']);
        $this->assertSame('pino', $rows[1]['items'][0]['cells'][0]['value']);
        $this->assertSame('Email', $rows[1]['items'][0]['cells'][1]['label']);
        $this->assertSame('pino@acme.com', $rows[1]['items'][0]['cells'][1]['value']);
        $this->assertSame('', $rows[1]['value']);

        $this->assertSame('scalar', $rows[2]['kind']);
        $this->assertSame('42', $rows[2]['value']);
    }

    public function test_submission_presenter_empty_repeater_has_empty_state(): void
    {
        $form = new Form([
            'schema' => [
                'fields' => [
                    [
                        'name' => 'guests',
                        'label' => 'Guests',
                        'type' => 'repeater',
                        'subfields' => [
                            ['name' => 'name', 'type' => 'text', 'label' => 'Name'],
                        ],
                    ],
                ],
                'settings' => FormSchemaDefaults::settings(),
            ],
        ]);

        $submission = new FormSubmission([
            'payload' => [
                'guests' => [],
            ],
        ]);
        $submission->setRelation('form', $form);

        $row = FormSubmissionPresenter::sections($submission)[0]['rows'][0];

        $this->assertSame('repeater', $row['kind']);
        $this->assertSame([], $row['items']);
        $this->assertNotSame('', $row['value']);
    }

    public function test_analytics_format_duration(): void
    {
        $this->assertSame('—', FormAnalytics::formatDuration(null));
        $this->assertSame('12s', FormAnalytics::formatDuration(12));
        $this->assertSame('3m 36s', FormAnalytics::formatDuration(216));
    }

    public function test_analytics_completion_rate_and_source_keys(): void
    {
        $this->assertNull(FormAnalytics::completionRate(0, 0, 0));
        $this->assertSame(50.0, FormAnalytics::completionRate(10, 4, 2));
        $this->assertSame(30.0, FormAnalytics::completionRate(10, 0, 3));
        // Submissions can exceed starts (admin Fill / missing track) — never > 100%.
        $this->assertSame(100.0, FormAnalytics::completionRate(9, 1, 3));
        $this->assertSame(100.0, FormAnalytics::completionRate(5, 0, 10));

        $this->assertSame('admin', FormAnalytics::normalizeSourceKey('admin'));
        $this->assertSame('voodbuilder', FormAnalytics::normalizeSourceKey('Voodbuilder'));
        $this->assertSame('site', FormAnalytics::normalizeSourceKey('site'));
        $this->assertSame('embed', FormAnalytics::normalizeSourceKey('embed'));
        $this->assertSame('_unknown', FormAnalytics::normalizeSourceKey(null));
        $this->assertSame('_unknown', FormAnalytics::normalizeSourceKey('weird'));
    }

    public function test_analytics_build_breakdown_includes_all_sources(): void
    {
        $breakdown = FormAnalytics::buildBreakdown(
            [
                'view' => ['admin' => 2, 'embed' => 5],
                'start' => ['admin' => 1, 'embed' => 3],
                'submit_spam' => ['embed' => 4, '_unknown' => 2],
            ],
            [
                'admin' => 1,
                'embed' => 2,
                '_unknown' => 1,
            ],
        );

        $this->assertArrayHasKey('admin', $breakdown);
        $this->assertArrayHasKey('voodbuilder', $breakdown);
        $this->assertArrayHasKey('site', $breakdown);
        $this->assertArrayHasKey('embed', $breakdown);
        $this->assertArrayHasKey('_unknown', $breakdown);

        $this->assertSame(2, $breakdown['admin']['views']);
        $this->assertSame(1, $breakdown['admin']['starts']);
        $this->assertSame(1, $breakdown['admin']['submissions']);
        $this->assertSame(0, $breakdown['admin']['spam']);
        $this->assertSame(100.0, $breakdown['admin']['completion_rate']);

        $this->assertSame(5, $breakdown['embed']['views']);
        $this->assertSame(2, $breakdown['embed']['submissions']);
        $this->assertSame(4, $breakdown['embed']['spam']);
        $this->assertSame(0, $breakdown['site']['views']);
        $this->assertSame(1, $breakdown['_unknown']['submissions']);
        $this->assertSame(2, $breakdown['_unknown']['spam']);
    }

    public function test_check_right_options_accept_integer_literals(): void
    {
        $options = FormResource::checkNumericRightOptions('within_days', 45);
        $this->assertArrayHasKey('45', $options);
        $this->assertArrayHasKey('30', $options);

        $ref = new \ReflectionClass(FormResource::class);
        $method = $ref->getMethod('ensureCurrentOption');
        $method->setAccessible(true);

        $opts = [];
        $method->invokeArgs(null, [&$opts, 1, []]);
        $this->assertArrayHasKey('1', $opts);
        $this->assertSame('1', $opts['1']);

        $tokenOpts = ['today' => 'Today'];
        $method->invokeArgs(null, [&$tokenOpts, '{{fields.continue_anyway}}', [
            ['name' => 'continue_anyway', 'label' => 'Continua comunque'],
        ]]);
        $this->assertSame('Continua comunque', $tokenOpts['{{fields.continue_anyway}}']);
    }
}
