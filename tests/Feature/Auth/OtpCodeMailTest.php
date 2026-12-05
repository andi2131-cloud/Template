<?php

use App\Mail\OtpCodeMail;
use App\Models\AuthOtpCode;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

test('otp email uses the verification sender and links to the correct verification page', function () {
    config(['mail.from.address' => 'no-reply@example.com']);

    $mail = new OtpCodeMail('012345', AuthOtpCode::PURPOSE_GOOGLE_LOGIN_LINK);

    $mail->assertFrom('no-reply@example.com', 'Verifikasi Akun');

    $html = $mail->render();

    expect($html)
        ->toContain('012345')
        ->toContain('Verifikasi Akun')
        ->toContain(route('google.otp').'#code=012345');
});

test('registration otp email links to the email verification page', function () {
    $token = '12.'.str_repeat('a', 64);
    $mail = new OtpCodeMail($token, AuthOtpCode::PURPOSE_REGISTRATION);

    expect($mail->render())->toContain(route('verification.token.notice').'#token='.rawurlencode($token));
});

test('google verification page supports filling and copying a code from its link', function () {
    $user = User::factory()->create();
    $verification = $user->otpCodes()->create([
        'email' => $user->email,
        'purpose' => AuthOtpCode::PURPOSE_GOOGLE_LOGIN_LINK,
        'google_id' => 'google-user-otp-link',
        'code_hash' => Hash::make('123456'),
        'attempts' => 0,
        'expires_at' => now()->addMinutes(10),
    ]);

    $this->withSession(['google_otp_id' => $verification->getKey()])
        ->get(route('google.otp'))
        ->assertOk()
        ->assertSee('new URLSearchParams', escape: false)
        ->assertSee('navigator.clipboard', escape: false);
});
