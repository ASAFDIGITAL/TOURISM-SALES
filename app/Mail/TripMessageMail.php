<?php

namespace App\Mail;

use App\Models\Trip;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class TripMessageMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public Trip $trip,
        public string $subjectLine,
        public string $bodyText,
        public string $localeCode = 'he',
        public ?string $pdfContent = null,
        public ?string $pdfFilename = null,
        public ?string $senderName = null,
        public ?string $trackingUrl = null,
    ) {}

    public function envelope(): Envelope
    {
        $tenant = $this->trip->tenant;
        $fromAddress = (string) config('mail.from.address', 'info@asafdigital.com');
        $fromName = trim((string) ($this->senderName ?: ($tenant?->name ?: config('mail.from.name', 'TOURISM-SALES'))));

        $replyTo = [];
        if ($tenant && !empty($tenant->email) && filter_var($tenant->email, FILTER_VALIDATE_EMAIL)) {
            $replyTo[] = new Address($tenant->email, $fromName);
        }

        return new Envelope(
            from: new Address($fromAddress, $fromName),
            replyTo: $replyTo,
            subject: $this->subjectLine,
        );
    }

    public function content(): Content
    {
        $tenant = $this->trip->tenant;

        return new Content(
            view: 'emails.trip-message',
            with: [
                'trip' => $this->trip,
                'tenant' => $tenant,
                'logoFilePath' => $this->resolveTenantLogoPath($tenant?->logo_path),
                'subjectLine' => $this->subjectLine,
                'bodyText' => $this->bodyText,
                'localeCode' => $this->localeCode,
                'trackingUrl' => $this->trackingUrl,
            ],
        );
    }

    private function resolveTenantLogoPath(?string $logoPath): ?string
    {
        if (empty($logoPath)) {
            return null;
        }

        $candidates = [
            storage_path('app/public/' . ltrim($logoPath, '/')),
            storage_path('app/private/' . ltrim($logoPath, '/')),
        ];

        foreach ($candidates as $path) {
            if (is_file($path) && is_readable($path)) {
                $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
                if (in_array($ext, ['png', 'jpg', 'jpeg', 'gif', 'webp'], true)) {
                    return $path;
                }
            }
        }

        return null;
    }

    /**
     * @return array<int, Attachment>
     */
    public function attachments(): array
    {
        if (!$this->pdfContent || !$this->pdfFilename) {
            return [];
        }

        return [
            Attachment::fromData(fn () => $this->pdfContent, $this->pdfFilename)
                ->withMime('application/pdf'),
        ];
    }
}
