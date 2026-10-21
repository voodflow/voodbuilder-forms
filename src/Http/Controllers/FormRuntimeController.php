<?php

declare(strict_types=1);

namespace Voodflow\Vforms\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Voodflow\Vforms\Enums\CheckTrigger;
use Voodflow\Vforms\Events\FormActionTriggered;
use Voodflow\Vforms\Models\Form;
use Voodflow\Vforms\Support\AnalyticsTracker;
use Voodflow\Vforms\Support\Captcha\CaptchaVerifier;
use Voodflow\Vforms\Support\CheckEngine;
use Voodflow\Vforms\Support\DataSources\DataSourceManager;
use Voodflow\Vforms\Support\FillMap;
use Voodflow\Vforms\Support\FormAccess;
use Voodflow\Vforms\Support\FormAccessControl;
use Voodflow\Vforms\Support\FormAvailability;
use Voodflow\Vforms\Support\FormPublicLocale;
use Voodflow\Vforms\Support\FormRuntimeErrors;
use Voodflow\Vforms\Support\FormSubmissionService;
use Voodflow\Vforms\Support\FormUploadService;
use Voodflow\Vforms\Support\Prefill\FormPrefill;
use Voodflow\Vforms\Support\RuntimeSecurity;
use Voodflow\Vforms\Support\SubmissionSourceResolver;
use Voodflow\Vforms\Support\VoodflowIntegration;

/**
 * Shared runtime JSON API used by public + admin routes.
 *
 * Access policy is injected via $mode: public | admin.
 */
final class FormRuntimeController
{
    public function schema(Request $request, Form $form, FormPrefill $prefill): JsonResponse
    {
        RuntimeSecurity::assertSameOrigin($request);
        $this->authorizeForm($request, $form);
        FormPublicLocale::apply($request);

        $schema = RuntimeSecurity::publicSchema($form->normalizedSchema());
        $schema['ui'] = FormPublicLocale::uiStrings();
        $availability = FormAvailability::inspect($form, $request->user());
        $prefillValues = $prefill->resolve($form, $request);

        return response()->json([
            'id' => $form->getKey(),
            'slug' => $form->slug,
            'name' => $form->name,
            'schema' => $schema,
            'prefill' => $prefillValues,
            'endpoints' => $this->endpoints($request, $form),
            'availability' => [
                'ok' => $availability['ok'],
                'reason' => $availability['reason'],
                'message' => $availability['message'],
            ],
            'voodflow' => VoodflowIntegration::enabled(),
            'locale' => app()->getLocale(),
            'meta' => [
                'min_query_length' => (int) config('vforms.data_sources.min_query_length', 2),
                'max_limit' => (int) config('vforms.data_sources.max_limit', 25),
            ],
        ]);
    }

    public function track(Request $request, Form $form, AnalyticsTracker $analytics): JsonResponse
    {
        RuntimeSecurity::assertSameOrigin($request);
        $this->authorizeForm($request, $form);

        $event = (string) $request->input('event', '');
        if (! in_array($event, ['view', 'start'], true)) {
            return response()->json(['ok' => false, 'message' => 'Invalid event.'], 422);
        }

        // Admin runtime is shared by Builder preview and Fill forms — count Fill only.
        $mode = (string) $request->attributes->get('vforms_mode', 'public');
        $context = strtolower(trim((string) ($request->input('_context') ?? $request->input('context') ?? '')));
        if ($mode === 'admin' && $context !== 'fill') {
            return response()->json(['ok' => true, 'skipped' => 'admin_non_fill']);
        }

        $session = $this->sanitizeSession($request->input('session') ?? $request->input('_session'));
        $payload = [];
        if ($session !== null) {
            $payload['session'] = $session;
        }

        $analytics->track($form, $event, null, $payload, $this->meta($request, $form));

        return response()->json(['ok' => true]);
    }

    public function submit(Request $request, Form $form, FormSubmissionService $service): JsonResponse
    {
        RuntimeSecurity::assertSameOrigin($request);
        $this->authorizeForm($request, $form);
        FormPublicLocale::apply($request);

        $input = RuntimeSecurity::sanitizeInput($request->all());
        // Preserve honeypot field if present under configured name.
        $hp = (string) ($form->settings()['honeypot_field'] ?? '_gotcha');
        if ($request->has($hp)) {
            $input[$hp] = $request->input($hp);
        }
        // Preserve captcha tokens (stripped from sanitize when key has punctuation).
        foreach ([CaptchaVerifier::RESPONSE_FIELD, 'cf-turnstile-response', 'g-recaptcha-response'] as $captchaKey) {
            if ($request->filled($captchaKey)) {
                $input[CaptchaVerifier::RESPONSE_FIELD] = (string) $request->input($captchaKey);

                break;
            }
        }

        $result = $service->submit($form, $input, $this->meta($request, $form));

        $status = $result['ok'] ? 200 : 422;
        $partitioned = FormRuntimeErrors::partition($result['errors'], $this->fieldNames($form));
        $message = $result['ok']
            ? $result['message']
            : FormRuntimeErrors::summaryMessage(
                $partitioned['field_errors'],
                $partitioned['form_errors'],
                $partitioned['field_errors'] === [] ? $result['message'] : '',
            );

        return response()->json([
            'ok' => $result['ok'],
            'blocked' => $result['blocked'],
            'message' => $message,
            'errors' => $result['errors'],
            'field_errors' => $partitioned['field_errors'],
            'form_errors' => $partitioned['form_errors'],
            'submission_id' => $result['submission']?->getKey(),
            'submitted_at' => $result['ok']
                ? ($result['submission']?->created_at?->toIso8601String() ?? now()->toIso8601String())
                : null,
            'redirect_url' => $result['ok'] ? ($result['redirect_url'] ?? null) : null,
            'resolved' => RuntimeSecurity::publicResolved($result['resolved']),
            // Do not leak full check rule internals publicly; keep passed/message only.
            'check_log' => $this->publicCheckLog($result['check_log']),
        ], $status);
    }

    public function lookup(Request $request, Form $form, DataSourceManager $manager): JsonResponse
    {
        RuntimeSecurity::assertSameOrigin($request);
        $this->authorizeForm($request, $form);

        $fieldName = (string) $request->input('field', '');
        if ($fieldName === '' || ! preg_match('/^[a-zA-Z0-9_.-]{1,64}$/', $fieldName)) {
            return response()->json(['options' => []], 404);
        }

        $field = collect($form->fields())->first(
            static fn ($f): bool => is_array($f) && ($f['name'] ?? null) === $fieldName,
        );

        if (! is_array($field) || empty($field['data_source'])) {
            return response()->json(['options' => []], 404);
        }

        $limit = min(
            (int) config('vforms.data_sources.max_limit', 25),
            max(1, (int) $request->input('limit', config('vforms.data_sources.max_limit', 25))),
        );
        $query = $request->input('query');
        $value = $request->input('value');

        if (is_string($query) && mb_strlen($query) > 200) {
            $query = mb_substr($query, 0, 200);
        }
        if (is_string($value) && mb_strlen($value) > 200) {
            $value = mb_substr($value, 0, 200);
        }

        $mode = (string) ($field['data_source_mode'] ?? '');
        $minQuery = (int) config('vforms.data_sources.min_query_length', 2);
        $queryText = is_string($query) ? trim($query) : '';
        // Empty query = browse first page of options (focus on tags). Short typed
        // queries still respect min_query_length for search mode.
        if ($mode === 'search'
            && $minQuery > 0
            && (blank($value) || $value === null)
            && $queryText !== ''
            && mb_strlen($queryText) < $minQuery
        ) {
            return response()->json(['options' => [], 'meta' => ['min_query_length' => $minQuery]]);
        }

        $options = $manager->resolveForField($field, [
            'query' => $query,
            'value' => $value,
            'limit' => $limit,
            'context' => [],
        ]);

        $safe = [];
        foreach ($options as $row) {
            if (! is_array($row)) {
                continue;
            }
            $safe[] = [
                'value' => $row['value'] ?? null,
                'label' => (string) ($row['label'] ?? ''),
                'meta' => is_array($row['meta'] ?? null) ? $row['meta'] : [],
            ];
        }

        return response()->json([
            'options' => $safe,
            'meta' => [
                'limit' => $limit,
                'min_query_length' => $minQuery,
            ],
        ]);
    }

    public function check(Request $request, Form $form, CheckEngine $engine, FormSubmissionService $service): JsonResponse
    {
        RuntimeSecurity::assertSameOrigin($request);
        $this->authorizeForm($request, $form);
        FormPublicLocale::apply($request);

        $payload = $request->input('payload', []);
        if (! is_array($payload)) {
            $payload = [];
        }
        $payload = RuntimeSecurity::sanitizePayload($payload);

        // Never accept client-resolved meta — always server enrich.
        $resolved = $service->enrichResolved($form, $payload, []);
        $trigger = (string) $request->input('trigger', CheckTrigger::OnChange->value);
        $allowedTriggers = array_column(CheckTrigger::cases(), 'value');
        if (! in_array($trigger, $allowedTriggers, true)) {
            $trigger = CheckTrigger::OnChange->value;
        }

        $changedField = $request->input('changed_field');
        if (is_string($changedField) && ! preg_match('/^[a-zA-Z0-9_.-]{1,64}$/', $changedField)) {
            $changedField = null;
        }

        $scopeFields = $this->sanitizeScopeFields($request->input('scope_fields'));
        $scopeStep = $request->input('scope_step');
        if (! is_string($scopeStep) || ! preg_match('/^[a-zA-Z0-9_.-]{1,64}$/', $scopeStep)) {
            $scopeStep = null;
        }

        $result = $engine->evaluate(
            $form,
            $trigger,
            $payload,
            $resolved,
            $this->meta($request, $form),
            is_string($changedField) ? $changedField : null,
            $scopeFields,
            $scopeStep,
        );

        return response()->json([
            'passed' => $result['passed'],
            'blocked' => $result['blocked'],
            'warnings' => $result['warnings'],
            'log' => $this->publicCheckLog($result['log']),
            'resolved' => RuntimeSecurity::publicResolved($resolved),
        ], $result['blocked'] ? 422 : 200);
    }

    /**
     * Mid-form action button: run on_change/on_step checks, then fire FormActionTriggered
     * so Voodflow (if present) can own the decision flow.
     */
    public function action(Request $request, Form $form, CheckEngine $engine, FormSubmissionService $service): JsonResponse
    {
        RuntimeSecurity::assertSameOrigin($request);
        $this->authorizeForm($request, $form);

        $actionId = (string) $request->input('action_id', '');
        $actions = $form->normalizedSchema()['actions'] ?? [];
        $action = collect(is_array($actions) ? $actions : [])->first(
            static fn ($a): bool => is_array($a) && ($a['id'] ?? null) === $actionId,
        );

        if (! is_array($action)) {
            return response()->json(['ok' => false, 'message' => 'Unknown action.'], 404);
        }

        $payload = $request->input('payload', []);
        if (! is_array($payload)) {
            $payload = [];
        }
        $payload = RuntimeSecurity::sanitizePayload($payload);
        $resolved = $service->enrichResolved($form, $payload, []);

        $trigger = (string) ($action['check_trigger'] ?? CheckTrigger::OnChange->value);
        $result = $engine->evaluate($form, $trigger, $payload, $resolved, $this->meta($request, $form));

        $dispatch = (bool) ($action['dispatch_event'] ?? true);
        if ($dispatch) {
            event(new FormActionTriggered(
                $form,
                $actionId,
                $action,
                $payload,
                $resolved,
                $result['log'],
                $result['blocked'],
                $this->meta($request, $form),
            ));
        }

        $message = $result['blocked']
            ? (string) ($action['blocked_message'] ?? $form->settings()['blocked_message'] ?? 'Blocked.')
            : (string) ($action['success_message'] ?? 'OK');

        return response()->json([
            'ok' => ! $result['blocked'],
            'blocked' => $result['blocked'],
            'message' => $message,
            'log' => $this->publicCheckLog($result['log']),
            'resolved' => RuntimeSecurity::publicResolved($resolved),
            'voodflow' => VoodflowIntegration::enabled(),
        ], $result['blocked'] ? 422 : 200);
    }

    /**
     * Verify field button: lookup data source for the typed value, optionally run checks.
     * Works without Voodflow — Forms-native.
     */
    public function verify(Request $request, Form $form, DataSourceManager $manager, CheckEngine $engine, FormSubmissionService $service): JsonResponse
    {
        RuntimeSecurity::assertSameOrigin($request);
        $this->authorizeForm($request, $form);
        FormPublicLocale::apply($request);

        $fieldName = (string) $request->input('field', '');
        if ($fieldName === '' || ! preg_match('/^[a-zA-Z0-9_.-]{1,64}$/', $fieldName)) {
            return response()->json(['ok' => false, 'message' => 'Invalid field.'], 422);
        }

        $field = collect($form->fields())->first(
            static fn ($f): bool => is_array($f) && ($f['name'] ?? null) === $fieldName,
        );

        if (! is_array($field)) {
            return response()->json(['ok' => false, 'message' => 'Unknown field.'], 404);
        }

        $value = $request->input('value');
        if (is_string($value) && mb_strlen($value) > 200) {
            $value = mb_substr($value, 0, 200);
        } elseif (is_array($value)) {
            // Tags / multi-select: flat scalar list only.
            $sanitized = RuntimeSecurity::sanitizePayload(['_v' => $value]);
            $value = $sanitized['_v'] ?? [];
        }

        $payload = $request->input('payload', []);
        if (! is_array($payload)) {
            $payload = [];
        }
        $payload = RuntimeSecurity::sanitizePayload($payload);
        $payload[$fieldName] = $value;

        $fieldType = (string) ($field['type'] ?? '');
        $isMulti = $fieldType === 'tags' || is_array($value);

        $resolvedRow = null;
        if (! $isMulti && filled($field['data_source'] ?? null) && filled($value)) {
            $options = $manager->resolveForField($field, [
                'query' => $value,
                'value' => $value,
                'limit' => 1,
                'context' => [],
            ]);
            if ($options !== []) {
                $resolvedRow = $options[0];
            }
        }

        // Apply fill_map into the payload before enriching so dependent fields
        // (hidden lookup by email, etc.) resolve in the same /verify response.
        if (is_array($resolvedRow)) {
            $meta = is_array($resolvedRow['meta'] ?? null) ? $resolvedRow['meta'] : [];
            $payload = FillMap::applyToPayload(
                $payload,
                FillMap::toAssoc($field['fill_map'] ?? []),
                $meta,
            );
        }

        $resolved = $service->enrichResolved($form, $payload, []);
        if (is_array($resolvedRow)) {
            $resolved[$fieldName] = $resolvedRow;
        }

        $runChecks = (bool) ($request->input('run_checks', $field['verify_run_checks'] ?? true));
        $checkResult = [
            'passed' => true,
            'blocked' => false,
            'warnings' => [],
            'log' => [],
        ];

        if ($runChecks) {
            // Lookup-only: evaluate gates for UI feedback; /check (client runChecks) owns workflow dispatch.
            $checkResult = $engine->evaluate(
                $form,
                CheckTrigger::OnChange->value,
                $payload,
                $resolved,
                $this->meta($request, $form),
                $fieldName,
                null,
                null,
                false,
            );
        }

        if ($isMulti) {
            $expected = is_array($value)
                ? array_values(array_filter($value, static fn (mixed $v): bool => filled($v)))
                : (filled($value) ? [(string) $value] : []);
            $got = count($resolved[$fieldName]['items'] ?? []);
            $found = $expected !== [] && $got >= count($expected);
        } else {
            $found = is_array($resolvedRow);
        }
        $ok = $found && ! $checkResult['blocked'];
        $display = FormRuntimeErrors::forVerify($field, $fieldName, $found, $checkResult);

        return response()->json([
            'ok' => $ok,
            'found' => $found,
            'blocked' => $checkResult['blocked'],
            'message' => $display['message'],
            'field_errors' => $display['field_errors'],
            'form_errors' => $display['form_errors'],
            'errors' => $display['field_errors'],
            'resolved' => RuntimeSecurity::publicResolved($resolved),
            'log' => $this->publicCheckLog($checkResult['log']),
        ], $ok ? 200 : 422);
    }

    public function upload(Request $request, Form $form, FormUploadService $uploads): JsonResponse
    {
        RuntimeSecurity::assertSameOrigin($request);
        $this->authorizeForm($request, $form);

        $fieldName = (string) $request->input('field', '');
        if ($fieldName === '' || ! preg_match('/^[a-zA-Z0-9_.-]{1,64}$/', $fieldName)) {
            return response()->json(['ok' => false, 'message' => 'Invalid field.'], 422);
        }

        $field = collect($form->fields())->first(
            static fn ($f): bool => is_array($f) && ($f['name'] ?? null) === $fieldName,
        );

        if (! is_array($field)) {
            return response()->json(['ok' => false, 'message' => 'Unknown field.'], 404);
        }

        $type = (string) ($field['type'] ?? '');
        if (! in_array($type, ['file', 'signature'], true)) {
            return response()->json(['ok' => false, 'message' => 'Field does not accept uploads.'], 422);
        }

        if ($type === 'signature') {
            $dataUrl = (string) $request->input('data_url', '');
            $stored = $uploads->storeDataUrl($form, $fieldName, $dataUrl);
        } else {
            $file = $request->file('file');
            if (! $file) {
                return response()->json(['ok' => false, 'message' => 'No file uploaded.'], 422);
            }
            $stored = $uploads->store($form, $fieldName, $file);
        }

        if ($stored === null) {
            return response()->json(['ok' => false, 'message' => 'Upload rejected.'], 422);
        }

        return response()->json([
            'ok' => true,
            'value' => $stored['path'],
            'meta' => [
                'original' => $stored['original'],
                'mime' => $stored['mime'],
                'size' => $stored['size'],
            ],
        ]);
    }

    private function authorizeForm(Request $request, Form $form): void
    {
        abort_unless($form->enabled, 404);

        $mode = (string) $request->attributes->get('vforms_mode', 'public');

        if ($mode === 'admin') {
            abort_unless($request->user() !== null, 403);
            abort_unless(FormAccess::allowsAdminRuntime($form), 404);

            return;
        }

        abort_unless(FormAccess::allowsPublicRuntime($form), 404);
        abort_unless(FormAccessControl::allowsFill($form, $request->user()), 403);
    }

    /**
     * @return array<string, string>
     */
    private function endpoints(Request $request, Form $form): array
    {
        $mode = (string) $request->attributes->get('vforms_mode', 'public');
        $id = $form->getKey();

        if ($mode === 'admin') {
            $prefix = trim((string) config('vforms.runtime.admin_route_prefix', 'forms-admin'), '/');

            return [
                'submit' => url($prefix . '/' . $id . '/submit'),
                'lookup' => url($prefix . '/' . $id . '/lookup'),
                'check' => url($prefix . '/' . $id . '/check'),
                'action' => url($prefix . '/' . $id . '/action'),
                'upload' => url($prefix . '/' . $id . '/upload'),
                'verify' => url($prefix . '/' . $id . '/verify'),
                'track' => url($prefix . '/' . $id . '/track'),
                'schema' => url($prefix . '/' . $id),
            ];
        }

        $prefix = trim((string) config('vforms.runtime.route_prefix', 'forms'), '/');

        return [
            'submit' => url($prefix . '/' . $id . '/submit'),
            'lookup' => url($prefix . '/' . $id . '/lookup'),
            'check' => url($prefix . '/' . $id . '/check'),
            'action' => url($prefix . '/' . $id . '/action'),
            'upload' => url($prefix . '/' . $id . '/upload'),
            'verify' => url($prefix . '/' . $id . '/verify'),
            'track' => url($prefix . '/' . $id . '/track'),
            'schema' => url($prefix . '/' . $id),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function meta(Request $request, Form $form): array
    {
        $mode = (string) $request->attributes->get('vforms_mode', 'public');
        $resolved = SubmissionSourceResolver::resolve($request, $form);
        $session = $this->sanitizeSession(
            $request->input('_session') ?? $request->input('session'),
        );

        return [
            'locale' => $request->getLocale(),
            'page_path' => $request->input('_page_path') ?? $request->input('page_path'),
            'ip' => $request->ip(),
            'user_agent' => (string) $request->userAgent(),
            'channel' => $mode === 'admin' ? 'admin' : 'public',
            'user_id' => $request->user()?->getAuthIdentifier(),
            'user' => $request->user(),
            'session' => $session,
            'source' => $resolved['source']->value,
            'embed_token' => $resolved['embed_token'],
            'embed_token_id' => $resolved['embed_token']?->getKey(),
            'embed_origin' => $resolved['embed_origin'],
        ];
    }

    private function sanitizeSession(mixed $raw): ?string
    {
        if (! is_string($raw) || ! preg_match('/^[a-zA-Z0-9_-]{8,64}$/', $raw)) {
            return null;
        }

        return $raw;
    }

    /**
     * @param  list<array<string, mixed>>  $log
     * @return list<array<string, mixed>>
     */
    private function publicCheckLog(array $log): array
    {
        $out = [];
        foreach ($log as $row) {
            if (! is_array($row)) {
                continue;
            }
            $out[] = [
                'id' => $row['id'] ?? null,
                'passed' => (bool) ($row['passed'] ?? false),
                'message' => (string) ($row['message'] ?? ''),
            ];
        }

        return $out;
    }

    /**
     * @return list<string>|null
     */
    private function sanitizeScopeFields(mixed $raw): ?array
    {
        if (! is_array($raw)) {
            return null;
        }

        $names = [];
        foreach ($raw as $name) {
            if (! is_string($name) || ! preg_match('/^[a-zA-Z0-9_.-]{1,64}$/', $name)) {
                continue;
            }
            $names[] = $name;
            if (count($names) >= 100) {
                break;
            }
        }

        return $names === [] ? null : array_values(array_unique($names));
    }

    /**
     * @return list<string>
     */
    private function fieldNames(Form $form): array
    {
        $names = [];
        foreach ($form->fields() as $field) {
            if (! is_array($field) || empty($field['name'])) {
                continue;
            }
            $names[] = (string) $field['name'];
        }

        return $names;
    }
}
