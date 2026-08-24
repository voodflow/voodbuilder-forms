<?php

declare(strict_types=1);

namespace Voodflow\Vforms\Filament\Resources\FormResource\Schemas;

use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Placeholder;
use Filament\Schemas\Components\Utilities\Get;
use Illuminate\Support\HtmlString;
use Voodflow\Vforms\Support\FormRuleAst;
use Voodflow\Vforms\Support\FormRulesStudio;

/**
 * Custom Tailwind IF→THEN→ELSE rules studio (no Filament nested form chrome).
 */
final class FormChecksEditorSchema
{
    /**
     * @return array<int, Hidden|Placeholder>
     */
    public static function components(): array
    {
        return [
            Hidden::make('schema.rules')
                ->default([])
                ->dehydrated()
                ->afterStateHydrated(function (Hidden $component, mixed $state): void {
                    $component->state(FormRuleAst::normalizeList(is_array($state) ? $state : []));
                })
                ->dehydrateStateUsing(fn (mixed $state): array => FormRuleAst::normalizeList(is_array($state) ? $state : [])),
            Placeholder::make('rules_studio')
                ->hiddenLabel()
                ->columnSpanFull()
                ->content(function (Get $get, $livewire): HtmlString {
                    $data = FormRulesStudio::viewData($get, $livewire);

                    return new HtmlString(
                        view('vforms::filament.rules-studio', $data)->render()
                    );
                }),
        ];
    }
}
