<?php

declare(strict_types=1);

namespace Voodflow\Vforms\Filament\Resources\FormResource\Pages;

use Voodflow\Vforms\Support\FormRulePreview;

/**
 * Livewire bridge for the rule studio preview (IF→THEN sandbox).
 */
trait EvaluatesRulePreview
{
    /**
     * @param  array<string, mixed>  $rule
     * @param  array<string, mixed>  $fields
     * @param  array<string, mixed>  $resolved
     * @return array{matched: bool, passed: bool, message: ?string, severity: string}
     */
    public function evaluateRulePreview(array $rule, array $fields = [], array $resolved = []): array
    {
        return FormRulePreview::evaluate($rule, $fields, $resolved);
    }
}
