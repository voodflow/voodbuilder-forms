<?php

declare(strict_types=1);

namespace Voodflow\Vforms\Support;

/**
 * Partitions runtime validation / verify messages into field-adjacent vs form-summary.
 *
 * Field errors must render next to their control only. The bottom form message
 * is reserved for generic / non-field errors so the same copy is never shown twice.
 */
final class FormRuntimeErrors
{
    /**
     * @param  array<string, list<string>|string>  $errors
     * @param  list<string>  $fieldNames
     * @return array{field_errors: array<string, list<string>>, form_errors: list<string>}
     */
    public static function partition(array $errors, array $fieldNames): array
    {
        $fieldSet = array_fill_keys($fieldNames, true);
        $fieldErrors = [];
        $formErrors = [];

        foreach ($errors as $key => $messages) {
            $list = is_array($messages)
                ? array_values(array_map(static fn (mixed $m): string => (string) $m, $messages))
                : [(string) $messages];
            $list = array_values(array_filter($list, static fn (string $m): bool => $m !== ''));
            if ($list === []) {
                continue;
            }

            $base = explode('.', (string) $key, 2)[0];
            $isFormLevel = $base === ''
                || $base === '_'
                || $base === 'form'
                || ! isset($fieldSet[$base]);

            if ($isFormLevel) {
                foreach ($list as $message) {
                    $formErrors[] = $message;
                }

                continue;
            }

            $fieldErrors[$base] = array_values(array_unique(array_merge($fieldErrors[$base] ?? [], $list)));
        }

        return [
            'field_errors' => $fieldErrors,
            'form_errors' => array_values(array_unique($formErrors)),
        ];
    }

    /**
     * Compose verify responses: field failures stay on the field; form summary stays empty.
     *
     * @param  array<string, mixed>  $field
     * @param  array{passed?: bool, blocked?: bool, warnings?: list<mixed>, log?: list<array<string, mixed>>}  $checkResult
     * @return array{
     *     message: string,
     *     field_errors: array<string, list<string>>,
     *     form_errors: list<string>
     * }
     */
    public static function forVerify(array $field, string $fieldName, bool $found, array $checkResult): array
    {
        $blocked = (bool) ($checkResult['blocked'] ?? false);
        $ok = $found && ! $blocked;

        if ($ok) {
            return [
                'message' => (string) ($field['verify_success_message'] ?? 'Verified.'),
                'field_errors' => [],
                'form_errors' => [],
            ];
        }

        if (! $found) {
            $message = (string) ($field['verify_error_message'] ?? 'Could not verify this value.');

            return [
                'message' => $message,
                'field_errors' => [$fieldName => [$message]],
                // Never mirror the field "not found" copy into the form summary.
                'form_errors' => [],
            ];
        }

        $message = self::firstFailedCheckMessage($checkResult['log'] ?? [])
            ?? (string) ($field['verify_error_message'] ?? 'Blocked.');

        return [
            'message' => $message,
            'field_errors' => [$fieldName => [$message]],
            'form_errors' => [],
        ];
    }

    /**
     * Bottom summary text: form-level errors only (never a replay of field errors).
     *
     * @param  array<string, list<string>>  $fieldErrors
     * @param  list<string>  $formErrors
     */
    public static function summaryMessage(array $fieldErrors, array $formErrors, ?string $fallback = null): string
    {
        if ($formErrors !== []) {
            return implode(' ', $formErrors);
        }

        if ($fieldErrors !== []) {
            return '';
        }

        return $fallback ?? '';
    }

    /**
     * @param  list<array<string, mixed>>  $log
     */
    public static function firstFailedCheckMessage(array $log): ?string
    {
        foreach ($log as $row) {
            if (! is_array($row) || ($row['passed'] ?? false)) {
                continue;
            }
            if (filled($row['message'] ?? null)) {
                return (string) $row['message'];
            }
        }

        return null;
    }
}
