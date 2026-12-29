<?php

namespace Tests\Feature\Member;

use App\Enums\OtpPurpose;
use App\Mail\OtpMail;
use App\Models\User;
use App\Services\TokenService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class ProfileTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Mail::fake();
    }

    public function test_guest_cannot_use_member_endpoints(): void
    {
        $this->getJson('/api/v1/me')->assertUnauthorized();
        $this->putJson('/api/v1/me', ['name' => 'A'])->assertUnauthorized();
        $this->postJson('/api/v1/me/password/otp')->assertUnauthorized();
        $this->putJson('/api/v1/me/password')->assertUnauthorized();
    }

    public function test_locked_member_is_rejected(): void
    {
        $this->actingAs(User::factory()->locked()->create(), 'sanctum')
            ->getJson('/api/v1/me')
            ->assertForbidden()
            ->assertJsonPath('code', 'ACCOUNT_LOCKED');
    }

    public function test_member_views_and_updates_profile_without_changing_protected_fields(): void
    {
        $user = User::factory()->create(['email' => 'a@example.com'])->refresh();

        $this->actingAs($user, 'sanctum')->getJson('/api/v1/me')
            ->assertOk()
            ->assertJsonPath('data.email', 'a@example.com')
            ->assertJsonMissingPath('data.password');

        $this->putJson('/api/v1/me', [
            'name' => 'Tên Mới',
            'phone' => '+84 912 345 678',
            'address_line' => '12 Lê Lợi',
            'province_code' => '79',
            'province_name' => 'TP. Hồ Chí Minh',
            'ward_code' => '26740',
            'ward_name' => 'Phường Sài Gòn',
            'email' => 'other@example.com',
            'role' => 'admin',
        ])
            ->assertOk()
            ->assertJsonPath('data.name', 'Tên Mới')
            ->assertJsonPath('data.phone', '0912345678')
            ->assertJsonPath('data.ward_name', 'Phường Sài Gòn')
            ->assertJsonPath('data.email', 'a@example.com')
            ->assertJsonPath('data.role', 'customer');
    }

    public function test_profile_rejects_bad_or_taken_phone_and_partial_area(): void
    {
        User::factory()->create()->forceFill(['phone' => '0912345678'])->save();

        $this->actingAs(User::factory()->create(), 'sanctum');

        $this->putJson('/api/v1/me', ['name' => 'A', 'phone' => '123'])->assertJsonValidationErrorFor('phone');
        $this->putJson('/api/v1/me', ['name' => 'A', 'phone' => '0912345678'])->assertJsonValidationErrorFor('phone');
        $this->putJson('/api/v1/me', ['name' => 'A', 'province_code' => null])->assertJsonValidationErrorFor('ward_code');
    }

    public function test_member_changes_password_with_emailed_otp_and_other_devices_are_signed_out(): void
    {
        $user = User::factory()->create();
        $tokenService = app(TokenService::class);
        $current = $tokenService->issue($user);
        $other = $tokenService->issue($user);

        $this->withToken($current->accessToken);
        $code = $this->requestCode($user);

        $response = $this->putJson('/api/v1/me/password', $this->payload($code))
            ->assertOk()
            ->assertCookie('techstore_refresh');

        $this->assertTrue(Hash::check('matkhaumoi1', $user->refresh()->password));
        $this->assertDatabaseCount('refresh_tokens', 1);
        $this->assertDatabaseCount('personal_access_tokens', 1);

        foreach ([$current->accessToken, $other->accessToken] as $revoked) {
            Auth::forgetGuards();
            $this->withToken($revoked)->getJson('/api/v1/me')->assertUnauthorized();
        }

        // This device stays signed in with the new token.
        Auth::forgetGuards();
        $this->withToken($response->json('data.access_token'))->getJson('/api/v1/me')->assertOk();

        // A code works once.
        $this->putJson('/api/v1/me/password', [
            ...$this->payload($code),
            'password' => 'matkhaukhac2',
            'password_confirmation' => 'matkhaukhac2',
        ])->assertJsonPath('code', 'OTP_INVALID');
    }

    public function test_invalid_password_payload_does_not_consume_the_code(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user, 'sanctum');
        $code = $this->requestCode($user);

        $this->putJson('/api/v1/me/password', [
            ...$this->payload($code),
            'password_confirmation' => 'khongkhop1',
        ])->assertJsonValidationErrorFor('password');

        $this->putJson('/api/v1/me/password', $this->payload($code))->assertOk();
    }

    public function test_wrong_code_keeps_the_old_password(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user, 'sanctum');
        $code = $this->requestCode($user);

        $this->putJson('/api/v1/me/password', $this->payload($code === '000000' ? '111111' : '000000'))
            ->assertUnprocessable()
            ->assertJsonPath('code', 'OTP_INVALID');

        $this->assertTrue(Hash::check('password', $user->refresh()->password));
        $this->assertDatabaseHas('email_otps', ['purpose' => OtpPurpose::ChangePassword->value, 'attempts' => 1]);
    }

    public function test_code_cannot_be_requested_again_within_a_minute(): void
    {
        $this->actingAs(User::factory()->create(), 'sanctum');

        $this->postJson('/api/v1/me/password/otp')->assertOk();
        $this->postJson('/api/v1/me/password/otp')->assertTooManyRequests();

        Mail::assertQueuedCount(1);
    }

    private function requestCode(User $user): string
    {
        $this->postJson('/api/v1/me/password/otp')->assertOk();

        return Mail::queued(OtpMail::class, fn (OtpMail $mail): bool => $mail->hasTo($user->email))->last()->code;
    }

    /**
     * @return array<string, string>
     */
    private function payload(string $code): array
    {
        return [
            'password' => 'matkhaumoi1',
            'password_confirmation' => 'matkhaumoi1',
            'otp' => $code,
        ];
    }
}
