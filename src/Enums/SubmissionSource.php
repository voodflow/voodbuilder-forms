<?php

declare(strict_types=1);

namespace Voodflow\Vforms\Enums;

enum SubmissionSource: string
{
    case Voodbuilder = 'voodbuilder';
    case Site = 'site';
    case Embed = 'embed';
    case Admin = 'admin';

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        $out = [];
        foreach (self::cases() as $case) {
            $out[$case->value] = $case->value;
        }

        return $out;
    }

    /**
     * @return array<string, string>
     */
    public static function labeledOptions(): array
    {
        $out = [];
        foreach (self::cases() as $case) {
            $out[$case->value] = $case->label();
        }

        return $out;
    }

    public function label(): string
    {
        return match ($this) {
            self::Voodbuilder => (string) __('vforms::forms.submission_source.voodbuilder'),
            self::Site => (string) __('vforms::forms.submission_source.site'),
            self::Embed => (string) __('vforms::forms.submission_source.embed'),
            self::Admin => (string) __('vforms::forms.submission_source.admin'),
        };
    }
}
