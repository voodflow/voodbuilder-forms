<?php

declare(strict_types=1);

namespace Voodflow\VoodbuilderForms\Enums;

enum DataSourceDriver: string
{
    case Http = 'http';
    case Eloquent = 'eloquent';
    case Callback = 'callback';

    public function label(): string
    {
        return match ($this) {
            self::Http => 'HTTP API',
            self::Eloquent => 'Eloquent model',
            self::Callback => 'Named callback',
        };
    }

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        $out = [];
        foreach (self::cases() as $case) {
            $out[$case->value] = $case->label();
        }

        return $out;
    }
}
