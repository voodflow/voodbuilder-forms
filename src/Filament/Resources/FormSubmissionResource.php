<?php

declare(strict_types=1);

namespace Voodflow\Vforms\Filament\Resources;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\ViewAction;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\HtmlString;
use Voodflow\Vforms\Enums\SubmissionSource;
use Voodflow\Vforms\Enums\SubmissionStatus;
use Voodflow\Vforms\Filament\Resources\FormSubmissionResource\Pages\ListFormSubmissions;
use Voodflow\Vforms\Filament\Resources\FormSubmissionResource\Pages\ViewFormSubmission;
use Voodflow\Vforms\Models\FormSubmission;
use Voodflow\Vforms\Support\FormsLang;
use Voodflow\Vforms\Support\FormsNavigation;
use Voodflow\Vforms\Support\FormSubmissionPresenter;

class FormSubmissionResource extends Resource
{
    protected static ?string $model = FormSubmission::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-inbox-stack';

    protected static ?int $navigationSort = 7;

    protected static ?string $slug = 'vforms/submissions';

    public static function getNavigationGroup(): ?string
    {
        return FormsNavigation::group();
    }

    public static function getNavigationLabel(): string
    {
        return __('vforms::forms.navigation.submissions');
    }

    public static function getModelLabel(): string
    {
        return __('vforms::forms.model.submission');
    }

    public static function getPluralModelLabel(): string
    {
        return __('vforms::forms.model.submissions');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([]);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            Section::make(FormsLang::get('submissions.meta', 'Submission'))
                ->schema([
                    TextEntry::make('form.name')->label(FormsLang::get('fields.form', 'Form')),
                    TextEntry::make('status')->badge(),
                    TextEntry::make('source')
                        ->label(FormsLang::get('fields.source', 'Source'))
                        ->formatStateUsing(fn (?SubmissionSource $state): string => $state?->label() ?? '—')
                        ->badge(),
                    TextEntry::make('user.name')
                        ->label(FormsLang::get('fields.submitted_by', 'Submitted by'))
                        ->placeholder(FormsLang::get('submissions.anonymous', 'Anonymous')),
                    TextEntry::make('created_at')
                        ->label(FormsLang::get('fields.submitted_at', 'Submitted at'))
                        ->dateTime(),
                    TextEntry::make('page_path')
                        ->placeholder('—')
                        ->toggleable(),
                    TextEntry::make('locale')->placeholder('—'),
                    TextEntry::make('embedToken.token')
                        ->label(FormsLang::get('fields.embed_token', 'Embed token'))
                        ->formatStateUsing(fn (?string $state, FormSubmission $record): string => $record->embedToken?->maskedToken() ?: '—')
                        ->placeholder('—')
                        ->fontFamily('mono')
                        ->visible(fn (?FormSubmission $record): bool => filled($record?->embed_token_id)),
                    TextEntry::make('embed_origin')
                        ->label(FormsLang::get('fields.embed_url', 'Embed URL'))
                        ->placeholder('—')
                        ->visible(fn (?FormSubmission $record): bool => filled($record?->embed_origin)),
                ])
                ->columns(2),
            Section::make(FormsLang::get('submissions.answers', 'Answers'))
                ->schema([
                    TextEntry::make('answers_view')
                        ->hiddenLabel()
                        ->state(fn (FormSubmission $record): HtmlString => new HtmlString(
                            view('vforms::filament.submission-answers', [
                                'sections' => FormSubmissionPresenter::sections($record),
                            ])->render()
                        ))
                        ->html()
                        ->columnSpanFull(),
                ]),
            Section::make(FormsLang::get('submissions.technical', 'Technical details'))
                ->collapsed()
                ->schema([
                    TextEntry::make('payload')
                        ->formatStateUsing(fn ($state): string => json_encode($state, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) ?: '')
                        ->columnSpanFull(),
                    TextEntry::make('resolved')
                        ->formatStateUsing(fn ($state): string => json_encode($state, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) ?: '')
                        ->columnSpanFull(),
                    TextEntry::make('check_log')
                        ->formatStateUsing(fn ($state): string => json_encode($state, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) ?: '')
                        ->columnSpanFull(),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('form.name')->searchable()->sortable(),
                TextColumn::make('status')->badge(),
                TextColumn::make('source')
                    ->label(FormsLang::get('fields.source', 'Source'))
                    ->formatStateUsing(fn (?SubmissionSource $state): string => $state?->label() ?? '—')
                    ->badge()
                    ->sortable(),
                TextColumn::make('embedToken.token')
                    ->label(FormsLang::get('fields.embed_token', 'Embed token'))
                    ->formatStateUsing(fn (?string $state, FormSubmission $record): string => $record->embedToken?->maskedToken() ?: '—')
                    ->placeholder('—')
                    ->fontFamily('mono')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('embed_origin')
                    ->label(FormsLang::get('fields.embed_url', 'Embed URL'))
                    ->placeholder('—')
                    ->searchable()
                    ->toggleable(),
                TextColumn::make('user.name')
                    ->label(FormsLang::get('fields.submitted_by', 'Submitted by'))
                    ->placeholder(FormsLang::get('submissions.anonymous', 'Anonymous'))
                    ->toggleable()
                    ->searchable(),
                TextColumn::make('page_path')->toggleable(),
                TextColumn::make('locale')->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('created_at')
                    ->label(FormsLang::get('fields.submitted_at', 'Submitted at'))
                    ->dateTime()
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('form_id')
                    ->label(FormsLang::get('fields.form', 'Form'))
                    ->relationship('form', 'name')
                    ->searchable()
                    ->preload(),
                SelectFilter::make('status')->options(SubmissionStatus::options()),
                SelectFilter::make('source')
                    ->label(FormsLang::get('fields.source', 'Source'))
                    ->options(SubmissionSource::labeledOptions()),
                SelectFilter::make('embed_origin')
                    ->label(FormsLang::get('fields.embed_url', 'Embed URL'))
                    ->options(fn (): array => FormSubmission::query()
                        ->whereNotNull('embed_origin')
                        ->where('embed_origin', '!=', '')
                        ->distinct()
                        ->orderBy('embed_origin')
                        ->pluck('embed_origin', 'embed_origin')
                        ->all())
                    ->searchable(),
            ])
            ->recordActions([
                ViewAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('created_at', 'desc');
    }

    public static function getPages(): array
    {
        return [
            'index' => ListFormSubmissions::route('/'),
            'view' => ViewFormSubmission::route('/{record}'),
        ];
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with(['form', 'embedToken', 'user']);
    }
}
