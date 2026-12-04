<?php

use App\Http\Controllers\Auth\GoogleAuthController;
use App\Http\Controllers\Auth\OtpVerificationController;
//use App\Http\Controllers\OtpVerificationController;
use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome')->name('home');

Route::middleware('guest')->group(function () {
    Route::get('auth/google', [GoogleAuthController::class, 'redirect'])
        ->name('google.redirect');
});

Route::get('auth/google/callback', [GoogleAuthController::class, 'callback'])
    ->middleware('throttle:10,1')
    ->name('google.callback');

Route::get('auth/google/verify', [GoogleAuthController::class, 'showOtp'])
    ->name('google.otp');

Route::post('auth/google/verify', [GoogleAuthController::class, 'verifyOtp'])
    ->middleware('throttle:5,1')
    ->name('google.otp.verify');

Route::post('auth/google/verify/resend', [GoogleAuthController::class, 'resendOtp'])
    ->middleware('throttle:5,1')
    ->name('google.otp.resend');

Route::post('email/verify/otp', [OtpVerificationController::class, 'verifyEmail'])
    ->middleware(['auth', 'throttle:5,1'])
    ->name('verification.otp.verify');



Route::middleware(['auth', 'verified'])->group(function () {
    Route::view('dashboard', 'dashboard')->name('dashboard');

    //new fitur
//    Route::get('user', )
});

require __DIR__.'/settings.php';
