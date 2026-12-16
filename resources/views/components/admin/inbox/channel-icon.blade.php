@props([
    'channel' => 'website',
    'size' => 'sm',
])

@php
    $meta = match ($channel) {
        'whatsapp' => [
            'icon' => 'whatsapp-logo',
            'label' => 'WhatsApp',
            'bg' => 'bg-emerald-500 text-white',
            'pill' => 'bg-emerald-50 text-emerald-700 border-emerald-200 dark:bg-emerald-950/50 dark:text-emerald-300 dark:border-emerald-700/40',
        ],
        'email' => [
            'icon' => 'envelope-simple',
            'label' => 'Email',
            'bg' => 'bg-indigo-600 text-white',
            'pill' => 'bg-indigo-50 text-indigo-700 border-indigo-200 dark:bg-indigo-950/50 dark:text-indigo-300 dark:border-indigo-700/40',
        ],
        'messenger' => [
            'icon' => 'messenger-logo',
            'label' => 'Messenger',
            'bg' => 'bg-sky-600 text-white',
            'pill' => 'bg-sky-50 text-sky-700 border-sky-200 dark:bg-sky-950/50 dark:text-sky-300 dark:border-sky-700/40',
        ],
        'instagram' => [
            'icon' => 'instagram-logo',
            'label' => 'Instagram',
            'bg' => 'bg-pink-600 text-white',
            'pill' => 'bg-pink-50 text-pink-700 border-pink-200 dark:bg-pink-950/50 dark:text-pink-300 dark:border-pink-700/40',
        ],
        default => [
            'icon' => 'globe',
            'label' => 'Website',
            'bg' => 'bg-teal text-white',
            'pill' => 'bg-teal-tint text-teal-700 border-teal-tint-line dark:bg-teal/20 dark:text-teal-200 dark:border-teal/40',
        ],
    };
@endphp

@if ($size === 'pill')
    <span {{ $attributes->class(['inline-flex items-center gap-1.5 rounded-full border px-2.5 py-0.5 text-xs font-medium', $meta['pill']]) }}>
        <x-ui.icon :name="$meta['icon']" size="13px" class="flex-none" />
        <span>{{ $meta['label'] }}</span>
    </span>
@elseif ($size === 'dot')
    <span
        title="{{ $meta['label'] }}"
        {{ $attributes->class(['flex size-4.5 items-center justify-center rounded-full ring-2 ring-white dark:ring-navy-900', $meta['bg']]) }}
    >
        <x-ui.icon :name="$meta['icon']" size="10px" />
    </span>
@else
    <span
        title="{{ $meta['label'] }}"
        {{ $attributes->class(['flex size-7 items-center justify-center rounded-full', $meta['bg']]) }}
    >
        <x-ui.icon :name="$meta['icon']" size="14px" />
    </span>
@endif
