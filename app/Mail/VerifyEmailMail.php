<?php

namespace App\Mail;

use App\Models\User;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\URL;
use Mailtrap\EmailHeader\CategoryHeader;
use Symfony\Component\Mime\Email;

class VerifyEmailMail extends Mailable
{
    public function __construct(public User $user) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Verify Your Email Address',
            using: [
                fn (Email $message) => $message->getHeaders()->add(
                    new CategoryHeader('Email Verification')
                ),
            ],
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'mail.verify-email',
            with: [
                'verificationUrl' => $this->buildVerificationUrl(),
            ],
        );
    }

    private function buildVerificationUrl(): string
    {
        return URL::temporarySignedRoute(
            'verification.verify',
            Carbon::now()->addMinutes(Config::get('auth.verification.expire', 60)),
            ['id' => $this->user->getKey(), 'hash' => sha1($this->user->getEmailForVerification())]
        );
    }
}
