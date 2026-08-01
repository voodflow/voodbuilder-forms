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
    case Hidden = 'hidden';
    case Tel = 'tel';
    case Url = 'url';

    /**
     * Field types that may bind a DataSource for options / lookup / search.
     */
    public function supportsDataSource(): bool
    {
        return match ($this) {
            self::Select, self::Search, self::Text, self::Email, self::Number, self::Tel => true,
            default => false,
        };
    }

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        $out = [];
        foreach (self::cases() as $case) {
            $out[$case->value] = ucfirst($case->value);
        }

        return $out;
    }
}
