<?php

declare(strict_types=1);

namespace Voodflow\VoodbuilderForms\Enums;

/**
 * When a form check runs during the public runtime lifecycle.
 *
 * Mid-form gates (e.g. access-level vs lab) typically use OnChange / OnStep.
 * Final gates that must block persistence use OnSubmit.
 */
enum CheckTrigger: string
{
    case OnChange = 'on_change';
    case OnStep = 'on_step';
    case OnSubmit = 'on_submit';

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        return [
            self::OnChange->value => 'On field change',
            self::OnStep->value => 'On step advance',
            self::OnSubmit->value => 'On submit',
        ];
    }
}
