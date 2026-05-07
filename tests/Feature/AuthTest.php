<?php

namespace Tests\Feature;

use App\Mail\ResetPasswordMail;
use App\Mail\VerifyEmailMail;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Password;
use Mailtrap\EmailHeader\CategoryHeader;
use Symfony\Component\Mime\Email;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_page_loads(): void
    {
        $this->get('/register')->assertStatus(200)->assertSee('Create an account');
    }

    public function test_login_page_loads(): void
    {
        $this->get('/login')->assertStatus(200)->assertSee('Welcome back');
    }

    public function test_forgot_password_page_loads(): void
    {
        $this->get('/forgot-password')->assertStatus(200)->assertSee('Forgot your password');
    }

    public function test_user_can_register(): void
    {
        Mail::fake();

        $response = $this->post('/register', [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $response->assertRedirect('/verify-email');
        $this->assertDatabaseHas('users', ['email' => 'test@example.com']);
        $this->assertNull(User::where('email', 'test@example.com')->first()->email_verified_at);

        Mail::assertSent(VerifyEmailMail::class);
    }

    public function test_registration_validates_required_fields(): void
    {
        $response = $this->post('/register', []);
        $response->assertSessionHasErrors(['name', 'email', 'password']);
    }

    public function test_registration_rejects_duplicate_email(): void
    {
        User::create([
            'name' => 'Existing',
            'email' => 'test@example.com',
            'password' => 'password123',
        ]);

        $response = $this->post('/register', [
            'name' => 'New User',
            'email' => 'test@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $response->assertSessionHasErrors(['email']);
    }

    public function test_user_can_login(): void
    {
        $user = User::create([
            'name' => 'Test',
            'email' => 'test@example.com',
            'password' => 'password123',
        ]);
        $user->markEmailAsVerified();

        $response = $this->post('/login', [
            'email' => 'test@example.com',
            'password' => 'password123',
        ]);

        $response->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($user);
    }

    public function test_login_rejects_wrong_password(): void
    {
        User::create([
            'name' => 'Test',
            'email' => 'test@example.com',
            'password' => 'password123',
        ]);

        $response = $this->post('/login', [
            'email' => 'test@example.com',
            'password' => 'wrongpassword',
        ]);

        $response->assertSessionHasErrors(['email']);
        $this->assertGuest();
    }

    public function test_unverified_user_cannot_access_dashboard(): void
    {
        $user = User::create([
            'name' => 'Test',
            'email' => 'test@example.com',
            'password' => 'password123',
        ]);

        $this->actingAs($user)
            ->get('/dashboard')
            ->assertRedirect('/verify-email');
    }

    public function test_verified_user_can_access_dashboard(): void
    {
        $user = User::create([
            'name' => 'Test',
            'email' => 'test@example.com',
            'password' => 'password123',
        ]);
        $user->markEmailAsVerified();

        $this->actingAs($user)
            ->get('/dashboard')
            ->assertStatus(200)
            ->assertSee('Welcome, Test');
    }

    public function test_guest_cannot_access_dashboard(): void
    {
        $this->get('/dashboard')->assertRedirect('/login');
    }

    public function test_password_reset_sends_email(): void
    {
        Mail::fake();

        User::create([
            'name' => 'Test',
            'email' => 'test@example.com',
            'password' => 'password123',
        ]);

        $this->post('/forgot-password', ['email' => 'test@example.com']);

        Mail::assertSent(ResetPasswordMail::class);
    }

    public function test_password_reset_does_not_reveal_nonexistent_email(): void
    {
        $response = $this->post('/forgot-password', ['email' => 'nobody@example.com']);
        $response->assertSessionHas('status');
        $response->assertSessionDoesntHaveErrors();
    }

    public function test_user_can_reset_password(): void
    {
        Mail::fake();

        $user = User::create([
            'name' => 'Test',
            'email' => 'test@example.com',
            'password' => 'oldpassword123',
        ]);

        $token = Password::createToken($user);

        $response = $this->post('/reset-password', [
            'token' => $token,
            'email' => 'test@example.com',
            'password' => 'newpassword123',
            'password_confirmation' => 'newpassword123',
        ]);

        $response->assertRedirect('/login');
        $this->assertTrue(auth()->attempt([
            'email' => 'test@example.com',
            'password' => 'newpassword123',
        ]));
    }

    public function test_password_reset_rejects_expired_token(): void
    {
        $user = User::create([
            'name' => 'Test',
            'email' => 'test@example.com',
            'password' => 'password123',
        ]);

        $response = $this->post('/reset-password', [
            'token' => 'invalid-token',
            'email' => 'test@example.com',
            'password' => 'newpassword123',
            'password_confirmation' => 'newpassword123',
        ]);

        $response->assertSessionHasErrors(['email']);
    }

    public function test_user_can_logout(): void
    {
        $user = User::create([
            'name' => 'Test',
            'email' => 'test@example.com',
            'password' => 'password123',
        ]);
        $user->markEmailAsVerified();

        $this->actingAs($user)->post('/logout')->assertRedirect('/');
        $this->assertGuest();
    }

    public function test_register_lowercases_the_email(): void
    {
        Mail::fake();

        $this->post('/register', [
            'name' => 'Mixed Case',
            'email' => 'Mixed.Case@Example.COM',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertRedirect('/verify-email');

        $this->assertDatabaseHas('users', ['email' => 'mixed.case@example.com']);
    }

    public function test_verify_email_mailable_attaches_mailtrap_category_header(): void
    {
        $user = User::create([
            'name' => 'Test',
            'email' => 'test@example.com',
            'password' => 'password123',
        ]);

        $email = new Email;
        foreach ((new VerifyEmailMail($user))->envelope()->using as $callback) {
            $callback($email);
        }

        $this->assertTrue($email->getHeaders()->has('category'));
        $header = $email->getHeaders()->get('category');
        $this->assertInstanceOf(CategoryHeader::class, $header);
        $this->assertSame('Email Verification', $header->getValue());
    }

    public function test_reset_password_mailable_attaches_mailtrap_category_header(): void
    {
        $user = User::create([
            'name' => 'Test',
            'email' => 'test@example.com',
            'password' => 'password123',
        ]);

        $email = new Email;
        foreach ((new ResetPasswordMail($user, 'fake-token'))->envelope()->using as $callback) {
            $callback($email);
        }

        $this->assertTrue($email->getHeaders()->has('category'));
        $header = $email->getHeaders()->get('category');
        $this->assertInstanceOf(CategoryHeader::class, $header);
        $this->assertSame('Password Reset', $header->getValue());
    }
}
