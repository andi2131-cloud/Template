<section class="w-full">
    @include('partials.settings-heading')

    <flux:heading level="2" class="sr-only">{{ __('Profile settings') }}</flux:heading>

    <x-settings.layout :heading="__('Profile')" :subheading="__('Update your name and email address')">
        <form wire:submit="updateProfileInformation" class="my-6 w-full space-y-6">
            <flux:input wire:model="name" :label="__('Name')" type="text" required autofocus autocomplete="name" />

            <div>
                <flux:input wire:model="email" :label="__('Email')" type="email" required autocomplete="email" />

                @if ($this->hasUnverifiedEmail)
                    <div>
                        <flux:text class="mt-4">
                            {{ __('Your email address is unverified.') }}

                            <flux:link class="text-sm cursor-pointer" wire:click.prevent="resendVerificationNotification">
                                {{ __('Click here to re-send the verification email.') }}
                            </flux:link>
                        </flux:text>

                    </div>
                @endif
            </div>

            <div class="flex items-center gap-4">
                <flux:button variant="primary" type="submit">{{ __('Save') }}</flux:button>
            </div>
        </form>

        <section class="mt-10 space-y-4">
            <div class="space-y-1">
                <flux:heading>{{ __('Google account') }}</flux:heading>
                <flux:subheading>{{ __('Connect a Google account for faster sign-in.') }}</flux:subheading>
            </div>

            @error('google')
                <flux:text class="text-red-600">{{ $message }}</flux:text>
            @enderror

            @if (auth()->user()->google_id)
                <flux:badge>{{ __('Google account connected') }}</flux:badge>
            @elseif (! auth()->user()->hasVerifiedEmail())
                <flux:text>{{ __('Verify your email address before connecting a Google account.') }}</flux:text>
            @else
                <flux:button :href="route('google.link')" variant="outline">
                    {{ __('Connect Google account') }}
                </flux:button>
            @endif
        </section>

        @if ($this->showDeleteUser)
            <livewire:settings.delete-user-form />
        @endif
    </x-settings.layout>
</section>
