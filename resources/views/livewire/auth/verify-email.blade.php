<x-layouts::auth :title="__('Email verification')">
    <div class="mt-4 flex flex-col gap-6">
        <flux:text class="text-center">
            {{ __('Enter the six-digit verification code sent to your email address.') }}
        </flux:text>

        @if (in_array(session('status'), ['verification-link-sent', 'otp-sent'], true))
            <flux:text class="text-center font-medium !dark:text-green-400 !text-green-600">
                {{ __('A new verification code has been sent to your email address.') }}
            </flux:text>
        @endif

        <div class="flex flex-col items-center justify-between space-y-3">
            <form method="POST" action="{{ route('verification.otp.verify') }}" class="w-full space-y-4">
                @csrf

                <flux:input
                    name="code"
                    :label="__('Verification code')"
                    type="text"
                    inputmode="numeric"
                    autocomplete="one-time-code"
                    pattern="[0-9]{6}"
                    maxlength="6"
                    required
                    autofocus
                />

                @error('code')
                    <flux:text class="text-red-600">{{ $message }}</flux:text>
                @enderror

                <flux:button type="submit" variant="primary" class="w-full">
                    {{ __('Verify email') }}
                </flux:button>
            </form>

            <form method="POST" action="{{ route('verification.send') }}">
                @csrf
                <flux:button type="submit" variant="ghost" class="w-full">
                    {{ __('Resend verification code') }}
                </flux:button>
            </form>

            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <flux:button variant="ghost" type="submit" class="text-sm cursor-pointer" data-test="logout-button">
                    {{ __('Log out') }}
                </flux:button>
            </form>
        </div>
    </div>
</x-layouts::auth>
