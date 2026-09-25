<?php

declare(strict_types=1);

namespace Voodflow\Vforms\Support;

use Voodflow\Vforms\Enums\FormFieldType;
use Voodflow\Vforms\Models\Form;
use Voodflow\Vforms\Models\FormSubmission;

/**
 * Present submission payload as labeled, section-aware rows for Filament.
 */
final class FormSubmissionPresenter
{
    /**
     * @return list<array{title: string, rows: list<array<string, mixed>>}>
     */
    public static function sections(FormSubmission $submission): array
    {
        $form = $submission->form;
        if (! $form instanceof Form) {
            return [[
                'title' => FormsLang::get('submissions.answers', 'Answers'),
                'rows' => self::fallbackRows(is_array($submission->payload) ? $submission->payload : []),
            ]];
        }

        $payload = is_array($submission->payload) ? $submission->payload : [];
        $steps = collect($form->normalizedSchema()['steps'] ?? [])
            ->filter(fn (mixed $s): bool => is_array($s) && filled($s['id'] ?? null))
            ->mapWithKeys(fn (array $s): array => [(string) $s['id'] => (string) ($s['label'] ?? $s['id'])])
            ->all();

        $grouped = [];
        $ungrouped = [];

        foreach ($form->fields() as $field) {
            if (! is_array($field) || empty($field['name'])) {
                continue;
            }

            $type = FormFieldType::tryFrom((string) ($field['type'] ?? 'text'));
            if ($type?->isDisplayOnly()) {
                continue;
            }

            $name = (string) $field['name'];
            $step = isset($field['step']) && filled($field['step']) ? (string) $field['step'] : null;

            $row = self::presentField($field, $payload[$name] ?? null);

            if ($step !== null && isset($steps[$step])) {
                $grouped[$step]['title'] = $steps[$step];
                $grouped[$step]['rows'][] = $row;
            } else {
                $ungrouped[] = $row;
            }
        }

        $sections = array_values($grouped);

        if ($ungrouped !== []) {
            array_unshift($sections, [
                'title' => FormsLang::get('submissions.answers', 'Answers'),
                'rows' => $ungrouped,
            ]);
        }

        if ($sections === []) {
            return [[
                'title' => FormsLang::get('submissions.answers', 'Answers'),
                'rows' => self::fallbackRows($payload),
            ]];
        }

        return $sections;
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return list<array<string, mixed>>
     */
    private static function fallbackRows(array $payload): array
    {
        $rows = [];
        foreach ($payload as $key => $value) {
            if (! is_string($key)) {
                continue;
            }

            if (self::looksLikeRepeaterRows($value)) {
                $rows[] = self::presentRepeater(['name' => $key, 'label' => $key, 'type' => 'repeater'], $value);

                continue;
            }

            $rows[] = [
                'label' => $key,
                'kind' => 'scalar',
                'value' => self::stringify($value),
            ];
        }

        return $rows;
    }

    /**
     * @param  array<string, mixed>  $field
     * @return array<string, mixed>
     */
    private static function presentField(array $field, mixed $value): array
    {
        $name = (string) ($field['name'] ?? '');
        $label = (string) ($field['label'] ?? $name);
        $type = FormFieldType::tryFrom((string) ($field['type'] ?? 'text'));

        if ($type === FormFieldType::Repeater || self::looksLikeRepeaterRows($value)) {
            return self::presentRepeater($field, $value);
        }

        return [
            'label' => $label,
            'kind' => 'scalar',
            'value' => self::formatValue($field, $value),
        ];
    }

    /**
     * @param  array<string, mixed>  $field
     * @return array{
     *     label: string,
     *     kind: 'repeater',
     *     value: string,
     *     items: list<array{title: string, cells: list<array{label: string, value: string}>}>
     * }
     */
    private static function presentRepeater(array $field, mixed $value): array
    {
        $name = (string) ($field['name'] ?? '');
        $label = (string) ($field['label'] ?? $name);
        $rows = is_array($value) ? $value : [];
        $items = self::formatRepeaterItems($field, $rows);

        return [
            'label' => $label,
            'kind' => 'repeater',
            'value' => $items === []
                ? FormsLang::get('submissions.repeater_empty', 'No rows')
                : '',
            'items' => $items,
        ];
    }

    /**
     * @param  array<string, mixed>  $field
     * @param  list<mixed>  $rows
     * @return list<array{title: string, cells: list<array{label: string, value: string}>}>
     */
    private static function formatRepeaterItems(array $field, array $rows): array
    {
        $subfields = RepeaterFieldSupport::subfields($field);
        $labelMap = [];
        foreach ($subfields as $sub) {
            $subName = (string) $sub['name'];
            $labelMap[$subName] = (string) ($sub['label'] ?? $subName);
        }

        $itemPrefix = trim((string) ($field['item_label'] ?? ''));
        $items = [];
        $index = 0;

        foreach ($rows as $row) {
            if (! is_array($row)) {
                continue;
            }

            $index++;
            $cells = [];

            if ($subfields !== []) {
                foreach ($subfields as $sub) {
                    $subName = (string) $sub['name'];
                    $cells[] = [
                        'label' => $labelMap[$subName] ?? $subName,
                        'value' => self::formatValue($sub, $row[$subName] ?? null),
                    ];
                }

                foreach ($row as $key => $cellValue) {
                    if (! is_string($key) || isset($labelMap[$key])) {
                        continue;
                    }
                    $cells[] = [
                        'label' => $key,
                        'value' => self::stringify($cellValue),
                    ];
                }
            } else {
                foreach ($row as $key => $cellValue) {
                    if (! is_string($key)) {
                        continue;
                    }
                    $cells[] = [
                        'label' => $key,
                        'value' => self::stringify($cellValue),
                    ];
                }
            }

            if ($cells === []) {
                continue;
            }

            $title = $itemPrefix !== ''
                ? $itemPrefix . ' ' . $index
                : FormsLang::get('submissions.repeater_row', 'Row :number', ['number' => $index]);

            $items[] = [
                'title' => $title,
                'cells' => $cells,
            ];
        }

        return $items;
    }

    /**
     * Detect array-of-objects payload shape (list of associative arrays).
     */
    private static function looksLikeRepeaterRows(mixed $value): bool
    {
        if (! is_array($value) || $value === [] || ! array_is_list($value)) {
            return false;
        }

        $sawAssocRow = false;
        foreach ($value as $row) {
            if (! is_array($row)) {
                return false;
            }
            if ($row === []) {
                continue;
            }
            if (array_is_list($row)) {
                return false;
            }
            $sawAssocRow = true;
        }

        return $sawAssocRow;
    }

    /**
     * @param  array<string, mixed>  $field
     */
    private static function formatValue(array $field, mixed $value): string
    {
        if ($value === null || $value === '') {
            return '—';
        }

        $type = FormFieldType::tryFrom((string) ($field['type'] ?? 'text'));

        if ($type === FormFieldType::Checkbox) {
            return filter_var($value, FILTER_VALIDATE_BOOLEAN) ? __('Yes') : __('No');
        }

        if (is_array($value)) {
            if (self::looksLikeRepeaterRows($value)) {
                return RepeaterFieldSupport::flattenForCsv($value, $field) ?: '—';
            }

            $options = is_array($field['options'] ?? null) ? $field['options'] : [];
            $labels = [];
            foreach ($value as $item) {
                $labels[] = self::optionLabel($options, $item);
            }

            return implode(', ', $labels);
        }

        $options = is_array($field['options'] ?? null) ? $field['options'] : [];
        if ($options !== []) {
            return self::optionLabel($options, $value);
        }

        return self::stringify($value);
    }

    /**
     * @param  list<mixed>|array<string, mixed>  $options
     */
    private static function optionLabel(array $options, mixed $value): string
    {
        $needle = is_scalar($value) ? (string) $value : self::stringify($value);

        foreach ($options as $option) {
            if (is_array($option)) {
                $optValue = (string) ($option['value'] ?? $option['id'] ?? '');
                if ($optValue === $needle) {
                    return (string) ($option['label'] ?? $optValue);
                }
            }
        }

        return $needle;
    }

    private static function stringify(mixed $value): string
    {
        if (is_bool($value)) {
            return $value ? __('Yes') : __('No');
        }

        if (is_scalar($value)) {
            return (string) $value;
        }

        if (is_array($value)) {
            $encoded = json_encode($value, JSON_UNESCAPED_UNICODE);

            return is_string($encoded) ? $encoded : '—';
        }

        return '—';
    }
}
