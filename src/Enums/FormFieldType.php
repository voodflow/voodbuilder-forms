<?php

declare(strict_types=1);

namespace Voodflow\Vforms\Enums;

enum FormFieldType: string
{
    case Text = 'text';
    case Email = 'email';
    case Number = 'number';
    case Textarea = 'textarea';
    case Select = 'select';
    /** Multi-value chip / tag picker (options list or static options). */
    case Tags = 'tags';
    case Search = 'search';
    case Checkbox = 'checkbox';
    case Radio = 'radio';
    case Hidden = 'hidden';
    case Tel = 'tel';
    case Url = 'url';
    case Date = 'date';
    case Datetime = 'datetime';
    /** Input + integrated verify button (lookup / check via Forms API). */
    case Verify = 'verify';
    case File = 'file';
    case Signature = 'signature';
    case Heading = 'heading';
    case Html = 'html';
    /** Display-only: per-item comparison table from a tags/multi source field. */
    case ComparisonList = 'comparison_list';
    /** Repeatable group of sub-fields (people, line items, …). */
    case Repeater = 'repeater';
    /** Read-only computed value from a formula (server re-validates on submit). */
    case Calculated = 'calculated';

    /**
     * Field types that may bind a DataSource for options / lookup / search / verify.
     */
    public function supportsDataSource(): bool
    {
        return $this->dataSourceModes() !== [];
    }

    /**
     * Allowed data_source_mode values for this field type (value => label).
     *
     * Select loads a fixed list; free-text inputs use lookup/search;
     * verify is always an exact lookup via the verify button.
     *
     * @return array<string, string>
     */
    public function dataSourceModes(): array
    {
        $all = self::dataSourceModeLabels();

        $keys = match ($this) {
            self::Select => ['options'],
            self::Tags => ['options', 'search'],
            self::Search => ['search', 'lookup'],
            self::Verify => ['lookup'],
            self::Text, self::Email, self::Number, self::Tel => ['lookup', 'search'],
            default => [],
        };

        $out = [];
        foreach ($keys as $key) {
            if (isset($all[$key])) {
                $out[$key] = $all[$key];
            }
        }

        return $out;
    }

    /**
     * @return array<string, string>
     */
    public static function dataSourceModeLabels(): array
    {
        return [
            'options' => 'Options list',
            'lookup' => 'Lookup (exact)',
            'search' => 'Search / typeahead',
        ];
    }

    /**
     * Non-input display-only types (no submit value).
     */
    public function isDisplayOnly(): bool
    {
        return match ($this) {
            self::Heading, self::Html, self::ComparisonList => true,
            default => false,
        };
    }

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        $labels = [
            self::Text->value => 'Text',
            self::Email->value => 'Email',
            self::Number->value => 'Number',
            self::Textarea->value => 'Textarea',
            self::Select->value => 'Select',
            self::Tags->value => 'Tags (multi-select)',
            self::Search->value => 'Search',
            self::Checkbox->value => 'Checkbox',
            self::Radio->value => 'Radio',
            self::Hidden->value => 'Hidden',
            self::Tel->value => 'Phone',
            self::Url->value => 'URL',
            self::Date->value => 'Date',
            self::Datetime->value => 'Date & time',
            self::Verify->value => 'Verify (input + check)',
            self::File->value => 'File upload',
            self::Signature->value => 'Signature',
            self::Heading->value => 'Heading',
            self::Html->value => 'HTML block',
            self::ComparisonList->value => 'Comparison list (table)',
            self::Repeater->value => 'Repeater (add rows)',
            self::Calculated->value => 'Calculated (formula)',
        ];

        $out = [];
        foreach (self::cases() as $case) {
            $out[$case->value] = $labels[$case->value] ?? ucfirst($case->value);
        }

        return $out;
    }
}
