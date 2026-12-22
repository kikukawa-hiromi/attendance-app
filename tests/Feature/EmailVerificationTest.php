<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class EmailVerificationTest extends TestCase
{
    use RefreshDatabase;

    /**
     * 未認証ユーザーが認証案内画面を表示できること
     */
    public function test_未認証ユーザーが認証案内画面を表示できること(): void
    {
        $user = User::factory()->unverified()->create();

        $response = $this->actingAs($user)
            ->get(route('verification.notice'));

        $response->assertOk();
    }

    /**
     * 未認証ユーザーが認証必須画面にアクセスすると
     * 認証案内画面にリダイレクトされること
     */
    public function test_未認証ユーザーが認証必須画面にアクセス時、認証案内画面にリダイレクトされる(): void
    {
        $user = User::factory()->unverified()->create();

        $response = $this->actingAs($user)
            ->get(route('attendance.index'));

        $response->assertRedirect(route('verification.notice'));
    }

    /**
     * 認証メールが送信されること
     */
    public function test_認証メールが送信されること(): void
    {
        Notification::fake();

        $user = User::factory()->unverified()->create();

        $response = $this->actingAs($user)
            ->post(route('verification.send'));

        Notification::assertSentTo(
            $user,
            VerifyEmail::class
        );
    }

    /**
     * 正しい認証URLにアクセスすると認証が完了すること
     */
    public function test_正しい認証_ur_lにアクセスすると認証が完了すること(): void
    {
        $user = User::factory()->unverified()->create();

        $verificationUrl = URL::temporarySignedRoute(
            'verification.verify',
            now()->addMinutes(60),
            [
                'id' => $user->id,
                'hash' => sha1($user->getEmailForVerification()),
            ]
        );

        $response = $this->actingAs($user)
            ->get($verificationUrl);

        $response->assertRedirect();

        $this->assertNotNull(
            $user->fresh()->email_verified_at
        );
    }

    /**
     * 不正な認証URLでは認証されないこと
     */
    public function test_不正な認証_ur_lでは認証されないこと(): void
    {
        $user = User::factory()->unverified()->create();

        $verificationUrl = URL::temporarySignedRoute(
            'verification.verify',
            now()->addMinutes(60),
            [
                'id' => $user->id,
                'hash' => 'invalid-hash',
            ]
        );

        $response = $this->actingAs($user)
            ->get($verificationUrl);

        $response->assertForbidden();

        $this->assertNull(
            $user->fresh()->email_verified_at
        );
    }

    /**
     * 他のユーザーの認証URLでは認証されないこと
     */
    public function test_他のユーザーの認証_ur_lでは認証されないこと(): void
    {
        $user = User::factory()->unverified()->create();
        $anotherUser = User::factory()->unverified()->create();

        $verificationUrl = URL::temporarySignedRoute(
            'verification.verify',
            now()->addMinutes(60),
            [
                'id' => $anotherUser->id,
                'hash' => sha1($anotherUser->getEmailForVerification()),
            ]
        );

        $response = $this->actingAs($user)
            ->get($verificationUrl);

        $response->assertForbidden();

        $this->assertNull(
            $user->fresh()->email_verified_at
        );

        $this->assertNull(
            $anotherUser->fresh()->email_verified_at
        );
    }
}
