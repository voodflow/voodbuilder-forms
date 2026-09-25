<?php

declare(strict_types=1);

namespace Voodflow\Vforms\Support;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Voodflow\Vforms\Enums\CheckTrigger;
use Voodflow\Vforms\Enums\FormFieldType;
use Voodflow\Vforms\Enums\SubmissionStatus;
use Voodflow\Vforms\Events\FormSubmitted;
use Voodflow\Vforms\Models\Form;
use Voodflow\Vforms\Models\FormEmbedToken;
use Voodflow\Vforms\Models\FormSubmission;
use Voodflow\Vforms\Support\Captcha\CaptchaVerifier;
use Voodflow\Vforms\Support\DataSources\DataSourceManager;
use Voodflow\Vforms\Support\Mail\AutoReplyDispatcher;
use Voodflow\Vforms\Support\Webhooks\FormWebhookDispatcher;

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
        private readonly FormWebhookDispatcher $webhooks,
        private readonly AutoReplyDispatcher $autoReply,
        private readonly CaptchaVerifier $captcha,
    ) {}

    /**
     * @param  array<string, mixed>  $input
     * @param  array<string, mixed>  $meta
     * @return array{
     *     ok: bool,
     *     blocked: bool,
     *     submission: ?FormSubmission,
     *     resolved: array<string, mixed>,
     *     check_log: list<array<string, mixed>>,
     *     message: string,
     *     errors: array<string, list<string>>,
     *     redirect_url: ?string
     * }
     */
    public function submit(Form $form, array $input, array $meta = []): array
    {
        $settings = $form->settings();
        $honeypot = (string) ($settings['honeypot_field'] ?? '_gotcha');

        if (($settings['honeypot'] ?? true) && filled($input[$honeypot] ?? null)) {
            $this->analytics->track(
                $form,
                'submit_spam',
                null,
                $this->analyticsPayload($meta, ['reason' => 'honeypot']),
                $meta,
            );

            return [
                'ok' => true,
                'blocked' => false,
                'submission' => null,
                'resolved' => [],
                'check_log' => [],
                'message' => (string) ($settings['success_message'] ?? 'OK'),
                'errors' => [],
                'redirect_url' => null,
            ];
        }

        $captchaResponse = $input[CaptchaVerifier::RESPONSE_FIELD] ?? null;
        unset(
            $input[$honeypot],
            $input['_token'],
            $input['_resolved'],
            $input['resolved'],
            $input['_page_path'],
            $input['page_path'],
            $input['_source'],
            $input['source'],
            $input['_embed_token'],
            $input['embed_token'],
            $input['_session'],
            $input['session'],
            $input[CaptchaVerifier::RESPONSE_FIELD],
            $input['cf-turnstile-response'],
            $input['g-recaptcha-response'],
        );

        $captchaSettings = is_array($settings['captcha'] ?? null) ? $settings['captcha'] : [];
        if ($captchaSettings['enabled'] ?? false) {
            $driver = (string) ($captchaSettings['driver'] ?? CaptchaVerifier::DRIVER_NONE);
            $captchaResult = $this->captcha->verify(
                is_string($captchaResponse) ? $captchaResponse : null,
                $driver,
                isset($meta['ip']) ? (string) $meta['ip'] : null,
            );
            if (! $captchaResult['ok']) {
                $this->analytics->track($form, 'submit_failed', null, $this->analyticsPayload($meta, ['reason' => 'captcha']), $meta);

                return [
                    'ok' => false,
                    'blocked' => false,
                    'submission' => null,
                    'resolved' => [],
                    'check_log' => [],
                    'message' => $captchaResult['message'],
                    'errors' => ['_form' => [$captchaResult['message']]],
                    'redirect_url' => null,
                ];
            }
        }

        // Whitelist schema fields first (no visibility). Enrich so conditional
        // fields (e.g. continue_anyway when a lookup meta gate is false) stay in the
        // payload for on_submit OR checks. Visibility with an empty resolved
        // stub used to strip bypass values before gates ran.
        $candidate = $this->knownFieldsInput($form, $input);
        $resolved = $this->enrichResolved($form, $candidate);

        $user = $meta['user'] ?? null;
        if (! $user instanceof Authenticatable) {
            $user = auth()->user();
        }
        $availability = FormAvailability::assertCanSubmit($form, $user);
        if (! $availability['ok']) {
            $this->analytics->track($form, 'submit_failed', null, $this->analyticsPayload($meta, ['reason' => 'availability']), $meta);

            return [
                'ok' => false,
                'blocked' => true,
                'submission' => null,
                'resolved' => $resolved,
                'check_log' => [],
                'message' => $availability['message'],
                'errors' => ['_form' => [$availability['message']]],
                'redirect_url' => null,
            ];
        }

        try {
            $payload = $this->validate($form, $candidate, $resolved);
        } catch (ValidationException $e) {
            $this->analytics->track($form, 'submit_failed', null, $this->analyticsPayload($meta, ['reason' => 'validation']), $meta);

            return [
                'ok' => false,
                'blocked' => false,
                'submission' => null,
                'resolved' => $resolved,
                'check_log' => [],
                'message' => (string) ($settings['error_message'] ?? 'Validation failed.'),
                'errors' => $e->errors(),
                'redirect_url' => null,
            ];
        }

        $payload = CalculatedFieldEngine::applyToPayload($form->fields(), $payload, $resolved);
        $resolved = $this->enrichResolved($form, $payload);
        $payload = CalculatedFieldEngine::applyToPayload($form->fields(), $payload, $resolved);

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
            $this->analytics->track($form, 'submit_blocked', $submission, $this->analyticsPayload($meta), $meta);

            return [
                'ok' => false,
                'blocked' => true,
                'submission' => $submission,
                'resolved' => $resolved,
                'check_log' => $checkResult['log'],
                'message' => $this->firstBlockMessage($checkResult['log'], (string) ($settings['blocked_message'] ?? 'Blocked.')),
                'errors' => [],
                'redirect_url' => null,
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
        $this->autoReply->dispatch($form, $submission, $payload, $resolved);
        $this->webhooks->dispatch($form, $submission, $payload, $resolved, $meta);
        $this->analytics->track($form, 'submit_ok', $submission, $this->analyticsPayload($meta, [
            'submission_number' => $submission?->submission_number,
        ]), $meta);

        return [
            'ok' => true,
            'blocked' => false,
            'submission' => $submission,
            'resolved' => $resolved,
            'check_log' => $checkResult['log'],
            'message' => (string) ($settings['success_message'] ?? 'Thank you.'),
            'errors' => [],
            'redirect_url' => AfterSubmitRedirect::urlFromSettings($settings),
        ];
    }

    /**
     * Keep only schema field keys (ignore visibility). Used before enrich so
     * lookups can resolve meta that visibility rules depend on.
     *
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     */
    public function knownFieldsInput(Form $form, array $input): array
    {
        $known = [];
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
            $known[] = $name;
        }

        return array_intersect_key($input, array_flip($known));
    }

    /**
     * @param  array<string, mixed>  $input
     * @param  array<string, mixed>  $resolved  Server-enriched lookup meta for visibility
     * @return array<string, mixed>
     */
    public function validate(Form $form, array $input, array $resolved = []): array
    {
        $rules = [];
        $attributes = [];
        $allowed = [];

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

            if (! $this->visibility->isVisible($field, $input, $resolved)) {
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
                    'date', 'array',
                ], true);
            }));

            // Convenience flags from admin UI → Laravel rules.
            if (is_numeric($field['min_length'] ?? null) && (int) $field['min_length'] > 0) {
                $fieldRules[] = 'min:' . (int) $field['min_length'];
            }
            if (is_numeric($field['max_length'] ?? null) && (int) $field['max_length'] > 0) {
                $fieldRules[] = 'max:' . (int) $field['max_length'];
            }

            foreach (self::defaultRulesForType($type) as $typeRule) {
                $base = explode(':', $typeRule, 2)[0];
                $hasBase = false;
                foreach ($fieldRules as $existing) {
                    if (! is_string($existing)) {
                        continue;
                    }
                    if (explode(':', $existing, 2)[0] === $base) {
                        $hasBase = true;

                        break;
                    }
                }
                if (! $hasBase) {
                    $fieldRules[] = $typeRule;
                }
            }

            $isTags = $type === FormFieldType::Tags;
            $isCheckbox = $type === FormFieldType::Checkbox;
            $isRepeater = $type === FormFieldType::Repeater;
            $isCalculated = $type === FormFieldType::Calculated;

            if ($isRepeater) {
                $repeaterRules = RepeaterFieldSupport::validationRules($field, $name);
                foreach ($repeaterRules as $ruleKey => $ruleList) {
                    $rules[$ruleKey] = $ruleList;
                    if ($ruleKey === $name) {
                        $attributes[$name] = (string) ($field['label'] ?? $name);
                    }
                }

                continue;
            }

            if ($isCalculated) {
                $rules[$name] = ['nullable', 'string', 'max:10000'];
                $attributes[$name] = (string) ($field['label'] ?? $name);

                continue;
            }

            if ($isTags) {
                if (! in_array('array', $fieldRules, true)) {
                    array_unshift($fieldRules, 'array');
                }
                if (($field['required'] ?? false) && ! in_array('required', $fieldRules, true)) {
                    array_unshift($fieldRules, 'required');
                } elseif (! ($field['required'] ?? false) && ! in_array('nullable', $fieldRules, true) && ! in_array('required', $fieldRules, true)) {
                    array_unshift($fieldRules, 'nullable');
                }
                $rules[$name] = $fieldRules;
                $rules[$name . '.*'] = ['string', 'max:200'];
                $attributes[$name] = (string) ($field['label'] ?? $name);

                continue;
            }

            if ($isCheckbox) {
                if ($fieldRules === []) {
                    $fieldRules = ['nullable', 'boolean'];
                } elseif (! in_array('boolean', $fieldRules, true) && ! in_array('string', $fieldRules, true)) {
                    $fieldRules[] = 'boolean';
                }
                if (($field['required'] ?? false) && ! in_array('required', $fieldRules, true) && ! in_array('accepted', $fieldRules, true)) {
                    array_unshift($fieldRules, 'accepted');
                }
                $rules[$name] = $fieldRules;
                $attributes[$name] = (string) ($field['label'] ?? $name);

                continue;
            }

            if (($field['required'] ?? false) && ! in_array('required', $fieldRules, true)) {
                array_unshift($fieldRules, 'required');
            }
            if ($fieldRules === []) {
                $fieldRules[] = 'nullable';
                $fieldRules[] = 'string';
                $fieldRules[] = 'max:10000';
            } elseif (! ($field['required'] ?? false) && ! in_array('nullable', $fieldRules, true) && ! in_array('required', $fieldRules, true)) {
                array_unshift($fieldRules, 'nullable');
            }

            // Avoid stacking string + numeric/email when type defaults already set a typed rule.
            if (in_array($type, [FormFieldType::Number, FormFieldType::Email, FormFieldType::Url, FormFieldType::Date, FormFieldType::Datetime], true)) {
                $fieldRules = array_values(array_filter(
                    $fieldRules,
                    static fn (mixed $rule): bool => ! is_string($rule) || explode(':', $rule, 2)[0] !== 'string',
                ));
            }

            if (($field['unique'] ?? false) === true) {
                $fieldRules[] = function (string $attribute, mixed $value, \Closure $fail) use ($form): void {
                    if ($value === null || $value === '') {
                        return;
                    }

                    $exists = FormSubmission::query()
                        ->where('form_id', $form->getKey())
                        ->where('status', SubmissionStatus::Passed->value)
                        ->where("payload->{$attribute}", $value)
                        ->exists();

                    if ($exists) {
                        $fail(FormsLang::get(
                            'validation.unique_field',
                            'This value has already been submitted.',
                        ));
                    }
                };
            }

            $rules[$name] = $fieldRules;
            $attributes[$name] = (string) ($field['label'] ?? $name);
        }

        $input = array_intersect_key($input, array_flip($allowed));

        return Validator::make($input, $rules, [], $attributes)->validate();
    }

    /**
     * Built-in Laravel rules implied by field type when none are set in schema.validation.
     *
     * @return list<string>
     */
    private static function defaultRulesForType(?FormFieldType $type): array
    {
        return match ($type) {
            FormFieldType::Email => ['email', 'max:255'],
            FormFieldType::Url => ['url', 'max:2000'],
            FormFieldType::Number => ['numeric'],
            FormFieldType::Date => ['date'],
            FormFieldType::Datetime => ['date'],
            FormFieldType::Tel => ['string', 'max:40'],
            default => [],
        };
    }

    /**
     * Server-side enrich only. Client resolved meta is never trusted.
     *
     * @param  array<string, mixed>  $payload
     * @param  array<string, mixed>  $clientResolved
     * @return array<string, mixed>
     */
    public function enrichResolved(Form $form, array $payload, array $clientResolved = []): array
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

            if (! filled($field['data_source'] ?? null)) {
                continue;
            }

            $raw = $payload[$name] ?? null;
            $values = self::payloadValues($raw);
            if ($values === []) {
                continue;
            }

            $isMulti = ($type === FormFieldType::Tags->value) || count($values) > 1;
            $items = [];

            foreach ($values as $value) {
                $rows = $this->dataSources->resolveForField($field, [
                    'value' => $value,
                    'query' => $value,
                    'limit' => 1,
                ]);
                if ($rows !== []) {
                    $items[] = $rows[0];
                }
            }

            if ($items === []) {
                continue;
            }

            if (! $isMulti) {
                $resolved[$name] = $items[0];

                continue;
            }

            $resolved[$name] = self::aggregateResolvedItems($items);
        }

        return $resolved;
    }

    /**
     * @return list<string>
     */
    private static function payloadValues(mixed $raw): array
    {
        if ($raw === null || $raw === '' || $raw === []) {
            return [];
        }

        if (is_array($raw)) {
            $out = [];
            foreach ($raw as $item) {
                if (is_scalar($item) && filled((string) $item)) {
                    $out[] = (string) $item;
                }
            }

            return array_values(array_unique($out));
        }

        if (is_scalar($raw) && filled((string) $raw)) {
            return [(string) $raw];
        }

        return [];
    }

    /**
     * Multi-select / tags: expose list values plus per-meta-key lists for gte_all checks.
     *
     * @param  list<array<string, mixed>>  $items
     * @return array{value: list<mixed>, label: string, items: list<array<string, mixed>>, meta: array<string, list<mixed>>}
     */
    private static function aggregateResolvedItems(array $items): array
    {
        $metaLists = [];
        foreach ($items as $item) {
            $meta = is_array($item['meta'] ?? null) ? $item['meta'] : [];
            foreach ($meta as $key => $val) {
                if (! is_string($key) || $key === '') {
                    continue;
                }
                $metaLists[$key][] = $val;
            }
        }

        $labels = [];
        $values = [];
        foreach ($items as $item) {
            $values[] = $item['value'] ?? null;
            $labels[] = (string) ($item['label'] ?? $item['value'] ?? '');
        }

        return [
            'value' => $values,
            'label' => implode(', ', array_filter($labels, static fn (string $l): bool => $l !== '')),
            'items' => $items,
            'meta' => $metaLists,
        ];
    }

    /**
     * @param  array<string, mixed>  $payload
     * @param  array<string, mixed>  $resolved
     * @param  list<array<string, mixed>>  $checkLog
     * @param  array<string, mixed>  $meta
     */
    private function store(
        Form $form,
        array $payload,
        array $resolved,
        array $checkLog,
        SubmissionStatus $status,
        array $meta,
    ): FormSubmission {
        return DB::transaction(function () use ($form, $payload, $resolved, $checkLog, $status, $meta): FormSubmission {
            $next = ((int) FormSubmission::query()
                ->where('form_id', $form->getKey())
                ->lockForUpdate()
                ->max('submission_number')) + 1;

            $userId = $meta['user_id'] ?? null;
            if (is_string($userId) && ctype_digit($userId)) {
                $userId = (int) $userId;
            }
            if (! is_int($userId) && ! (is_string($userId) && $userId !== '')) {
                $userId = null;
            }

            $submission = FormSubmission::query()->create([
                'form_id' => $form->getKey(),
                'user_id' => $userId,
                'submission_number' => $next,
                'status' => $status,
                'source' => $meta['source'] ?? null,
                'embed_token_id' => $meta['embed_token_id'] ?? null,
                'embed_origin' => isset($meta['embed_origin']) ? mb_substr((string) $meta['embed_origin'], 0, 255) : null,
                'payload' => $payload,
                'resolved' => $resolved,
                'check_log' => $checkLog,
                'locale' => $meta['locale'] ?? null,
                'page_path' => isset($meta['page_path']) ? mb_substr((string) $meta['page_path'], 0, 255) : null,
                'ip_hash' => isset($meta['ip']) ? hash('sha256', (string) $meta['ip']) : null,
                'user_agent' => isset($meta['user_agent']) ? mb_substr((string) $meta['user_agent'], 0, 512) : null,
            ]);

            if (isset($meta['embed_token']) && $meta['embed_token'] instanceof FormEmbedToken) {
                // Page loads already increment uses_count; submit only refreshes last_used_at.
                $meta['embed_token']->markUsed(incrementUses: false);
            }

            return $submission;
        });
    }

    /**
     * @param  array<string, mixed>  $meta
     * @param  array<string, mixed>  $extra
     * @return array<string, mixed>
     */
    private function analyticsPayload(array $meta, array $extra = []): array
    {
        if (isset($meta['session']) && is_string($meta['session']) && $meta['session'] !== '') {
            $extra['session'] = $meta['session'];
        }

        return $extra;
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
