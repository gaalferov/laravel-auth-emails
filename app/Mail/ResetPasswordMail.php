<?php

namespace App\Mail;

use App\Models\User;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Mailtrap\EmailHeader\CategoryHeader;
use Symfony\Component\Mime\Email;

class ResetPasswordMail extends Mailable
{
    public function __construct(public User $user, public string $token) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Reset Your Password',
            using: [
                fn (Email $message) => $message->getHeaders()->add(
                    new CategoryHeader('Password Reset')
                ),
            ],
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'mail.reset-password',
            with: [
                'resetUrl' => $this->buildResetUrl(),
            ],
        );
    }

    private function buildResetUrl(): string
    {
        return url(route('password.reset', [
            'token' => $this->token,
            'email' => $this->user->getEmailForPasswordReset(),
        ], false));
    }
}
