<?php

declare(strict_types=1);

namespace Voodflow\Vforms\Support;

use Voodflow\Vforms\Models\Form;
use Voodflow\Vforms\Models\FormEvent;
use Voodflow\Vforms\Models\FormSubmission;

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
        Form $form,
        string $event,
        ?FormSubmission $submission = null,
        array $payload = [],
        array $meta = [],
    ): void {
        if (! (bool) config('vforms.analytics.enabled', true)) {
            return;
        }

        if (! preg_match('/^[a-z0-9_.-]{1,64}$/i', $event)) {
            return;
        }

        if (isset($meta['source']) && ! array_key_exists('source', $payload)) {
            $payload['source'] = $meta['source'];
        }
        if (isset($meta['embed_origin']) && ! array_key_exists('embed_origin', $payload)) {
            $payload['embed_origin'] = $meta['embed_origin'];
        }

        FormEvent::query()->create([
            'form_id' => $form->getKey(),
            'submission_id' => $submission?->getKey(),
            'event' => $event,
            'payload' => $payload === [] ? null : $payload,
            'channel' => isset($meta['source'])
                ? mb_substr((string) $meta['source'], 0, 16)
                : (isset($meta['channel']) ? mb_substr((string) $meta['channel'], 0, 16) : null),
            'ip_hash' => isset($meta['ip']) ? hash('sha256', (string) $meta['ip']) : null,
        ]);
    }
}
