<?php

declare(strict_types=1);

namespace Voodflow\Vforms\Filament\Widgets;

use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Voodflow\Vforms\Models\Form;
use Voodflow\Vforms\Support\FormAnalytics;
use Voodflow\Vforms\Support\FormsLang;

/**
 * Official Filament TableWidget — analytics broken down by submission source.
 *
 * @see https://filamentphp.com/docs/5.x/widgets/overview#table-widgets
 */
class FormAnalyticsBySourceWidget extends TableWidget
{
    public ?Form $record = null;

    protected static bool $isLazy = false;

    protected int | string | array $columnSpan = 'full';

    protected static ?string $heading = null;

    protected function getTableHeading(): ?string
    {
        return FormsLang::get('overview.by_source', 'By source');
    }

    public function table(Table $table): Table
    {
        $showSpam = $this->record instanceof Form
            && $this->record->exists
            && (bool) ($this->record->settings()['honeypot'] ?? true);

        $columns = [
            TextColumn::make('label')
                ->label(FormsLang::get('overview.source', 'Source'))
                ->weight('medium'),
            TextColumn::make('views')
                ->label(FormsLang::get('overview.views', 'Views'))
                ->alignEnd()
                ->numeric(),
            TextColumn::make('starts')
                ->label(FormsLang::get('overview.starts', 'Starts'))
                ->alignEnd()
                ->numeric(),
            TextColumn::make('submissions')
                ->label(FormsLang::get('overview.submissions', 'Submissions'))
                ->alignEnd()
                ->numeric(),
        ];

        if ($showSpam) {
            $columns[] = TextColumn::make('spam')
                ->label(FormsLang::get('overview.spam', 'Spam attempts'))
                ->alignEnd()
                ->numeric();
        }

        $columns[] = TextColumn::make('completion')
            ->label(FormsLang::get('overview.completion_rate', 'Completion rate'))
            ->alignEnd();

        return $table
            ->heading($this->getTableHeading())
            ->paginated(false)
            ->records(fn (): array => $this->sourceRecords())
            ->columns($columns);
    }

    /**
     * @return list<array{id: string, label: string, views: int, starts: int, submissions: int, spam: int, completion: string}>
     */
    private function sourceRecords(): array
    {
        if (! $this->record instanceof Form || ! $this->record->exists) {
            return [];
        }

        $summary = FormAnalytics::summary($this->record);
        $rows = [];

        foreach ($summary['by_source'] as $key => $row) {
            $label = $key === '_unknown'
                ? FormsLang::get('overview.source_unknown', 'Unknown')
                : FormsLang::get('submission_source.' . $key, (string) $row['label']);

            $rows[] = [
                'id' => (string) $key,
                'label' => $label,
                'views' => (int) $row['views'],
                'starts' => (int) $row['starts'],
                'submissions' => (int) $row['submissions'],
                'spam' => (int) ($row['spam'] ?? 0),
                'completion' => $row['completion_rate'] !== null
                    ? number_format((float) $row['completion_rate'], 1) . '%'
                    : '—',
            ];
        }

        return $rows;
    }
}
