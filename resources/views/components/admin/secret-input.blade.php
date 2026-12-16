@props([
    'id',
    'name',
    'label',
    'hint' => null,
    'maskedHint' => null,
    'required' => false,
    'generatable' => false,
    'error' => null,
])

<div x-data="{
    show: false,
    generate() {
        const bytes = new Uint8Array(24);
        window.crypto.getRandomValues(bytes);
        const token = Array.from(bytes, (b) => b.toString(16).padStart(2, '0')).join('');
        this.$refs.input.value = token;
        this.show = true;
    }
}">
    <div class="flex flex-wrap items-center justify-between gap-2">
        <label for="{{ $id }}" class="field-label">
            {{ $label }}
            @if ($required && ! $maskedHint)
                <span class="text-problem" aria-hidden="true">*</span>
            @endif
        </label>

        @if ($maskedHint)
            <span class="inline-flex items-center gap-1 rounded-full border border-teal/30 bg-teal-100/45 px-2.5 py-0.5 font-mono text-[11px] font-semibold text-navy">
                <x-ui.icon name="lock-simple" size="12px" class="text-teal" />
                {{ __('Saved') }} {{ $maskedHint }}
            </span>
        @endif
    </div>

    <div class="mt-1.5 flex flex-wrap items-stretch gap-2">
        <div class="relative min-w-0 flex-1">
            <input
                x-ref="input"
                id="{{ $id }}"
                name="{{ $name }}"
                :type="show ? 'text' : 'password'"
                autocomplete="new-password"
                placeholder="{{ $maskedHint ? __('Leave blank to keep saved key, or paste a new key') : __('Paste key or secret') }}"
                @if ($required && ! $maskedHint) required @endif
                class="input w-full pe-11 font-mono text-[13px]"
            >
            <button
                type="button"
                @click="show = !show"
                :aria-label="show ? '{{ __('Hide value') }}' : '{{ __('Reveal value') }}'"
                class="absolute inset-y-0 end-0 flex w-10 items-center justify-center text-muted hover:text-navy"
            >
                <x-ui.icon x-show="!show" name="eye" size="16px" />
                <x-ui.icon x-cloak x-show="show" name="eye-slash" size="16px" />
            </button>
        </div>

        @if ($generatable)
            <button
                type="button"
                @click="generate()"
                class="inline-flex items-center gap-1.5 rounded-control border border-line bg-page px-3 py-2 text-[13px] font-semibold text-navy hover:border-teal hover:text-teal"
            >
                <x-ui.icon name="sparkle" size="14px" />
                {{ __('Generate') }}
            </button>
        @endif
    </div>

    @if ($error)
        <p class="field-error mt-1">{{ $error }}</p>
    @elseif ($hint)
        <p class="field-hint mt-1">{{ $hint }}</p>
    @endif
</div>
