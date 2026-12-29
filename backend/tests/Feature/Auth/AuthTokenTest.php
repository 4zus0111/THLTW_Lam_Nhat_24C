<?php

namespace Tests\Feature\Auth;

use App\Mail\OtpMail;
use App\Models\User;
use App\Services\TokenService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Mail;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class AuthTokenTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Mail::fake();
    }

    public function test_register_creates_unverified_customer_without_tokens(): void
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

        $this->assertNoTokens();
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

        $login = $this->login($user)
            ->assertOk()
            ->assertJsonPath('data.user.id', $user->id)
            ->assertJsonPath('data.token_type', 'Bearer')
            ->assertJsonPath('data.expires_in', 900)
            ->assertJsonMissingPath('data.refresh_token');

        $cookie = $login->getCookie('techstore_refresh', false);
        $this->assertTrue($cookie->isHttpOnly());
        $this->assertSame('lax', $cookie->getSameSite());
        $this->assertSame('/api/v1/auth', $cookie->getPath());
        $this->assertDatabaseMissing('refresh_tokens', ['token_hash' => $cookie->getValue()]);

        $accessToken = $login->json('data.access_token');
        $this->withToken($accessToken)->getJson('/api/v1/me')->assertOk();

        $this->withToken($accessToken)->postJson('/api/v1/auth/logout')
            ->assertOk()
            ->assertCookieExpired('techstore_refresh');
        $this->assertNoTokens();

        Auth::forgetGuards();
        $this->withToken($accessToken)->getJson('/api/v1/me')->assertUnauthorized();
        $this->refreshWith($cookie->getValue())->assertUnauthorized();
    }

    public function test_access_token_expires_and_the_refresh_cookie_gets_a_new_one(): void
    {
        $login = $this->login(User::factory()->create());

        $this->travel(16)->minutes();
        $this->withToken($login->json('data.access_token'))->getJson('/api/v1/me')->assertUnauthorized();

        $refreshed = $this->refreshWith($this->refreshTokenFrom($login))->assertOk();
        $this->assertNotSame($this->refreshTokenFrom($login), $this->refreshTokenFrom($refreshed));

        Auth::forgetGuards();
        $this->withToken($refreshed->json('data.access_token'))->getJson('/api/v1/me')->assertOk();
    }

    public function test_reusing_a_refresh_token_revokes_that_login_only(): void
    {
        $user = User::factory()->create();
        $otherDevice = app(TokenService::class)->issue($user);
        $first = $this->refreshTokenFrom($this->login($user));
        $refreshed = $this->refreshWith($first)->assertOk();

        $this->refreshWith($first)->assertUnauthorized();

        $this->refreshWith($this->refreshTokenFrom($refreshed))->assertUnauthorized();
        $this->withToken($refreshed->json('data.access_token'))->getJson('/api/v1/me')->assertUnauthorized();
        $this->refreshWith($otherDevice->refreshToken)->assertOk();
    }

    public function test_refresh_rejects_missing_expired_locked_and_deleted(): void
    {
        $this->postJson('/api/v1/auth/refresh')->assertUnauthorized();
        $this->refreshWith('khong-ton-tai')->assertUnauthorized();

        $tokenService = app(TokenService::class);

        $locked = User::factory()->create();
        $lockedTokens = $tokenService->issue($locked);
        $locked->forceFill(['status' => 'locked'])->save();
        $this->refreshWith($lockedTokens->refreshToken)->assertForbidden()->assertJsonPath('code', 'ACCOUNT_LOCKED');

        $deleted = User::factory()->create();
        $deletedTokens = $tokenService->issue($deleted);
        $deleted->delete();
        $this->refreshWith($deletedTokens->refreshToken)->assertUnauthorized();
        $this->assertNoTokens();

        $expired = $tokenService->issue(User::factory()->create());
        $this->travel(31)->days();
        $this->refreshWith($expired->refreshToken)->assertUnauthorized();
    }

    public function test_locking_an_account_revokes_tokens_on_the_next_request(): void
    {
        $user = User::factory()->create();
        $tokens = app(TokenService::class)->issue($user);
        $user->forceFill(['status' => 'locked'])->save();

        $this->withToken($tokens->accessToken)->getJson('/api/v1/me')
            ->assertForbidden()
            ->assertCookieExpired('techstore_refresh');

        $this->assertNoTokens();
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

        $this->assertNoTokens();
    }

    public function test_locked_account_cannot_login(): void
    {
        $user = User::factory()->locked()->create();

        $this->postJson('/api/v1/auth/login', ['email' => $user->email, 'password' => 'password'])
            ->assertForbidden()
            ->assertJsonPath('code', 'ACCOUNT_LOCKED');

        $this->assertNoTokens();
    }

    public function test_unverified_account_cannot_login_and_receives_a_code(): void
    {
        $user = User::factory()->unverified()->create();

        $this->postJson('/api/v1/auth/login', ['email' => $user->email, 'password' => 'password'])
            ->assertForbidden()
            ->assertJsonPath('code', 'EMAIL_NOT_VERIFIED');

        $this->assertNoTokens();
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

    private function login(User $user): TestResponse
    {
        return $this->postJson('/api/v1/auth/login', ['email' => $user->email, 'password' => 'password']);
    }

    private function refreshWith(string $refreshToken): TestResponse
    {
        Auth::forgetGuards();

        // JSON test requests only send cookies with "withCredentials".
        return $this->withCredentials()
            ->withUnencryptedCookie('techstore_refresh', $refreshToken)
            ->postJson('/api/v1/auth/refresh');
    }

    private function refreshTokenFrom(TestResponse $response): string
    {
        return $response->getCookie('techstore_refresh', false)->getValue();
    }

    private function assertNoTokens(): void
    {
        $this->assertDatabaseCount('refresh_tokens', 0);
        $this->assertDatabaseCount('personal_access_tokens', 0);
    }
}
