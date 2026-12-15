@props([
    'type' => 'text',
    'invalid' => false,
])

{{-- Design system §05 — 48px minimum height, teal focus ring, never the browser default.
     Password inputs automatically include an accessible Alpine visibility toggle. --}}
@if ($type === 'password')
    <div class="relative" x-data="{ show: false }">
        <input
            type="password"
            x-bind:type="show ? 'text' : 'password'"
            @if ($invalid) aria-invalid="true" @endif
            {{ $attributes->class('input pe-12') }}
        >
        <button
            type="button"
            x-on:click="show = !show"
            x-bind:aria-label="show ? '{{ __('Hide password') }}' : '{{ __('Show password') }}'"
            x-bind:aria-pressed="show.toString()"
            class="password-reveal-btn"
        >
            <i x-show="!show" class="ph ph-eye-slash" aria-hidden="true"></i>
            <i x-cloak x-show="show" class="ph ph-eye" aria-hidden="true"></i>
        </button>
    </div>
@else
    <input
        type="{{ $type }}"
        @if ($invalid) aria-invalid="true" @endif
        {{ $attributes->class('input') }}
    >
@endif
