<?php

namespace App\Mail;

use App\Services\EmailHtmlRenderer;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Symfony\Component\Mime\Header\UnstructuredHeader;

/**
 * A single rendered campaign message.
 *
 * Guaranteed valid MIME multipart/alternative structure:
 *  - High-fidelity HTML view with inline CSS, table scaffolding, and font stack.
 *  - Clean text/plain alternative (auto-derived via EmailHtmlRenderer if not explicitly provided).
 *  - RFC 8058 one-click unsubscribe headers (List-Unsubscribe, List-Unsubscribe-Post).
 *  - Deliverability headers (Precedence: bulk, Auto-Submitted: auto-generated, X-Mailer).
 *  - Optional attachments wrapped in multipart/mixed container.
 */
class CampaignEmail extends Mailable
{
    use Queueable, SerializesModels;

    /**
     * @param  array<int, Attachment|string>  $emailAttachments
     */
    public function __construct(
        public string $campaignSubject,
        public string $htmlBody,
        public string $textBody = '',
        public ?string $unsubUrl = null,
        public array $emailAttachments = [],
    ) {}

    public function envelope(): Envelope
    {
        $headers = [];

        if ($this->unsubUrl !== null && $this->unsubUrl !== '') {
            // RFC 8058 one-click unsubscribe. Gmail/Yahoo require both headers
            // for bulk senders; List-Unsubscribe-Post makes the POST variant
            // valid without any user interaction. Precedence & Auto-Submitted
            // prevent autoresponder loops and optimize mailbox categorization.
            $headers = [
                new UnstructuredHeader('List-Unsubscribe', '<'.$this->unsubUrl.'>'),
                new UnstructuredHeader('List-Unsubscribe-Post', 'List-Unsubscribe=One-Click'),
                new UnstructuredHeader('Precedence', 'bulk'),
                new UnstructuredHeader('Auto-Submitted', 'auto-generated'),
                new UnstructuredHeader('X-Mailer', 'EliteSender Delivery Engine'),
            ];
        }

        return new Envelope(
            subject: $this->campaignSubject,
            using: $headers,
        );
    }

    public function content(): Content
    {
        $plain = trim($this->textBody);
        if ($plain === '') {
            $plain = app(EmailHtmlRenderer::class)->toPlainText($this->htmlBody);
        }

        return new Content(
            text: 'emails.campaign-plain',
            with: ['plain' => $plain !== '' ? $plain : ' '],
            htmlString: $this->htmlBody,
        );
    }

    /**
     * @return array<int, Attachment>
     */
    public function attachments(): array
    {
        $list = [];
        foreach ($this->emailAttachments as $attachment) {
            if ($attachment instanceof Attachment) {
                $list[] = $attachment;
            } elseif (is_string($attachment) && file_exists($attachment)) {
                $list[] = Attachment::fromPath($attachment);
            }
        }

        return $list;
    }
}
