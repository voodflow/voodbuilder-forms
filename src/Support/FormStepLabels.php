<?php

declare(strict_types=1);

namespace Voodflow\Vforms\Support;

/**
 * Stepper labels: the index badge already shows 1/2/3, so strip authored
 * prefixes like "1. Studente" / "1Studente" → "Studente".
 */
final class FormStepLabels
{
    /**
     * Display label next to the numeric index badge.
     */
    public static function forStepper(string $label): string
    {
        $trimmed = trim($label);
        if ($trimmed === '') {
            return '';
        }

        // "1. Studente", "1) Docente", "1 - Locali", or glued "1Studente"
        $stripped = preg_replace('/^\d+(?:\s*[\.\)\:\x{2013}\x{2014}\-]\s*|\s+|(?=[\p{L}]))/u', '', $trimmed, 1);

        return is_string($stripped) && $stripped !== '' ? $stripped : $trimmed;
    }
}
