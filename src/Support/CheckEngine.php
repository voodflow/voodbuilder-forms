<?php

declare(strict_types=1);

namespace Voodflow\Vforms\Support;

use Voodflow\Vforms\Enums\CheckTrigger;
use Voodflow\Vforms\Events\FormCheckFailed;
use Voodflow\Vforms\Models\Form;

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
     * @param  list<string>|null  $scopeFields  When set (and no changedField), only checks whose
     *                                          trigger_fields intersect this list — or have empty
     *                                          trigger_fields (global mid-form gates). Used so
     *                                          wizard Continue does not evaluate later steps.
     * @param  string|null  $scopeStep  Optional step id; skips checks that declare a different `step`.
     * @return array{
     *     passed: bool,
     *     blocked: bool,
     *     warnings: list<array<string, mixed>>,
     *     log: list<array<string, mixed>>
     * }
     */
    public function evaluate(
        Form $form,
        string $trigger,
        array $payload,
        array $resolved = [],
        array $meta = [],
        ?string $changedField = null,
        ?array $scopeFields = null,
        ?string $scopeStep = null,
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
            if (! is_array($triggerFields)) {
                $triggerFields = [];
            }

            if (
                $trigger === CheckTrigger::OnChange->value
                && $triggerFields !== []
                && $changedField !== null
                && ! in_array($changedField, $triggerFields, true)
            ) {
                continue;
            }

            // Step / field-set scope (Continue): do not evaluate later-step gates early.
            // changed_field already narrows on_change; scope applies when sweeping a step.
            if ($changedField === null && ($scopeFields !== null || $scopeStep !== null)) {
                $checkStep = $check['step'] ?? null;
                if (
                    is_string($checkStep)
                    && $checkStep !== ''
                    && is_string($scopeStep)
                    && $scopeStep !== ''
                    && $checkStep !== $scopeStep
                ) {
                    continue;
                }

                if ($scopeFields !== null && $triggerFields !== []) {
                    $overlap = array_intersect($triggerFields, $scopeFields);
                    if ($overlap === []) {
                        continue;
                    }
                }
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

            if (function_exists('app') && app()->bound('events')) {
                event(new FormCheckFailed($form, $trigger, $failed, $payload, $resolved));
            }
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
