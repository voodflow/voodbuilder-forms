<?php

declare(strict_types=1);

namespace Voodflow\Vforms\Support;

use Voodflow\Vforms\Enums\CheckTrigger;
use Voodflow\Vforms\Events\FormCheckFailed;
use Voodflow\Vforms\Models\Form;

/**
 * Evaluates form schema.rules AST (IF conditions → THEN actions) against payload + resolved meta.
 */
final class CheckEngine
{
    /**
     * @param  array<string, mixed>  $payload
     * @param  array<string, mixed>  $resolved
     * @param  array<string, mixed>  $meta
     * @param  list<string>|null  $scopeFields
     * @param  bool  $dispatchWorkflows  When false, rules still run but trigger_workflow is not queued (e.g. /verify preview).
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
        bool $dispatchWorkflows = true,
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

        foreach ($form->rules() as $rule) {
            if (! is_array($rule) || ! ($rule['enabled'] ?? true)) {
                continue;
            }

            $evaluateOn = is_array($rule['evaluate_on'] ?? null) ? $rule['evaluate_on'] : ['on_submit'];
            if (! in_array($trigger, $evaluateOn, true)) {
                continue;
            }

            $triggerFields = FormRuleAst::inferTriggerFields($rule);

            if (
                $trigger === CheckTrigger::OnChange->value
                && $triggerFields !== []
                && $changedField !== null
                && ! in_array($changedField, $triggerFields, true)
            ) {
                continue;
            }

            if ($changedField === null && ($scopeFields !== null || $scopeStep !== null)) {
                $ruleStep = $rule['step'] ?? null;
                if (
                    is_string($ruleStep)
                    && $ruleStep !== ''
                    && is_string($scopeStep)
                    && $scopeStep !== ''
                    && $ruleStep !== $scopeStep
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

            $result = $this->evaluateRule($rule, $context);
            $log[] = $result;

            $branch = $result['branch'] ?? null;
            if ($branch !== 'then' && $branch !== 'else') {
                continue;
            }

            $severity = (string) ($result['severity'] ?? 'block');
            if ($severity === 'warn') {
                $warnings[] = $result;
            } elseif ($severity === 'block') {
                $blocked = true;
            }

            if ($dispatchWorkflows) {
                (new FormRuleWorkflowRunner)->handleBranch(
                    $form,
                    $trigger,
                    is_array($rule) ? $rule : [],
                    $result,
                    $payload,
                    $resolved,
                );
            }
        }

        if ($blocked || $warnings !== []) {
            $failed = array_values(array_filter(
                $log,
                static fn (array $row): bool => in_array($row['branch'] ?? null, ['then', 'else'], true),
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
     * Preview helper: evaluate a single AST rule against a context (no Form model).
     *
     * @param  array<string, mixed>  $rule
     * @param  array<string, mixed>  $context  fields/payload/resolved/meta
     * @return array<string, mixed>
     */
    public function evaluateRuleAst(array $rule, array $context): array
    {
        return $this->evaluateRule(
            FormRuleAst::normalizeRule($rule) ?? FormRuleAst::emptyRule(),
            $context,
        );
    }

    /**
     * @param  array<string, mixed>  $rule
     * @param  array<string, mixed>  $context
     * @return array<string, mixed>
     */
    private function evaluateRule(array $rule, array $context): array
    {
        $conditions = is_array($rule['conditions']['rules'] ?? null) ? $rule['conditions']['rules'] : [];
        if ($conditions === []) {
            return [
                'id' => $rule['id'] ?? null,
                'label' => $rule['name'] ?? null,
                'matched' => false,
                'passed' => true,
                'message' => null,
                'rules' => [],
            ];
        }

        $logic = strtolower((string) ($rule['conditions']['operator'] ?? 'and'));
        $ruleResults = [];

        foreach ($conditions as $condition) {
            if (! is_array($condition)) {
                continue;
            }

            $left = TokenResolver::resolve($condition['field'] ?? null, $context);
            $right = TokenResolver::resolve($condition['value'] ?? null, $context);
            $operator = (string) ($condition['operator'] ?? 'eq');
            $ok = Comparison::evaluate($left, $operator, $right);

            $ruleResults[] = [
                'left' => $left,
                'operator' => $operator,
                'right' => $right,
                'passed' => $ok,
            ];
        }

        $matched = $logic === 'or'
            ? in_array(true, array_column($ruleResults, 'passed'), true)
            : ! in_array(false, array_column($ruleResults, 'passed'), true);

        $hasElse = FormRuleAst::hasElse($rule);
        $branch = null;
        $severity = 'block';
        $message = null;

        if ($matched) {
            $branch = 'then';
            $severity = FormRuleAst::actionSeverity($rule);
            $message = FormRuleAst::actionMessage($rule);
            if ($message === '' && $severity !== 'pass') {
                $message = FormsLang::get('gates.default_message', 'This condition is not met.');
            }
        } elseif ($hasElse) {
            $branch = 'else';
            $severity = FormRuleAst::elseActionSeverity($rule);
            $message = FormRuleAst::elseActionMessage($rule);
            if ($message === '' && $severity !== 'pass') {
                $message = FormsLang::get('gates.default_message', 'This condition is not met.');
            }
        }

        return [
            'id' => $rule['id'] ?? null,
            'label' => $rule['name'] ?? null,
            'matched' => $matched,
            'branch' => $branch,
            'severity' => $severity,
            // passed = this rule did not apply a blocking outcome
            'passed' => ! ($branch !== null && $severity === 'block'),
            'message' => $branch !== null ? ($message !== '' ? $message : null) : null,
            'logic' => $logic,
            'rules' => $ruleResults,
        ];
    }
}
