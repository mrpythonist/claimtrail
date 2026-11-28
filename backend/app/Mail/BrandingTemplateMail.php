<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * A rendered white-label email template (v2.1.1).
 *
 * The subject and body arrive already rendered: this class
 * only carries them into the mailer. The body is plain text
 * from the template, escaped and line-broken into HTML.
 * There is no real mailer in this deployment: the default
 * mailer is the log mailer, so a test send writes the mail
 * to the log and never claims a real delivery.
 */
class BrandingTemplateMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public string $renderedSubject,
        public string $renderedBody,
        public string $templateKey,
        public string $organizationName,
    ) {
        //
    }

    /**
     * Get the message envelope.
     */
    public function envelope(): Envelope
    {
        return new Envelope(
            subject: $this->renderedSubject,
        );
    }

    /**
     * Get the message content definition.
     */
    public function content(): Content
    {
        return new Content(
            htmlString: '<p>'.nl2br(e($this->renderedBody)).'</p>',
            with: [
                'template_key' => $this->templateKey,
                'organization_name' => $this->organizationName,
            ],
        );
    }
}
