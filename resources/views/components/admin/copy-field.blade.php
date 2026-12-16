@props([
    'label',
    'value',
])

<div x-data="{
    copied: false,
    async copy() {
        try {
            await navigator.clipboard.writeText(this.$refs.val.value);
            this.copied = true;
            setTimeout(() => { this.copied = false; }, 1800);
        } catch (e) {}
    }
}">
    <p class="field-label">{{ $label }}</p>
    <div class="mt-1.5 flex items-stretch gap-2">
        <input
            x-ref="val"
            type="text"
            readonly
            value="{{ $value }}"
            aria-label="{{ $label }}"
            class="input min-w-0 flex-1 bg-page font-mono text-[13px] text-muted"
            @focus="$event.target.select()"
        >
        <button
            type="button"
            @click="copy()"
            class="inline-flex flex-none items-center gap-1.5 rounded-control border border-line bg-page px-3.5 py-2 text-[13px] font-semibold text-navy hover:border-teal hover:text-teal"
        >
            <x-ui.icon x-show="!copied" name="copy" size="14px" />
            <x-ui.icon x-cloak x-show="copied" name="check" size="14px" class="text-teal" />
            <span x-text="copied ? '{{ __('Copied!') }}' : '{{ __('Copy') }}'">{{ __('Copy') }}</span>
        </button>
    </div>
</div>
