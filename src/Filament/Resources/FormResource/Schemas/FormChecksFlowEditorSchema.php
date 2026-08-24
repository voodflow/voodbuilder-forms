<?php

declare(strict_types=1);

namespace Voodflow\Vforms\Filament\Resources\FormResource\Schemas;

use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Placeholder;
use Filament\Schemas\Components\Utilities\Get;
use Illuminate\Support\HtmlString;
use Voodflow\Vforms\Support\ChecksFlowCanvas;
use Voodflow\Vforms\Support\FormsLang;

/**
 * Experimental ReactFlow tab for checks (alongside {@see FormChecksEditorSchema}).
 */
final class FormChecksFlowEditorSchema
{
    /**
     * @return array<int, Hidden|Placeholder>
     */
    public static function components(): array
    {
        return [
            Hidden::make('schema.meta.checks_flow')
                ->default(fn (): array => ChecksFlowCanvas::empty())
                ->dehydrated(),
            Placeholder::make('checks_flow_canvas')
                ->hiddenLabel()
                ->content(function (Get $get, $livewire): HtmlString {
                    $schema = is_array($get('schema')) ? $get('schema') : [];
                    $fields = ChecksFlowCanvas::fieldSummaries($schema);
                    $canvas = ChecksFlowCanvas::fromSchema($schema);

                    $stateCanvas = $get('schema.meta.checks_flow');
                    if (is_array($stateCanvas) && (($stateCanvas['nodes'] ?? []) !== [] || ($canvas['nodes'] ?? []) === [])) {
                        $canvas = ChecksFlowCanvas::normalize($stateCanvas);
                    }

                    $livewireId = null;
                    if (is_object($livewire) && method_exists($livewire, 'getId')) {
                        $livewireId = (string) $livewire->getId();
                    }

                    return new HtmlString(view('vforms::filament.checks-flow', [
                        'fields' => $fields,
                        'canvas' => $canvas,
                        'livewireId' => $livewireId,
                        'i18n' => [
                            'badge' => FormsLang::get('checks_flow.badge', 'Experimental'),
                            'banner' => FormsLang::get(
                                'checks_flow.banner',
                                'Map of form rules: Trigger → If → Outcome. Fields stay in the Builder — no field nodes here.',
                            ),
                            'loading' => FormsLang::get('checks_flow.loading', 'Loading checks flow…'),
                            'add_trigger' => FormsLang::get('checks_flow.add_trigger', '+ Trigger'),
                            'add_if' => FormsLang::get('checks_flow.add_if', '+ If'),
                            'add_switch' => FormsLang::get('checks_flow.add_switch', '+ Switch'),
                            'add_outcome' => FormsLang::get('checks_flow.add_outcome', '+ Outcome'),
                            'relayout' => FormsLang::get('checks_flow.relayout', 'Auto-layout'),
                            'relayout_fields' => FormsLang::get('checks_flow.relayout', 'Auto-layout'),
                            'save_now' => FormsLang::get('checks_flow.save_now', 'Save canvas'),
                            'hint' => FormsLang::get(
                                'checks_flow.hint',
                                'Tip: Trigger → If → FALSE → Outcome syncs into schema.checks on form save. Prefer the Rules tab / field gates for day-to-day editing.',
                            ),
                        ],
                    ])->render());
                }),
        ];
    }
}
