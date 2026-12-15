<x-layouts::auth :title="__('Sign in')">
    <x-auth-header
        :title="__('Sign in')"
        :description="__('Access your workspace, quotations and compliance tracker.')"
    />

    <!-- Session Status -->
    <x-auth-session-status :status="session('status')" />

    {{-- @chisel-passkeys --}}
    <x-passkey-verify />
    {{-- @end-chisel-passkeys --}}

    <form method="POST" action="{{ route('login.store') }}" class="flex flex-col gap-4">
        @csrf

        <x-ui.field
            :label="__('Email address')"
            for="email"
            :error="$errors->first('email')"
        >
            <x-ui.input
                id="email"
                name="email"
                type="email"
                :value="old('email')"
                :invalid="$errors->has('email')"
                :aria-describedby="$errors->has('email') ? 'email-error' : null"
                required
                autofocus
                autocomplete="email"
                placeholder="email@example.com"
            />
        </x-ui.field>

        <x-ui.field
            :label="__('Password')"
            for="password"
            :error="$errors->first('password')"
        >
            <x-ui.input
                id="password"
                name="password"
                type="password"
                :invalid="$errors->has('password')"
                :aria-describedby="$errors->has('password') ? 'password-error' : null"
                required
                autocomplete="current-password"
                :placeholder="__('Enter your password')"
            />
        </x-ui.field>

        <div class="flex flex-wrap items-center justify-between gap-3 pt-1">
            <label class="inline-flex cursor-pointer items-center gap-2 text-meta text-muted">
                <input type="checkbox" name="remember" value="1" @checked((bool) old('remember')) class="size-4 rounded border-line accent-teal">
                <span>{{ __('Remember me') }}</span>
            </label>

            @if (Route::has('password.request'))
                <a class="text-meta font-semibold text-teal no-underline hover:underline" href="{{ route('password.request') }}" wire:navigate>
                    {{ __('Forgot password?') }}
                </a>
            @endif
        </div>

        <x-ui.button type="submit" icon="sign-in" class="btn-block btn-pill mt-2" data-test="login-button">
            {{ __('Sign in') }}
        </x-ui.button>
    </form>

    {{-- @chisel-registration --}}
    <p class="text-center text-meta text-muted">
        {{ __('New to ITM?') }}
        <a href="{{ route('register') }}" class="font-semibold text-teal" wire:navigate>{{ __('Create an account') }}</a>
    </p>
    {{-- @end-chisel-registration --}}
</x-layouts::auth>
