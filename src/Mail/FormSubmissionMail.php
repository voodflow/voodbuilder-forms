<?php

declare(strict_types=1);

namespace Voodflow\VoodbuilderForms\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Voodflow\VoodbuilderForms\Models\BuilderForm;
use Voodflow\VoodbuilderForms\Models\BuilderFormSubmission;

final class FormSubmissionMail extends Mailable
{
    use Queueable;
    use SerializesModels;

    /**
     * @param  array<string, mixed>  $payload
     * @param  array<string, mixed>  $resolved
     */
    public function __construct(
        public readonly BuilderForm $form,
        public readonly ?BuilderFormSubmission $submission,
        public readonly array $payload,
        public readonly array $resolved,
        public readonly string $emailSubject,
        public readonly ?string $replyToAddress = null,
    ) {}

    public function envelope(): Envelope
    {
        $envelope = new Envelope(subject: $this->emailSubject);

        if (filled($this->replyToAddress) && filter_var($this->replyToAddress, FILTER_VALIDATE_EMAIL)) {
            $envelope->replyTo($this->replyToAddress);
        }

        return $envelope;
    }

    public function content(): Content
    {
        return new Content(
            htmlString: $this->buildBody(),
        );
    }

    private function buildBody(): string
    {
        $rows = '';
        foreach ($this->payload as $key => $value) {
            if (! is_string($key)) {
                continue;
            }
            $display = is_scalar($value) || $value === null
                ? (string) ($value ?? '')
                : (json_encode($value, JSON_UNESCAPED_UNICODE) ?: '');
            $rows .= '<tr><th style="text-align:left;padding:.35rem .5rem;border-bottom:1px solid #e2e8f0">'
                .e($key)
                .'</th><td style="padding:.35rem .5rem;border-bottom:1px solid #e2e8f0">'
                .nl2br(e($display))
                .'</td></tr>';
        }

        $id = $this->submission?->getKey() ?? 'n/a';

        return '<div style="font-family:system-ui,sans-serif;font-size:14px;color:#0f172a">'
            .'<p>New submission for <strong>'.e($this->form->name).'</strong>.</p>'
            .'<p>Submission ID: <code>'.e((string) $id).'</code></p>'
            .'<table style="border-collapse:collapse;width:100%;max-width:640px">'.$rows.'</table>'
            .'</div>';
    }
}
