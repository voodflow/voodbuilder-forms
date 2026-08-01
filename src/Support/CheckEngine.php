<?php

declare(strict_types=1);

namespace Voodflow\VoodbuilderForms\Support;

use Voodflow\VoodbuilderForms\Enums\CheckTrigger;
use Voodflow\VoodbuilderForms\Events\FormCheckFailed;
use Voodflow\VoodbuilderForms\Models\BuilderForm;

/**
 * Evaluates form schema "checks" against payload + resolved lookup meta.
 *
 * This is the mid-form / submit gate that enables the access-level use case
 * without requiring Voodflow. The same comparisons can be re-run inside a
 * workflow via FormGateNode for post-submit branching (mail, documents…).
 */
final class CheckEngine
{
    /**
     * @param  array<string, mixed>  $payload
     * @param  array<string, mixed>  $resolved
     * @param  array<string, mixed>  $meta
     * @return array{
     *     passed: bool,
     *     blocked: bool,
     *     warnings: list<array<string, mixed>>,
     *     log: list<array<string, mixed>>
     * }
     */
    public function evaluate(
        BuilderForm $form,
        string $trigger,
        array $payload,
        array $resolved = [],
        array $meta = [],
        ?string $changedField = null,
    ): array {
        $context = [
            'fields' => $payload,
            'payload' => $payload,
            'resolved' => $resolved,
            'meta' => $meta,
            'form' => [
                'id' => $form->getKey(),
                'slug' => $form->slug,
                'name' => $form->name,
            ],
        ];

        $log = [];
        $warnings = [];
        $blocked = false;

        foreach ($form->checks() as $check) {
            if (! is_array($check)) {
                continue;
            }

            $when = (string) ($check['when'] ?? CheckTrigger::OnSubmit->value);
            if ($when !== $trigger) {
                continue;
            }

            $triggerFields = $check['trigger_fields'] ?? [];
            if (
                $trigger === CheckTrigger::OnChange->value
                && is_array($triggerFields)
                && $triggerFields !== []
                && $changedField !== null
                && ! in_array($changedField, $triggerFields, true)
            ) {
                continue;
            }

            $result = $this->evaluateCheck($check, $context);
            $log[] = $result;

            if ($result['passed']) {
                continue;
            }

            if (($check['on_fail'] ?? 'block') === 'warn') {
                $warnings[] = $result;

                continue;
            }

            $blocked = true;
        }

        if ($blocked || $warnings !== []) {
            $failed = array_values(array_filter(
                $log,
                static fn (array $row): bool => ! ($row['passed'] ?? false),
            ));

            event(new FormCheckFailed($form, $trigger, $failed, $payload, $resolved));
        }

        return [
            'passed' => ! $blocked,
            'blocked' => $blocked,
            'warnings' => $warnings,
            'log' => $log,
        ];
    }

    /**
     * @param  array<string, mixed>  $check
     * @param  array<string, mixed>  $context
     * @return array<string, mixed>
     */
    private function evaluateCheck(array $check, array $context): array
    {
        $rules = $check['rules'] ?? [];
        if (! is_array($rules) || $rules === []) {
            return [
                'id' => $check['id'] ?? null,
                'label' => $check['label'] ?? null,
                'passed' => true,
                'message' => null,
                'rules' => [],
            ];
        }

        $logic = strtolower((string) ($check['logic'] ?? 'and'));
        $ruleResults = [];

        foreach ($rules as $rule) {
            if (! is_array($rule)) {
                continue;
            }

            $left = TokenResolver::resolve($rule['left'] ?? null, $context);
            $right = TokenResolver::resolve($rule['right'] ?? null, $context);
            $operator = (string) ($rule['operator'] ?? 'eq');
            $ok = Comparison::evaluate($left, $operator, $right);

            $ruleResults[] = [
                'left' => $left,
                'operator' => $operator,
                'right' => $right,
                'passed' => $ok,
            ];
        }

        $passed = $logic === 'or'
            ? in_array(true, array_column($ruleResults, 'passed'), true)
            : ! in_array(false, array_column($ruleResults, 'passed'), true);

        return [
            'id' => $check['id'] ?? null,
            'label' => $check['label'] ?? null,
            'passed' => $passed,
            'message' => $passed ? null : (string) ($check['message'] ?? 'Condition not met.'),
            'logic' => $logic,
            'rules' => $ruleResults,
        ];
    }
}
