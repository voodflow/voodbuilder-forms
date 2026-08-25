<?php

declare(strict_types=1);

namespace Voodflow\Vforms\Support;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Throwable;
use Voodflow\Vforms\Events\FormRuleTriggered;
use Voodflow\Vforms\Models\Form;
use Voodflow\Vforms\Support\Rules\RuleActionRegistry;
use Voodflow\Voodflow\Jobs\ExecuteWorkflowJob;
use Voodflow\Voodflow\Models\Execution;
use Voodflow\Voodflow\Models\Workflow;

/**
 * Soft-gated runner: queue a Voodflow workflow when a rule action requests it,
 * and dispatch host-registered custom rule actions via RuleActionRegistry.
 */
final class FormRuleWorkflowRunner
{
    /**
     * @param  array<string, mixed>  $rule
     * @param  array<string, mixed>  $result
     * @param  array<string, mixed>  $payload
     * @param  array<string, mixed>  $resolved
     * @param  array<string, mixed>  $meta
     */
    public function handleBranch(
        Form $form,
        string $trigger,
        array $rule,
        array $result,
        array $payload,
        array $resolved,
        array $meta = [],
    ): void {
        if (function_exists('app') && app()->bound('events')) {
            event(new FormRuleTriggered($form, $trigger, $rule, $result, $payload, $resolved, $meta));
        }

        $branch = (string) ($result['branch'] ?? '');
        $actions = $branch === 'else'
            ? (is_array($rule['else_actions'] ?? null) ? $rule['else_actions'] : [])
            : (is_array($rule['actions'] ?? null) ? $rule['actions'] : []);

        $registry = function_exists('app') && app()->bound(RuleActionRegistry::class)
            ? app(RuleActionRegistry::class)
            : null;

        foreach ($actions as $action) {
            if (! is_array($action)) {
                continue;
            }

            $type = strtolower((string) ($action['type'] ?? ''));

            if ($type === 'trigger_workflow') {
                if (! VoodflowIntegration::enabled()) {
                    continue;
                }
                $workflowId = trim((string) ($action['workflow_id'] ?? ''));
                if ($workflowId === '') {
                    continue;
                }
                $this->queueWorkflow($workflowId, $form, $rule, $result, $payload, $resolved, $meta);

                continue;
            }

            if ($registry?->isCustom($type)) {
                try {
                    $registry->run($type, [
                        'form' => $form,
                        'trigger' => $trigger,
                        'rule' => $rule,
                        'result' => $result,
                        'action' => $action,
                        'payload' => $payload,
                        'resolved' => $resolved,
                        'meta' => $meta,
                    ]);
                } catch (Throwable $e) {
                    Log::warning('vforms: custom rule action failed', [
                        'type' => $type,
                        'form_id' => $form->getKey(),
                        'rule_id' => $rule['id'] ?? null,
                        'error' => $e->getMessage(),
                    ]);
                }
            }
        }
    }

    /**
     * @param  array<string, mixed>  $rule
     * @param  array<string, mixed>  $result
     * @param  array<string, mixed>  $payload
     * @param  array<string, mixed>  $resolved
     * @param  array<string, mixed>  $meta
     */
    private function queueWorkflow(
        string $workflowId,
        Form $form,
        array $rule,
        array $result,
        array $payload,
        array $resolved,
        array $meta,
    ): void {
        $workflowClass = Workflow::class;
        $executionClass = Execution::class;
        $jobClass = ExecuteWorkflowJob::class;

        if (! class_exists($workflowClass) || ! class_exists($executionClass) || ! class_exists($jobClass)) {
            return;
        }

        try {
            /** @var Model|null $workflow */
            $workflow = $workflowClass::query()
                ->whereKey($workflowId)
                ->where('status', 'active')
                ->first();

            if ($workflow === null) {
                Log::warning('Vforms: trigger_workflow skipped — workflow missing or inactive', [
                    'workflow_id' => $workflowId,
                    'form_id' => $form->getKey(),
                    'rule_id' => $rule['id'] ?? null,
                ]);

                return;
            }

            $context = FormRuleWorkflowContext::build($form, $rule, $result, $payload, $resolved, $meta);

            $executionTable = config('voodflow.table_names.executions', 'voodflow_executions');
            $executionData = [
                'workflow_id' => $workflow->getKey(),
                'trigger_type' => FormRuleTriggered::class,
                'status' => 'pending',
                'input_context' => $context,
            ];

            if (
                (bool) config('voodflow.tenancy.enabled')
                && Schema::hasColumn($executionTable, 'tenant_id')
                && filled($workflow->getAttribute('tenant_id'))
            ) {
                $executionData['tenant_id'] = (string) $workflow->getAttribute('tenant_id');
            }

            $execution = $executionClass::query()->create($executionData);
            $jobClass::dispatch($execution->getKey(), null);

            Log::info('Vforms: trigger_workflow queued', [
                'workflow_id' => $workflow->getKey(),
                'execution_id' => $execution->getKey(),
                'form_id' => $form->getKey(),
                'rule_id' => $rule['id'] ?? null,
            ]);
        } catch (Throwable $e) {
            Log::error('Vforms: trigger_workflow failed', [
                'workflow_id' => $workflowId,
                'form_id' => $form->getKey(),
                'rule_id' => $rule['id'] ?? null,
                'error' => $e->getMessage(),
            ]);
        }
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    public static function workflowSelectOptions(): array
    {
        if (! VoodflowIntegration::enabled()) {
            return [];
        }

        $workflowClass = Workflow::class;
        if (! class_exists($workflowClass)) {
            return [];
        }

        try {
            $rows = $workflowClass::query()
                ->where('status', 'active')
                ->orderBy('name')
                ->get(['id', 'name']);

            $out = [];
            foreach ($rows as $row) {
                $out[] = [
                    'value' => (string) $row->getKey(),
                    'label' => (string) ($row->getAttribute('name') ?: $row->getKey()),
                ];
            }

            return $out;
        } catch (Throwable) {
            return [];
        }
    }
}
