<?php

declare(strict_types=1);

namespace Voodflow\VoodbuilderForms\Support;

use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Voodflow\VoodbuilderForms\Enums\CheckTrigger;
use Voodflow\VoodbuilderForms\Enums\SubmissionStatus;
use Voodflow\VoodbuilderForms\Events\FormSubmitted;
use Voodflow\VoodbuilderForms\Models\BuilderForm;
use Voodflow\VoodbuilderForms\Models\BuilderFormSubmission;
use Voodflow\VoodbuilderForms\Support\DataSources\DataSourceManager;

/**
 * Orchestrates validate → enrich → check → persist → event.
 *
 * Voodflow is never required here; FormsVoodflowServiceProvider listens to
 * FormSubmitted (or hosts attach workflows via event class registration).
 */
final class FormSubmissionService
{
    public function __construct(
        private readonly CheckEngine $checks,
        private readonly DataSourceManager $dataSources,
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

        unset($input[$honeypot], $input['_token']);

        try {
            $payload = $this->validate($form, $input);
        } catch (ValidationException $e) {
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

        $resolved = $this->enrichResolved($form, $payload, is_array($input['_resolved'] ?? null) ? $input['_resolved'] : []);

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

        foreach ($form->fields() as $field) {
            if (! is_array($field) || empty($field['name'])) {
                continue;
            }

            $name = (string) $field['name'];
            $fieldRules = is_array($field['validation'] ?? null) ? $field['validation'] : [];
            if (($field['required'] ?? false) && ! in_array('required', $fieldRules, true)) {
                array_unshift($fieldRules, 'required');
            }
            if ($fieldRules === []) {
                $fieldRules[] = 'nullable';
            }

            $rules[$name] = $fieldRules;
            $attributes[$name] = (string) ($field['label'] ?? $name);
        }

        return Validator::make($input, $rules, [], $attributes)->validate();
    }

    /**
     * Merge client-provided resolved meta with server-side lookup when needed.
     *
     * @param  array<string, mixed>  $payload
     * @param  array<string, mixed>  $clientResolved
     * @return array<string, mixed>
     */
    public function enrichResolved(BuilderForm $form, array $payload, array $clientResolved = []): array
    {
        $resolved = [];

        foreach ($form->fields() as $field) {
            if (! is_array($field) || empty($field['name'])) {
                continue;
            }

            $name = (string) $field['name'];
            $mode = (string) ($field['data_source_mode'] ?? '');

            if (isset($clientResolved[$name]) && is_array($clientResolved[$name])) {
                $resolved[$name] = [
                    'value' => $clientResolved[$name]['value'] ?? ($payload[$name] ?? null),
                    'label' => (string) ($clientResolved[$name]['label'] ?? ''),
                    'meta' => is_array($clientResolved[$name]['meta'] ?? null) ? $clientResolved[$name]['meta'] : [],
                ];

                continue;
            }

            if ($mode === 'lookup' && filled($payload[$name] ?? null) && filled($field['data_source'] ?? null)) {
                $rows = $this->dataSources->resolveForField($field, [
                    'value' => $payload[$name],
                    'query' => $payload[$name],
                    'limit' => 1,
                ]);

                if ($rows !== []) {
                    $resolved[$name] = $rows[0];
                }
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
        return BuilderFormSubmission::query()->create([
            'form_id' => $form->getKey(),
            'status' => $status,
            'payload' => $payload,
            'resolved' => $resolved,
            'check_log' => $checkLog,
            'locale' => $meta['locale'] ?? null,
            'page_path' => $meta['page_path'] ?? null,
            'ip_hash' => isset($meta['ip']) ? hash('sha256', (string) $meta['ip']) : null,
            'user_agent' => isset($meta['user_agent']) ? mb_substr((string) $meta['user_agent'], 0, 512) : null,
        ]);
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
