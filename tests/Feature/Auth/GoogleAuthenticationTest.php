<?php

use App\Mail\OtpCodeMail;
use App\Models\User;
use Illuminate\Support\Facades\Mail;
use Laravel\Socialite\Contracts\Provider;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as GoogleUser;

function fakeGoogleProvider(array $attributes): Provider
{
    $provider = Mockery::mock(Provider::class);
    $provider->shouldReceive('user')->andReturn(GoogleUser::fake($attributes));

    return $provider;
}

function sentOtpCode(): string
{
    $mail = Mail::sent(OtpCodeMail::class)->first();

    expect($mail)->not->toBeNull();

    return $mail->code;
}

test('login page offers Google authentication instead of passkey sign in', function () {
    $this->get(route('login'))
        ->assertOk()
        ->assertSee(route('google.redirect'))
        ->assertSee('Continue with Google')
        ->assertDontSee('Sign in with a passkey');

    $this->get(route('register'))
        ->assertOk()
        ->assertSee(route('google.register'))
        ->assertSee('Sign up with Google');
});

test('new registrations receive a single use email verification token', function () {
    Mail::fake();

    $this->post(route('register.store'), [
        'name' => 'John Doe',
        'email' => 'test@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
    ])->assertSessionHasNoErrors();

    $user = User::where('email', 'test@example.com')->firstOrFail();

    expect($user->hasVerifiedEmail())->toBeFalse();
    expect($user->otpCodes()->where('purpose', 'registration')->exists())->toBeTrue();

    $token = sentOtpCode();
    expect($token)->toMatch('/^[1-9][0-9]*\.[a-f0-9]{64}$/');

    $this->post(route('logout'));

    $this->post(route('verification.token.verify'), ['token' => $token])
        ->assertRedirect(route('login'));

    expect($user->fresh()->hasVerifiedEmail())->toBeTrue();
    $this->assertGuest();
});

test('google login requires otp to link an existing email and rejects an incorrect code', function () {
    Mail::fake();
    $user = User::factory()->create(['email' => 'EXISTING@example.com']);
    Socialite::shouldReceive('driver')
        ->with('google')
        ->andReturn(fakeGoogleProvider([
            'id' => 'google-existing-789',
            'name' => 'Existing User',
            'email' => 'existing@example.com',
            'verified_email' => true,
        ]));

    $this->get(route('google.callback'))->assertRedirect(route('google.otp'));

    expect($user->fresh()->google_id)->toBeNull();
    $this->assertGuest();

    $code = sentOtpCode();
    $wrongCode = $code === '000000' ? '000001' : '000000';

    $this->post(route('google.otp.verify'), ['code' => $wrongCode])
        ->assertSessionHasErrors('code');

    expect($user->fresh()->google_id)->toBeNull();
    expect($user->otpCodes()->where('purpose', 'google_login_link')->value('attempts'))->toBe(1);

    $this->post(route('google.otp.verify'), ['code' => $code])
        ->assertRedirect(route('dashboard', absolute: false));

    expect($user->fresh()->google_id)->toBe('google-existing-789');
    $this->assertAuthenticatedAs($user);
});

test('google login skips email otp after the account has been verified once', function () {
    Mail::fake();
    $user = User::factory()->create(['email' => 'EXISTING@example.com']);
    $provider = fakeGoogleProvider([
        'id' => 'google-existing-otp-789',
        'name' => 'Existing User',
        'email' => 'existing@example.com',
        'verified_email' => true,
    ]);
    Socialite::shouldReceive('driver')->with('google')->twice()->andReturn($provider);

    $this->get(route('google.callback'))->assertRedirect(route('google.otp'));

    $this->post(route('google.otp.verify'), ['code' => sentOtpCode()])
        ->assertRedirect(route('dashboard', absolute: false));
    $this->assertAuthenticatedAs($user);

    $this->post(route('logout'));
    $this->assertGuest();

    $this->get(route('google.callback'))
        ->assertRedirect(route('dashboard', absolute: false));

    $this->assertAuthenticatedAs($user);
    Mail::assertSentCount(1);
});

test('google login asks new users to register before creating an account', function () {
    Mail::fake();
    Socialite::shouldReceive('driver')
        ->with('google')
        ->andReturn(fakeGoogleProvider([
            'id' => 'google-unregistered-123',
            'name' => 'New Google User',
            'email' => 'new-google@example.com',
            'verified_email' => true,
        ]));

    $this->get(route('google.callback'))
        ->assertRedirect(route('register'))
        ->assertSessionHasErrors('google');

    expect(User::where('email', 'new-google@example.com')->exists())->toBeFalse();
    Mail::assertNothingSent();

    $this->post(route('register.store'), [
        'name' => 'New Google User',
        'email' => 'new-google@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
    ])->assertSessionHasNoErrors();

    $user = User::where('email', 'new-google@example.com')->firstOrFail();
    expect($user->hasVerifiedEmail())->toBeFalse();
    expect($user->otpCodes()->where('purpose', 'registration')->exists())->toBeTrue();
    Mail::assertSent(OtpCodeMail::class);
});

test('google registration is completed only after email token verification', function () {
    Mail::fake();
    $provider = fakeGoogleProvider([
        'id' => 'google-user-123',
        'name' => 'Google User',
        'email' => 'google@example.com',
        'verified_email' => true,
    ]);
    $provider->shouldReceive('redirect')->andReturn(redirect('https://accounts.google.com'));
    Socialite::shouldReceive('driver')->with('google')->times(3)->andReturn($provider);

    $this->get(route('google.register'))->assertRedirect('https://accounts.google.com');
    $this->get(route('google.callback'))->assertRedirect(route('verification.token.notice'));

    $user = User::where('email', 'google@example.com')->firstOrFail();

    expect($user->hasVerifiedEmail())->toBeFalse();
    expect($user->google_id)->toBeNull();
    expect($user->otpCodes()->where('purpose', 'google_registration')->exists())->toBeTrue();

    $mail = Mail::sent(OtpCodeMail::class)->first();
    expect($mail)->not->toBeNull();
    expect($mail->code)->toMatch('/^[1-9][0-9]*\.[a-f0-9]{64}$/');
    expect($mail->verificationUrl)->toContain(route('verification.token.notice').'#token=');

    $this->post(route('verification.token.verify'), ['token' => $mail->code])
        ->assertRedirect(route('login'));

    expect($user->fresh()->google_id)->toBe('google-user-123');
    expect($user->fresh()->hasVerifiedEmail())->toBeTrue();
    $this->assertGuest();

    $this->get(route('google.callback'))->assertRedirect(route('dashboard', absolute: false));
    $this->assertAuthenticatedAs($user);
    Mail::assertSentCount(1);
});

test('google login rejects an email address that Google has not verified', function () {
    Socialite::shouldReceive('driver')
        ->with('google')
        ->andReturn(fakeGoogleProvider([
            'id' => 'google-unverified-999',
            'name' => 'Unverified User',
            'email' => 'unverified@example.com',
            'verified_email' => false,
        ]));

    $this->get(route('google.callback'))
        ->assertRedirect(route('login'))
        ->assertSessionHasErrors('google');

    expect(User::where('email', 'unverified@example.com')->exists())->toBeFalse();
});

test('google account linking requires an otp sent to the signed in account email', function () {
    Mail::fake();
    $user = User::factory()->create(['email' => 'account@example.com']);
    $provider = fakeGoogleProvider([
        'id' => 'google-user-456',
        'name' => 'Google User',
        'email' => 'another-google@example.com',
        'verified_email' => true,
    ]);
    $provider->shouldReceive('redirect')->andReturn(redirect('https://accounts.google.com'));
    Socialite::shouldReceive('driver')->with('google')->twice()->andReturn($provider);

    $this->actingAs($user)
        ->get(route('google.link'))
        ->assertRedirect('https://accounts.google.com');

    $this->get(route('google.callback'))->assertRedirect(route('google.otp'));

    expect($user->fresh()->google_id)->toBeNull();
    Mail::assertSent(OtpCodeMail::class, fn (OtpCodeMail $mail) => $mail->to[0]['address'] === $user->email);

    $this->post(route('google.otp.verify'), ['code' => sentOtpCode()])
        ->assertRedirect(route('profile.edit'));

    expect($user->fresh()->google_id)->toBe('google-user-456');
    $this->assertAuthenticatedAs($user);
});
