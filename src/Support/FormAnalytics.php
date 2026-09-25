<?php

declare(strict_types=1);

namespace Voodflow\Vforms\Support;

use Illuminate\Support\Carbon;
use Voodflow\Vforms\Enums\SubmissionSource;
use Voodflow\Vforms\Enums\SubmissionStatus;
use Voodflow\Vforms\Models\Form;
use Voodflow\Vforms\Models\FormEvent;
use Voodflow\Vforms\Models\FormSubmission;

/**
 * Aggregate form analytics for Filament Overview (totals + per-source + per-locale).
 *
 * Counts span the whole translation group so EN/IT versions share one funnel.
 */
final class FormAnalytics
{
    /**
     * @return array{
     *     views: int,
     *     starts: int,
     *     submissions: int,
     *     spam: int,
     *     honeypot_enabled: bool,
     *     completion_rate: ?float,
     *     avg_seconds: ?int,
     *     active: bool,
     *     starts_at: ?string,
     *     ends_at: ?string,
     *     max_submissions: ?int,
     *     submission_count: int,
     *     by_source: array<string, array{
     *         label: string,
     *         views: int,
     *         starts: int,
     *         submissions: int,
     *         spam: int,
     *         completion_rate: ?float
     *     }>,
     *     by_locale: array<string, array{
     *         locale: string,
     *         label: string,
     *         views: int,
     *         starts: int,
     *         submissions: int,
     *         spam: int,
     *         completion_rate: ?float
     *     }>
     * }
     */
    public static function summary(Form $form): array
    {
        $formIds = $form->translationGroupFormIds();
        $eventTotals = self::eventCountsBySource($formIds);
        $submissionTotals = self::submissionCountsBySource($formIds);
        $byLocale = self::breakdownByLocale($form);

        $views = array_sum($eventTotals['view']);
        $starts = array_sum($eventTotals['start']);
        $spam = array_sum($eventTotals['submit_spam']);
        $submissions = array_sum($submissionTotals);

        $availability = FormAvailability::for($form);
        $settings = $form->settings();

        return [
            'views' => $views,
            'starts' => $starts,
            'submissions' => $submissions,
            'spam' => $spam,
            'honeypot_enabled' => (bool) ($settings['honeypot'] ?? true),
            'completion_rate' => self::completionRate($views, $starts, $submissions),
            'avg_seconds' => self::averageCompletionSeconds($formIds),
            'active' => (bool) $form->enabled,
            'starts_at' => $availability['starts_at'],
            'ends_at' => $availability['ends_at'],
            'max_submissions' => $availability['max_submissions'],
            'submission_count' => $submissions,
            'by_source' => self::buildBreakdown($eventTotals, $submissionTotals),
            'by_locale' => $byLocale,
        ];
    }

    public static function formatDuration(?int $seconds): string
    {
        if ($seconds === null || $seconds < 0) {
            return '—';
        }

        $m = intdiv($seconds, 60);
        $s = $seconds % 60;

        if ($m <= 0) {
            return $s . 's';
        }

        return $m . 'm ' . $s . 's';
    }

    public static function completionRate(int $views, int $starts, int $submissions): ?float
    {
        // Prefer starts (first field focus) as denominator. Cap at 100% because
        // submissions can exceed starts (admin Fill, tracking gaps, legacy data).
        if ($starts > 0) {
            return round(min(100, ($submissions / $starts) * 100), 1);
        }

        if ($views > 0 && $submissions > 0) {
            return round(min(100, ($submissions / $views) * 100), 1);
        }

        return null;
    }

    /**
     * Compact "EN 3 · IT 1" style hint for Overview descriptions.
     *
     * @param  array<string, array{locale: string, label: string, views: int, starts: int, submissions: int, spam: int, completion_rate: ?float}>  $byLocale
     */
    public static function localeBreakdownHint(array $byLocale, string $metric): ?string
    {
        if (count($byLocale) <= 1) {
            return null;
        }

        $parts = [];
        foreach ($byLocale as $row) {
            $value = (int) ($row[$metric] ?? 0);
            $parts[] = strtoupper($row['locale']) . ' ' . $value;
        }

        return implode(' · ', $parts);
    }

    /**
     * Normalize event channel / submission source to a known key.
     */
    public static function normalizeSourceKey(mixed $raw): string
    {
        $value = is_string($raw) ? strtolower(trim($raw)) : '';
        if ($value === '') {
            return '_unknown';
        }

        return SubmissionSource::tryFrom($value)?->value ?? '_unknown';
    }

    private static function sourceLabel(SubmissionSource $source): string
    {
        return match ($source) {
            SubmissionSource::Voodbuilder => 'Page (Voodbuilder)',
            SubmissionSource::Site => 'Site route',
            SubmissionSource::Embed => 'External embed',
            SubmissionSource::Admin => 'Backend (admin)',
        };
    }

    /**
     * @param  array{view: array<string, int>, start: array<string, int>, submit_spam: array<string, int>}  $eventTotals
     * @param  array<string, int>  $submissionTotals
     * @return array<string, array{label: string, views: int, starts: int, submissions: int, spam: int, completion_rate: ?float}>
     */
    public static function buildBreakdown(array $eventTotals, array $submissionTotals): array
    {
        $out = [];
        $spamBySource = $eventTotals['submit_spam'] ?? [];

        foreach (SubmissionSource::cases() as $case) {
            $key = $case->value;
            $views = (int) ($eventTotals['view'][$key] ?? 0);
            $starts = (int) ($eventTotals['start'][$key] ?? 0);
            $subs = (int) ($submissionTotals[$key] ?? 0);
            $spam = (int) ($spamBySource[$key] ?? 0);

            $out[$key] = [
                'label' => self::sourceLabel($case),
                'views' => $views,
                'starts' => $starts,
                'submissions' => $subs,
                'spam' => $spam,
                'completion_rate' => self::completionRate($views, $starts, $subs),
            ];
        }

        $unknownViews = (int) ($eventTotals['view']['_unknown'] ?? 0);
        $unknownStarts = (int) ($eventTotals['start']['_unknown'] ?? 0);
        $unknownSubs = (int) ($submissionTotals['_unknown'] ?? 0);
        $unknownSpam = (int) ($spamBySource['_unknown'] ?? 0);

        if ($unknownViews > 0 || $unknownStarts > 0 || $unknownSubs > 0 || $unknownSpam > 0) {
            $out['_unknown'] = [
                'label' => 'Unknown',
                'views' => $unknownViews,
                'starts' => $unknownStarts,
                'submissions' => $unknownSubs,
                'spam' => $unknownSpam,
                'completion_rate' => self::completionRate($unknownViews, $unknownStarts, $unknownSubs),
            ];
        }

        return $out;
    }

    /**
     * @return array<string, array{locale: string, label: string, views: int, starts: int, submissions: int, spam: int, completion_rate: ?float}>
     */
    public static function breakdownByLocale(Form $form): array
    {
        $members = FormTranslationGroupDeletion::groupMembers($form);
        if ($members->count() <= 1) {
            return [];
        }

        $out = [];

        foreach ($members->sortBy('locale') as $member) {
            $ids = [(string) $member->getKey()];
            $events = self::eventCountsBySource($ids);
            $subsBySource = self::submissionCountsBySource($ids);
            $views = array_sum($events['view']);
            $starts = array_sum($events['start']);
            $spam = array_sum($events['submit_spam']);
            $subs = array_sum($subsBySource);
            $locale = (string) $member->locale;

            $out[$locale] = [
                'locale' => $locale,
                'label' => FormPublicLocale::options()[$locale] ?? strtoupper($locale),
                'views' => $views,
                'starts' => $starts,
                'submissions' => $subs,
                'spam' => $spam,
                'completion_rate' => self::completionRate($views, $starts, $subs),
            ];
        }

        return $out;
    }

    /**
     * @param  list<string>  $formIds
     * @return array{view: array<string, int>, start: array<string, int>, submit_spam: array<string, int>}
     */
    private static function eventCountsBySource(array $formIds): array
    {
        $out = [
            'view' => [],
            'start' => [],
            'submit_spam' => [],
        ];

        $rows = FormEvent::query()
            ->whereIn('form_id', $formIds)
            ->whereIn('event', ['view', 'start', 'submit_spam'])
            ->get(['event', 'channel', 'payload']);

        foreach ($rows as $row) {
            $event = (string) $row->event;
            if (! isset($out[$event])) {
                continue;
            }

            $raw = $row->channel;
            if (! is_string($raw) || $raw === '') {
                $payload = is_array($row->payload) ? $row->payload : [];
                $raw = $payload['source'] ?? null;
            }

            $key = self::normalizeSourceKey($raw);
            $out[$event][$key] = ($out[$event][$key] ?? 0) + 1;
        }

        return $out;
    }

    /**
     * @param  list<string>  $formIds
     * @return array<string, int>
     */
    private static function submissionCountsBySource(array $formIds): array
    {
        $out = [];

        $rows = FormSubmission::query()
            ->whereIn('form_id', $formIds)
            ->where('status', SubmissionStatus::Passed->value)
            ->get(['source']);

        foreach ($rows as $row) {
            $raw = $row->source instanceof SubmissionSource
                ? $row->source->value
                : $row->source;
            $key = self::normalizeSourceKey($raw);
            $out[$key] = ($out[$key] ?? 0) + 1;
        }

        return $out;
    }

    /**
     * @param  list<string>  $formIds
     */
    private static function averageCompletionSeconds(array $formIds): ?int
    {
        $rows = FormEvent::query()
            ->whereIn('form_id', $formIds)
            ->whereIn('event', ['start', 'submit_ok'])
            ->whereNotNull('payload')
            ->orderBy('created_at')
            ->get(['event', 'payload', 'created_at']);

        $startsBySession = [];
        $durations = [];

        foreach ($rows as $row) {
            $payload = is_array($row->payload) ? $row->payload : [];
            $session = isset($payload['session']) ? (string) $payload['session'] : null;
            if ($session === null || $session === '') {
                continue;
            }

            if ($row->event === 'start') {
                $startsBySession[$session] = $row->created_at instanceof Carbon
                    ? $row->created_at
                    : Carbon::parse((string) $row->created_at);

                continue;
            }

            if ($row->event === 'submit_ok' && isset($startsBySession[$session])) {
                $durations[] = max(0, $startsBySession[$session]->diffInSeconds($row->created_at));
                unset($startsBySession[$session]);
            }
        }

        if ($durations === []) {
            return null;
        }

        return (int) round(array_sum($durations) / count($durations));
    }
}
