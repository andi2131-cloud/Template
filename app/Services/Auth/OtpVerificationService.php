<?php

namespace App\Services\Auth;

use App\Mail\OtpCodeMail;
use App\Models\AuthOtpCode;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;

class OtpVerificationService
{
    private const EXPIRATION_MINUTES = 10;

    private const MAX_ATTEMPTS = 5;

    public function send(User $user, string $purpose, ?string $googleId = null): AuthOtpCode
    {
        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        $otp = $user->otpCodes()->updateOrCreate(
            ['purpose' => $purpose],
            [
                'email' => $user->email,
                'google_id' => $googleId,
                'code_hash' => Hash::make($code),
                'attempts' => 0,
                'expires_at' => now()->addMinutes(self::EXPIRATION_MINUTES),
            ],
        );

        Mail::to($user->email)->send(new OtpCodeMail($code));

        return $otp;
    }

    public function verify(User $user, string $purpose, string $code): ?AuthOtpCode
    {
        return DB::transaction(function () use ($user, $purpose, $code): ?AuthOtpCode {
            $otp = $user->otpCodes()
                ->where('purpose', $purpose)
                ->lockForUpdate()
                ->first();

            if (! $otp) {
                return null;
            }

            if ($otp->expires_at->isPast() || $otp->attempts >= self::MAX_ATTEMPTS) {
                $otp->delete();

                return null;
            }

            if (! Hash::check($code, $otp->code_hash)) {
                $otp->increment('attempts');

                if ($otp->attempts >= self::MAX_ATTEMPTS) {
                    $otp->delete();
                }

                return null;
            }

            $otp->delete();

            return $otp;
        });
    }
}
