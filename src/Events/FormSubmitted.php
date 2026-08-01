<?php

declare(strict_types=1);

namespace Voodflow\VoodbuilderForms\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use Voodflow\VoodbuilderForms\Models\BuilderForm;
use Voodflow\VoodbuilderForms\Models\BuilderFormSubmission;

/**
 * Fired after a public form submit passes validation + on_submit checks.
 *
 * Intentionally does NOT implement Voodflow contracts: Forms must boot without
 * voodflow/voodflow. When Voodflow is present, FormsVoodflowServiceProvider
 * registers this event and PayloadFactory serialises public properties; the
 * flattened helpers below keep workflow tags usable.
 *
 * Host apps can listen without Voodflow:
 *   Event::listen(FormSubmitted::class, fn ($e) => …);
 */
class FormSubmitted
{
    use Dispatchable;
    use SerializesModels;

    /**
     * @param  array<string, mixed>  $payload
     * @param  array<string, mixed>  $resolved
     * @param  list<array<string, mixed>>  $checkLog
     * @param  array<string, mixed>  $meta
     */
    public function __construct(
        public readonly BuilderForm $form,
        public readonly ?BuilderFormSubmission $submission,
        public readonly array $payload,
        public readonly array $resolved,
        public readonly array $checkLog,
        public readonly array $meta = [],
    ) {}

    /**
     * Flat array suitable for Voodflow tags / mail nodes / analytics.
     *
     * @return array<string, mixed>
     */
    public function toWorkflowArray(): array
    {
        $record = [
            'form_id' => $this->form->getKey(),
            'form_slug' => $this->form->slug,
            'form_name' => $this->form->name,
            'submission_id' => $this->submission?->getKey(),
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
            'submission_id' => $this->submission?->getKey(),
            'payload' => $this->payload,
            'resolved' => $this->resolved,
            'check_log' => $this->checkLog,
            'meta' => $this->meta,
            ...$this->payload,
        ];
    }
}
