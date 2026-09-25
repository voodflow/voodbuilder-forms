<?php

declare(strict_types=1);

namespace Voodflow\Vforms\Filament\Resources\FormResource\RelationManagers;

use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\HtmlString;
use Voodflow\Vforms\Models\Form;
use Voodflow\Vforms\Models\FormEmbedToken;
use Voodflow\Vforms\Support\EmbedOriginAllowlist;
use Voodflow\Vforms\Support\FormPublicUrls;
use Voodflow\Vforms\Support\FormsLang;

class EmbedTokensRelationManager extends RelationManager
{
    protected static string $relationship = 'embedTokens';

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return FormsLang::get('embed_tokens.title', 'Embed tokens');
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')
                ->label(FormsLang::get('embed_tokens.fields.name', 'Label'))
                ->required()
                ->maxLength(120)
                ->helperText(FormsLang::get('embed_tokens.fields.name_help', 'Internal name for analytics (e.g. Partner homepage).')),
            TextInput::make('allowed_origin')
                ->label(FormsLang::get('embed_tokens.fields.allowed_origin', 'Allowed origin'))
                ->required()
                ->placeholder('https://partner.example')
                ->helperText(FormsLang::get(
                    'embed_tokens.fields.allowed_origin_help',
                    'Exact parent origin (https://host[:port]). Without a matching token the embed page will not load.',
                ))
                ->dehydrateStateUsing(function (mixed $state): ?string {
                    return EmbedOriginAllowlist::normalize(is_string($state) ? $state : null);
                })
                ->rule(fn (): \Closure => function (string $attribute, mixed $value, \Closure $fail): void {
                    if (EmbedOriginAllowlist::normalize(is_string($value) ? $value : null) === null) {
                        $fail(FormsLang::get('embed_tokens.validation.origin', 'Enter a valid origin such as https://partner.example'));
                    }
                }),
            Toggle::make('enabled')
                ->label(FormsLang::get('embed_tokens.fields.enabled', 'Enabled'))
                ->default(true)
                ->inline(false),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->withCount('submissions'))
            ->columns([
                TextColumn::make('name')
                    ->label(FormsLang::get('embed_tokens.fields.name', 'Label'))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('allowed_origin')
                    ->label(FormsLang::get('embed_tokens.fields.allowed_origin', 'Allowed origin'))
                    ->copyable()
                    ->searchable(),
                TextColumn::make('token')
                    ->label(FormsLang::get('embed_tokens.fields.token', 'Token'))
                    ->copyable()
                    ->fontFamily('mono')
                    ->toggleable(),
                IconColumn::make('enabled')
                    ->label(FormsLang::get('embed_tokens.fields.enabled', 'Enabled'))
                    ->boolean(),
                TextColumn::make('uses_count')
                    ->label(FormsLang::get('embed_tokens.fields.uses_count', 'Uses'))
                    ->numeric()
                    ->sortable()
                    ->alignEnd(),
                TextColumn::make('submissions_count')
                    ->label(FormsLang::get('embed_tokens.fields.submissions_count', 'Submissions'))
                    ->numeric()
                    ->sortable()
                    ->alignEnd(),
                TextColumn::make('last_used_at')
                    ->label(FormsLang::get('embed_tokens.fields.last_used_at', 'Last used'))
                    ->dateTime()
                    ->placeholder('—')
                    ->sortable(),
                TextColumn::make('updated_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('name')
            ->headerActions([
                CreateAction::make()
                    ->mutateFormDataUsing(function (array $data): array {
                        $data['token'] = FormEmbedToken::generateToken();
                        $data['enabled'] = (bool) ($data['enabled'] ?? true);

                        return $data;
                    })
                    ->successNotification(null)
                    ->after(function (FormEmbedToken $record): void {
                        Notification::make()
                            ->success()
                            ->title(FormsLang::get('embed_tokens.created', 'Embed token created'))
                            ->body(FormsLang::get(
                                'embed_tokens.created_body',
                                'Copy the token into the partner iframe URL (?embed_token=…).',
                            ))
                            ->send();
                    }),
            ])
            ->recordActions([
                Action::make('snippet')
                    ->label(FormsLang::get('embed_tokens.actions.snippet', 'Snippet'))
                    ->icon('heroicon-o-code-bracket')
                    ->modalHeading(FormsLang::get('embed_tokens.actions.snippet', 'Snippet'))
                    ->modalContent(function (FormEmbedToken $record): HtmlString {
                        /** @var Form $form */
                        $form = $this->getOwnerRecord();
                        $embedUrl = FormPublicUrls::embed($form, $record);
                        $iframe = FormPublicUrls::iframeSnippet($form, $record);

                        return new HtmlString(
                            '<div class="space-y-3 text-sm">'
                            . '<p><span class="font-medium">URL</span><br><code class="break-all">' . e($embedUrl) . '</code></p>'
                            . '<pre class="whitespace-pre-wrap break-all rounded-lg bg-gray-50 p-3 text-xs dark:bg-gray-950">' . e($iframe) . '</pre>'
                            . '</div>'
                        );
                    })
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel(FormsLang::get('embed_tokens.actions.close', 'Close')),
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
