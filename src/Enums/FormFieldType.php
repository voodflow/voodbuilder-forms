<?php

declare(strict_types=1);

namespace Voodflow\VoodbuilderForms\Enums;

enum FormFieldType: string
{
    case Text = 'text';
    case Email = 'email';
    case Number = 'number';
    case Textarea = 'textarea';
    case Select = 'select';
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

    /**
     * Field types that may bind a DataSource for options / lookup / search / verify.
     */
    public function supportsDataSource(): bool
    {
        return match ($this) {
            self::Select, self::Search, self::Text, self::Email, self::Number, self::Tel, self::Verify => true,
            default => false,
        };
    }

    /**
     * Non-input display-only types (no submit value).
     */
    public function isDisplayOnly(): bool
    {
        return match ($this) {
            self::Heading, self::Html => true,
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
        ];

        $out = [];
        foreach (self::cases() as $case) {
            $out[$case->value] = $labels[$case->value] ?? ucfirst($case->value);
        }

        return $out;
    }
}
