# Laravel Auth: Password Reset & Email Verification

A Laravel application with user registration, email verification, and password reset - all emails sent via [Mailtrap](https://mailtrap.io) transactional API.

## How It Works

```
User registers
      |
      v
  Account created (email_verified_at = null)
      |
      v
  Verification email sent via Mailtrap ──> User clicks signed link
      |                                          |
      v                                          v
  Unverified: blocked from               email_verified_at set
  protected routes                        ──> Dashboard accessible
      
User forgets password
      |
      v
  Reset email sent via Mailtrap ──> User clicks time-limited link
      |                                    |
      v                                    v
  Token stored (hashed)              New password form
  in password_reset_tokens           ──> Password updated
```

## Features

- **Email Verification** - Registration sends a signed verification link; clicking it sets `email_verified_at`
- **Password Reset** - Secure, time-limited token sent via email; expired tokens are rejected
- **Rate Limiting** - `/register`, `/login`, `/forgot-password`, and `/verify-email/resend` are throttled to discourage brute-force and abuse
- **Anti-Enumeration on Password Reset** - Forgot-password always returns a generic success message, whether or not the email exists
- **Route Protection** - Unverified users see "please verify" notice and cannot access protected routes
- **HTML Email Templates** - Clean, responsive email templates for both flows
- **Mailtrap Categories** - Emails tagged with the SDK's `CategoryHeader` so they show up in the Mailtrap dashboard category filter
- **Graceful Error Handling** - Invalid/expired tokens show user-facing error messages, and email-send failures surface to the user instead of silently dropping

## Prerequisites

- PHP 8.3+
- [Composer](https://getcomposer.org/)
- [Mailtrap account](https://mailtrap.io) with a verified sending domain

## Setup

1. **Clone and install**

```bash
git clone https://github.com/gaalferov/laravel-auth-emails.git
cd laravel-auth-emails
composer install
```

2. **Configure environment**

```bash
cp .env.example .env
php artisan key:generate
```

3. **Set your Mailtrap credentials** in `.env`

```
MAILTRAP_API_KEY=your_mailtrap_api_key
MAIL_FROM_ADDRESS=hello@yourdomain.com
```

4. **Create the database and run migrations**

```bash
touch database/database.sqlite
php artisan migrate
```

5. **Run the app**

```bash
php artisan serve
```

6. **Open** [http://localhost:8000](http://localhost:8000)

## Walkthrough

1. **Register** at `/register` - enter name, email, password
2. **Check your inbox** - a verification email arrives via Mailtrap
3. **Click the verification link** - you're redirected to the dashboard
4. **Try accessing `/dashboard` without verifying** - you'll see the "please verify" notice
5. **Password reset** - log out, click "Forgot password?" on the login page, enter your email
6. **Check your inbox again** - a reset email arrives with a time-limited link
7. **Click the reset link** - set a new password and log in

## Project Structure

```
app/
  Http/Controllers/
    Auth/
      RegisterController.php       # Registration form + user creation
      LoginController.php          # Login/logout
      VerificationController.php   # Email verification + resend
      ForgotPasswordController.php # Request password reset link
      ResetPasswordController.php  # Reset form + password update
    DashboardController.php        # Protected dashboard
  Mail/
    VerifyEmailMail.php            # Verification email (custom Mailable)
    ResetPasswordMail.php          # Password reset email (custom Mailable)
  Models/
    User.php                       # MustVerifyEmail + custom mail methods
config/
  auth.php                         # Token expiry settings (60 min default)
  mail.php                         # Mailtrap mailer config
routes/
  web.php                          # All auth & protected routes
resources/views/
  layouts/app.blade.php            # Base layout (Tailwind CDN)
  auth/
    register.blade.php             # Registration form
    login.blade.php                # Login form
    verify-email.blade.php         # "Please verify" notice
    forgot-password.blade.php      # Request reset link
    reset-password.blade.php       # New password form
  dashboard.blade.php              # Protected dashboard
  mail/
    verify-email.blade.php         # HTML email template
    reset-password.blade.php       # HTML email template
```

## Key Integration Points

### Mailtrap Laravel Bridge

The `railsware/mailtrap-php` package provides a Laravel mail transport:

```
MAIL_MAILER=mailtrap
MAILTRAP_API_KEY=your_key
```

### Custom Mailables Instead of Notifications

Laravel's default auth uses Notification classes for email. This app overrides `sendEmailVerificationNotification()` and `sendPasswordResetNotification()` on the User model to send custom Mailable classes instead - giving full control over the HTML template:

```php
// User.php
public function sendEmailVerificationNotification(): void
{
    Mail::to($this->email)->send(new VerifyEmailMail($this));
}

public function sendPasswordResetNotification($token): void
{
    Mail::to($this->email)->send(new ResetPasswordMail($this, $token));
}
```

### Email Categories

Each email is tagged with a Mailtrap category using the SDK's `CategoryHeader` class added inside the `using:` callback on the Mailable's `Envelope`. The Mailtrap API transport reads the header and maps it to the dashboard category filter.

```php
use Mailtrap\EmailHeader\CategoryHeader;
use Symfony\Component\Mime\Email;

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
```

> **Note:** A plain `X-MT-Category` text header has no effect with the Mailtrap API transport. Use the SDK's `CategoryHeader` class via `Envelope`'s `using:` callback for the category to surface in the Mailtrap dashboard.

### Signed & Time-Limited URLs

Verification links use Laravel's signed URLs (tamper-proof). Password reset tokens expire after 60 minutes (configurable in `config/auth.php`).

## Links

- [Mailtrap Email API docs](https://mailtrap.io/email-api)
- [Mailtrap PHP SDK](https://github.com/railsware/mailtrap-php)
- [Mailtrap Laravel integration guide](https://mailtrap.io/blog/send-email-in-laravel/)

## License

MIT
