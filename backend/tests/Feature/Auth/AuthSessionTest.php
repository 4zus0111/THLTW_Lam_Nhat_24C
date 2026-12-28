<?php

namespace Tests\Feature\Auth;

use App\Mail\OtpMail;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class AuthSessionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Mail::fake();
        $this->withHeader('Origin', 'http://localhost:3000');
    }

    public function test_register_creates_unverified_customer_without_session(): void
    {
        $this->postJson('/api/v1/auth/register', [
            'name' => 'Nguyễn Văn A',
            'email' => ' A@Example.com ',
            'password' => 'matkhau123',
            'password_confirmation' => 'matkhau123',
            'role' => 'admin',
        ])
            ->assertCreated()
            ->assertJsonPath('data.email', 'a@example.com')
            ->assertJsonPath('data.role', 'customer')
            ->assertJsonPath('data.email_verified_at', null)
            ->assertJsonMissingPath('data.password');

        $this->assertGuest('web');
        Mail::assertQueued(OtpMail::class, fn (OtpMail $mail): bool => $mail->hasTo('a@example.com'));
    }

    public function test_register_rejects_duplicate_email_and_weak_password(): void
    {
        User::factory()->create(['email' => 'a@example.com']);

        $this->postJson('/api/v1/auth/register', [
            'name' => 'A',
            'email' => 'a@example.com',
            'password' => 'abcdefgh',
            'password_confirmation' => 'abcdefgh',
        ])
            ->assertUnprocessable()
            ->assertJsonPath('code', 'VALIDATION_ERROR')
            ->assertJsonPath('errors.email.0', 'Email đã tồn tại.')
            ->assertJsonPath('errors.password.0', 'Mật khẩu phải chứa chữ số.');
    }

    public function test_verified_user_can_login_and_logout(): void
    {
        $user = User::factory()->create();

        $this->postJson('/api/v1/auth/login', ['email' => $user->email, 'password' => 'password'])
            ->assertOk()
            ->assertJsonPath('data.id', $user->id);
        $this->assertAuthenticatedAs($user, 'web');

        $this->postJson('/api/v1/auth/logout')->assertOk();
        $this->assertGuest('web');
    }

    public function test_logout_requires_login(): void
    {
        $this->postJson('/api/v1/auth/logout')
            ->assertUnauthorized()
            ->assertJsonPath('code', 'UNAUTHENTICATED');
    }

    public function test_wrong_password_unknown_and_deleted_accounts_get_the_same_error(): void
    {
        $user = User::factory()->create();
        $deleted = User::factory()->create();
        $deleted->delete();

        foreach ([[$user->email, 'sai-mat-khau1'], ['no@example.com', 'password'], [$deleted->email, 'password']] as [$email, $password]) {
            $this->postJson('/api/v1/auth/login', ['email' => $email, 'password' => $password])
                ->assertUnauthorized()
                ->assertJsonPath('message', 'Email hoặc mật khẩu không đúng.');
        }

        $this->assertGuest('web');
    }

    public function test_locked_account_cannot_login(): void
    {
        $user = User::factory()->locked()->create();

        $this->postJson('/api/v1/auth/login', ['email' => $user->email, 'password' => 'password'])
            ->assertForbidden()
            ->assertJsonPath('code', 'ACCOUNT_LOCKED');

        $this->assertGuest('web');
    }

    public function test_unverified_account_cannot_login_and_receives_a_code(): void
    {
        $user = User::factory()->unverified()->create();

        $this->postJson('/api/v1/auth/login', ['email' => $user->email, 'password' => 'password'])
            ->assertForbidden()
            ->assertJsonPath('code', 'EMAIL_NOT_VERIFIED');

        $this->assertGuest('web');
        Mail::assertQueued(OtpMail::class, 1);
    }

    public function test_login_is_rate_limited(): void
    {
        $payload = ['email' => 'no@example.com', 'password' => 'password'];

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->postJson('/api/v1/auth/login', $payload)->assertUnauthorized();
        }

        $this->postJson('/api/v1/auth/login', $payload)
            ->assertTooManyRequests()
            ->assertJsonPath('code', 'TOO_MANY_REQUESTS');
    }

    public function test_login_without_stateful_origin_is_rejected(): void
    {
        $this->flushHeaders()
            ->postJson('/api/v1/auth/login', ['email' => 'a@example.com', 'password' => 'password'])
            ->assertBadRequest()
            ->assertJsonPath('code', 'SESSION_REQUIRED');
    }
}
