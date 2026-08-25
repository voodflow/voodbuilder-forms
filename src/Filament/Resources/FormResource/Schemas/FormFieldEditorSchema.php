<?php

declare(strict_types=1);

namespace Voodflow\Vforms\Filament\Resources\FormResource\Schemas;

use Filament\Actions\Action;
use Filament\Forms\Components\Field;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\HtmlString;
use Voodflow\Vforms\Filament\Forms\TokenPicker;
use Voodflow\Vforms\Filament\Resources\FormResource;
use Voodflow\Vforms\Models\FormDataSource;
use Voodflow\Vforms\Support\Comparison;
use Voodflow\Vforms\Support\DataSources\DataSourceManager;
use Voodflow\Vforms\Support\DataSources\LookupMatch;
use Voodflow\Vforms\Support\Fields\FieldTypeRegistry;
use Voodflow\Vforms\Support\FieldValueOptions;
use Voodflow\Vforms\Support\FillMap;
use Voodflow\Vforms\Support\FormComposableArchitecture;
use Voodflow\Vforms\Support\FormGatePresets;
use Voodflow\Vforms\Support\FormIcons;
use Voodflow\Vforms\Support\FormsLang;

/**
 * Nested field editor (General / Validation / Data / Visibility / Design) for Builder fields.
 */
final class FormFieldEditorSchema
{
    /**
     * @return array<int, Tabs>
     */
    public static function components(bool $nestedInSection = false): array
    {
        return [
            Tabs::make('field_editor')
                ->contained(false)
                ->columnSpanFull()
                ->tabs([
                    self::generalTab(),
                    self::validationTab(),
                    self::dataTab(),
                    self::visibilityTab(),
                    self::gatesTab(),
                    self::designTab($nestedInSection),
                ]),
        ];
    }

    /** @deprecated Use fieldSupportsLengthValidation / fieldSupportsUnique */
    public static function fieldSupportsOptionalValidation(mixed $type): bool
    {
        return self::fieldSupportsLengthValidation($type);
    }

    public static function fieldSupportsLengthValidation(mixed $type): bool
    {
        return in_array((string) $type, [
            'text', 'email', 'textarea', 'password', 'url', 'tel', 'phone',
            'search', 'number', 'verify',
        ], true);
    }

    public static function fieldSupportsUnique(mixed $type): bool
    {
        return in_array((string) $type, [
            'text', 'email', 'textarea', 'password', 'url', 'tel', 'phone',
            'search', 'number', 'verify',
        ], true);
    }

    public static function fieldSupportsPlaceholder(mixed $type): bool
    {
        return ! in_array((string) $type, [
            'checkbox', 'hidden', 'heading', 'html', 'comparison_list',
            'file', 'signature', 'radio', 'calculated', 'repeater',
        ], true);
    }

    public static function fieldSupportsDisplayTemplate(mixed $type): bool
    {
        return in_array((string) $type, [
            'text', 'email', 'textarea', 'password', 'url', 'tel', 'phone',
            'search', 'number', 'hidden', 'verify',
        ], true);
    }

    /**
     * @param  array<string, string>  $extraOptions
     */
    private static function withTokenPicker(Field $field, array $extraOptions = [], string $actionName = 'insert_token'): Field
    {
        return TokenPicker::attach($field, extraOptions: $extraOptions, actionName: $actionName);
    }

    private static function usesDataSourceUi(callable $get): bool
    {
        $type = (string) ($get('type') ?? '');

        if ($type === 'verify') {
            return true;
        }

        if ($type === '' || ! app(FieldTypeRegistry::class)->supportsDataSource($type)) {
            return false;
        }

        // Dehydrated toggle — do not OR data_source here or source/mode stay hidden until a slug is picked.
        return (bool) $get('dynamic_enabled');
    }

    private static function usesStaticOptionsUi(callable $get): bool
    {
        $type = (string) ($get('type') ?? '');

        return in_array($type, ['select', 'radio', 'tags'], true) && ! self::usesDataSourceUi($get);
    }

    private static function dataSourceMatchVisible(callable $get): bool
    {
        return self::usesDataSourceUi($get)
            && filled($get('data_source'))
            && in_array((string) $get('data_source_mode'), ['lookup', 'search'], true);
    }

    /**
     * Other form fields that can receive a fill (exclude current verify/select field).
     *
     * @return array<string, string>
     */
    private static function fillMapTargetOptions(Get $get): array
    {
        $exclude = trim((string) ($get('../../name') ?? $get('../name') ?? $get('name') ?? ''));
        $out = [];
        foreach (FormResource::schemaFieldsFromGet($get) as $field) {
            if (! is_array($field)) {
                continue;
            }
            $name = trim((string) ($field['name'] ?? ''));
            if ($name === '' || ($exclude !== '' && $name === $exclude)) {
                continue;
            }
            $label = trim((string) ($field['label'] ?? ''));
            $out[$name] = $label !== '' ? "{$label} ({$name})" : $name;
        }

        $current = $get('key');
        if (is_string($current) && $current !== '' && ! array_key_exists($current, $out)) {
            $out[$current] = $current;
        }

        return $out;
    }

    /**
     * Meta keys from the field's data source (+ keep a custom current value).
     *
     * @return array<string, string>
     */
    private static function fillMapMetaOptions(Get $get): array
    {
        $source = trim((string) (
            $get('../../data_source')
            ?? $get('../data_source')
            ?? $get('data_source')
            ?? ''
        ));
        $keys = $source !== ''
            ? app(DataSourceManager::class)->suggestMetaKeysForSource($source)
            : [];

        $out = [];
        foreach ($keys as $key) {
            $key = trim((string) $key);
            if ($key !== '') {
                $out[$key] = $key;
            }
        }

        $current = $get('value');
        if (is_string($current) && $current !== '' && ! array_key_exists($current, $out)) {
            $out[$current] = $current;
        }

        return $out;
    }

    /**
     * Nested Repeaters inside the fields Repeater: add without bubbling (preview wipe) and partial-render.
     */
    private static function nestedRepeaterAddAction(Action $action): Action
    {
        return $action->action(function (Repeater $component): void {
            $newUuid = $component->generateUuid();
            $items = $component->getRawState();
            if (! is_array($items)) {
                $items = [];
            }

            if ($newUuid) {
                $items[$newUuid] = [];
            } else {
                $items[] = [];
            }

            $component->rawState($items);
            $component->getChildSchema($newUuid ?? array_key_last($items))->fill();
            $component->collapsed(false, shouldMakeComponentCollapsible: false);
            $component->callAfterStateUpdated(shouldBubbleToParents: false);
            $component->partiallyRender();
        });
    }

    /**
     * Nested Repeaters: delete without bubbling to the parent fields Repeater.
     */
    private static function nestedRepeaterDeleteAction(Action $action): Action
    {
        return $action->action(function (array $arguments, Repeater $component): void {
            $items = $component->getRawState();
            if (! is_array($items)) {
                $items = [];
            }

            unset($items[$arguments['item'] ?? '']);

            $component->rawState($items);
            $component->callAfterStateUpdated(shouldBubbleToParents: false);
            $component->partiallyRender();
        });
    }

    /**
     * Re-run hydrateItems() — this callback replaces Repeater's own afterStateHydrated.
     * Collapse a single auto-hydrated blank row (Filament defaultItems(1)).
     *
     * @param  list<string>  $keys
     */
    private static function hydrateNestedRepeater(Repeater $component, array $keys = []): void
    {
        $raw = $component->getRawState();
        if ($raw === null || $raw === '') {
            $component->rawState([]);
        }

        $component->hydrateItems();

        if ($keys === []) {
            return;
        }

        $items = $component->getRawState();
        if (! is_array($items) || $items === []) {
            $component->rawState([]);

            return;
        }

        $kept = [];
        foreach ($items as $uuid => $item) {
            if (! is_array($item)) {
                continue;
            }

            foreach ($keys as $key) {
                if (filled($item[$key] ?? null)) {
                    $kept[$uuid] = $item;

                    continue 2;
                }
            }
        }

        // Lone blank row = Filament defaultItems(1), not a user-added option.
        if ($kept === [] && count($items) === 1) {
            $component->rawState([]);
        }
    }

    /**
     * @param  list<string>  $keys
     * @return list<array<string, mixed>>
     */
    private static function dehydrateNestedRepeaterItems(Repeater $component, ?array $state, array $keys): array
    {
        $items = $component->dehydrateItems($state);

        return array_values(array_filter(
            $items,
            static function (mixed $item) use ($keys): bool {
                if (! is_array($item)) {
                    return false;
                }

                foreach ($keys as $key) {
                    if (filled($item[$key] ?? null)) {
                        return true;
                    }
                }

                return false;
            },
        ));
    }

    private static function generalTab(): Tab
    {
        return Tab::make(FormsLang::get('field_tabs.general', 'General'))
            ->icon('heroicon-o-information-circle')
            ->schema([
                Grid::make(12)->schema([
                    TextInput::make('name')
                        ->required()
                        ->maxLength(64)
                        ->columnSpan(4),
                    TextInput::make('label')
                        ->required()
                        ->maxLength(120)
                        ->columnSpan(4),
                    Select::make('type')
                        ->options(fn (): array => FormIcons::fieldTypeSelectOptions())
                        ->allowHtml()
                        ->searchable()
                        ->required()
                        ->live()
                        ->native(false)
                        ->afterStateUpdated(function (?string $state, callable $set, callable $get): void {
                            if ($state === 'verify') {
                                $set('dynamic_enabled', true);
                                $set('data_source_mode', 'lookup');
                            }

                            if (! self::fieldSupportsLengthValidation($state)) {
                                $set('min_length', null);
                                $set('max_length', null);
                            }
                            if (! self::fieldSupportsUnique($state)) {
                                $set('unique', false);
                            }

                            $modes = app(FieldTypeRegistry::class)->dataSourceModes((string) $state);
                            if ($modes === []) {
                                if ($state !== 'verify') {
                                    $set('dynamic_enabled', false);
                                }
                                $set('data_source', null);
                                $set('data_source_mode', null);
                                $set('data_source_lookup_key', null);

                                return;
                            }

                            $current = $get('data_source_mode');
                            if (! is_string($current) || ! array_key_exists($current, $modes)) {
                                $set('data_source_mode', array_key_first($modes));
                            }
                        })
                        ->columnSpan(4),
                ]),
            ]);
    }

    private static function validationTab(): Tab
    {
        return Tab::make(FormsLang::get('field_tabs.validation', 'Validation'))
            ->icon('heroicon-o-shield-check')
            ->schema([
                Grid::make(12)->schema([
                    Toggle::make('required')
                        ->label(FormsLang::get('fields.required', 'Required'))
                        ->helperText(FormsLang::get('fields.required_help', 'Must be filled'))
                        ->inline(false)
                        ->columnSpan(3)
                        ->visible(fn (Get $get): bool => ! in_array((string) $get('type'), ['heading', 'html', 'comparison_list', 'hidden'], true)),
                    Toggle::make('unique')
                        ->label(FormsLang::get('fields.unique', 'Unique values only'))
                        ->helperText(FormsLang::get('fields.unique_help', 'No duplicate values'))
                        ->inline(false)
                        ->default(false)
                        ->visible(fn (Get $get): bool => self::fieldSupportsUnique($get('type')))
                        ->columnSpan(3),
                    TextInput::make('min_length')
                        ->label(FormsLang::get('fields.min_length', 'Minimum length'))
                        ->helperText(FormsLang::get('fields.min_length_help', 'Min characters'))
                        ->numeric()
                        ->minValue(1)
                        ->placeholder('3')
                        ->visible(fn (Get $get): bool => self::fieldSupportsLengthValidation($get('type')))
                        ->columnSpan(3),
                    TextInput::make('max_length')
                        ->label(FormsLang::get('fields.max_length', 'Maximum length'))
                        ->helperText(FormsLang::get('fields.max_length_help', 'Max characters'))
                        ->numeric()
                        ->minValue(1)
                        ->placeholder('255')
                        ->visible(fn (Get $get): bool => self::fieldSupportsLengthValidation($get('type')))
                        ->columnSpan(3),
                ]),
            ]);
    }

    private static function dataTab(): Tab
    {
        return Tab::make(FormsLang::get('field_tabs.data', 'Data'))
            ->icon('heroicon-o-circle-stack')
            ->schema([
                Group::make([
                    Placeholder::make('data_static_hint')
                        ->hiddenLabel()
                        ->content(new HtmlString(
                            '<p class="text-sm text-gray-500 dark:text-gray-400">'
                            .e(FormsLang::get('field_tabs.data_static_hint', 'This type has no data source. Use the Visibility tab for conditional fields.'))
                            .'</p>'
                        ))
                        ->visible(fn (callable $get): bool => filled($get('type'))
                            && ! app(FieldTypeRegistry::class)->supportsDataSource((string) $get('type'))
                            && ! in_array((string) $get('type'), ['verify', 'tags', 'comparison_list'], true))
                        ->columnSpanFull(),
                    Toggle::make('dynamic_enabled')
                        ->label(FormsLang::get('fields.dynamic', 'Dynamic'))
                        ->helperText(FormsLang::get(
                            'fields.dynamic_help',
                            'On: bind a data source. Off: static options for select/radio/tags.',
                        ))
                        ->live()
                        ->default(false)
                        ->inline(false)
                        ->afterStateHydrated(function (Toggle $component, mixed $state, callable $get): void {
                            // Only force ON from saved schema — never reset a live ON with empty data_source.
                            if ($get('type') === 'verify' || filled($get('data_source'))
                                || FillMap::toAssoc($get('fill_map')) !== []) {
                                $component->state(true);
                            }
                        })
                        ->afterStateUpdated(function (?bool $state, callable $set, callable $get, Toggle $component): void {
                            if ($state) {
                                $modes = app(FieldTypeRegistry::class)->dataSourceModes((string) $get('type'));
                                if ($modes !== [] && blank($get('data_source_mode'))) {
                                    $set('data_source_mode', array_key_first($modes));
                                }
                                // Dynamic owns choices — drop leftover static {value,label} rows.
                                $set('options', []);
                            } else {
                                $set('data_source', null);
                                $set('data_source_mode', null);
                                $set('data_source_lookup_key', null);
                                $set('fill_map', []);
                            }

                            FormResource::refreshBuilderPreview($component);
                            $component->getContainer()->getParentComponent()?->partiallyRender();
                        })
                        ->visible(fn (callable $get): bool => $get('type') !== 'verify'
                            && filled($get('type'))
                            && app(FieldTypeRegistry::class)->supportsDataSource((string) $get('type')))
                        ->columnSpanFull(),
                    Group::make([
                        Grid::make(12)->schema([
                            Select::make('data_source')
                                ->label(FormsLang::get('fields.data_source', 'Source'))
                                ->options(fn (): array => FormDataSource::query()->orderBy('name')->pluck('name', 'slug')->all())
                                ->searchable()
                                ->nullable()
                                ->native(false)
                                ->live()
                                ->inlineLabel(false)
                                ->afterStateUpdated(function (?string $state, callable $set): void {
                                    if (blank($state)) {
                                        $set('data_source_lookup_key', null);
                                    }
                                })
                                ->visible(fn (callable $get): bool => self::usesDataSourceUi($get))
                                ->dehydratedWhenHidden()
                                ->columnSpan(fn (callable $get): int => self::dataSourceMatchVisible($get) ? 4 : 6),
                            Select::make('data_source_mode')
                                ->label(FormsLang::get('fields.data_source_mode', 'Mode'))
                                ->options(fn (callable $get): array => app(FieldTypeRegistry::class)->dataSourceModes((string) $get('type')))
                                ->nullable()
                                ->native(false)
                                ->live()
                                ->inlineLabel(false)
                                ->visible(fn (callable $get): bool => self::usesDataSourceUi($get))
                                ->dehydratedWhenHidden()
                                ->columnSpan(fn (callable $get): int => self::dataSourceMatchVisible($get) ? 4 : 6),
                            Select::make('data_source_lookup_key')
                                ->label(FormsLang::get('fields.data_source_lookup_key', 'Match on'))
                                ->options(function (callable $get): array {
                                    $source = trim((string) $get('data_source'));
                                    $meta = $source !== ''
                                        ? app(DataSourceManager::class)->suggestMetaKeysForSource($source)
                                        : [];

                                    return LookupMatch::selectOptions(
                                        $meta,
                                        FormsLang::get('fields.data_source_lookup_key_value', 'Value (primary)'),
                                    );
                                })
                                ->default(LookupMatch::VALUE)
                                ->native(false)
                                ->nullable()
                                ->inlineLabel(false)
                                ->visible(fn (callable $get): bool => self::dataSourceMatchVisible($get))
                                ->dehydratedWhenHidden()
                                ->columnSpan(4),
                        ])->columnSpanFull(),
                        Placeholder::make('data_source_lookup_key_hint')
                            ->hiddenLabel()
                            ->content(new HtmlString(
                                '<p class="text-xs text-gray-500 dark:text-gray-400 -mt-1">'
                                .e(FormsLang::get(
                                    'fields.data_source_lookup_key_help',
                                    'Exact lookup / search target. Value = primary key of the source. Or pick a meta key (e.g. email, professione).',
                                ))
                                .'</p>'
                            ))
                            ->visible(fn (callable $get): bool => self::dataSourceMatchVisible($get))
                            ->columnSpanFull(),
                    ])
                        ->key('vformsFieldDataSource')
                        ->columns(1)
                        ->columnSpanFull(),
                    Repeater::make('options')
                        ->label(FormsLang::get('fields.static_options', 'Static options'))
                        ->helperText(FormsLang::get(
                            'fields.static_options_help',
                            'Used when Dynamic is off. Value = submitted; Label = shown.',
                        ))
                        ->key('vformsStaticOptions')
                        ->defaultItems(0)
                        ->compact()
                        ->collapsible(false)
                        ->reorderable()
                        ->schema([
                            TextInput::make('value')
                                ->label(FormsLang::get('fields.option_value', 'Value'))
                                ->required(fn (Get $get): bool => filled($get('label')) || filled($get('value')))
                                ->columnSpanFull(),
                            TextInput::make('label')
                                ->label(FormsLang::get('fields.option_label', 'Label'))
                                ->required(fn (Get $get): bool => filled($get('value')) || filled($get('label')))
                                ->columnSpanFull(),
                        ])
                        ->columns(1)
                        ->addActionLabel(FormsLang::get('actions.add_option', 'Add option'))
                        ->addAction(self::nestedRepeaterAddAction(...))
                        ->deleteAction(self::nestedRepeaterDeleteAction(...))
                        ->afterStateHydrated(function (Repeater $component): void {
                            self::hydrateNestedRepeater($component, ['value', 'label']);
                        })
                        ->mutateDehydratedStateUsing(function (Repeater $component, ?array $state): array {
                            return self::dehydrateNestedRepeaterItems($component, $state, ['value', 'label']);
                        })
                        ->visible(fn (callable $get): bool => self::usesStaticOptionsUi($get))
                        // Only persist static options when Dynamic is off (select/radio/tags).
                        ->dehydrated(fn (callable $get): bool => self::usesStaticOptionsUi($get))
                        ->columnSpanFull(),
                    Repeater::make('fill_map')
                        ->label(FormsLang::get('fields.fill_map', 'Fill other fields'))
                        ->helperText(FormsLang::get(
                            'fields.fill_map_help',
                            'After verify/select, copy source meta into other fields. Pick from the lists — or Suggest matches.',
                        ))
                        ->key('vformsFillMap')
                        ->defaultItems(0)
                        ->live()
                        ->afterStateUpdated(function (Repeater $component): void {
                            FormResource::refreshBuilderPreview($component);
                        })
                        ->compact()
                        ->collapsible(false)
                        ->reorderable()
                        ->schema([
                            Select::make('key')
                                ->label(FormsLang::get('fields.fill_map_target', 'Target field'))
                                ->options(fn (Get $get): array => self::fillMapTargetOptions($get))
                                ->getOptionLabelUsing(fn ($value): ?string => filled($value) ? (string) $value : null)
                                ->searchable()
                                ->native(false)
                                ->required(fn (Get $get): bool => filled($get('value')) || filled($get('key')))
                                ->columnSpan(6),
                            Select::make('value')
                                ->label(FormsLang::get('fields.fill_map_meta', 'Meta key'))
                                ->options(fn (Get $get): array => self::fillMapMetaOptions($get))
                                ->getOptionLabelUsing(fn ($value): ?string => filled($value) ? (string) $value : null)
                                ->searchable()
                                ->native(false)
                                ->required(fn (Get $get): bool => filled($get('key')) || filled($get('value')))
                                ->columnSpan(6),
                        ])
                        ->columns(12)
                        ->hintActions([
                            Action::make('suggestFillMap')
                                ->label(FormsLang::get('actions.suggest_fills', 'Suggest matches'))
                                ->icon(Heroicon::OutlinedSparkles)
                                ->color('gray')
                                ->action(function (Repeater $component, Get $get): void {
                                    $source = trim((string) ($get('data_source') ?? ''));
                                    $meta = $source !== ''
                                        ? app(DataSourceManager::class)->suggestMetaKeysForSource($source)
                                        : [];
                                    $exclude = trim((string) ($get('name') ?? ''));
                                    $suggested = FillMap::suggestMappings(
                                        FormResource::schemaFieldsFromGet($get),
                                        $meta,
                                        $exclude !== '' ? $exclude : null,
                                    );
                                    if ($suggested === []) {
                                        return;
                                    }
                                    $merged = array_merge($suggested, FillMap::toAssoc($component->getState()));
                                    $component->state(FillMap::toRepeaterItems($merged));
                                    $component->callAfterStateUpdated(shouldBubbleToParents: true);
                                    FormResource::refreshBuilderPreview($component);
                                }),
                        ])
                        ->addActionLabel(FormsLang::get('actions.add_fill', 'Add fill'))
                        ->addAction(self::nestedRepeaterAddAction(...))
                        ->deleteAction(self::nestedRepeaterDeleteAction(...))
                        ->afterStateHydrated(function (Repeater $component): void {
                            $raw = $component->getRawState();
                            if (FillMap::looksLikeAssoc($raw)) {
                                $component->rawState(FillMap::toRepeaterItems($raw));
                            }
                            self::hydrateNestedRepeater($component, ['key', 'value']);
                        })
                        ->mutateDehydratedStateUsing(function (Repeater $component, ?array $state): array {
                            return FillMap::toAssoc(self::dehydrateNestedRepeaterItems($component, $state, ['key', 'value']));
                        })
                        ->visible(fn (callable $get): bool => self::usesDataSourceUi($get) && filled($get('data_source')))
                        ->dehydrated(true)
                        ->columnSpanFull(),
                    TextInput::make('verify_label')
                        ->label(FormsLang::get('fields.verify_label', 'Verify button label'))
                        ->default(fn (callable $get): string => $get('type') === 'tags' ? '' : 'Check')
                        ->helperText(FormsLang::get('fields.verify_label_tags_help', 'Tags: empty = no button'))
                        ->live(onBlur: true)
                        ->visible(fn (callable $get): bool => in_array((string) $get('type'), ['verify', 'tags'], true))
                        ->columnSpan(4),
                    Toggle::make('verify_run_checks')
                        ->label(FormsLang::get('fields.verify_run_checks', 'Run checks after verify'))
                        ->default(true)
                        ->inline(false)
                        ->visible(fn (callable $get): bool => in_array((string) $get('type'), ['verify', 'tags'], true)
                            && ($get('type') !== 'tags' || filled($get('verify_label'))))
                        ->columnSpan(4),
                    TextInput::make('verify_success_message')
                        ->label(FormsLang::get('fields.verify_success_message', 'Verify success message'))
                        ->prefixIcon(Heroicon::OutlinedCheckCircle)
                        ->prefixIconColor('success')
                        ->extraInputAttributes([
                            'class' => 'fi-fo-verify-msg-ok !border-green-500/70 !text-green-700 dark:!text-green-400',
                        ])
                        ->visible(fn (callable $get): bool => in_array((string) $get('type'), ['verify', 'tags'], true)
                            && ($get('type') !== 'tags' || filled($get('verify_label'))))
                        ->columnSpan(6),
                    TextInput::make('verify_error_message')
                        ->label(FormsLang::get('fields.verify_error_message', 'Verify error message'))
                        ->prefixIcon(Heroicon::OutlinedXCircle)
                        ->prefixIconColor('danger')
                        ->extraInputAttributes([
                            'class' => 'fi-fo-verify-msg-err !border-red-500/70 !text-red-700 dark:!text-red-400',
                        ])
                        ->visible(fn (callable $get): bool => in_array((string) $get('type'), ['verify', 'tags'], true)
                            && ($get('type') !== 'tags' || filled($get('verify_label'))))
                        ->columnSpan(6),
                    TextInput::make('source_field')
                        ->label(FormsLang::get('fields.source_field', 'Source field (tags)'))
                        ->helperText(FormsLang::get('fields.source_field_help', 'Tags/multi field name'))
                        ->visible(fn (callable $get): bool => $get('type') === 'comparison_list')
                        ->columnSpan(4),
                    self::withTokenPicker(
                        TextInput::make('compare_left')
                            ->label(FormsLang::get('fields.compare_left', 'Left value (token)'))
                            ->helperText(FormsLang::get('fields.compare_left_help', 'e.g. {{resolved.x.meta.y}}'))
                            ->visible(fn (callable $get): bool => $get('type') === 'comparison_list')
                            ->columnSpan(5),
                        actionName: 'insert_compare_left_token',
                    ),
                    TextInput::make('compare_meta')
                        ->label(FormsLang::get('fields.compare_meta', 'Item meta key'))
                        ->helperText(FormsLang::get('fields.compare_meta_help', 'Meta key on each list item (e.g. threshold)'))
                        ->visible(fn (callable $get): bool => $get('type') === 'comparison_list')
                        ->columnSpan(3),
                    Select::make('operator')
                        ->label(FormsLang::get('fields.comparison_operator', 'Operator'))
                        ->options(fn (): array => Comparison::selectOptions())
                        ->default('gte')
                        ->native(false)
                        ->visible(fn (callable $get): bool => $get('type') === 'comparison_list')
                        ->columnSpan(3),
                    Select::make('display')
                        ->label(FormsLang::get('fields.comparison_display', 'Display'))
                        ->options([
                            'table' => FormsLang::get('fields.comparison_display_table', 'Table (columns)'),
                            'list' => FormsLang::get('fields.comparison_display_list', 'List (full row)'),
                        ])
                        ->default('table')
                        ->native(false)
                        ->live()
                        ->visible(fn (callable $get): bool => $get('type') === 'comparison_list')
                        ->columnSpan(3),
                    TextInput::make('column_item')
                        ->label(FormsLang::get('fields.column_item', 'Column: item'))
                        ->default('Item')
                        ->visible(fn (callable $get): bool => $get('type') === 'comparison_list' && ($get('display') ?? 'table') === 'table')
                        ->columnSpan(2),
                    TextInput::make('column_meta')
                        ->label(FormsLang::get('fields.column_meta', 'Column: meta'))
                        ->default('Meta')
                        ->visible(fn (callable $get): bool => $get('type') === 'comparison_list' && ($get('display') ?? 'table') === 'table')
                        ->columnSpan(2),
                    TextInput::make('column_result')
                        ->label(FormsLang::get('fields.column_result', 'Column: result'))
                        ->default('Result')
                        ->visible(fn (callable $get): bool => $get('type') === 'comparison_list' && ($get('display') ?? 'table') === 'table')
                        ->columnSpan(2),
                    Repeater::make('extra_columns')
                        ->label(FormsLang::get('fields.extra_columns', 'Extra columns'))
                        ->helperText(FormsLang::get(
                            'fields.extra_columns_help',
                            'Optional columns between meta and result. Use value_* for pass/fail/bypass text, or value_rules for extra conditions.',
                        ))
                        ->default([])
                        ->compact()
                        ->collapsible()
                        ->schema([
                            TextInput::make('label')
                                ->label(FormsLang::get('fields.extra_column_label', 'Header'))
                                ->required()
                                ->columnSpan(12),
                            self::withTokenPicker(
                                TextInput::make('value')
                                    ->label(FormsLang::get('fields.extra_column_value', 'Default value (token)'))
                                    ->helperText(FormsLang::get(
                                        'fields.extra_column_value_help',
                                        'Fallback when status-specific text is empty. Tokens: {{resolved…}}, {{left}}, {{item.meta.*}}',
                                    ))
                                    ->columnSpan(12),
                                TokenPicker::comparisonExtras(),
                                'insert_extra_col_value_token',
                            ),
                            self::withTokenPicker(
                                TextInput::make('value_pass')
                                    ->label(FormsLang::get('fields.extra_column_value_pass', 'When pass'))
                                    ->columnSpan(4),
                                TokenPicker::comparisonExtras(),
                                'insert_extra_col_pass_token',
                            ),
                            self::withTokenPicker(
                                TextInput::make('value_fail')
                                    ->label(FormsLang::get('fields.extra_column_value_fail', 'When fail'))
                                    ->columnSpan(4),
                                TokenPicker::comparisonExtras(),
                                'insert_extra_col_fail_token',
                            ),
                            self::withTokenPicker(
                                TextInput::make('value_bypass')
                                    ->label(FormsLang::get('fields.extra_column_value_bypass', 'When bypass'))
                                    ->columnSpan(4),
                                TokenPicker::comparisonExtras(),
                                'insert_extra_col_bypass_token',
                            ),
                            Repeater::make('value_rules')
                                ->label(FormsLang::get('fields.extra_column_value_rules', 'Conditional texts'))
                                ->helperText(FormsLang::get(
                                    'fields.extra_column_value_rules_help',
                                    'Optional. Matching rules append (or replace) the status text — reusable for expiry, flags, etc.',
                                ))
                                ->default([])
                                ->compact()
                                ->collapsible()
                                ->schema([
                                    self::withTokenPicker(
                                        TextInput::make('left')
                                            ->label(FormsLang::get('fields.extra_column_rule_left', 'Left (token)'))
                                            ->required()
                                            ->columnSpan(5),
                                        TokenPicker::comparisonExtras(),
                                        'insert_extra_rule_left_token',
                                    ),
                                    Select::make('operator')
                                        ->label(FormsLang::get('fields.comparison_operator', 'Operator'))
                                        ->options(fn (): array => Comparison::selectOptions())
                                        ->default('is_false')
                                        ->native(false)
                                        ->searchable()
                                        ->columnSpan(3),
                                    self::withTokenPicker(
                                        TextInput::make('right')
                                            ->label(FormsLang::get('fields.extra_column_rule_right', 'Right'))
                                            ->columnSpan(4),
                                        TokenPicker::comparisonExtras(),
                                        'insert_extra_rule_right_token',
                                    ),
                                    self::withTokenPicker(
                                        TextInput::make('value')
                                            ->label(FormsLang::get('fields.extra_column_rule_value', 'Text if match'))
                                            ->required()
                                            ->columnSpan(6),
                                        TokenPicker::comparisonExtras(),
                                        'insert_extra_rule_value_token',
                                    ),
                                    Select::make('mode')
                                        ->label(FormsLang::get('fields.extra_column_rule_mode', 'Mode'))
                                        ->options([
                                            'append' => FormsLang::get('fields.extra_column_rule_mode_append', 'Append'),
                                            'replace' => FormsLang::get('fields.extra_column_rule_mode_replace', 'Replace'),
                                        ])
                                        ->default('append')
                                        ->native(false)
                                        ->columnSpan(3),
                                    TextInput::make('when_status')
                                        ->label(FormsLang::get('fields.extra_column_rule_when_status', 'Only when status'))
                                        ->helperText(FormsLang::get(
                                            'fields.extra_column_rule_when_status_help',
                                            'Empty = any. Or pass, fail, bypass (comma-separated).',
                                        ))
                                        ->placeholder('fail,bypass')
                                        ->columnSpan(3),
                                ])
                                ->columns(12)
                                ->addActionLabel(FormsLang::get('actions.add_rule', 'Add rule'))
                                ->columnSpanFull(),
                        ])
                        ->columns(12)
                        ->addActionLabel(FormsLang::get('actions.add_column', 'Add column'))
                        ->visible(fn (callable $get): bool => $get('type') === 'comparison_list' && ($get('display') ?? 'table') === 'table')
                        ->columnSpanFull(),
                    TextInput::make('result_pass')
                        ->label(FormsLang::get('fields.result_pass', 'Result when pass'))
                        ->default('OK')
                        ->helperText(FormsLang::get('fields.result_pass_help', 'Tokens allowed'))
                        ->visible(fn (callable $get): bool => $get('type') === 'comparison_list')
                        ->columnSpan(6),
                    TextInput::make('result_fail')
                        ->label(FormsLang::get('fields.result_fail', 'Result when fail'))
                        ->default('Fail')
                        ->visible(fn (callable $get): bool => $get('type') === 'comparison_list')
                        ->columnSpan(6),
                    self::withTokenPicker(
                        Textarea::make('row_pass')
                            ->label(FormsLang::get('fields.row_pass', 'Full row when pass (list mode)'))
                            ->rows(2)
                            ->helperText(FormsLang::get('fields.row_pass_help', 'Tokens: {{item.label}}, {{item.meta.*}}, {{left}}, {{right}}'))
                            ->visible(fn (callable $get): bool => $get('type') === 'comparison_list' && ($get('display') ?? 'table') === 'list')
                            ->columnSpan(6),
                        TokenPicker::comparisonExtras(),
                        'insert_row_pass_token',
                    ),
                    self::withTokenPicker(
                        Textarea::make('row_fail')
                            ->label(FormsLang::get('fields.row_fail', 'Full row when fail (list mode)'))
                            ->rows(2)
                            ->visible(fn (callable $get): bool => $get('type') === 'comparison_list' && ($get('display') ?? 'table') === 'list')
                            ->columnSpan(6),
                        TokenPicker::comparisonExtras(),
                        'insert_row_fail_token',
                    ),
                    TextInput::make('empty_text')
                        ->label(FormsLang::get('fields.empty_text', 'Empty state text'))
                        ->visible(fn (callable $get): bool => $get('type') === 'comparison_list')
                        ->columnSpanFull(),
                    TextInput::make('min_rows')
                        ->label(FormsLang::get('fields.repeater_min_rows', 'Minimum rows'))
                        ->numeric()
                        ->minValue(0)
                        ->maxValue(100)
                        ->default(0)
                        ->visible(fn (callable $get): bool => $get('type') === 'repeater')
                        ->columnSpan(3),
                    TextInput::make('max_rows')
                        ->label(FormsLang::get('fields.repeater_max_rows', 'Maximum rows'))
                        ->numeric()
                        ->minValue(1)
                        ->maxValue(100)
                        ->default(20)
                        ->visible(fn (callable $get): bool => $get('type') === 'repeater')
                        ->columnSpan(3),
                    TextInput::make('add_label')
                        ->label(FormsLang::get('fields.repeater_add_label', 'Add row button label'))
                        ->default('Add row')
                        ->visible(fn (callable $get): bool => $get('type') === 'repeater')
                        ->columnSpan(3),
                    TextInput::make('item_label')
                        ->label(FormsLang::get('fields.repeater_item_label', 'Row label prefix'))
                        ->default('Row')
                        ->visible(fn (callable $get): bool => $get('type') === 'repeater')
                        ->columnSpan(3),
                    Repeater::make('subfields')
                        ->label(FormsLang::get('fields.repeater_subfields', 'Sub-fields per row'))
                        ->schema([
                            TextInput::make('name')
                                ->label(FormsLang::get('fields.name', 'Name'))
                                ->required()
                                ->regex('/^[a-z][a-z0-9_]*$/')
                                ->columnSpan(4),
                            TextInput::make('label')
                                ->label(FormsLang::get('fields.label', 'Label'))
                                ->columnSpan(4),
                            Select::make('type')
                                ->label(FormsLang::get('fields.type', 'Type'))
                                ->options([
                                    'text' => 'Text',
                                    'email' => 'Email',
                                    'number' => 'Number',
                                    'textarea' => 'Textarea',
                                    'select' => 'Select',
                                    'checkbox' => 'Checkbox',
                                    'date' => 'Date',
                                    'tel' => 'Phone',
                                    'url' => 'URL',
                                ])
                                ->default('text')
                                ->native(false)
                                ->columnSpan(4),
                            Toggle::make('required')
                                ->label(FormsLang::get('fields.required', 'Required'))
                                ->inline(false)
                                ->columnSpan(3),
                            Repeater::make('options')
                                ->label(FormsLang::get('fields.options', 'Options'))
                                ->schema([
                                    TextInput::make('value')->required(),
                                    TextInput::make('label'),
                                ])
                                ->columns(2)
                                ->visible(fn (Get $get): bool => (string) $get('type') === 'select')
                                ->columnSpanFull(),
                        ])
                        ->columns(12)
                        ->visible(fn (callable $get): bool => $get('type') === 'repeater')
                        ->columnSpanFull()
                        ->collapsible()
                        ->defaultItems(1),
                    self::withTokenPicker(
                        TextInput::make('formula')
                            ->label(FormsLang::get('fields.calculated_formula', 'Formula'))
                            ->helperText(FormsLang::get(
                                'fields.calculated_formula_help',
                                'Use {{fields.name}} tokens, sum(a,b), age(date), or arithmetic: {{fields.qty}} * {{fields.price}}',
                            ))
                            ->visible(fn (callable $get): bool => $get('type') === 'calculated')
                            ->columnSpanFull(),
                        actionName: 'insert_calculated_formula_token',
                    ),
                ])
                    ->columns(12)
                    ->key('vformsFieldData')
                    ->columnSpanFull(),
            ]);
    }

    private static function visibilityTab(): Tab
    {
        // Nested under field.visibility via Group statePath (dotted visibility.rules Repeater breaks Add).
        // Logic/rules must be siblings of `mode` — a nested Group made `$get('mode')` miss the value
        // so PHP visible() always hid them. Prefer PHP visible on siblings (not visibleJs on Repeater).
        // Custom addAction: do not bubble afterStateUpdated to the parent fields Repeater.
        $isConditional = fn (Get $get): bool => in_array((string) $get('mode'), ['when', 'unless'], true);

        return Tab::make(FormsLang::get('field_tabs.visibility', 'Visibility'))
            ->icon('heroicon-o-eye')
            ->schema([
                Group::make([
                    Select::make('mode')
                        ->label(FormsLang::get('fields.visibility_mode', 'Visibility'))
                        ->options([
                            'always' => FormsLang::get('fields.visibility_always', 'Always'),
                            'when' => FormsLang::get('fields.visibility_when', 'When rules match'),
                            'unless' => FormsLang::get('fields.visibility_unless', 'Unless rules match'),
                        ])
                        ->default('always')
                        ->live()
                        ->native(false)
                        ->afterStateUpdated(function (Select $component): void {
                            // Re-render this visibility group so sibling visible() logic/rules appear.
                            $component->getContainer()->getParentComponent()?->partiallyRender();
                        })
                        ->helperText(FormsLang::get('fields.visibility_mode_help', 'Conditional fields — no Dynamic needed')),
                    Select::make('logic')
                        ->label(FormsLang::get('fields.visibility_logic', 'Logic'))
                        ->options([
                            'and' => FormsLang::get('checks.logic_and', 'All rules (AND)'),
                            'or' => FormsLang::get('checks.logic_or', 'Any rule (OR)'),
                        ])
                        ->default('and')
                        ->native(false)
                        ->visible($isConditional)
                        ->dehydratedWhenHidden()
                        ->helperText(FormsLang::get(
                            'fields.visibility_logic_help',
                            'Used when Visibility is When / Unless rules match',
                        )),
                    Repeater::make('rules')
                        ->label(FormsLang::get('fields.visibility_rules', 'Rules'))
                        ->helperText(FormsLang::get(
                            'fields.visibility_rules_help',
                            'Field / operator / value — same idea as Checks. Use a field name or a token path.',
                        ))
                        ->default([])
                        ->defaultItems(0)
                        ->compact()
                        ->collapsible()
                        ->reorderable()
                        ->visible($isConditional)
                        ->dehydratedWhenHidden()
                        ->addActionLabel(FormsLang::get('actions.add_rule', 'Add rule'))
                        ->addAction(self::nestedRepeaterAddAction(...))
                        ->deleteAction(self::nestedRepeaterDeleteAction(...))
                        ->schema([
                            Select::make('field')
                                ->label(FormsLang::get('fields.visibility_rule_field', 'Field'))
                                ->options(fn (Get $get, mixed $state): array => self::visibilityOperandOptions($get, $state))
                                ->searchable()
                                ->required()
                                ->live()
                                ->native(false)
                                ->columnSpan(5),
                            Select::make('operator')
                                ->label(FormsLang::get('fields.check_operator', 'Operator'))
                                ->options(fn (): array => FormResource::checkOperatorSelectOptions())
                                ->default('eq')
                                ->required()
                                ->live()
                                ->native(false)
                                ->searchable()
                                ->columnSpan(3),
                            Select::make('value')
                                ->label(FormsLang::get('fields.visibility_rule_value', 'Value'))
                                ->helperText(fn (Get $get): string => self::visibilityValueHelperText($get))
                                ->options(fn (Get $get, mixed $state): array => self::visibilityValueOptions($get, $state))
                                ->getSearchResultsUsing(fn (string $search, Get $get): array => self::visibilityValueOptions($get, null, $search))
                                ->getOptionLabelUsing(function (mixed $value, Get $get): ?string {
                                    if (! filled($value)) {
                                        return null;
                                    }
                                    $options = self::visibilityValueOptions($get, $value);

                                    return $options[(string) $value] ?? (string) $value;
                                })
                                ->searchable()
                                ->native(false)
                                ->visible(fn (Get $get): bool => Comparison::requiresRightOperand($get('operator')))
                                ->dehydratedWhenHidden()
                                ->columnSpan(4),
                        ])
                        ->columns(12),
                ])
                    ->key('vformsFieldVisibility')
                    ->statePath('visibility')
                    ->columnSpanFull(),
            ]);
    }

    /**
     * Field names + keep any existing token (resolved.*, {{…}}) so seed rules still edit.
     *
     * @return array<string, string>
     */
    private static function visibilityOperandOptions(Get $get, mixed $current = null): array
    {
        $out = [];
        foreach (FormResource::schemaFieldsFromGet($get) as $field) {
            if (! is_array($field)) {
                continue;
            }
            $name = trim((string) ($field['name'] ?? ''));
            if ($name === '') {
                continue;
            }
            $label = trim((string) ($field['label'] ?? ''));
            $out[$name] = $label !== '' ? $label : $name;
        }

        if (is_string($current) && $current !== '' && ! array_key_exists($current, $out)) {
            $out[$current] = $current;
        }

        return $out;
    }

    /**
     * Option values for the referenced field: static choices and/or data_source rows.
     *
     * @return array<string, string>
     */
    private static function visibilityValueOptions(Get $get, mixed $current = null, ?string $search = null): array
    {
        $fieldName = trim((string) ($get('field') ?? ''));
        if ($fieldName === '') {
            return [];
        }

        return FieldValueOptions::forReferencedField(
            FormResource::schemaFieldsFromGet($get),
            $fieldName,
            $current,
            $search,
        );
    }

    private static function visibilityValueHelperText(Get $get): string
    {
        $fieldName = trim((string) ($get('field') ?? ''));
        if ($fieldName === '') {
            return FormsLang::get(
                'fields.visibility_rule_value_help',
                'Leave empty for is true / is false / is null…',
            );
        }

        $field = FieldValueOptions::findField(FormResource::schemaFieldsFromGet($get), $fieldName);
        if ($field === null) {
            return FormsLang::get(
                'fields.visibility_rule_value_help',
                'Leave empty for is true / is false / is null…',
            );
        }

        $hasSource = trim((string) ($field['data_source'] ?? '')) !== '';
        $mode = (string) ($field['data_source_mode'] ?? 'options');

        if ($hasSource && $mode === 'search') {
            return FormsLang::get(
                'fields.visibility_rule_value_search_help',
                'Type to search the field data source. You can also enter a custom value.',
            );
        }

        if ($hasSource || self::visibilityValueOptions($get) !== []) {
            return FormsLang::get(
                'fields.visibility_rule_value_options_help',
                'Suggestions from the selected field (static options or data source). You can also type a custom value.',
            );
        }

        return FormsLang::get(
            'fields.visibility_rule_value_help',
            'Leave empty for is true / is false / is null…',
        );
    }

    /**
     * When this field changes — attach a no-code gate (merged into schema.rules on save).
     * Nested under field.gate via Group statePath; Toggle must partiallyRender the group
     * so sibling visible() fields appear (same pattern as Visibility).
     */
    private static function gatesTab(): Tab
    {
        $supportsGate = fn (Get $get): bool => in_array((string) $get('type'), [
            'verify', 'select', 'tags', 'radio', 'checkbox', 'number',
        ], true);

        return Tab::make(FormsLang::get('field_tabs.gates', 'When this changes'))
            ->icon(Heroicon::OutlinedShieldCheck)
            ->schema([
                Placeholder::make('gate_unsupported')
                    ->hiddenLabel()
                    ->content(new HtmlString(
                        '<p class="text-sm text-gray-500">'
                        .e(FormsLang::get(
                            'gates.field_unsupported',
                            'Gates on this field type are optional. Prefer verify / select / tags for “when this changes” rules.',
                        ))
                        .'</p>'
                    ))
                    ->visible(fn (Get $get): bool => ! $supportsGate($get)),
                Group::make([
                    Toggle::make('enabled')
                        ->label(FormsLang::get(
                            'gates.field_enabled',
                            'Must be valid to continue',
                        ))
                        ->helperText(FormsLang::get(
                            'gates.field_enabled_help',
                            'Turn on, pick what to check below, then save. Creates an IF→THEN rule (Form rules tab).',
                        ))
                        ->default(false)
                        ->live()
                        ->inline(false)
                        ->afterStateUpdated(function (Toggle $component): void {
                            // Same nested-Repeater issue as Visibility: siblings with visible()
                            // stay hidden until this group is partially re-rendered.
                            $component->getContainer()->getParentComponent()?->partiallyRender();
                        }),
                    Select::make('preset')
                        ->label(FormsLang::get('gates.preset', 'Preset'))
                        ->options(fn (): array => FormGatePresets::options())
                        ->default('must_be_true')
                        ->live()
                        ->native(false)
                        ->visible(fn (Get $get): bool => (bool) $get('enabled'))
                        ->dehydratedWhenHidden()
                        ->afterStateUpdated(function (Select $component): void {
                            $component->getContainer()->getParentComponent()?->partiallyRender();
                        }),
                    Select::make('left')
                        ->label(FormsLang::get('gates.left', 'Value to check'))
                        ->searchable()
                        ->native(false)
                        ->required(fn (Get $get): bool => (bool) $get('enabled'))
                        ->options(fn (Get $get, mixed $state): array => FormResource::checkOperandSelectOptions($get, $state))
                        ->visible(fn (Get $get): bool => (bool) $get('enabled'))
                        ->dehydratedWhenHidden()
                        ->helperText(FormsLang::get(
                            'gates.field_left_help',
                            'Usually a lookup meta after verify, e.g. training_level. Without this, save creates no rule.',
                        )),
                    Select::make('right')
                        ->label(FormsLang::get('fields.check_right', 'Compare to'))
                        ->searchable()
                        ->native(false)
                        ->options(fn (Get $get, mixed $state): array => FormResource::checkRightSelectOptions(
                            $get,
                            match ((string) $get('preset')) {
                                'must_be_gte' => 'gte',
                                'covers_all' => 'gte_all',
                                'not_expiring_soon' => 'within_days',
                                default => 'eq',
                            },
                            $state,
                        ))
                        ->visible(fn (Get $get): bool => (bool) $get('enabled')
                            && FormGatePresets::requiresRight((string) $get('preset')))
                        ->dehydratedWhenHidden(),
                    Select::make('on_fail')
                        ->label(FormsLang::get('gates.on_fail', 'If it fails'))
                        ->options([
                            'block' => FormsLang::get('gates.on_fail_block', 'Block — cannot continue'),
                            'warn' => FormsLang::get('gates.on_fail_warn', 'Warn — show message, allow continue'),
                        ])
                        ->default('block')
                        ->native(false)
                        ->visible(fn (Get $get): bool => (bool) $get('enabled'))
                        ->dehydratedWhenHidden(),
                    TextInput::make('message')
                        ->label(FormsLang::get('fields.check_message', 'Message'))
                        ->visible(fn (Get $get): bool => (bool) $get('enabled'))
                        ->dehydratedWhenHidden(),
                    Select::make('bypass_field')
                        ->label(FormsLang::get('gates.bypass_field', 'Except if this checkbox is checked'))
                        ->options(fn (Get $get): array => self::checkboxBypassOptions($get))
                        ->searchable()
                        ->native(false)
                        ->visible(fn (Get $get): bool => (bool) $get('enabled'))
                        ->dehydratedWhenHidden(),
                    TextInput::make('label')
                        ->label(FormsLang::get('fields.check_label', 'Label'))
                        ->visible(fn (Get $get): bool => (bool) $get('enabled'))
                        ->dehydratedWhenHidden(),
                ])
                    ->key('vformsFieldGate')
                    ->statePath('gate')
                    ->visible($supportsGate)
                    ->columnSpanFull(),
            ]);
    }

    /**
     * @return array<string, string>
     */
    private static function checkboxBypassOptions(Get $get): array
    {
        $out = ['' => FormsLang::get('gates.bypass_none', '— None —')];
        foreach (FormResource::schemaFieldsFromGet($get) as $field) {
            if (! is_array($field)) {
                continue;
            }
            if ((string) ($field['type'] ?? '') !== 'checkbox') {
                continue;
            }
            $name = trim((string) ($field['name'] ?? ''));
            if ($name === '') {
                continue;
            }
            $label = trim((string) ($field['label'] ?? ''));
            $out[$name] = $label !== '' ? $label : $name;
        }

        return $out;
    }

    private static function designTab(bool $nestedInSection = false): Tab
    {
        return Tab::make(FormsLang::get('field_tabs.design', 'Design'))
            ->icon('heroicon-o-paint-brush')
            ->schema([
                Grid::make(12)->schema([
                    Textarea::make('content')
                        ->label(FormsLang::get('fields.html_content', 'HTML content'))
                        ->helperText(FormsLang::get(
                            'fields.html_content_help',
                            'Safe HTML (p, links, lists, bold…). Shown in preview and public fill.',
                        ))
                        ->rows(6)
                        ->visible(fn (Get $get): bool => (string) $get('type') === 'html')
                        ->dehydratedWhenHidden()
                        ->columnSpanFull(),
                    TextInput::make('placeholder')
                        ->visible(fn (Get $get): bool => self::fieldSupportsPlaceholder($get('type')))
                        ->columnSpan(6),
                    TextInput::make('help')
                        ->label(FormsLang::get('fields.help', 'Help / caption'))
                        ->helperText(FormsLang::get('fields.help_help', 'Short text under the field'))
                        ->visible(fn (Get $get): bool => ! in_array((string) $get('type'), ['hidden', 'heading', 'html'], true))
                        ->columnSpan(fn (Get $get): int => self::fieldSupportsPlaceholder($get('type')) ? 6 : 12),
                    Select::make('ui')
                        ->label(FormsLang::get('fields.ui', 'Presentation'))
                        ->options([
                            '' => FormsLang::get('fields.ui_default', 'Default'),
                            'info' => FormsLang::get('fields.ui_info', 'Info box (read-only look)'),
                        ])
                        ->nullable()
                        ->native(false)
                        ->helperText(FormsLang::get(
                            'fields.ui_help',
                            'Info = muted read-only style (ideal with a display template).',
                        ))
                        ->visible(fn (Get $get): bool => self::fieldSupportsDisplayTemplate($get('type'))
                            && ! in_array((string) $get('type'), ['hidden', 'verify'], true))
                        ->columnSpan(6),
                    Select::make('width')
                        ->label(FormsLang::get('fields.width', 'Width'))
                        ->options([
                            'full' => FormsLang::get('fields.width_full', 'Full row'),
                            'half' => FormsLang::get('fields.width_half', 'Half (2 per row)'),
                            'third' => FormsLang::get('fields.width_third', 'Third (3 per row)'),
                            'two_thirds' => FormsLang::get('fields.width_two_thirds', 'Two thirds'),
                        ])
                        ->default('full')
                        ->native(false)
                        ->helperText(FormsLang::get('fields.width_help', 'Combine halves/thirds side by side'))
                        ->visible(fn (Get $get): bool => ! in_array((string) $get('type'), ['hidden'], true))
                        ->columnSpan(6),
                    Select::make('step')
                        ->label(FormsLang::get('fields.step', 'Step / tab'))
                        ->options(function (Get $get): array {
                            $steps = $get('../../steps');
                            if (! is_array($steps)) {
                                return ['' => FormsLang::get('fields.step_none', '— None —')];
                            }

                            $out = ['' => FormsLang::get('fields.step_none', '— None —')];
                            foreach ($steps as $step) {
                                if (! is_array($step) || blank($step['id'] ?? null)) {
                                    continue;
                                }
                                $id = (string) $step['id'];
                                $out[$id] = (string) ($step['label'] ?? $id);
                            }

                            return $out;
                        })
                        ->searchable()
                        ->nullable()
                        ->native(false)
                        ->helperText(FormsLang::get('fields.step_help', 'From Steps / tabs'))
                        ->visible(fn (Get $get): bool => ! $nestedInSection && (in_array(
                            (string) $get('../../settings.navigation'),
                            [FormComposableArchitecture::NAV_STEPS, FormComposableArchitecture::NAV_TABS],
                            true,
                        ) || filled($get('../../steps'))))
                        ->columnSpan(6),
                    self::withTokenPicker(
                        Textarea::make('display_template')
                            ->label(FormsLang::get('fields.display_template', 'Display template'))
                            ->helperText(FormsLang::get(
                                'fields.display_template_help',
                                'Tags + optional conditionals. Line breaks become spaces. Example: {{#if resolved.x.meta.status eq expired}}expired{{else}}ok{{/if}}. Use the tag icon to copy paths.',
                            ))
                            ->rows(4)
                            ->dehydratedWhenHidden()
                            ->visible(fn (Get $get): bool => self::fieldSupportsDisplayTemplate($get('type')))
                            ->columnSpanFull(),
                        actionName: 'insert_display_token',
                    ),
                ]),
            ]);
    }
}
