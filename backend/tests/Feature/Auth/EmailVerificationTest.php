<?php

namespace Tests\Feature\Auth;

use App\Mail\OtpMail;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class EmailVerificationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Mail::fake();
    }

    public function test_correct_code_verifies_and_logs_in_once(): void
    {
        $user = User::factory()->unverified()->create();
        $code = $this->requestCode($user->email);

        $this->verify($user->email, $code)
            ->assertOk()
            ->assertJsonPath('data.user.id', $user->id)
            ->assertJsonStructure(['data' => ['access_token', 'expires_in']])
            ->assertCookie('techstore_refresh');

        $this->assertNotNull($user->fresh()->email_verified_at);
        $this->verify($user->email, $code)->assertJsonPath('code', 'OTP_INVALID');
    }

    public function test_code_is_blocked_after_five_wrong_attempts(): void
    {
        $user = User::factory()->unverified()->create();
        $code = $this->requestCode($user->email);
        $wrong = $code === '000000' ? '111111' : '000000';

        for ($attempt = 1; $attempt < 5; $attempt++) {
            $this->verify($user->email, $wrong)->assertJsonPath('code', 'OTP_INVALID');
        }

        $this->verify($user->email, $wrong)->assertTooManyRequests();
        $this->verify($user->email, $code)->assertJsonPath('code', 'OTP_TOO_MANY_ATTEMPTS');
        $this->assertNull($user->fresh()->email_verified_at);
    }

    public function test_expired_code_is_rejected(): void
    {
        $user = User::factory()->unverified()->create();
        $code = $this->requestCode($user->email);

        $this->travel(11)->minutes();

        $this->verify($user->email, $code)->assertJsonPath('code', 'OTP_EXPIRED');
    }

    public function test_new_code_replaces_the_old_one(): void
    {
        $user = User::factory()->unverified()->create();
        $first = $this->requestCode($user->email);
        $this->travel(61)->seconds();
        $this->postJson('/api/v1/auth/email/resend', ['email' => $user->email])->assertOk();
        $second = Mail::queued(OtpMail::class)->last()->code;

        if ($first !== $second) {
            $this->verify($user->email, $first)->assertJsonPath('code', 'OTP_INVALID');
        }

        $this->verify($user->email, $second)->assertOk();
    }

    public function test_resend_respects_cooldown_and_hides_unknown_emails(): void
    {
        $user = User::factory()->unverified()->create();

        $known = $this->postJson('/api/v1/auth/email/resend', ['email' => $user->email])->assertOk();
        $this->postJson('/api/v1/auth/email/resend', ['email' => $user->email])->assertOk();
        $unknown = $this->postJson('/api/v1/auth/email/resend', ['email' => 'no@example.com'])->assertOk();

        $this->assertSame($known->json(), $unknown->json());
        Mail::assertQueued(OtpMail::class, 1);
    }

    public function test_at_most_five_codes_are_sent_per_hour(): void
    {
        $user = User::factory()->unverified()->create();

        for ($send = 0; $send < 6; $send++) {
            $this->postJson('/api/v1/auth/email/resend', ['email' => $user->email])->assertOk();
            $this->travel(61)->seconds();
        }

        Mail::assertQueued(OtpMail::class, 5);
    }

    private function requestCode(string $email): string
    {
        $this->postJson('/api/v1/auth/email/resend', ['email' => $email])->assertOk();

        return Mail::queued(OtpMail::class)->last()->code;
    }

    private function verify(string $email, string $code): TestResponse
    {
        return $this->postJson('/api/v1/auth/email/verify', ['email' => $email, 'otp' => $code]);
    }
}
