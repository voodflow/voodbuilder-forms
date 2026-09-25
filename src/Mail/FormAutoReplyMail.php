<?php

declare(strict_types=1);

namespace Voodflow\Vforms\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Voodflow\Vforms\Models\Form;
use Voodflow\Vforms\Models\FormSubmission;

final class FormAutoReplyMail extends Mailable
{
    use Queueable;
    use SerializesModels;

    /**
     * @param  array<string, mixed>  $payload
     */
    public function __construct(
        public readonly Form $form,
        public readonly ?FormSubmission $submission,
        public readonly array $payload,
        public readonly string $emailSubject,
        public readonly string $bodyText,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->emailSubject);
    }

    public function content(): Content
    {
        return new Content(
            htmlString: $this->buildBody(),
        );
    }

    private function buildBody(): string
    {
        return '<div style="font-family:system-ui,sans-serif;font-size:14px;color:#0f172a;line-height:1.5">'
            . '<p>' . nl2br(e($this->bodyText)) . '</p>'
            . '<p style="color:#64748b;font-size:12px">' . e($this->form->name) . '</p>'
            . '</div>';
    }
}
