<?php

declare(strict_types=1);

namespace Voodflow\Vforms\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use Voodflow\Vforms\Models\Form;

/**
 * Fired when a form rule THEN/ELSE branch runs (including trigger_workflow).
 *
 * Forms stays decoupled: Voodflow may listen or FormRuleWorkflowRunner may
 * queue a specific workflow by id when the action requests it.
 *
 * @param  array<string, mixed>  $rule
 * @param  array<string, mixed>  $result
 * @param  array<string, mixed>  $payload
 * @param  array<string, mixed>  $resolved
 */
class FormRuleTriggered
{
    use Dispatchable;
    use SerializesModels;

    /**
     * @param  array<string, mixed>  $rule
     * @param  array<string, mixed>  $result
     * @param  array<string, mixed>  $payload
     * @param  array<string, mixed>  $resolved
     * @param  array<string, mixed>  $meta
     */
    public function __construct(
        public readonly Form $form,
        public readonly string $trigger,
        public readonly array $rule,
        public readonly array $result,
        public readonly array $payload,
        public readonly array $resolved,
        public readonly array $meta = [],
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function toWorkflowArray(): array
    {
        $record = [
            'form_id' => $this->form->getKey(),
            'form_slug' => $this->form->slug,
            'form_name' => $this->form->name,
            'trigger' => $this->trigger,
            'rule_id' => $this->rule['id'] ?? null,
            'rule_name' => $this->rule['name'] ?? null,
            'branch' => $this->result['branch'] ?? null,
            'severity' => $this->result['severity'] ?? null,
            'message' => $this->result['message'] ?? null,
            'payload' => $this->payload,
            'resolved' => $this->resolved,
            'meta' => $this->meta,
            ...$this->payload,
        ];

        return [
            'data' => [$record],
            'count' => 1,
            'form_id' => $this->form->getKey(),
            'form_slug' => $this->form->slug,
            'trigger' => $this->trigger,
            'rule_id' => $this->rule['id'] ?? null,
            'branch' => $this->result['branch'] ?? null,
            'payload' => $this->payload,
            'resolved' => $this->resolved,
            'meta' => $this->meta,
            ...$this->payload,
        ];
    }
}
