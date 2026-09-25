<?php

declare(strict_types=1);

namespace Voodflow\Vforms\Support;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Voodflow\Vforms\Models\FormSubmission;

/**
 * CSV export of form submissions: field names become columns.
 */
final class FormSubmissionCsvExporter
{
    /**
     * @param  Builder<FormSubmission>  $query
     * @param  list<array<string, mixed>>  $schemaFields  Optional form fields for repeater CSV flattening
     */
    public function download(Builder $query, string $filename = 'form-submissions.csv', array $schemaFields = []): StreamedResponse
    {
        $query = (clone $query)->with(['form', 'embedToken'])->orderBy('created_at');

        $repeaterFields = [];
        foreach ($schemaFields as $field) {
            if (! is_array($field) || (string) ($field['type'] ?? '') !== 'repeater') {
                continue;
            }
            $name = (string) ($field['name'] ?? '');
            if ($name !== '') {
                $repeaterFields[$name] = $field;
            }
        }

        /** @var Collection<int, FormSubmission> $rows */
        $rows = $query->get();

        $fieldColumns = [];
        foreach ($rows as $row) {
            $payload = is_array($row->payload) ? $row->payload : [];
            foreach (array_keys($payload) as $key) {
                if (! is_string($key) || $key === '' || str_starts_with($key, '_')) {
                    continue;
                }
                $fieldColumns[$key] = $key;
            }
        }
        ksort($fieldColumns);
        $fieldColumns = array_values($fieldColumns);

        $headers = array_merge([
            'id',
            'submission_number',
            'form',
            'status',
            'source',
            'embed_token',
            'embed_origin',
            'page_path',
            'locale',
            'created_at',
        ], $fieldColumns);

        return response()->streamDownload(function () use ($rows, $headers, $fieldColumns, $repeaterFields): void {
            $out = fopen('php://output', 'w');
            if ($out === false) {
                return;
            }

            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, $headers);

            foreach ($rows as $row) {
                $payload = is_array($row->payload) ? $row->payload : [];
                $line = [
                    (string) $row->getKey(),
                    (string) ($row->submission_number ?? ''),
                    (string) ($row->form?->name ?? ''),
                    (string) ($row->status?->value ?? $row->status ?? ''),
                    (string) ($row->source?->value ?? $row->source ?? ''),
                    (string) ($row->embedToken?->name ?? ''),
                    (string) ($row->embed_origin ?? ''),
                    (string) ($row->page_path ?? ''),
                    (string) ($row->locale ?? ''),
                    optional($row->created_at)?->toIso8601String() ?? '',
                ];

                foreach ($fieldColumns as $field) {
                    $line[] = $this->stringify($payload[$field] ?? null, $repeaterFields[$field] ?? null);
                }

                fputcsv($out, $line);
            }

            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * @param  array<string, mixed>|null  $repeaterField
     */
    private function stringify(mixed $value, ?array $repeaterField = null): string
    {
        if ($value === null) {
            return '';
        }

        if (is_bool($value)) {
            return $value ? '1' : '0';
        }

        if (is_scalar($value)) {
            return (string) $value;
        }

        if (is_array($value)) {
            if ($repeaterField !== null && array_is_list($value)) {
                return RepeaterFieldSupport::flattenForCsv($value, $repeaterField);
            }

            if (array_is_list($value) && $value !== [] && is_array($value[0] ?? null)) {
                $parts = [];
                $i = 0;
                foreach ($value as $row) {
                    if (! is_array($row)) {
                        continue;
                    }
                    $i++;
                    $cells = [];
                    foreach ($row as $k => $v) {
                        if (! is_string($k)) {
                            continue;
                        }
                        if (is_bool($v)) {
                            $v = $v ? '1' : '0';
                        }
                        $cells[] = $k . '=' . (string) $v;
                    }
                    if ($cells !== []) {
                        $parts[] = '#' . $i . ' ' . implode(', ', $cells);
                    }
                }

                return implode(' | ', $parts);
            }

            if (array_is_list($value) && $value === array_filter($value, static fn ($v): bool => is_scalar($v) || $v === null)) {
                return implode(', ', array_map(static fn ($v): string => (string) $v, $value));
            }

            return (string) (json_encode($value, JSON_UNESCAPED_UNICODE) ?: '');
        }

        return '';
    }
}
