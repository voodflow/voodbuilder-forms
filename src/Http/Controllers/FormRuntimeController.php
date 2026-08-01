<?php

declare(strict_types=1);

namespace Voodflow\VoodbuilderForms\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Voodflow\VoodbuilderForms\Enums\CheckTrigger;
use Voodflow\VoodbuilderForms\Models\BuilderForm;
use Voodflow\VoodbuilderForms\Support\CheckEngine;
use Voodflow\VoodbuilderForms\Support\DataSources\DataSourceManager;
use Voodflow\VoodbuilderForms\Support\FormSubmissionService;

final class FormRuntimeController
{
    public function schema(BuilderForm $form): JsonResponse
    {
        abort_unless($form->enabled, 404);

        return response()->json([
            'id' => $form->getKey(),
            'slug' => $form->slug,
            'name' => $form->name,
            'schema' => $form->normalizedSchema(),
            'endpoints' => [
                'submit' => url(trim((string) config('voodbuilder-forms.runtime.route_prefix', 'forms'), '/').'/'.$form->getKey().'/submit'),
                'lookup' => url(trim((string) config('voodbuilder-forms.runtime.route_prefix', 'forms'), '/').'/'.$form->getKey().'/lookup'),
                'check' => url(trim((string) config('voodbuilder-forms.runtime.route_prefix', 'forms'), '/').'/'.$form->getKey().'/check'),
            ],
        ]);
    }

    public function submit(Request $request, BuilderForm $form, FormSubmissionService $service): JsonResponse
    {
        abort_unless($form->enabled, 404);

        $result = $service->submit($form, $request->all(), [
            'locale' => $request->getLocale(),
            'page_path' => $request->input('_page_path'),
            'ip' => $request->ip(),
            'user_agent' => (string) $request->userAgent(),
        ]);

        $status = $result['ok'] ? 200 : ($result['blocked'] ? 422 : 422);

        return response()->json([
            'ok' => $result['ok'],
            'blocked' => $result['blocked'],
            'message' => $result['message'],
            'errors' => $result['errors'],
            'submission_id' => $result['submission']?->getKey(),
            'resolved' => $result['resolved'],
            'check_log' => $result['check_log'],
        ], $status);
    }

    public function lookup(Request $request, BuilderForm $form, DataSourceManager $manager): JsonResponse
    {
        abort_unless($form->enabled, 404);

        $fieldName = (string) $request->input('field', '');
        $field = collect($form->fields())->first(
            static fn ($f): bool => is_array($f) && ($f['name'] ?? null) === $fieldName,
        );

        if (! is_array($field)) {
            return response()->json(['options' => []], 404);
        }

        $options = $manager->resolveForField($field, [
            'query' => $request->input('query'),
            'value' => $request->input('value'),
            'limit' => (int) $request->input('limit', 25),
            'context' => $request->input('context', []),
        ]);

        return response()->json(['options' => $options]);
    }

    public function check(Request $request, BuilderForm $form, CheckEngine $engine, FormSubmissionService $service): JsonResponse
    {
        abort_unless($form->enabled, 404);

        $payload = $request->input('payload', []);
        if (! is_array($payload)) {
            $payload = [];
        }

        $clientResolved = $request->input('resolved', []);
        if (! is_array($clientResolved)) {
            $clientResolved = [];
        }

        $resolved = $service->enrichResolved($form, $payload, $clientResolved);
        $trigger = (string) $request->input('trigger', CheckTrigger::OnChange->value);
        $changedField = $request->input('changed_field');

        $result = $engine->evaluate(
            $form,
            $trigger,
            $payload,
            $resolved,
            [
                'locale' => $request->getLocale(),
                'page_path' => $request->input('page_path'),
            ],
            is_string($changedField) ? $changedField : null,
        );

        return response()->json([
            'passed' => $result['passed'],
            'blocked' => $result['blocked'],
            'warnings' => $result['warnings'],
            'log' => $result['log'],
            'resolved' => $resolved,
        ], $result['blocked'] ? 422 : 200);
    }
}
