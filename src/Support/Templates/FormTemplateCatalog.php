<?php

declare(strict_types=1);

namespace Voodflow\Vforms\Support\Templates;

use Filament\Support\Icons\Heroicon;
use Voodflow\Vforms\Support\FormIcons;
use Voodflow\Vforms\Support\FormRuleAst;
use Voodflow\Vforms\Support\FormSchemaDefaults;

/**
 * Loads portable form template JSON from resources/templates/{pack}/.
 *
 * Shape (per form file, excluding data-sources.json):
 *   id, complexity, name, description, category?, icon?, features[], apis[],
 *   data_source_slugs[],
 *   form: { slug, name, description?, settings?, steps?, fields[], rules? }
 *
 * Field/rule rows are merged onto FormSchemaDefaults so templates stay compact.
 * Catalog meta (icon, category, field_count) powers the Create Form template picker.
 */
final class FormTemplateCatalog
{
    public static function basePath(?string $pack = null): string
    {
        $root = dirname(__DIR__, 3) . DIRECTORY_SEPARATOR . 'resources' . DIRECTORY_SEPARATOR . 'templates';

        return $pack === null || $pack === ''
            ? $root
            : $root . DIRECTORY_SEPARATOR . trim($pack, '/\\');
    }

    /**
     * @return list<string>
     */
    public static function packs(): array
    {
        $root = self::basePath();
        if (! is_dir($root)) {
            return [];
        }

        $packs = [];
        foreach (scandir($root) ?: [] as $entry) {
            if ($entry === '.' || $entry === '..') {
                continue;
            }
            if (is_dir($root . DIRECTORY_SEPARATOR . $entry)) {
                $packs[] = $entry;
            }
        }

        sort($packs);

        return $packs;
    }

    /**
     * @return list<array<string, mixed>>
     */
    public static function dataSources(string $pack = 'dummyjson'): array
    {
        $path = self::basePath($pack) . DIRECTORY_SEPARATOR . 'data-sources.json';
        if (! is_file($path)) {
            return [];
        }

        /** @var mixed $decoded */
        $decoded = json_decode((string) file_get_contents($path), true);

        return is_array($decoded) ? array_values(array_filter($decoded, 'is_array')) : [];
    }

    /**
     * Compact catalog entries (no expanded schema).
     *
     * @return list<array{
     *     id: mixed,
     *     pack: mixed,
     *     complexity: mixed,
     *     name: mixed,
     *     description: mixed,
     *     category: string,
     *     icon: string,
     *     field_count: int,
     *     features: mixed,
     *     apis: mixed,
     *     data_source_slugs: mixed,
     *     form_slug: mixed
     * }>
     */
    public static function list(string $pack = 'dummyjson'): array
    {
        $out = [];
        foreach (self::all($pack) as $tpl) {
            $out[] = [
                'id' => $tpl['id'] ?? null,
                'pack' => $tpl['_pack'] ?? null,
                'complexity' => $tpl['complexity'] ?? null,
                'name' => $tpl['name'] ?? null,
                'description' => $tpl['description'] ?? null,
                'category' => self::categoryOf($tpl),
                'icon' => self::iconOf($tpl),
                'field_count' => self::fieldCount($tpl),
                'features' => $tpl['features'] ?? [],
                'apis' => $tpl['apis'] ?? [],
                'data_source_slugs' => $tpl['data_source_slugs'] ?? [],
                'form_slug' => $tpl['form']['slug'] ?? null,
            ];
        }

        return $out;
    }

    /**
     * Unique categories for filter chips (sorted).
     *
     * @return list<string>
     */
    public static function categories(string $pack = 'dummyjson'): array
    {
        $cats = [];
        foreach (self::list($pack) as $row) {
            $cat = trim((string) ($row['category'] ?? ''));
            if ($cat !== '') {
                $cats[$cat] = $cat;
            }
        }

        $values = array_values($cats);
        sort($values);

        return $values;
    }

    /**
     * HTML options for Filament Select (blank + templates).
     *
     * @return array<string, string>
     */
    public static function selectOptionsHtml(string $pack = 'dummyjson', ?string $category = null, ?string $search = null): array
    {
        $blank = '<span class="font-medium text-gray-950 dark:text-white">Blank form</span>'
            . '<span class="mt-0.5 block text-sm text-gray-500 dark:text-gray-400">Start from scratch — no fields preloaded.</span>';

        $out = ['' => $blank];
        $category = $category !== null ? trim($category) : null;
        $search = $search !== null ? mb_strtolower(trim($search)) : null;

        foreach (self::list($pack) as $row) {
            if ($category !== null && $category !== '' && (string) ($row['category'] ?? '') !== $category) {
                continue;
            }

            if ($search !== null && $search !== '') {
                $hay = mb_strtolower(implode(' ', [
                    (string) ($row['name'] ?? ''),
                    (string) ($row['description'] ?? ''),
                    (string) ($row['category'] ?? ''),
                ]));
                if (! str_contains($hay, $search)) {
                    continue;
                }
            }

            $id = (string) ($row['id'] ?? '');
            if ($id === '') {
                continue;
            }

            $icon = FormIcons::resolve((string) ($row['icon'] ?? ''))
                ?? FormIcons::resolve(FormIcons::DEFAULT_FORM)
                ?? Heroicon::OutlinedClipboardDocumentList;
            $out[$id] = FormIcons::templateOptionHtml(
                $icon,
                (string) ($row['name'] ?? $id),
                (string) ($row['description'] ?? ''),
                (string) ($row['category'] ?? 'General'),
                (int) ($row['field_count'] ?? 0),
            );
        }

        return $out;
    }

    /**
     * @param  array<string, mixed>  $template
     */
    public static function categoryOf(array $template): string
    {
        $cat = trim((string) ($template['category'] ?? ''));
        if ($cat !== '') {
            return $cat;
        }

        return match ((string) ($template['complexity'] ?? '')) {
            'simple' => 'Contact',
            'medium' => 'Commerce',
            'medium-high' => 'Support',
            'complex' => 'Workflow',
            default => 'General',
        };
    }

    /**
     * @param  array<string, mixed>  $template
     */
    public static function iconOf(array $template): string
    {
        return FormIcons::normalize(
            isset($template['icon']) ? (string) $template['icon'] : null,
        );
    }

    /**
     * @param  array<string, mixed>  $template
     */
    public static function fieldCount(array $template): int
    {
        $form = is_array($template['form'] ?? null) ? $template['form'] : [];
        $fields = is_array($form['fields'] ?? null) ? $form['fields'] : [];
        $count = 0;
        foreach ($fields as $field) {
            if (is_array($field) && filled($field['name'] ?? null)) {
                $count++;
            }
        }

        return $count;
    }

    /**
     * @return list<array<string, mixed>>
     */
    public static function all(string $pack = 'dummyjson'): array
    {
        $dir = self::basePath($pack);
        if (! is_dir($dir)) {
            return [];
        }

        $out = [];
        foreach (scandir($dir) ?: [] as $entry) {
            if ($entry === '.' || $entry === '..' || $entry === 'data-sources.json') {
                continue;
            }
            if (! str_ends_with($entry, '.json')) {
                continue;
            }

            $tpl = self::loadFile($dir . DIRECTORY_SEPARATOR . $entry);
            if ($tpl === null) {
                continue;
            }

            $tpl['_pack'] = $pack;
            $tpl['_file'] = $entry;
            $out[] = $tpl;
        }

        usort($out, static function (array $a, array $b): int {
            $order = ['simple' => 1, 'medium' => 2, 'medium-high' => 3, 'complex' => 4];
            $ca = $order[(string) ($a['complexity'] ?? '')] ?? 99;
            $cb = $order[(string) ($b['complexity'] ?? '')] ?? 99;

            return $ca <=> $cb ?: strcmp((string) ($a['id'] ?? ''), (string) ($b['id'] ?? ''));
        });

        return $out;
    }

    /**
     * @return array<string, mixed>|null
     */
    public static function find(string $id, string $pack = 'dummyjson'): ?array
    {
        foreach (self::all($pack) as $tpl) {
            if (($tpl['id'] ?? null) === $id) {
                return $tpl;
            }
        }

        return null;
    }

    /**
     * Expand form.schema ready for Form::updateOrCreate.
     *
     * @param  array<string, mixed>  $template
     * @return array{slug: string, name: string, description: string, schema: array<string, mixed>}
     */
    public static function expandForm(array $template): array
    {
        $form = is_array($template['form'] ?? null) ? $template['form'] : [];
        $schema = FormSchemaDefaults::schema();

        $settings = is_array($form['settings'] ?? null) ? $form['settings'] : [];
        $schema['settings'] = array_replace($schema['settings'], $settings);
        if (! filled($schema['settings']['icon'] ?? null)) {
            $schema['settings']['icon'] = self::iconOf($template);
        }
        $schema['steps'] = is_array($form['steps'] ?? null) ? array_values($form['steps']) : [];
        $schema['fields'] = self::expandFields(is_array($form['fields'] ?? null) ? $form['fields'] : []);
        $rawRules = is_array($form['rules'] ?? null) ? $form['rules'] : [];
        if ($rawRules === [] && is_array($form['checks'] ?? null)) {
            foreach ($form['checks'] as $check) {
                if (is_array($check)) {
                    $rawRules[] = FormRuleAst::fromLegacyCheck(
                        array_replace(FormSchemaDefaults::check((string) ($check['id'] ?? 'check')), $check),
                    );
                }
            }
        }
        $schema['rules'] = FormRuleAst::normalizeList($rawRules);
        unset($schema['checks']);

        return [
            'slug' => (string) ($form['slug'] ?? $template['id'] ?? 'template'),
            'name' => (string) ($form['name'] ?? $template['name'] ?? 'Template'),
            'description' => (string) ($form['description'] ?? $template['description'] ?? ''),
            'schema' => $schema,
        ];
    }

    /**
     * @param  list<mixed>  $fields
     * @return list<array<string, mixed>>
     */
    private static function expandFields(array $fields): array
    {
        $out = [];
        foreach ($fields as $field) {
            if (! is_array($field) || ! isset($field['name']) || $field['name'] === '' || $field['name'] === null) {
                continue;
            }

            $name = (string) $field['name'];
            $type = (string) ($field['type'] ?? 'text');
            $out[] = array_replace(FormSchemaDefaults::field($name, $type), $field);
        }

        return $out;
    }

    /**
     * @return array<string, mixed>|null
     */
    private static function loadFile(string $path): ?array
    {
        /** @var mixed $decoded */
        $decoded = json_decode((string) file_get_contents($path), true);
        if (! is_array($decoded) || ! isset($decoded['id']) || $decoded['id'] === '' || ! is_array($decoded['form'] ?? null)) {
            return null;
        }

        return $decoded;
    }
}
