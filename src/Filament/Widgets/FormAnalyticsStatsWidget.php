<?php

declare(strict_types=1);

namespace Voodflow\Vforms\Filament\Widgets;

use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Voodflow\Vforms\Models\Form;
use Voodflow\Vforms\Support\FormAnalytics;
use Voodflow\Vforms\Support\FormsLang;

/**
 * Official Filament StatsOverview for form analytics totals.
 *
 * @see https://filamentphp.com/docs/5.x/widgets/stats-overview
 */
class FormAnalyticsStatsWidget extends StatsOverviewWidget
{
    public ?Form $record = null;

    protected ?string $pollingInterval = null;

    protected static bool $isLazy = false;

    protected int | string | array $columnSpan = 'full';

    protected function getHeading(): ?string
    {
        return FormsLang::get('overview.analytics', 'Analytics');
    }

    protected function getColumns(): int
    {
        if ($this->record instanceof Form && $this->record->exists) {
            $honeypot = (bool) ($this->record->settings()['honeypot'] ?? true);
            if ($honeypot) {
                return 6;
            }
        }

        return 5;
    }

    protected function getStats(): array
    {
        if (! $this->record instanceof Form || ! $this->record->exists) {
            return [
                Stat::make(FormsLang::get('overview.views', 'Views'), '—'),
                Stat::make(FormsLang::get('overview.starts', 'Starts'), '—'),
                Stat::make(FormsLang::get('overview.submissions', 'Submissions'), '—'),
                Stat::make(FormsLang::get('overview.completion_rate', 'Completion rate'), '—'),
                Stat::make(FormsLang::get('overview.avg_time', 'Avg. time to complete'), '—'),
            ];
        }

        $summary = FormAnalytics::summary($this->record);
        $byLocale = $summary['by_locale'] ?? [];
        $completion = $summary['completion_rate'] !== null
            ? number_format($summary['completion_rate'], 1) . '%'
            : '—';

        $completionColor = match (true) {
            $summary['completion_rate'] === null => 'gray',
            $summary['completion_rate'] >= 50 => 'success',
            $summary['completion_rate'] >= 25 => 'warning',
            default => 'danger',
        };

        $viewsHelp = FormsLang::get('overview.stat_views_help', 'Form mounts / page opens');
        $startsHelp = FormsLang::get('overview.stat_starts_help', 'First focus on a field');
        $subsHelp = FormsLang::get('overview.stat_submissions_help', 'Passed submissions');
        $completionHelp = FormsLang::get('overview.stat_completion_help', 'Passed submits ÷ starts (max 100%)');

        if ($viewsLocale = FormAnalytics::localeBreakdownHint($byLocale, 'views')) {
            $viewsHelp .= ' · ' . $viewsLocale;
        }
        if ($startsLocale = FormAnalytics::localeBreakdownHint($byLocale, 'starts')) {
            $startsHelp .= ' · ' . $startsLocale;
        }
        if ($subsLocale = FormAnalytics::localeBreakdownHint($byLocale, 'submissions')) {
            $subsHelp .= ' · ' . $subsLocale;
        }

        $stats = [
            Stat::make(FormsLang::get('overview.views', 'Views'), (string) $summary['views'])
                ->description($viewsHelp)
                ->icon('heroicon-o-eye')
                ->color('gray'),
            Stat::make(FormsLang::get('overview.starts', 'Starts'), (string) $summary['starts'])
                ->description($startsHelp)
                ->icon('heroicon-o-play')
                ->color('info'),
            Stat::make(FormsLang::get('overview.submissions', 'Submissions'), (string) $summary['submissions'])
                ->description($subsHelp)
                ->icon('heroicon-o-check-circle')
                ->color('success'),
            Stat::make(FormsLang::get('overview.completion_rate', 'Completion rate'), $completion)
                ->description($completionHelp)
                ->icon('heroicon-o-chart-bar')
                ->color($completionColor),
            Stat::make(
                FormsLang::get('overview.avg_time', 'Avg. time to complete'),
                FormAnalytics::formatDuration($summary['avg_seconds']),
            )
                ->description(FormsLang::get('overview.stat_avg_help', 'Same session: first focus → submit OK'))
                ->icon('heroicon-o-clock')
                ->color('warning'),
        ];

        if ($summary['honeypot_enabled']) {
            $spamColor = $summary['spam'] > 0 ? 'danger' : 'gray';
            $spamHelp = FormsLang::get('overview.stat_spam_help', 'Honeypot traps (fake success, not stored)');
            if ($spamLocale = FormAnalytics::localeBreakdownHint($byLocale, 'spam')) {
                $spamHelp .= ' · ' . $spamLocale;
            }
            $stats[] = Stat::make(FormsLang::get('overview.spam', 'Spam attempts'), (string) $summary['spam'])
                ->description($spamHelp)
                ->icon('heroicon-o-shield-exclamation')
                ->color($spamColor);
        }

        return $stats;
    }
}
