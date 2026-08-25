<?php

declare(strict_types=1);

namespace Voodflow\Vforms\Support;

use Voodflow\Vforms\Models\Form;
use Voodflow\Vforms\Models\FormEvent;
use Voodflow\Vforms\Models\FormSubmission;
use Voodflow\Vforms\Support\Analytics\AnalyticsHooks;

/**
 * Lightweight form analytics — opt-in via config.analytics.enabled.
 */
final class AnalyticsTracker
{
    public function __construct(
        private readonly AnalyticsHooks $hooks,
    ) {}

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

        $session = isset($payload['session']) && is_string($payload['session'])
            ? $payload['session']
            : (isset($meta['session']) && is_string($meta['session']) ? $meta['session'] : null);

        if ($session !== null && $this->isDuplicateSessionEvent($form, $event, $session)) {
            return;
        }

        if (! $this->hooks->runBefore($form, $event, $submission, $payload, $meta)) {
            return;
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

        $this->hooks->runAfter($form, $event, $submission, $payload, $meta);
    }

    /**
     * Remounts / double script loads often re-fire view|start with the same tab session.
     */
    private function isDuplicateSessionEvent(Form $form, string $event, string $session): bool
    {
        if (! in_array($event, ['view', 'start'], true)) {
            return false;
        }

        if (! preg_match('/^[a-zA-Z0-9_-]{8,64}$/', $session)) {
            return false;
        }

        $hours = max(1, (int) config('vforms.analytics.session_dedupe_hours', 12));

        return FormEvent::query()
            ->where('form_id', $form->getKey())
            ->where('event', $event)
            ->where('created_at', '>=', now()->subHours($hours))
            ->where(function ($query) use ($session): void {
                $query->where('payload->session', $session);
            })
            ->exists();
    }
}
