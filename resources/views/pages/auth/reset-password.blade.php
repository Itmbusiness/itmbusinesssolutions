<x-layouts::auth :title="__('Reset password')">
    <x-auth-header
        :title="__('Reset password')"
        :description="__('Choose a new password for your ITM Business Solutions account.')"
    />

    <!-- Session Status -->
    <x-auth-session-status :status="session('status')" />

    @php
        $passwordRules = \Illuminate\Validation\Rules\Password::defaults()->toPasswordRulesString();
    @endphp

    <form method="POST" action="{{ route('password.update') }}" class="flex flex-col gap-4">
        @csrf
        <input type="hidden" name="token" value="{{ request()->route('token') }}">

        <x-ui.field :label="__('Email address')" for="email" :error="$errors->first('email')">
            <x-ui.input
                id="email"
                name="email"
                type="email"
                :value="old('email', request('email'))"
                :invalid="$errors->has('email')"
                required
                autocomplete="email"
            />
        </x-ui.field>

        <x-ui.field :label="__('New password')" for="password" :error="$errors->first('password')">
            <x-ui.input
                id="password"
                name="password"
                type="password"
                :invalid="$errors->has('password')"
                required
                autocomplete="new-password"
                :placeholder="__('New password')"
                :passwordrules="$passwordRules"
            />
        </x-ui.field>

        <x-ui.field :label="__('Confirm password')" for="password_confirmation" :error="$errors->first('password_confirmation')">
            <x-ui.input
                id="password_confirmation"
                name="password_confirmation"
                type="password"
                :invalid="$errors->has('password_confirmation')"
                required
                autocomplete="new-password"
                :placeholder="__('Confirm password')"
                :passwordrules="$passwordRules"
            />
        </x-ui.field>

        <x-ui.button type="submit" icon="key" class="btn-block btn-pill mt-2" data-test="reset-password-button">
            {{ __('Reset password') }}
        </x-ui.button>
    </form>
</x-layouts::auth>
