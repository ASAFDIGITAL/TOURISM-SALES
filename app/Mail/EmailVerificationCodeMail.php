<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class EmailVerificationCodeMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public string $code,
        public string $purpose = 'login',
        public string $lang = 'he',
        public int $expiresMinutes = 10,
    ) {
    }

    public function envelope(): Envelope
    {
        $subjectKey = $this->purpose === 'register'
            ? 'ui.email_otp_mail_subject_register'
            : 'ui.email_otp_mail_subject_login';

        return new Envelope(
            subject: __($subjectKey, [], $this->lang),
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.email-verification-code',
            with: [
                'code' => $this->code,
                'purpose' => $this->purpose,
                'lang' => $this->lang,
                'expiresMinutes' => $this->expiresMinutes,
            ],
        );
    }
}
