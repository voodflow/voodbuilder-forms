<?php

declare(strict_types=1);

namespace Voodflow\VoodbuilderForms\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use Voodflow\VoodbuilderForms\Models\BuilderForm;

/**
 * Fired when a form action button is pressed (mid-form gate / verify).
 *
 * Forms does not interpret workflow outcomes — Voodflow (or the host) listens
 * and decides. Payload + server-resolved meta are attached for tags.
 *
 * @param  array<string, mixed>  $payload
 * @param  array<string, mixed>  $resolved
 * @param  array<string, mixed>  $meta
 * @param  array<string, mixed>  $action
 */
class FormActionTriggered
{
    use Dispatchable;
    use SerializesModels;

    /**
     * @param  array<string, mixed>  $payload
     * @param  array<string, mixed>  $resolved
     * @param  array<string, mixed>  $checkLog
     * @param  array<string, mixed>  $action
     * @param  array<string, mixed>  $meta
     */
    public function __construct(
        public readonly BuilderForm $form,
        public readonly string $actionId,
        public readonly array $action,
        public readonly array $payload,
        public readonly array $resolved,
        public readonly array $checkLog = [],
        public readonly bool $blocked = false,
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
            'action_id' => $this->actionId,
            'action' => $this->action,
            'blocked' => $this->blocked,
            'payload' => $this->payload,
            'resolved' => $this->resolved,
            'check_log' => $this->checkLog,
            'meta' => $this->meta,
            ...$this->payload,
        ];

        return [
            'data' => [$record],
            'count' => 1,
            'form_id' => $this->form->getKey(),
            'form_slug' => $this->form->slug,
            'action_id' => $this->actionId,
            'blocked' => $this->blocked,
            'payload' => $this->payload,
            'resolved' => $this->resolved,
            'check_log' => $this->checkLog,
            'meta' => $this->meta,
            ...$this->payload,
        ];
    }
}
