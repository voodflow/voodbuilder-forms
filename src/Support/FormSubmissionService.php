<?php

declare(strict_types=1);

namespace Voodflow\VoodbuilderForms\Support;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Voodflow\VoodbuilderForms\Enums\CheckTrigger;
use Voodflow\VoodbuilderForms\Enums\FormFieldType;
use Voodflow\VoodbuilderForms\Enums\SubmissionStatus;
use Voodflow\VoodbuilderForms\Events\FormSubmitted;
use Voodflow\VoodbuilderForms\Models\BuilderForm;
use Voodflow\VoodbuilderForms\Models\BuilderFormSubmission;
use Voodflow\VoodbuilderForms\Support\DataSources\DataSourceManager;

/**
 * Orchestrates validate → enrich → check → persist → event / notifications.
 *
 * Companions (Voodflow, VoodBuilder) are never required here.
 */
final class FormSubmissionService
{
    public function __construct(
        private readonly CheckEngine $checks,
        private readonly DataSourceManager $dataSources,
        private readonly VisibilityEngine $visibility,
        private readonly NotificationDispatcher $notifications,
        private readonly AnalyticsTracker $analytics,
    ) {}

    /**
     * @param  array<string, mixed>  $input
     * @param  array<string, mixed>  $meta
     * @return array{
     *     ok: bool,
     *     blocked: bool,
     *     submission: ?BuilderFormSubmission,
     *     resolved: array<string, mixed>,
     *     check_log: list<array<string, mixed>>,
     *     message: string,
     *     errors: array<string, list<string>>
     * }
     */
    public function submit(BuilderForm $form, array $input, array $meta = []): array
    {
        $settings = $form->settings();
        $honeypot = (string) ($settings['honeypot_field'] ?? '_gotcha');

        if (($settings['honeypot'] ?? true) && filled($input[$honeypot] ?? null)) {
            return [
                'ok' => true,
                'blocked' => false,
                'submission' => null,
                'resolved' => [],
                'check_log' => [],
                'message' => (string) ($settings['success_message'] ?? 'OK'),
                'errors' => [],
            ];
        }

        unset($input[$honeypot], $input['_token'], $input['_resolved'], $input['resolved']);

        try {
            $payload = $this->validate($form, $input);
        } catch (ValidationException $e) {
            $this->analytics->track($form, 'submit_failed', null, ['reason' => 'validation'], $meta);

            return [
                'ok' => false,
                'blocked' => false,
                'submission' => null,
                'resolved' => [],
                'check_log' => [],
                'message' => (string) ($settings['error_message'] ?? 'Validation failed.'),
                'errors' => $e->errors(),
            ];
        }

        $resolved = $this->enrichResolved($form, $payload);

        $checkResult = $this->checks->evaluate(
            $form,
            CheckTrigger::OnSubmit->value,
            $payload,
            $resolved,
            $meta,
        );

        if ($checkResult['blocked']) {
            $submission = null;
            if ($form->storeSubmissions()) {
                $submission = $this->store($form, $payload, $resolved, $checkResult['log'], SubmissionStatus::Blocked, $meta);
            }
            $this->analytics->track($form, 'submit_blocked', $submission, [], $meta);

            return [
                'ok' => false,
                'blocked' => true,
                'submission' => $submission,
                'resolved' => $resolved,
                'check_log' => $checkResult['log'],
                'message' => $this->firstBlockMessage($checkResult['log'], (string) ($settings['blocked_message'] ?? 'Blocked.')),
                'errors' => [],
            ];
        }

        $submission = null;
        if ($form->storeSubmissions()) {
            $submission = $this->store($form, $payload, $resolved, $checkResult['log'], SubmissionStatus::Passed, $meta);
        }

        if ($settings['dispatch_event'] ?? true) {
            event(new FormSubmitted($form, $submission, $payload, $resolved, $checkResult['log'], $meta));
        }

        $this->notifications->dispatch($form, $submission, $payload, $resolved);
        $this->analytics->track($form, 'submit_ok', $submission, [
            'submission_number' => $submission?->submission_number,
        ], $meta);

        return [
            'ok' => true,
            'blocked' => false,
            'submission' => $submission,
            'resolved' => $resolved,
            'check_log' => $checkResult['log'],
            'message' => (string) ($settings['success_message'] ?? 'Thank you.'),
            'errors' => [],
        ];
    }

    /**
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     */
    public function validate(BuilderForm $form, array $input): array
    {
        $rules = [];
        $attributes = [];
        $allowed = [];
        $resolvedStub = [];

        foreach ($form->fields() as $field) {
            if (! is_array($field) || empty($field['name'])) {
                continue;
            }

            $name = (string) $field['name'];
            if (! preg_match('/^[a-zA-Z0-9_.-]{1,64}$/', $name)) {
                continue;
            }

            $type = FormFieldType::tryFrom((string) ($field['type'] ?? 'text'));
            if ($type?->isDisplayOnly()) {
                continue;
            }

            if (! $this->visibility->isVisible($field, $input, $resolvedStub)) {
                continue;
            }

            $allowed[] = $name;
            $fieldRules = is_array($field['validation'] ?? null) ? $field['validation'] : [];

            $fieldRules = array_values(array_filter($fieldRules, static function (mixed $rule): bool {
                if (! is_string($rule)) {
                    return false;
                }
                $base = explode(':', $rule, 2)[0];

                return in_array($base, [
                    'required', 'nullable', 'string', 'email', 'numeric', 'integer',
                    'min', 'max', 'between', 'in', 'regex', 'url', 'uuid', 'boolean',
                    'alpha', 'alpha_num', 'alpha_dash', 'digits', 'digits_between',
                    'date',
                ], true);
            }));

            if (($field['required'] ?? false) && ! in_array('required', $fieldRules, true)) {
                array_unshift($fieldRules, 'required');
            }
            if ($fieldRules === []) {
                $fieldRules[] = 'nullable';
                $fieldRules[] = 'string';
                $fieldRules[] = 'max:10000';
            }

            $rules[$name] = $fieldRules;
            $attributes[$name] = (string) ($field['label'] ?? $name);
        }

        $input = array_intersect_key($input, array_flip($allowed));

        return Validator::make($input, $rules, [], $attributes)->validate();
    }

    /**
     * Server-side enrich only. Client resolved meta is never trusted.
     *
     * @param  array<string, mixed>  $payload
     * @param  array<string, mixed>  $clientResolved
     * @return array<string, mixed>
     */
    public function enrichResolved(BuilderForm $form, array $payload, array $clientResolved = []): array
    {
        unset($clientResolved);
        $resolved = [];

        foreach ($form->fields() as $field) {
            if (! is_array($field) || empty($field['name'])) {
                continue;
            }

            $name = (string) $field['name'];
            $mode = (string) ($field['data_source_mode'] ?? '');
            $type = (string) ($field['type'] ?? '');

            // Verify fields default to lookup mode when a data source is set.
            if ($mode === '' && $type === 'verify' && filled($field['data_source'] ?? null)) {
                $mode = 'lookup';
            }

            if (! in_array($mode, ['lookup', 'options', 'search'], true)) {
                continue;
            }

            if (! filled($payload[$name] ?? null) || ! filled($field['data_source'] ?? null)) {
                continue;
            }

            $rows = $this->dataSources->resolveForField($field, [
                'value' => $payload[$name],
                'query' => $payload[$name],
                'limit' => 1,
            ]);

            if ($rows !== []) {
                $resolved[$name] = $rows[0];
            }
        }

        return $resolved;
    }

    /**
     * @param  array<string, mixed>  $payload
     * @param  array<string, mixed>  $resolved
     * @param  list<array<string, mixed>>  $checkLog
     * @param  array<string, mixed>  $meta
     */
    private function store(
        BuilderForm $form,
        array $payload,
        array $resolved,
        array $checkLog,
        SubmissionStatus $status,
        array $meta,
    ): BuilderFormSubmission {
        return DB::transaction(function () use ($form, $payload, $resolved, $checkLog, $status, $meta): BuilderFormSubmission {
            $next = ((int) BuilderFormSubmission::query()
                ->where('form_id', $form->getKey())
                ->lockForUpdate()
                ->max('submission_number')) + 1;

            return BuilderFormSubmission::query()->create([
                'form_id' => $form->getKey(),
                'submission_number' => $next,
                'status' => $status,
                'payload' => $payload,
                'resolved' => $resolved,
                'check_log' => $checkLog,
                'locale' => $meta['locale'] ?? null,
                'page_path' => isset($meta['page_path']) ? mb_substr((string) $meta['page_path'], 0, 255) : null,
                'ip_hash' => isset($meta['ip']) ? hash('sha256', (string) $meta['ip']) : null,
                'user_agent' => isset($meta['user_agent']) ? mb_substr((string) $meta['user_agent'], 0, 512) : null,
            ]);
        });
    }

    /**
     * @param  list<array<string, mixed>>  $log
     */
    private function firstBlockMessage(array $log, string $fallback): string
    {
        foreach ($log as $row) {
            if (! ($row['passed'] ?? false) && filled($row['message'] ?? null)) {
                return (string) $row['message'];
            }
        }

        return $fallback;
    }
}
