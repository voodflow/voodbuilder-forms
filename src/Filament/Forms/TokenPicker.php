<?php

declare(strict_types=1);

namespace Voodflow\Vforms\Filament\Forms;

use Closure;
use Filament\Actions\Action;
use Filament\Forms\Components\Contracts\HasAffixes;
use Filament\Forms\Components\Field;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Html;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Support\Enums\Width;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\HtmlString;
use Voodflow\Vforms\Filament\Resources\FormResource;
use Voodflow\Vforms\Support\CheckTokenSuggestions;
use Voodflow\Vforms\Support\FormsLang;

/**
 * Reusable tag picker for Filament text fields.
 *
 * Icon toggles a panel above the field with grouped, searchable {{…}} tags.
 * Click a tag to copy it (paste into the field).
 */
final class TokenPicker
{
    /**
     * Extra options useful in comparison_list row / cell templates.
     *
     * @return array<string, string>
     */
    public static function comparisonExtras(): array
    {
        return [
            '{{item.label}}' => FormsLang::get('tokens.item_label', 'Item · label'),
            '{{item.value}}' => FormsLang::get('tokens.item_value', 'Item · value'),
            '{{left}}' => FormsLang::get('tokens.left', 'Comparison · left'),
            '{{right}}' => FormsLang::get('tokens.right', 'Comparison · right'),
        ];
    }

    /**
     * Toggle action (Alpine) — opens/closes the copy panel on the host field.
     */
    public static function action(
        string $name = 'insert_token',
        ?Closure $options = null,
        array $extraOptions = [],
    ): Action {
        unset($options, $extraOptions);

        return Action::make($name)
            ->label(FormsLang::get('tokens.picker_label', 'Tags'))
            ->icon(Heroicon::OutlinedTag)
            ->iconButton()
            ->color('gray')
            ->tooltip(FormsLang::get('tokens.picker_tooltip', 'Show tags to copy'))
            ->alpineClickHandler('vformsTokOpen = !vformsTokOpen');
    }

    /**
     * Attach the picker to a field (suffix icon on TextInput, hint icon elsewhere).
     *
     * @param  (Closure(Get): array<string, string>)|null  $options
     * @param  array<string, string>  $extraOptions
     */
    public static function attach(
        Field $field,
        ?Closure $options = null,
        array $extraOptions = [],
        string $actionName = 'insert_token',
    ): Field {
        $field
            ->extraFieldWrapperAttributes([
                'data-vforms-token-picker-host' => '1',
                'class' => 'w-full max-w-none [&_.fi-fo-field-content-col]:w-full [&_[data-vforms-token-picker]]:w-full',
                'x-data' => '{ vformsTokOpen: false, vformsTokQ: \'\', vformsTokCopied: null, vformsTokMatchCount(haystacks) { const q = this.vformsTokQ.trim().toLowerCase(); if (!q) return haystacks.length; return haystacks.filter((h) => h.includes(q)).length } }',
            ], merge: true)
            ->aboveContent(
                Group::make([
                    Html::make(function (Get $get) use ($options, $extraOptions): HtmlString {
                        return new HtmlString(
                            view('vforms::filament.token-picker-panel', [
                                'groups' => self::groupedOptions(
                                    self::labeledOptions($get, $options, $extraOptions),
                                ),
                            ])->render()
                        );
                    }),
                ])
                    ->columnSpanFull()
                    ->maxWidth(Width::None)
                    ->extraAttributes([
                        'class' => 'block w-full max-w-none !max-w-none',
                        'style' => 'width:100%;max-width:none',
                    ]),
            );

        $action = self::action($actionName, $options, $extraOptions);

        if ($field instanceof HasAffixes && $field instanceof TextInput) {
            return $field->suffixAction($action, isInline: true);
        }

        return $field->hintAction($action);
    }

    /**
     * @param  (Closure(Get): array<string, string>)|null  $options
     * @param  array<string, string>  $extraOptions
     * @return array<string, string> token => label
     */
    public static function labeledOptions(Get $get, ?Closure $options = null, array $extraOptions = []): array
    {
        $base = $options instanceof Closure
            ? (array) $options($get)
            : FormResource::checkOperandSelectOptions($get);

        return $extraOptions + $base;
    }

    /**
     * Group flat token=>label map into accordion sections for the panel UI.
     *
     * @param  array<string, string>  $labeledTokens
     * @return list<array{id: string, title: string, open: bool, accordion: bool, haystack: string, items: list<array{token: string, label: string, haystack: string}>}>
     */
    public static function groupedOptions(array $labeledTokens): array
    {
        $general = [];
        $comparison = [];
        /** @var array<string, array{title: string, items: list<array{token: string, label: string, haystack: string}>}> $fields */
        $fields = [];

        foreach ($labeledTokens as $rawToken => $rawLabel) {
            $token = self::normalizeToken((string) $rawToken);
            if ($token === '') {
                continue;
            }

            $label = trim((string) $rawLabel);
            $path = trim($token, '{} ');

            if ($path === 'today' || str_starts_with($path, 'form.')) {
                $short = match ($path) {
                    'today' => FormsLang::get('checks.tokens.today', 'Today'),
                    'form.slug' => 'slug',
                    'form.name' => 'name',
                    'form.id' => 'id',
                    default => $label !== '' ? $label : $path,
                };
                $general[] = self::chip($token, $short, $label);

                continue;
            }

            if (in_array($path, ['left', 'right'], true) || str_starts_with($path, 'item.')) {
                $short = match (true) {
                    $path === 'left' => 'left',
                    $path === 'right' => 'right',
                    $path === 'item.label' => 'label',
                    $path === 'item.value' => 'value',
                    str_starts_with($path, 'item.meta.') => substr($path, strlen('item.meta.')),
                    default => $label !== '' ? $label : $path,
                };
                $comparison[] = self::chip($token, $short, $label);

                continue;
            }

            if (preg_match('/^fields\.([A-Za-z_][A-Za-z0-9_]*)$/', $path, $m) === 1) {
                $name = $m[1];
                $fields[$name] ??= [
                    'title' => $label !== '' ? $label : $name,
                    'items' => [],
                ];
                // Prefer a human field title when we only had the name.
                if ($label !== '' && $label !== $name) {
                    $fields[$name]['title'] = $label;
                }
                $fields[$name]['items'][] = self::chip(
                    $token,
                    FormsLang::get('tokens.chip_field_value', 'Field value'),
                    $label !== '' ? $label : $name,
                );

                continue;
            }

            if (preg_match('/^resolved\.([A-Za-z_][A-Za-z0-9_]*)\.(value|label)$/', $path, $m) === 1) {
                $name = $m[1];
                $fields[$name] ??= ['title' => $name, 'items' => []];
                $short = $m[2] === 'value'
                    ? FormsLang::get('tokens.chip_resolved_value', 'value')
                    : FormsLang::get('tokens.chip_resolved_label', 'label');
                $fields[$name]['items'][] = self::chip($token, $short, $label);

                continue;
            }

            if (preg_match('/^resolved\.([A-Za-z_][A-Za-z0-9_]*)\.meta\.([A-Za-z_][A-Za-z0-9_]*)$/', $path, $m) === 1) {
                $name = $m[1];
                $metaKey = $m[2];
                $fields[$name] ??= ['title' => $name, 'items' => []];
                $fields[$name]['items'][] = self::chip(
                    $token,
                    CheckTokenSuggestions::metaLabel($metaKey),
                    $label,
                );

                continue;
            }

            // Fallback: keep under general with original label.
            $general[] = self::chip($token, $label !== '' ? $label : $path, $label);
        }

        $groups = [];

        if ($general !== []) {
            $groups[] = self::group(
                'general',
                FormsLang::get('tokens.group_general', 'General'),
                $general,
                open: false,
            );
        }

        if ($comparison !== []) {
            $groups[] = self::group(
                'comparison',
                FormsLang::get('tokens.group_comparison', 'Comparison row'),
                $comparison,
                open: false,
            );
        }

        $soloFieldChips = [];
        foreach ($fields as $name => $bag) {
            $items = $bag['items'];
            // Accordion only for rich lookup groups (value/label/meta…); tiny groups → Fields.
            if (count($items) < 4) {
                foreach ($items as $item) {
                    $chipLabel = $item['label'];
                    $fieldValueLabel = FormsLang::get('tokens.chip_field_value', 'Field value');
                    $resolvedValueLabel = FormsLang::get('tokens.chip_resolved_value', 'value');
                    $resolvedLabelLabel = FormsLang::get('tokens.chip_resolved_label', 'label');
                    if (in_array($chipLabel, [$fieldValueLabel, $resolvedValueLabel, $resolvedLabelLabel, $name], true)) {
                        $chipLabel = count($items) === 1
                            ? (string) $bag['title']
                            : $bag['title'] . ' · ' . $chipLabel;
                    } else {
                        $chipLabel = $bag['title'] . ' · ' . $chipLabel;
                    }
                    $soloFieldChips[] = self::chip($item['token'], $chipLabel, $item['haystack']);
                }

                continue;
            }

            $groups[] = self::group(
                'field.' . $name,
                (string) $bag['title'],
                $items,
                open: false,
            );
        }

        if ($soloFieldChips !== []) {
            array_splice($groups, ($general !== [] ? 1 : 0) + ($comparison !== [] ? 1 : 0), 0, [
                self::group(
                    'fields',
                    FormsLang::get('tokens.group_fields', 'Fields'),
                    $soloFieldChips,
                    open: false,
                ),
            ]);
        }

        return $groups;
    }

    /**
     * Ensure stored value is a {{…}} token (special cases like `today` get wrapped).
     */
    public static function normalizeToken(string $token): string
    {
        $token = trim($token);
        if ($token === '') {
            return '';
        }

        if (str_starts_with($token, '{{') && str_ends_with($token, '}}')) {
            return $token;
        }

        return '{{' . $token . '}}';
    }

    /**
     * @return array{token: string, label: string, haystack: string}
     */
    private static function chip(string $token, string $label, string $searchExtra = ''): array
    {
        $haystack = mb_strtolower(trim($label . ' ' . $token . ' ' . $searchExtra));

        return [
            'token' => $token,
            'label' => $label,
            'haystack' => $haystack,
        ];
    }

    /**
     * @param  list<array{token: string, label: string, haystack: string}>  $items
     * @return array{id: string, title: string, open: bool, accordion: bool, haystack: string, items: list<array{token: string, label: string, haystack: string}>}
     */
    private static function group(string $id, string $title, array $items, bool $open): array
    {
        $haystack = mb_strtolower($title);
        foreach ($items as $item) {
            $haystack .= ' ' . $item['haystack'];
        }

        return [
            'id' => $id,
            'title' => $title,
            'open' => $open,
            'accordion' => true,
            'haystack' => trim($haystack),
            'items' => $items,
        ];
    }
}
