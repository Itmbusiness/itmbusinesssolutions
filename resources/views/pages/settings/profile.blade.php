<?php

use App\Concerns\ProfileValidationRules;
/* @chisel-email-verification */
use Illuminate\Contracts\Auth\MustVerifyEmail;
/* @end-chisel-email-verification */
use Flux\Flux;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Session;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Profile settings')] class extends Component {
    use ProfileValidationRules;

    public string $name = '';
    public string $email = '';

    /**
     * Mount the component.
     */
    public function mount(): void
    {
        $this->name = Auth::user()->name;
        $this->email = Auth::user()->email;
    }

    /**
     * Update the profile information for the currently authenticated user.
     */
    public function updateProfileInformation(): void
    {
        $user = Auth::user();

        $validated = $this->validate($this->profileRules($user->id));

        $user->fill($validated);

        if ($user->isDirty('email')) {
            $user->email_verified_at = null;
        }

        $user->save();

        Flux::toast(variant: 'success', text: __('Profile updated.'));
    }

    /* @chisel-email-verification */
    /**
     * Send an email verification notification to the current user.
     */
    public function resendVerificationNotification(): void
    {
        $user = Auth::user();

        if ($user->hasVerifiedEmail()) {
            $this->redirectIntended(default: route('dashboard', absolute: false));

            return;
        }

        $throttleKey = 'verification-resend:'.$user->getKey();
        if (RateLimiter::tooManyAttempts($throttleKey, 3)) {
            $seconds = RateLimiter::availableIn($throttleKey);
            $this->addError('email', __('Too many verification requests. Please try again in :seconds seconds.', ['seconds' => $seconds]));

            return;
        }

        RateLimiter::hit($throttleKey, 60);
        $user->sendEmailVerificationNotification();

        Session::flash('status', 'verification-link-sent');
    }

    #[Computed]
    public function hasUnverifiedEmail(): bool
    {
        return Auth::user() instanceof MustVerifyEmail && ! Auth::user()->hasVerifiedEmail();
    }

    #[Computed]
    public function showDeleteUser(): bool
    {
        return ! Auth::user() instanceof MustVerifyEmail
            || (Auth::user() instanceof MustVerifyEmail && Auth::user()->hasVerifiedEmail());
    }
    /* @end-chisel-email-verification */
}; ?>

<section class="page-shell py-8">
    @include('partials.settings-heading')

    <h2 class="sr-only">{{ __('Profile settings') }}</h2>

    <x-pages::settings.layout :heading="__('Profile')" :subheading="__('Update your name and email address')">
        <form wire:submit="updateProfileInformation" class="space-y-5">
            <x-ui.field :label="__('Name')" for="profile-name" :error="$errors->first('name')" required>
                <x-ui.input
                    id="profile-name"
                    wire:model="name"
                    type="text"
                    required
                    autocomplete="name"
                />
            </x-ui.field>

            <div>
                <x-ui.field :label="__('Email')" for="profile-email" :error="$errors->first('email')" required>
                    <x-ui.input
                        id="profile-email"
                        wire:model="email"
                        type="email"
                        required
                        autocomplete="email"
                    />
                </x-ui.field>

                {{-- @chisel-email-verification --}}
                @if ($this->hasUnverifiedEmail)
                    <x-ui.alert variant="attention" class="mt-4" :title="__('Your email address is unverified.')">
                        <button
                            type="button"
                            class="mt-1 font-semibold text-teal underline hover:text-teal-700"
                            wire:click.prevent="resendVerificationNotification"
                        >
                            {{ __('Click here to re-send the verification email.') }}
                        </button>

                        @if (session('status') === 'verification-link-sent')
                            <p class="mt-2 font-medium text-status-success-fg">
                                {{ __('A new verification link has been sent to your email address.') }}
                            </p>
                        @endif
                    </x-ui.alert>
                @endif
                {{-- @end-chisel-email-verification --}}
            </div>

            <div class="flex items-center gap-3 pt-1">
                <x-ui.button type="submit" data-test="update-profile-button">
                    {{ __('Save changes') }}
                </x-ui.button>
            </div>
        </form>

        {{-- @chisel-email-verification --}}
        @if ($this->showDeleteUser)
            <x-slot:after>
                <livewire:pages::settings.delete-user-form />
            </x-slot:after>
        @endif
        {{-- @end-chisel-email-verification --}}
    </x-pages::settings.layout>
</section>
