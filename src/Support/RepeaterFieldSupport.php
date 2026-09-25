<?php

declare(strict_types=1);

namespace Voodflow\Vforms\Support;

use Voodflow\Vforms\Enums\FormFieldType;

/**
 * Shared helpers for repeater field schema, sanitization, and validation rules.
 */
final class RepeaterFieldSupport
{
    /** Sub-field types allowed inside a repeater (no nesting). */
    private const ALLOWED_SUBFIELD_TYPES = [
        'text', 'email', 'number', 'textarea', 'select', 'checkbox', 'radio',
        'date', 'tel', 'url', 'hidden',
    ];

    /**
     * @param  array<string, mixed>  $field
     * @return list<array<string, mixed>>
     */
    public static function subfields(array $field): array
    {
        $raw = is_array($field['subfields'] ?? null) ? $field['subfields'] : [];
        $out = [];
        foreach ($raw as $sub) {
            if (! is_array($sub) || empty($sub['name'])) {
                continue;
            }
            $name = (string) $sub['name'];
            if (! preg_match('/^[a-zA-Z0-9_.-]{1,64}$/', $name)) {
                continue;
            }
            $type = (string) ($sub['type'] ?? 'text');
            if (! in_array($type, self::ALLOWED_SUBFIELD_TYPES, true)) {
                $type = 'text';
            }
            $out[] = array_replace(FormSchemaDefaults::field($name, $type), $sub);
        }

        return $out;
    }

    public static function minRows(array $field): int
    {
        $min = (int) ($field['min_rows'] ?? 0);

        return max(0, min($min, 100));
    }

    public static function maxRows(array $field): int
    {
        $max = (int) ($field['max_rows'] ?? 50);
        if ($max <= 0) {
            $max = 50;
        }

        return max(1, min($max, 100));
    }

    /**
     * @param  list<mixed>  $rows
     * @return list<array<string, scalar|null>>
     */
    public static function sanitizeRows(array $rows, array $field, int $maxString = 10000): array
    {
        $subfields = self::subfields($field);
        if ($subfields === []) {
            return [];
        }

        $allowed = [];
        foreach ($subfields as $sub) {
            $allowed[(string) $sub['name']] = true;
        }

        $out = [];
        foreach ($rows as $row) {
            if (! is_array($row)) {
                continue;
            }
            $clean = [];
            foreach ($row as $key => $value) {
                if (! is_string($key) || ! isset($allowed[$key])) {
                    continue;
                }
                if (is_array($value) || is_object($value)) {
                    continue;
                }
                if (is_string($value) && mb_strlen($value) > $maxString) {
                    $value = mb_substr($value, 0, $maxString);
                }
                if (is_scalar($value) || $value === null) {
                    $clean[$key] = $value;
                }
            }
            if ($clean !== []) {
                $out[] = $clean;
            }
            if (count($out) >= self::maxRows($field)) {
                break;
            }
        }

        return $out;
    }

    /**
     * @param  array<string, mixed>  $field
     * @return array<string, list<string|\Closure>>
     */
    public static function validationRules(array $field, string $fieldName): array
    {
        $rules = [];
        $min = self::minRows($field);
        $max = self::maxRows($field);
        $required = (bool) ($field['required'] ?? false);

        $parentRules = ['array'];
        if ($required || $min > 0) {
            $parentRules[] = 'required';
            $parentRules[] = 'min:' . $min;
        } else {
            $parentRules[] = 'nullable';
        }
        $parentRules[] = 'max:' . $max;
        $rules[$fieldName] = $parentRules;
        $rules[$fieldName . '.*'] = ['array'];

        foreach (self::subfields($field) as $sub) {
            $subName = (string) $sub['name'];
            $key = $fieldName . '.*.' . $subName;
            $subType = FormFieldType::tryFrom((string) ($sub['type'] ?? 'text'));
            $subRules = ['nullable'];

            if (($sub['required'] ?? false) === true) {
                $subRules = ['required'];
            }

            if ($subType === FormFieldType::Email) {
                $subRules[] = 'email';
                $subRules[] = 'max:255';
            } elseif ($subType === FormFieldType::Number) {
                $subRules[] = 'numeric';
            } elseif ($subType === FormFieldType::Url) {
                $subRules[] = 'url';
                $subRules[] = 'max:2000';
            } elseif ($subType === FormFieldType::Date || $subType === FormFieldType::Datetime) {
                $subRules[] = 'date';
            } elseif ($subType === FormFieldType::Checkbox) {
                $subRules[] = 'boolean';
            } else {
                $subRules[] = 'string';
                $subRules[] = 'max:10000';
            }

            if (is_numeric($sub['min_length'] ?? null) && (int) $sub['min_length'] > 0) {
                $subRules[] = 'min:' . (int) $sub['min_length'];
            }
            if (is_numeric($sub['max_length'] ?? null) && (int) $sub['max_length'] > 0) {
                $subRules[] = 'max:' . (int) $sub['max_length'];
            }

            $rules[$key] = array_values(array_unique($subRules));
        }

        return $rules;
    }

    /**
     * Flatten repeater rows for CSV export.
     *
     * @param  list<array<string, mixed>>  $rows
     */
    public static function flattenForCsv(array $rows, array $field): string
    {
        if ($rows === []) {
            return '';
        }

        $subfields = self::subfields($field);
        $labels = [];
        foreach ($subfields as $sub) {
            $labels[(string) $sub['name']] = (string) ($sub['label'] ?? $sub['name']);
        }

        $parts = [];
        $index = 0;
        foreach ($rows as $row) {
            if (! is_array($row)) {
                continue;
            }
            $index++;
            $cells = [];
            foreach ($labels as $name => $label) {
                $val = $row[$name] ?? '';
                if (is_bool($val)) {
                    $val = $val ? '1' : '0';
                }
                $cells[] = $label . '=' . (string) $val;
            }
            if ($cells !== []) {
                $parts[] = '#' . $index . ' ' . implode(', ', $cells);
            }
        }

        return implode(' | ', $parts);
    }
}
