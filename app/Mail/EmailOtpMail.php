<?php

namespace App\Mail;

use App\Models\EmailOtpChallenge;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class EmailOtpMail extends Mailable
{
    public function __construct(
        private readonly string $code,
        private readonly string $purpose,
        private readonly string $language,
    ) {}

    public function envelope(): Envelope
    {
        $subject = $this->purpose === EmailOtpChallenge::RESET
            ? 'email_otp.reset_subject'
            : 'email_otp.verify_subject';

        return new Envelope(subject: __($subject, locale: $this->language));
    }

    public function content(): Content
    {
        return new Content(
            text: 'mail.email-otp',
            with: ['body' => __('email_otp.body', ['code' => $this->code], $this->language)],
        );
    }
}
