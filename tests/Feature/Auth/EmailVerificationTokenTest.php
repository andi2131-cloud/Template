<?php

use App\Mail\OtpCodeMail;
use App\Models\AuthOtpCode;
use App\Models\User;
use Illuminate\Auth\Events\Verified;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Mail;

function sendRegistrationVerificationToken(User $user): array
{
    Mail::fake();
    $user->sendEmailVerificationNotification();

    $verification = $user->otpCodes()
        ->where('purpose', AuthOtpCode::PURPOSE_REGISTRATION)
        ->firstOrFail();
    $token = null;

    Mail::assertSent(OtpCodeMail::class, function (OtpCodeMail $mail) use (&$token): bool {
        $token = $mail->code;

        return $mail->purpose === AuthOtpCode::PURPOSE_REGISTRATION;
    });

    return [$verification, $token];
}

test('registration verification token is stored as a hash and landing page does not consume it', function () {
    $user = User::factory()->unverified()->create();
    [$verification, $token] = sendRegistrationVerificationToken($user);
    $secret = explode('.', $token, 2)[1];

    expect($token)->toMatch('/^[1-9][0-9]*\.[a-f0-9]{64}$/');
    expect($verification->code_hash)->toBe(hash('sha256', $secret));
    expect($verification->code_hash)->not->toBe($token);

    $this->get(route('verification.token.notice'))
        ->assertOk()
        ->assertHeader('Cache-Control', 'no-store, private')
        ->assertHeader('Referrer-Policy', 'no-referrer')
        ->assertSee('URLSearchParams', escape: false)
        ->assertSee('name="token"', escape: false);

    expect($verification->fresh())->not->toBeNull();
    expect($user->fresh()->hasVerifiedEmail())->toBeFalse();
});

test('a guest can verify email with a token once from another device', function () {
    $user = User::factory()->unverified()->create();
    [, $token] = sendRegistrationVerificationToken($user);
    Event::fake();
    $wrongToken = substr($token, 0, -1).($token[-1] === 'a' ? 'b' : 'a');

    $this->from(route('verification.token.notice'))
        ->followingRedirects()
        ->post(route('verification.token.verify'), ['token' => $wrongToken])
        ->assertOk()
        ->assertSeeText('This verification link is invalid or has expired.');

    expect($user->fresh()->hasVerifiedEmail())->toBeFalse();

    $this->post(route('verification.token.verify'), ['token' => $token])
        ->assertRedirect(route('login'))
        ->assertSessionHas('status', 'Your email address has been verified.');

    expect($user->fresh()->hasVerifiedEmail())->toBeTrue();
    $this->assertGuest();
    Event::assertDispatched(Verified::class, fn (Verified $event): bool => $event->user->is($user));

    $this->from(route('verification.token.notice'))
        ->post(route('verification.token.verify'), ['token' => $token])
        ->assertRedirect(route('verification.token.notice'))
        ->assertSessionHasErrors('token');
    Event::assertDispatchedTimes(Verified::class, 1);
});

test('expired registration verification token cannot verify email', function () {
    $user = User::factory()->unverified()->create();
    [$verification, $token] = sendRegistrationVerificationToken($user);
    $verification->forceFill(['expires_at' => now()->subSecond()])->save();

    $this->from(route('verification.token.notice'))
        ->post(route('verification.token.verify'), ['token' => $token])
        ->assertRedirect(route('verification.token.notice'))
        ->assertSessionHasErrors('token');

    expect($user->fresh()->hasVerifiedEmail())->toBeFalse();
});
