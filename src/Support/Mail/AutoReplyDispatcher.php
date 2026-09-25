<?php

declare(strict_types=1);

namespace Voodflow\Vforms\Support\Mail;

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Voodflow\Vforms\Http\Controllers\FormSubmissionConfirmController;
use Voodflow\Vforms\Mail\FormAutoReplyMail;
use Voodflow\Vforms\Models\Form;
use Voodflow\Vforms\Models\FormSubmission;
use Voodflow\Vforms\Support\FormsLang;

/**
 * Optional auto-reply to the submitter (+ optional double opt-in note).
 *
 * Per-form: schema.settings.auto_reply {
 *   enabled, email_field, subject, body?, double_opt_in?
 * }
 *
 * Double opt-in currently appends a confirmation note to the mail body.
 * A dedicated confirm endpoint can hook this later without schema changes.
 */
final class AutoReplyDispatcher
{
    /**
     * @param  array<string, mixed>  $payload
     * @param  array<string, mixed>  $resolved
     */
    public function dispatch(
        Form $form,
        ?FormSubmission $submission,
        array $payload,
        array $resolved,
    ): void {
        unset($resolved);

        if (! (bool) config('vforms.notifications.enabled', true)) {
            return;
        }

        $settings = $form->settings();
        $autoReply = is_array($settings['auto_reply'] ?? null) ? $settings['auto_reply'] : [];

        if (! ($autoReply['enabled'] ?? false)) {
            return;
        }

        $emailField = trim((string) ($autoReply['email_field'] ?? 'email'));
        $to = $payload[$emailField] ?? null;
        if (! is_string($to) || ! filter_var($to, FILTER_VALIDATE_EMAIL)) {
            Log::warning('vforms: auto-reply enabled but submitter email missing/invalid', [
                'form_id' => $form->getKey(),
                'email_field' => $emailField,
            ]);

            return;
        }

        $subject = trim((string) ($autoReply['subject'] ?? ''));
        if ($subject === '') {
            $subject = 'We received your submission: ' . $form->name;
        }

        $body = trim((string) ($autoReply['body'] ?? ''));
        if ($body === '') {
            $body = (string) ($settings['success_message'] ?? 'Thank you. Your submission was received.');
        }

        if ((bool) ($autoReply['double_opt_in'] ?? false)) {
            if ($submission !== null) {
                $resolved = is_array($submission->resolved) ? $submission->resolved : [];
                $resolved['_doi'] = [
                    'pending' => true,
                    'confirmed_at' => null,
                    'requested_at' => now()->toIso8601String(),
                ];
                $submission->forceFill(['resolved' => $resolved])->save();

                $confirmUrl = FormSubmissionConfirmController::signedUrl($submission);
                $body .= "\n\n" . FormsLang::get(
                    'notifications.doi_confirm_link',
                    'Please confirm your email by visiting this link:',
                ) . "\n" . $confirmUrl;
            } else {
                $body .= "\n\n" . FormsLang::get(
                    'notifications.doi_confirm_note',
                    'Please confirm your email to complete this request.',
                );
            }
        }

        $mailable = new FormAutoReplyMail($form, $submission, $payload, $subject, $body);

        try {
            Mail::to($to)->send($mailable);
        } catch (\Throwable $e) {
            Log::warning('vforms: failed to send auto-reply', [
                'form_id' => $form->getKey(),
                'error' => $e->getMessage(),
            ]);
        }
    }
}
