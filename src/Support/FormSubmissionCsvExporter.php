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
     */
    public function download(Builder $query, string $filename = 'form-submissions.csv'): StreamedResponse
    {
        $query = (clone $query)->with(['form', 'embedToken'])->orderBy('created_at');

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

        return response()->streamDownload(function () use ($rows, $headers, $fieldColumns): void {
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
                    $line[] = $this->stringify($payload[$field] ?? null);
                }

                fputcsv($out, $line);
            }

            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    private function stringify(mixed $value): string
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
            if (array_is_list($value) && $value === array_filter($value, static fn ($v): bool => is_scalar($v) || $v === null)) {
                return implode(', ', array_map(static fn ($v): string => (string) $v, $value));
            }

            return (string) (json_encode($value, JSON_UNESCAPED_UNICODE) ?: '');
        }

        return '';
    }
}
