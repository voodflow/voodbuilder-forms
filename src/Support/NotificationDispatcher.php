<?php

declare(strict_types=1);

namespace Voodflow\VoodbuilderForms\Support;

use Illuminate\Support\Facades\Mail;
use Voodflow\VoodbuilderForms\Mail\FormSubmissionMail;
use Voodflow\VoodbuilderForms\Models\BuilderForm;
use Voodflow\VoodbuilderForms\Models\BuilderFormSubmission;

/**
 * Optional email notifications after a successful submit.
 *
 * Configured per-form under schema.settings.notifications:
 *   enabled, to[], subject, reply_to
 */
final class NotificationDispatcher
{
    /**
     * @param  array<string, mixed>  $payload
     * @param  array<string, mixed>  $resolved
     */
    public function dispatch(
        BuilderForm $form,
        ?BuilderFormSubmission $submission,
        array $payload,
        array $resolved,
    ): void {
        if (! (bool) config('voodbuilder-forms.notifications.enabled', true)) {
            return;
        }

        $settings = $form->settings();
        $notifications = is_array($settings['notifications'] ?? null) ? $settings['notifications'] : [];

        if (! ($notifications['enabled'] ?? false)) {
            return;
        }

        $to = $notifications['to'] ?? [];
        if (is_string($to)) {
            $to = array_filter(array_map('trim', explode(',', $to)));
        }
        if (! is_array($to) || $to === []) {
            return;
        }

        $recipients = [];
        foreach ($to as $email) {
            if (is_string($email) && filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $recipients[] = $email;
            }
        }

        if ($recipients === []) {
            return;
        }

        $mailable = new FormSubmissionMail(
            $form,
            $submission,
            $payload,
            $resolved,
            (string) ($notifications['subject'] ?? ('New submission: '.$form->name)),
            isset($notifications['reply_to']) && is_string($notifications['reply_to'])
                ? $notifications['reply_to']
                : null,
        );

        $pending = Mail::to($recipients);

        try {
            $pending->send($mailable);
        } catch (\Throwable) {
            // Host mail misconfiguration must not break submit.
        }
    }
}
