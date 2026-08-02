<?php

declare(strict_types=1);

namespace Voodflow\VoodbuilderForms\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Voodflow\VoodbuilderForms\Enums\CheckTrigger;
use Voodflow\VoodbuilderForms\Events\FormActionTriggered;
use Voodflow\VoodbuilderForms\Models\BuilderForm;
use Voodflow\VoodbuilderForms\Support\CheckEngine;
use Voodflow\VoodbuilderForms\Support\DataSources\DataSourceManager;
use Voodflow\VoodbuilderForms\Support\FormAccess;
use Voodflow\VoodbuilderForms\Support\FormSubmissionService;
use Voodflow\VoodbuilderForms\Support\FormUploadService;
use Voodflow\VoodbuilderForms\Support\RuntimeSecurity;
use Voodflow\VoodbuilderForms\Support\VoodflowIntegration;

/**
 * Shared runtime JSON API used by public + admin routes.
 *
 * Access policy is injected via $mode: public | admin.
 */
final class FormRuntimeController
{
    public function schema(Request $request, BuilderForm $form): JsonResponse
    {
        RuntimeSecurity::assertSameOrigin($request);
        $this->authorizeForm($request, $form);

        return response()->json([
            'id' => $form->getKey(),
            'slug' => $form->slug,
            'name' => $form->name,
            'schema' => RuntimeSecurity::publicSchema($form->normalizedSchema()),
            'endpoints' => $this->endpoints($request, $form),
            'voodflow' => VoodflowIntegration::enabled(),
        ]);
    }

    public function submit(Request $request, BuilderForm $form, FormSubmissionService $service): JsonResponse
    {
        RuntimeSecurity::assertSameOrigin($request);
        $this->authorizeForm($request, $form);

        $input = RuntimeSecurity::sanitizeInput($request->all());
        // Preserve honeypot field if present under configured name.
        $hp = (string) ($form->settings()['honeypot_field'] ?? '_gotcha');
        if ($request->has($hp)) {
            $input[$hp] = $request->input($hp);
        }

        $result = $service->submit($form, $input, $this->meta($request));

        $status = $result['ok'] ? 200 : 422;

        return response()->json([
            'ok' => $result['ok'],
            'blocked' => $result['blocked'],
            'message' => $result['message'],
            'errors' => $result['errors'],
            'submission_id' => $result['submission']?->getKey(),
            'resolved' => RuntimeSecurity::publicResolved($result['resolved']),
            // Do not leak full check rule internals publicly; keep passed/message only.
            'check_log' => $this->publicCheckLog($result['check_log']),
        ], $status);
    }

    public function lookup(Request $request, BuilderForm $form, DataSourceManager $manager): JsonResponse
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

        $limit = min(50, max(1, (int) $request->input('limit', 25)));
        $query = $request->input('query');
        $value = $request->input('value');

        if (is_string($query) && mb_strlen($query) > 200) {
            $query = mb_substr($query, 0, 200);
        }
        if (is_string($value) && mb_strlen($value) > 200) {
            $value = mb_substr($value, 0, 200);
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

        return response()->json(['options' => $safe]);
    }

    public function check(Request $request, BuilderForm $form, CheckEngine $engine, FormSubmissionService $service): JsonResponse
    {
        RuntimeSecurity::assertSameOrigin($request);
        $this->authorizeForm($request, $form);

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

        $result = $engine->evaluate(
            $form,
            $trigger,
            $payload,
            $resolved,
            $this->meta($request),
            is_string($changedField) ? $changedField : null,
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
    public function action(Request $request, BuilderForm $form, CheckEngine $engine, FormSubmissionService $service): JsonResponse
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
        $result = $engine->evaluate($form, $trigger, $payload, $resolved, $this->meta($request));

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
                $this->meta($request),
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
    public function verify(Request $request, BuilderForm $form, DataSourceManager $manager, CheckEngine $engine, FormSubmissionService $service): JsonResponse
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

        $value = $request->input('value');
        if (is_string($value) && mb_strlen($value) > 200) {
            $value = mb_substr($value, 0, 200);
        }

        $payload = $request->input('payload', []);
        if (! is_array($payload)) {
            $payload = [];
        }
        $payload = RuntimeSecurity::sanitizePayload($payload);
        $payload[$fieldName] = $value;

        $resolvedRow = null;
        $options = [];

        if (filled($field['data_source'] ?? null) && filled($value)) {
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
            $checkResult = $engine->evaluate(
                $form,
                CheckTrigger::OnChange->value,
                $payload,
                $resolved,
                $this->meta($request),
                $fieldName,
            );
        }

        $found = is_array($resolvedRow);
        $ok = $found && ! $checkResult['blocked'];

        $message = $ok
            ? (string) ($field['verify_success_message'] ?? 'Verified.')
            : (string) ($field['verify_error_message'] ?? ($checkResult['blocked']
                ? ($checkResult['log'][0]['message'] ?? 'Blocked.')
                : 'Could not verify this value.'));

        return response()->json([
            'ok' => $ok,
            'found' => $found,
            'blocked' => $checkResult['blocked'],
            'message' => $message,
            'resolved' => RuntimeSecurity::publicResolved($resolved),
            'log' => $this->publicCheckLog($checkResult['log']),
        ], $ok ? 200 : 422);
    }

    public function upload(Request $request, BuilderForm $form, FormUploadService $uploads): JsonResponse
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

    private function authorizeForm(Request $request, BuilderForm $form): void
    {
        abort_unless($form->enabled, 404);

        $mode = (string) $request->attributes->get('voodbuilder_forms_mode', 'public');

        if ($mode === 'admin') {
            abort_unless($request->user() !== null, 403);
            abort_unless(FormAccess::allowsAdminRuntime($form), 404);

            return;
        }

        abort_unless(FormAccess::allowsPublicRuntime($form), 404);
    }

    /**
     * @return array<string, string>
     */
    private function endpoints(Request $request, BuilderForm $form): array
    {
        $mode = (string) $request->attributes->get('voodbuilder_forms_mode', 'public');
        $id = $form->getKey();

        if ($mode === 'admin') {
            $prefix = trim((string) config('voodbuilder-forms.runtime.admin_route_prefix', 'forms-admin'), '/');

            return [
                'submit' => url($prefix.'/'.$id.'/submit'),
                'lookup' => url($prefix.'/'.$id.'/lookup'),
                'check' => url($prefix.'/'.$id.'/check'),
                'action' => url($prefix.'/'.$id.'/action'),
                'upload' => url($prefix.'/'.$id.'/upload'),
                'verify' => url($prefix.'/'.$id.'/verify'),
                'schema' => url($prefix.'/'.$id),
            ];
        }

        $prefix = trim((string) config('voodbuilder-forms.runtime.route_prefix', 'forms'), '/');

        return [
            'submit' => url($prefix.'/'.$id.'/submit'),
            'lookup' => url($prefix.'/'.$id.'/lookup'),
            'check' => url($prefix.'/'.$id.'/check'),
            'action' => url($prefix.'/'.$id.'/action'),
            'upload' => url($prefix.'/'.$id.'/upload'),
            'verify' => url($prefix.'/'.$id.'/verify'),
            'schema' => url($prefix.'/'.$id),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function meta(Request $request): array
    {
        $mode = (string) $request->attributes->get('voodbuilder_forms_mode', 'public');

        return [
            'locale' => $request->getLocale(),
            'page_path' => $request->input('_page_path') ?? $request->input('page_path'),
            'ip' => $request->ip(),
            'user_agent' => (string) $request->userAgent(),
            'channel' => $mode === 'admin' ? 'admin' : 'public',
            'user_id' => $request->user()?->getAuthIdentifier(),
        ];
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
}
