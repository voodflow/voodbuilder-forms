<?php

declare(strict_types=1);

namespace Voodflow\Vforms\Support\Webhooks;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Voodflow\Vforms\Models\Form;
use Voodflow\Vforms\Models\FormSubmission;
use Voodflow\Vforms\Support\RuntimeSecurity;

/**
 * Native outbound webhook on successful submit (no Voodflow required).
 *
 * Per-form: schema.settings.webhook { enabled, url, secret?, timeout? }
 * Global kill-switch: config('vforms.webhooks.enabled').
 */
final class FormWebhookDispatcher
{
    /**
     * @param  array<string, mixed>  $payload
     * @param  array<string, mixed>  $resolved
     * @param  array<string, mixed>  $meta
     */
    public function dispatch(
        Form $form,
        ?FormSubmission $submission,
        array $payload,
        array $resolved,
        array $meta = [],
    ): void {
        if (! (bool) config('vforms.webhooks.enabled', true)) {
            return;
        }

        $settings = $form->settings();
        $webhook = is_array($settings['webhook'] ?? null) ? $settings['webhook'] : [];

        if (! ($webhook['enabled'] ?? false)) {
            return;
        }

        $url = trim((string) ($webhook['url'] ?? ''));
        if ($url === '' || ! RuntimeSecurity::isSafeHttpUrl($url)) {
            Log::warning('vforms: webhook enabled but URL missing or unsafe', [
                'form_id' => $form->getKey(),
                'form_slug' => $form->slug,
            ]);

            return;
        }

        $body = [
            'event' => 'form.submitted',
            'form' => [
                'id' => $form->getKey(),
                'slug' => $form->slug,
                'name' => $form->name,
            ],
            'submission' => $submission === null ? null : [
                'id' => $submission->getKey(),
                'number' => $submission->submission_number,
                'status' => $submission->status?->value ?? (string) $submission->status,
                'created_at' => $submission->created_at?->toIso8601String(),
            ],
            'payload' => $payload,
            'resolved' => $resolved,
            'meta' => [
                'source' => $meta['source'] ?? null,
                'locale' => $meta['locale'] ?? null,
                'page_path' => $meta['page_path'] ?? null,
            ],
        ];

        $json = json_encode($body, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        $secret = trim((string) ($webhook['secret'] ?? ''));
        $timeout = max(1, min(30, (int) ($webhook['timeout'] ?? config('vforms.webhooks.timeout', 10))));
        $connectTimeout = max(1, min(10, (int) config('vforms.webhooks.connect_timeout', 5)));

        $headers = [
            'Content-Type' => 'application/json',
            'User-Agent' => 'VformsWebhook/1.0',
            'X-Vforms-Event' => 'form.submitted',
            'X-Vforms-Form-Id' => (string) $form->getKey(),
        ];

        if ($secret !== '') {
            $headers['X-Vforms-Signature'] = 'sha256=' . hash_hmac('sha256', $json, $secret);
        }

        try {
            // Disable redirects so a public webhook URL cannot bounce to an internal host.
            $response = Http::withHeaders($headers)
                ->timeout($timeout)
                ->connectTimeout($connectTimeout)
                ->withoutRedirecting()
                ->withBody($json, 'application/json')
                ->post($url);

            if (! $response->successful()) {
                Log::warning('vforms: webhook returned non-success status', [
                    'form_id' => $form->getKey(),
                    'status' => $response->status(),
                ]);
            }
        } catch (\Throwable $e) {
            Log::warning('vforms: webhook dispatch failed', [
                'form_id' => $form->getKey(),
                'form_slug' => $form->slug,
                'error' => $e->getMessage(),
            ]);
        }
    }
}
