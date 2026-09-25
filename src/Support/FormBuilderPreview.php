<?php

declare(strict_types=1);

namespace Voodflow\Vforms\Support;

use Filament\Schemas\Components\Utilities\Get;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;
use Voodflow\Vforms\Models\Form;

/**
 * Live preview HTML for the Filament Builder tab.
 *
 * Renders a nestable role=form shell (never a nested <form>) so Filament's
 * page form does not swallow the markup, and wires the real admin runtime.
 */
final class FormBuilderPreview
{
    public static function html(Get $get, ?Form $record): HtmlString
    {
        $schema = self::schemaFromGet($get, $record);

        $probe = new Form;
        $interactive = $record instanceof Form && $record->exists;
        if ($interactive) {
            $probe->forceFill([
                'id' => $record->getKey(),
                'name' => (string) ($get('name') ?: $record->name),
                'slug' => (string) ($get('slug') ?: $record->slug),
                'enabled' => (bool) ($get('enabled') ?? $record->enabled),
                'schema' => $schema,
            ]);
            $probe->exists = true;
        } else {
            $probe->forceFill([
                'id' => (string) Str::uuid(),
                'name' => (string) ($get('name') ?: 'Preview'),
                'slug' => (string) ($get('slug') ?: 'preview'),
                'enabled' => true,
                'schema' => $schema,
            ]);
        }

        $html = app(FormRenderer::class)->render(
            $probe,
            $schema,
            forEditor: false,
            channel: 'admin',
            nestable: true,
        );

        $formId = (string) $probe->getKey();
        $prefix = trim((string) config('vforms.runtime.admin_route_prefix', 'forms-admin'), '/');
        $schemaUrl = url($prefix . '/' . $formId);
        $endpoints = [
            'submit' => $schemaUrl . '/submit',
            'lookup' => $schemaUrl . '/lookup',
            'check' => $schemaUrl . '/check',
            'verify' => $schemaUrl . '/verify',
            'action' => $schemaUrl . '/action',
            'upload' => $schemaUrl . '/upload',
            'track' => $schemaUrl . '/track',
        ];

        return new HtmlString(view('vforms::filament.builder-preview', [
            'html' => $html,
            'interactive' => $interactive,
            'formId' => $formId,
            'schemaUrl' => $schemaUrl,
            'saveHint' => ! $interactive,
            'stepsStyle' => (string) ($schema['settings']['steps_style'] ?? FormComposableArchitecture::STEPS_STYLE_PROGRESS),
            'themeLightVars' => FormBuilderPreviewTheme::cssVars(dark: false),
            'themeDarkVars' => FormBuilderPreviewTheme::cssVars(dark: true),
            'previewPayload' => [
                'id' => $formId,
                'schema' => $schema,
                'endpoints' => $endpoints,
                'meta' => [
                    'min_query_length' => (int) config('vforms.data_sources.min_query_length', 2),
                    'max_limit' => (int) config('vforms.data_sources.max_limit', 25),
                ],
            ],
            'previewKey' => self::fingerprintFromSchema($schema),
        ])->render());
    }

    /**
     * Cheap schema fingerprint so Livewire can skip rebuilding preview HTML.
     */
    public static function fingerprint(Get $get, ?Form $record): string
    {
        return self::fingerprintFromSchema(self::schemaFromGet($get, $record));
    }

    /**
     * @param  array<string, mixed>  $schema
     */
    public static function fingerprintFromSchema(array $schema): string
    {
        return md5(json_encode([
            $schema['settings']['navigation'] ?? null,
            $schema['settings']['steps_style'] ?? null,
            $schema['steps'] ?? [],
            $schema['fields'] ?? [],
            $schema['actions'] ?? [],
        ]) ?: 'preview');
    }

    /**
     * @return array<string, mixed>
     */
    private static function schemaFromGet(Get $get, ?Form $record): array
    {
        $schema = is_array($get('schema')) ? $get('schema') : [];
        $schema = FormBuilderComposition::flattenFromAdmin(
            array_replace_recursive(FormSchemaDefaults::schema(), $schema),
        );

        $schema = self::restoreFieldConfigFromRecord($schema, $record);
        $schema = self::normalizeVisibilityRules($schema);

        return self::normalizeFillMaps($schema);
    }

    /**
     * Filament repeaters hydrate rules as UUID maps — runtime needs a list.
     *
     * @param  array<string, mixed>  $schema
     * @return array<string, mixed>
     */
    public static function normalizeVisibilityRules(array $schema): array
    {
        $fields = is_array($schema['fields'] ?? null) ? $schema['fields'] : [];
        foreach ($fields as $i => $field) {
            if (! is_array($field) || ! is_array($field['visibility'] ?? null)) {
                continue;
            }
            $visibility = $field['visibility'];
            $rules = is_array($visibility['rules'] ?? null) ? $visibility['rules'] : [];
            $fields[$i]['visibility'] = [
                'mode' => (string) ($visibility['mode'] ?? 'always'),
                'logic' => strtolower((string) ($visibility['logic'] ?? 'and')) === 'or' ? 'or' : 'and',
                'rules' => array_values(array_filter(
                    $rules,
                    static fn (mixed $rule): bool => is_array($rule) && filled($rule['field'] ?? null),
                )),
            ];
        }
        $schema['fields'] = array_values($fields);

        return $schema;
    }

    /**
     * Livewire may keep fill_map as Repeater rows (UUID map / {key,value} list).
     * Runtime and data-vforms-fill-map expect target => meta_key.
     *
     * @param  array<string, mixed>  $schema
     * @return array<string, mixed>
     */
    public static function normalizeFillMaps(array $schema): array
    {
        $fields = is_array($schema['fields'] ?? null) ? $schema['fields'] : [];
        foreach ($fields as $i => $field) {
            if (! is_array($field)) {
                continue;
            }
            $fields[$i]['fill_map'] = FillMap::toAssoc($field['fill_map'] ?? []);
        }
        $schema['fields'] = array_values($fields);

        return $schema;
    }

    /**
     * Livewire Builder state can drop nested fill_map while editing.
     * Restore from the saved record so preview verify still fills sibling fields.
     *
     * @param  array<string, mixed>  $schema
     * @return array<string, mixed>
     */
    public static function restoreFieldConfigFromRecord(array $schema, ?Form $record): array
    {
        if (! $record instanceof Form || ! $record->exists) {
            return $schema;
        }

        $saved = is_array($record->schema) ? $record->schema : [];
        $savedFields = [];
        foreach (is_array($saved['fields'] ?? null) ? $saved['fields'] : [] as $field) {
            if (! is_array($field) || blank($field['name'] ?? null)) {
                continue;
            }
            $savedFields[(string) $field['name']] = $field;
        }

        if ($savedFields === []) {
            return $schema;
        }

        $keys = ['fill_map', 'meta_paths', 'data_source', 'data_source_mode', 'visibility', 'bypass_fields', 'bypass_field', 'extra_columns', 'display_template'];
        $fields = is_array($schema['fields'] ?? null) ? $schema['fields'] : [];

        foreach ($fields as $i => $field) {
            if (! is_array($field) || blank($field['name'] ?? null)) {
                continue;
            }
            $fromDb = $savedFields[(string) $field['name']] ?? null;
            if (! is_array($fromDb)) {
                continue;
            }

            foreach ($keys as $key) {
                $live = $field[$key] ?? null;
                $db = $fromDb[$key] ?? null;

                if ($key === 'fill_map') {
                    if (FillMap::toAssoc($live) !== []) {
                        continue;
                    }

                    if (! is_array($db) || $db === []) {
                        continue;
                    }

                    // Keep intentional clears (live []) in preview; restore only when Livewire dropped nested rows.
                    if (array_key_exists('fill_map', $field) && ! self::fillMapLiveLooksLost($live)) {
                        continue;
                    }

                    $fields[$i][$key] = $db;

                    continue;
                }

                if (in_array($key, ['meta_paths', 'bypass_fields', 'extra_columns'], true)) {
                    $liveAssoc = is_array($live) ? $live : [];
                    if (($liveAssoc === []) && is_array($db) && $db !== []) {
                        $fields[$i][$key] = $db;
                    }

                    continue;
                }

                if ($key === 'visibility') {
                    $liveMode = is_array($live) ? (string) ($live['mode'] ?? 'always') : 'always';
                    $liveRules = is_array($live) ? array_values($live['rules'] ?? []) : [];
                    $dbMode = is_array($db) ? (string) ($db['mode'] ?? 'always') : 'always';
                    $dbRules = is_array($db) ? array_values($db['rules'] ?? []) : [];

                    // Livewire often drops nested repeater rows while mode stays when/unless.
                    if (
                        in_array($liveMode, ['when', 'unless'], true)
                        && $liveRules === []
                        && is_array($db)
                        && $dbRules !== []
                    ) {
                        $fields[$i][$key] = $db;

                        continue;
                    }

                    if ($liveMode === 'always' && $liveRules === [] && is_array($db) && $dbMode !== 'always') {
                        $fields[$i][$key] = $db;
                    }

                    continue;
                }

                if ($key === 'display_template') {
                    if (blank($live) && filled($db)) {
                        $fields[$i][$key] = $db;
                    }

                    continue;
                }

                if (blank($live) && filled($db)) {
                    $fields[$i][$key] = $db;
                }
            }
        }

        $schema['fields'] = array_values($fields);

        return $schema;
    }

    /**
     * Repeater UUID rows with blank key/value — Livewire lost hydrated fill_map, not a user clear.
     */
    private static function fillMapLiveLooksLost(mixed $live): bool
    {
        if (! is_array($live) || $live === []) {
            return false;
        }

        foreach ($live as $item) {
            if (is_array($item) && (filled($item['key'] ?? null) || filled($item['value'] ?? null))) {
                return false;
            }
        }

        return true;
    }
}
