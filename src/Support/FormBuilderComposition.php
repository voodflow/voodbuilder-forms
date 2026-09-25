<?php

declare(strict_types=1);

namespace Voodflow\Vforms\Support;

use Illuminate\Support\Str;

/**
 * Nest / flatten form schema for the Filament Builder studio UI.
 *
 * Storage stays flat: schema.steps + schema.fields[].step.
 * Admin edits nested schema.builder_sections[].fields (or builder_fields when single-page).
 */
final class FormBuilderComposition
{
    public const MAIN_SECTION_ID = '_main';

    /**
     * Prepare schema for the Builder tab (nested sections or flat fields).
     *
     * @param  array<string, mixed>  $schema
     * @return array<string, mixed>
     */
    public static function nestForAdmin(array $schema): array
    {
        $settings = is_array($schema['settings'] ?? null) ? $schema['settings'] : [];
        $navigation = (string) ($settings['navigation'] ?? FormComposableArchitecture::NAV_NONE);
        $steps = is_array($schema['steps'] ?? null) ? array_values($schema['steps']) : [];
        $fields = is_array($schema['fields'] ?? null) ? array_values($schema['fields']) : [];

        $useSections = in_array($navigation, [
            FormComposableArchitecture::NAV_STEPS,
            FormComposableArchitecture::NAV_TABS,
        ], true);

        if ($useSections) {
            $schema['builder_sections'] = self::nestSections($steps, $fields);
            $schema['builder_fields'] = [];
        } else {
            $schema['builder_sections'] = [];
            $schema['builder_fields'] = array_map(
                static function (mixed $field): mixed {
                    if (! is_array($field)) {
                        return $field;
                    }
                    unset($field['step']);

                    return self::fillMapForAdmin($field);
                },
                $fields,
            );
        }

        return $schema;
    }

    /**
     * Collapse Builder UI state back to steps + fields for persistence.
     *
     * @param  array<string, mixed>  $schema
     * @return array<string, mixed>
     */
    public static function flattenFromAdmin(array $schema): array
    {
        $settings = is_array($schema['settings'] ?? null) ? $schema['settings'] : [];
        $navigation = (string) ($settings['navigation'] ?? FormComposableArchitecture::NAV_NONE);

        $useSections = in_array($navigation, [
            FormComposableArchitecture::NAV_STEPS,
            FormComposableArchitecture::NAV_TABS,
        ], true);

        if ($useSections) {
            if (array_key_exists('builder_sections', $schema) && is_array($schema['builder_sections'])) {
                [$steps, $fields] = self::flattenSections(array_values($schema['builder_sections']));
                $schema['steps'] = $steps;
                $schema['fields'] = array_map(
                    self::fillMapForStorage(...),
                    $fields,
                );
            }
            // else: keep existing flat steps/fields (programmatic save / tests)
        } elseif (array_key_exists('builder_fields', $schema) && is_array($schema['builder_fields'])) {
            $schema['steps'] = [];
            $schema['fields'] = array_map(
                static function (mixed $field): mixed {
                    if (! is_array($field)) {
                        return $field;
                    }
                    unset($field['step']);

                    return self::fillMapForStorage($field);
                },
                array_values($schema['builder_fields']),
            );
        } else {
            $schema['steps'] = [];
            if (is_array($schema['fields'] ?? null)) {
                $schema['fields'] = array_map(
                    static function (mixed $field): mixed {
                        if (! is_array($field)) {
                            return $field;
                        }
                        unset($field['step']);

                        return self::fillMapForStorage($field);
                    },
                    array_values($schema['fields']),
                );
            } else {
                $schema['fields'] = [];
            }
        }

        unset($schema['builder_sections'], $schema['builder_fields']);

        return $schema;
    }

    /**
     * Collect editable fields from either builder shape (for checks token suggestions).
     *
     * @param  array<string, mixed>  $schema
     * @return list<array<string, mixed>>
     */
    public static function collectFields(array $schema): array
    {
        if (is_array($schema['builder_sections'] ?? null) && $schema['builder_sections'] !== []) {
            $out = [];
            foreach ($schema['builder_sections'] as $section) {
                if (! is_array($section)) {
                    continue;
                }
                foreach (is_array($section['fields'] ?? null) ? $section['fields'] : [] as $field) {
                    if (is_array($field)) {
                        $out[] = $field;
                    }
                }
            }

            return $out;
        }

        if (is_array($schema['builder_fields'] ?? null) && $schema['builder_fields'] !== []) {
            return array_values(array_filter(
                $schema['builder_fields'],
                static fn (mixed $f): bool => is_array($f),
            ));
        }

        $fields = $schema['fields'] ?? [];

        return is_array($fields)
            ? array_values(array_filter($fields, static fn (mixed $f): bool => is_array($f)))
            : [];
    }

    /**
     * @param  list<mixed>  $steps
     * @param  list<mixed>  $fields
     * @return list<array{id: string, label: string, description: string, fields: list<array<string, mixed>>}>
     */
    private static function nestSections(array $steps, array $fields): array
    {
        $sections = [];
        $claimed = [];

        foreach ($steps as $step) {
            if (! is_array($step) || blank($step['id'] ?? null)) {
                continue;
            }

            $id = (string) $step['id'];
            $sectionFields = [];
            foreach ($fields as $index => $field) {
                if (! is_array($field) || empty($field['name'])) {
                    continue;
                }
                if ((string) ($field['step'] ?? '') !== $id) {
                    continue;
                }
                $copy = $field;
                unset($copy['step']);
                $sectionFields[] = self::fillMapForAdmin($copy);
                $claimed[$index] = true;
            }

            $sections[] = [
                'id' => $id,
                'label' => (string) ($step['label'] ?? $id),
                'description' => (string) ($step['description'] ?? ''),
                'fields' => $sectionFields,
            ];
        }

        $orphans = [];
        foreach ($fields as $index => $field) {
            if (isset($claimed[$index]) || ! is_array($field) || empty($field['name'])) {
                continue;
            }
            $copy = $field;
            unset($copy['step']);
            $orphans[] = self::fillMapForAdmin($copy);
        }

        if ($sections === []) {
            return [[
                'id' => 'step-1',
                'label' => FormsLang::get('builder.default_section', 'Section 1'),
                'description' => '',
                'fields' => $orphans,
            ]];
        }

        if ($orphans !== []) {
            $sections[0]['fields'] = array_merge($sections[0]['fields'], $orphans);
        }

        return $sections;
    }

    /**
     * @param  list<mixed>  $sections
     * @return array{0: list<array{id: string, label: string, description: string}>, 1: list<array<string, mixed>>}
     */
    private static function flattenSections(array $sections): array
    {
        $steps = [];
        $fields = [];

        foreach ($sections as $section) {
            if (! is_array($section)) {
                continue;
            }

            $label = trim((string) ($section['label'] ?? ''));
            $id = trim((string) ($section['id'] ?? ''));
            if ($id === '' && $label !== '') {
                $id = Str::slug($label);
            }
            if ($id === '') {
                $id = 'step-' . (count($steps) + 1);
            }
            if ($label === '') {
                $label = $id;
            }

            $steps[] = [
                'id' => $id,
                'label' => $label,
                'description' => (string) ($section['description'] ?? ''),
            ];

            foreach (is_array($section['fields'] ?? null) ? $section['fields'] : [] as $field) {
                if (! is_array($field) || empty($field['name'])) {
                    continue;
                }
                $field['step'] = $id;
                $fields[] = $field;
            }
        }

        return [$steps, $fields];
    }

    /**
     * Filament Repeater items must be arrays. Stored fill_map is target⇒meta (string values);
     * leaving that shape in Livewire makes getItemLabel crash with getRawState() TypeError.
     *
     * @param  array<string, mixed>  $field
     * @return array<string, mixed>
     */
    private static function fillMapForAdmin(array $field): array
    {
        if (! array_key_exists('fill_map', $field)) {
            return $field;
        }

        if (FillMap::looksLikeAssoc($field['fill_map'])) {
            $field['fill_map'] = FillMap::toRepeaterItems($field['fill_map']);
        }

        return $field;
    }

    /**
     * Persist fill_map as target⇒meta regardless of Repeater UUID / list row shape.
     *
     * @param  array<string, mixed>  $field
     * @return array<string, mixed>
     */
    private static function fillMapForStorage(array $field): array
    {
        if (! array_key_exists('fill_map', $field)) {
            return $field;
        }

        $field['fill_map'] = FillMap::toAssoc($field['fill_map']);

        return $field;
    }
}
