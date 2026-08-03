<?php

declare(strict_types=1);

namespace Voodflow\Vforms\Support;

use Illuminate\Support\Carbon;
use Illuminate\Support\HtmlString;
use Voodflow\Vforms\Models\Form;

/**
 * Studio-style overview HTML for the Filament form editor (not a 1:1 clone).
 */
final class FormStudioOverview
{
    public static function render(?Form $form): HtmlString
    {
        if (! $form instanceof Form || ! $form->exists) {
            return new HtmlString(
                '<p class="text-sm text-gray-500 dark:text-gray-400">'
                .e(FormsLang::get('overview.save_first', 'Save the form once to unlock the studio overview and live analytics.'))
                .'</p>'
            );
        }

        $summary = FormAnalytics::summary($form);
        $viewUrl = e(FormPublicUrls::view($form));

        $activeBadge = $summary['active']
            ? '<span class="inline-flex items-center gap-1 rounded-full bg-emerald-500/15 px-2.5 py-1 text-xs font-medium text-emerald-600 dark:text-emerald-400">'
                .'<span class="size-1.5 rounded-full bg-emerald-500"></span>'
                .e(FormsLang::get('overview.active', 'Active'))
                .'</span>'
            : '<span class="inline-flex items-center gap-1 rounded-full bg-rose-500/15 px-2.5 py-1 text-xs font-medium text-rose-600 dark:text-rose-400">'
                .e(FormsLang::get('overview.inactive', 'Inactive'))
                .'</span>';

        $completion = $summary['completion_rate'] !== null
            ? e(number_format($summary['completion_rate'], 1).'%')
            : '—';
        $avg = e(FormAnalytics::formatDuration($summary['avg_seconds']));

        $startsAt = $summary['starts_at']
            ? e(Carbon::parse($summary['starts_at'])->toDayDateTimeString())
            : e(FormsLang::get('overview.no_start', 'No start date'));
        $endsAt = $summary['ends_at']
            ? e(Carbon::parse($summary['ends_at'])->toDayDateTimeString())
            : e(FormsLang::get('overview.no_end', 'No end date'));

        $parts = [];
        $parts[] = '<div class="space-y-6">';
        $parts[] = '<div class="grid gap-4 lg:grid-cols-2">';

        $parts[] = '<div class="rounded-2xl border border-gray-200/80 bg-gradient-to-br from-white to-gray-50 p-5 dark:border-white/10 dark:from-gray-900 dark:to-gray-950">';
        $parts[] = '<div class="mb-4 flex items-center justify-between gap-3">';
        $parts[] = '<h3 class="text-sm font-semibold tracking-wide text-gray-900 dark:text-white">'.e(FormsLang::get('overview.details', 'Details')).'</h3>';
        $parts[] = $activeBadge;
        $parts[] = '</div>';
        $parts[] = '<dl class="grid grid-cols-2 gap-4 text-sm">';
        $parts[] = '<div><dt class="text-gray-500 dark:text-gray-400">'.e(FormsLang::get('overview.starts_at', 'Starts at')).'</dt>';
        $parts[] = '<dd class="mt-1 font-medium text-gray-900 dark:text-gray-100">'.$startsAt.'</dd></div>';
        $parts[] = '<div><dt class="text-gray-500 dark:text-gray-400">'.e(FormsLang::get('overview.ends_at', 'Ends at')).'</dt>';
        $parts[] = '<dd class="mt-1 font-medium text-gray-900 dark:text-gray-100">'.$endsAt.'</dd></div>';
        $parts[] = '<div class="col-span-2"><dt class="text-gray-500 dark:text-gray-400">'.e(FormsLang::get('fields.form_url', 'Form URL')).'</dt>';
        $parts[] = '<dd class="mt-1 break-all font-mono text-xs text-primary-600 dark:text-primary-400"><a href="'.$viewUrl.'" target="_blank" rel="noopener noreferrer">'.$viewUrl.'</a></dd></div>';
        $parts[] = '</dl></div>';

        $parts[] = '<div class="rounded-2xl border border-gray-200/80 bg-gradient-to-br from-primary-500/5 via-white to-violet-500/5 p-5 dark:border-white/10 dark:from-primary-500/10 dark:via-gray-900 dark:to-violet-500/10">';
        $parts[] = '<h3 class="mb-4 text-sm font-semibold tracking-wide text-gray-900 dark:text-white">'.e(FormsLang::get('overview.analytics', 'Analytics')).'</h3>';
        $parts[] = '<div class="grid grid-cols-3 gap-3 text-center">';
        $parts[] = self::metricCard((string) $summary['views'], FormsLang::get('overview.views', 'Views'));
        $parts[] = self::metricCard((string) $summary['starts'], FormsLang::get('overview.starts', 'Starts'));
        $parts[] = self::metricCard((string) $summary['submissions'], FormsLang::get('overview.submissions', 'Submissions'));
        $parts[] = '</div>';
        $parts[] = '<div class="mt-4 grid grid-cols-2 gap-3 text-sm">';
        $parts[] = '<div class="rounded-xl border border-emerald-500/20 bg-emerald-500/5 px-3 py-2"><div class="text-xs text-gray-500 dark:text-gray-400">'.e(FormsLang::get('overview.completion_rate', 'Completion rate')).'</div><div class="mt-0.5 text-lg font-semibold text-emerald-600 dark:text-emerald-400">'.$completion.'</div></div>';
        $parts[] = '<div class="rounded-xl border border-primary-500/20 bg-primary-500/5 px-3 py-2"><div class="text-xs text-gray-500 dark:text-gray-400">'.e(FormsLang::get('overview.avg_time', 'Avg. time to complete')).'</div><div class="mt-0.5 text-lg font-semibold text-primary-600 dark:text-primary-400">'.$avg.'</div></div>';
        $parts[] = '</div></div></div>';

        $parts[] = '<div class="rounded-2xl border border-dashed border-gray-300/80 p-5 dark:border-white/15">';
        $parts[] = '<h3 class="mb-3 text-sm font-semibold tracking-wide text-gray-900 dark:text-white">'.e(FormsLang::get('overview.structure', 'Structure map')).'</h3>';
        $parts[] = '<p class="mb-4 text-xs text-gray-500 dark:text-gray-400">'.e(FormsLang::get('overview.structure_help', 'A live blueprint of steps and fields — edit on the Fields / Steps tabs.')).'</p>';
        $parts[] = self::structureMap($form);
        $parts[] = '</div></div>';

        return new HtmlString(implode('', $parts));
    }

    private static function metricCard(string $value, string $label): string
    {
        return '<div class="rounded-xl bg-white/70 p-3 dark:bg-black/20">'
            .'<div class="text-2xl font-semibold tabular-nums text-gray-900 dark:text-white">'.e($value).'</div>'
            .'<div class="mt-1 text-xs text-gray-500 dark:text-gray-400">'.e($label).'</div>'
            .'</div>';
    }

    private static function structureMap(Form $form): string
    {
        $steps = collect($form->normalizedSchema()['steps'] ?? [])
            ->filter(fn (mixed $s): bool => is_array($s) && filled($s['id'] ?? null))
            ->mapWithKeys(fn (array $s): array => [(string) $s['id'] => (string) ($s['label'] ?? $s['id'])])
            ->all();

        $buckets = [];
        foreach (array_keys($steps) as $stepId) {
            $buckets[$stepId] = [];
        }
        $ungrouped = [];

        foreach ($form->fields() as $field) {
            if (! is_array($field) || empty($field['name'])) {
                continue;
            }
            $label = (string) ($field['label'] ?? $field['name']);
            $required = (bool) ($field['required'] ?? false);
            $chip = '<span class="inline-flex items-center gap-1 rounded-lg bg-gray-100 px-2 py-1 text-xs text-gray-800 dark:bg-white/10 dark:text-gray-100">'
                .e($label)
                .($required ? ' <span class="text-rose-500">*</span>' : '')
                .'</span>';
            $step = isset($field['step']) && filled($field['step']) ? (string) $field['step'] : null;
            if ($step !== null && isset($buckets[$step])) {
                $buckets[$step][] = $chip;
            } else {
                $ungrouped[] = $chip;
            }
        }

        if ($buckets === [] && $ungrouped === []) {
            return '<p class="text-sm text-gray-500">'.e(FormsLang::get('overview.no_fields', 'No fields yet — add some on the Fields tab.')).'</p>';
        }

        $cols = '';
        if ($ungrouped !== []) {
            $cols .= '<div class="min-w-[12rem] flex-1 rounded-xl bg-gray-50 p-3 dark:bg-white/5">'
                .'<div class="mb-2 text-xs font-semibold uppercase tracking-wider text-gray-500">'.e(FormsLang::get('overview.main', 'Main')).'</div>'
                .'<div class="flex flex-wrap gap-2">'.implode('', $ungrouped).'</div>'
                .'</div>';
        }

        foreach ($buckets as $stepId => $chips) {
            $cols .= '<div class="min-w-[12rem] flex-1 rounded-xl bg-gray-50 p-3 dark:bg-white/5">'
                .'<div class="mb-2 text-xs font-semibold uppercase tracking-wider text-primary-600 dark:text-primary-400">'.e($steps[$stepId] ?? $stepId).'</div>'
                .'<div class="flex flex-wrap gap-2">'.($chips === [] ? '<span class="text-xs text-gray-400">—</span>' : implode('', $chips)).'</div>'
                .'</div>';
        }

        return '<div class="flex flex-wrap gap-3">'.$cols.'</div>';
    }
}
