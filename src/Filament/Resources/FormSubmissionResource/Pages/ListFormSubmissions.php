<?php

declare(strict_types=1);

namespace Voodflow\Vforms\Filament\Resources\FormSubmissionResource\Pages;

use Filament\Actions\Action;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Database\Eloquent\Builder;
use Voodflow\Vforms\Filament\Resources\FormSubmissionResource;
use Voodflow\Vforms\Models\FormSubmission;
use Voodflow\Vforms\Support\FormSubmissionCsvExporter;

class ListFormSubmissions extends ListRecords
{
    protected static string $resource = FormSubmissionResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('exportCsv')
                ->label(__('vforms::forms.actions.export_csv'))
                ->icon('heroicon-o-arrow-down-tray')
                ->action(function (): mixed {
                    /** @var Builder<FormSubmission> $query */
                    $query = $this->getFilteredTableQuery();

                    return app(FormSubmissionCsvExporter::class)->download(
                        $query,
                        'form-submissions-' . now()->format('Y-m-d-His') . '.csv',
                    );
                }),
        ];
    }
}
