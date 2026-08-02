<?php

declare(strict_types=1);

namespace Voodflow\VoodbuilderForms\Support;

use Voodflow\VoodbuilderForms\Models\BuilderForm;
use Voodflow\VoodbuilderForms\Models\BuilderFormEvent;
use Voodflow\VoodbuilderForms\Models\BuilderFormSubmission;

/**
 * Lightweight form analytics — opt-in via config.analytics.enabled.
 */
final class AnalyticsTracker
{
    /**
     * @param  array<string, mixed>  $payload
     * @param  array<string, mixed>  $meta
     */
    public function track(
        BuilderForm $form,
        string $event,
        ?BuilderFormSubmission $submission = null,
        array $payload = [],
        array $meta = [],
    ): void {
        if (! (bool) config('voodbuilder-forms.analytics.enabled', true)) {
            return;
        }

        if (! preg_match('/^[a-z0-9_.-]{1,64}$/i', $event)) {
            return;
        }

        BuilderFormEvent::query()->create([
            'form_id' => $form->getKey(),
            'submission_id' => $submission?->getKey(),
            'event' => $event,
            'payload' => $payload === [] ? null : $payload,
            'channel' => isset($meta['channel']) ? mb_substr((string) $meta['channel'], 0, 16) : null,
            'ip_hash' => isset($meta['ip']) ? hash('sha256', (string) $meta['ip']) : null,
        ]);
    }
}
