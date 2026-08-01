<?php

declare(strict_types=1);

namespace Voodflow\VoodbuilderForms\Enums;

enum SubmissionStatus: string
{
    case Received = 'received';
    case Passed = 'passed';
    case Blocked = 'blocked';
    case Processed = 'processed';
    case Failed = 'failed';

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
