<?php

declare(strict_types=1);

namespace Voodflow\Vforms\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use Voodflow\Vforms\Models\Form;

/**
 * Fired when a mid-form or submit check fails (block / warn).
 *
 * Useful for analytics and optional Voodflow side-effects without coupling
 * CheckEngine to workflow execution.
 *
 * @param  list<array<string, mixed>>  $failedChecks
 * @param  array<string, mixed>  $payload
 * @param  array<string, mixed>  $resolved
 */
class FormCheckFailed
{
    use Dispatchable;
    use SerializesModels;

    /**
     * @param  list<array<string, mixed>>  $failedChecks
     * @param  array<string, mixed>  $payload
     * @param  array<string, mixed>  $resolved
     */
    public function __construct(
        public readonly Form $form,
        public readonly string $trigger,
        public readonly array $failedChecks,
        public readonly array $payload,
        public readonly array $resolved,
    ) {}
}
