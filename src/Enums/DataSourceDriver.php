<?php

declare(strict_types=1);

namespace Voodflow\Vforms\Enums;

enum DataSourceDriver: string
{
    case Http = 'http';
    case Eloquent = 'eloquent';
    case Static = 'static';
    case Callback = 'callback';

    public function label(): string
    {
        return match ($this) {
            self::Http => 'HTTP API',
            self::Eloquent => 'Model integration',
            self::Static => 'Static rows',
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
