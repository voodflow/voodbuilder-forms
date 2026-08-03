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
     * @return list<array{title: string, rows: list<array{label: string, value: string}>}>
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
            $label = (string) ($field['label'] ?? $name);
            $value = self::formatValue($field, $payload[$name] ?? null);
            $step = isset($field['step']) && filled($field['step']) ? (string) $field['step'] : null;

            $row = ['label' => $label, 'value' => $value];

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
     * @return list<array{label: string, value: string}>
     */
    private static function fallbackRows(array $payload): array
    {
        $rows = [];
        foreach ($payload as $key => $value) {
            if (! is_string($key)) {
                continue;
            }
            $rows[] = [
                'label' => $key,
                'value' => self::stringify($value),
            ];
        }

        return $rows;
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
