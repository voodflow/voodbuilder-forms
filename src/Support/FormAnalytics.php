<?php

declare(strict_types=1);

namespace Voodflow\Vforms\Support;

use Illuminate\Support\Carbon;
use Voodflow\Vforms\Enums\SubmissionStatus;
use Voodflow\Vforms\Models\Form;
use Voodflow\Vforms\Models\FormEvent;
use Voodflow\Vforms\Models\FormSubmission;

/**
 * Aggregate form analytics for Filament Overview.
 */
final class FormAnalytics
{
    /**
     * @return array{
     *     views: int,
     *     starts: int,
     *     submissions: int,
     *     completion_rate: ?float,
     *     avg_seconds: ?int,
     *     active: bool,
     *     starts_at: ?string,
     *     ends_at: ?string,
     *     max_submissions: ?int,
     *     submission_count: int
     * }
     */
    public static function summary(Form $form): array
    {
        $views = self::eventCount($form, 'view');
        $starts = self::eventCount($form, 'start');
        $submissions = FormSubmission::query()
            ->where('form_id', $form->getKey())
            ->where('status', SubmissionStatus::Passed->value)
            ->count();

        $completionRate = null;
        if ($starts > 0) {
            $completionRate = round(($submissions / $starts) * 100, 1);
        } elseif ($views > 0 && $submissions > 0) {
            $completionRate = round(($submissions / $views) * 100, 1);
        }

        $availability = FormAvailability::for($form);

        return [
            'views' => $views,
            'starts' => $starts,
            'submissions' => $submissions,
            'completion_rate' => $completionRate,
            'avg_seconds' => self::averageCompletionSeconds($form),
            'active' => (bool) $form->enabled,
            'starts_at' => $availability['starts_at'],
            'ends_at' => $availability['ends_at'],
            'max_submissions' => $availability['max_submissions'],
            'submission_count' => $submissions,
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
            return $s.'s';
        }

        return $m.'m '.$s.'s';
    }

    private static function eventCount(Form $form, string $event): int
    {
        return FormEvent::query()
            ->where('form_id', $form->getKey())
            ->where('event', $event)
            ->count();
    }

    private static function averageCompletionSeconds(Form $form): ?int
    {
        $rows = FormEvent::query()
            ->where('form_id', $form->getKey())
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
