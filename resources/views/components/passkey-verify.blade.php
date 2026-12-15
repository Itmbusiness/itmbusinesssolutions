@props([
    'optionsRoute' => 'passkey.login-options',
    'submitRoute' => 'passkey.login',
    'label' => __('Sign in with a passkey'),
    'loadingLabel' => __('Authenticating...'),
    'separator' => __('Or continue with email'),
])

@assets
@vite('resources/js/passkeys.js')
@endassets

<div
    x-data="{
        supported: false,
        loading: false,
        error: null,
        updateSupport() {
            this.supported = Boolean(window.Passkeys?.isSupported());
        },
        init() {
            this.updateSupport();

            window.addEventListener('passkeys:ready', () => this.updateSupport(), { once: true });
        },
        async verify() {
            this.loading = true;
            this.error = null;
            try {
                const response = await window.Passkeys.verify({
                    routes: {
                        options: '{{ route($optionsRoute) }}',
                        submit: '{{ route($submitRoute) }}',
                    },
                });
                Livewire.navigate(response.redirect || '/dashboard');
            } catch (e) {
                if (e.constructor?.name !== 'UserCancelledError') {
                    this.error = e.message;
                }
            } finally {
                this.loading = false;
            }
        },
    }"
>
    <template x-if="supported">
        <div>
            <div class="grid gap-2">
                <button
                    type="button"
                    class="btn btn-secondary btn-block btn-pill"
                    x-on:click="verify()"
                    x-bind:disabled="loading"
                >
                    <x-ui.icon name="fingerprint" size="18px" />
                    <span x-show="!loading">{{ $label }}</span>
                    <span x-show="loading" x-cloak>{{ $loadingLabel }}</span>
                </button>
                <p x-show="error" x-text="error" x-cloak
                   class="text-center text-meta text-problem"></p>
            </div>

            <div class="my-5 flex items-center gap-3">
                <span class="h-px flex-1 bg-line-soft" aria-hidden="true"></span>
                <span class="text-[11px] font-semibold uppercase tracking-[0.12em] text-muted">
                    {{ $separator }}
                </span>
                <span class="h-px flex-1 bg-line-soft" aria-hidden="true"></span>
            </div>
        </div>
    </template>
</div>
