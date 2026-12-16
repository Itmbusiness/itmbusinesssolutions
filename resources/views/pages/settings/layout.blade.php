@props([
    'heading' => '',
    'subheading' => '',
])

@php
    $tabs = [
        ['route' => 'profile.edit', 'label' => __('Profile'), 'icon' => 'user'],
        ['route' => 'security.edit', 'label' => __('Security'), 'icon' => 'shield-check'],
        ['route' => 'appearance.edit', 'label' => __('Appearance'), 'icon' => 'paint-brush'],
    ];
@endphp

<div class="mt-6 grid items-start gap-6 lg:grid-cols-[13.5rem_minmax(0,1fr)]">
    <nav aria-label="{{ __('Settings') }}" class="flex flex-wrap gap-1.5 lg:flex-col">
        @foreach ($tabs as $tab)
            @php $active = request()->routeIs($tab['route']); @endphp
            <a
                href="{{ route($tab['route']) }}"
                wire:navigate
                @class([
                    'flex flex-none items-center gap-2.5 rounded-control px-3.5 py-2.5 text-meta no-underline transition-colors hover:no-underline',
                    'border border-teal-tint-line bg-teal-tint font-semibold text-teal-700 dark:border-teal/40 dark:bg-teal/20 dark:text-teal-200' => $active,
                    'border border-transparent text-muted hover:bg-white hover:text-navy dark:hover:bg-white/6 dark:hover:text-white' => ! $active,
                ])
                @if ($active) aria-current="page" @endif
            >
                <x-ui.icon :name="$tab['icon']" size="17px" class="flex-none" />
                <span>{{ $tab['label'] }}</span>
            </a>
        @endforeach
    </nav>

    <div class="min-w-0 space-y-6">
        <x-ui.card>
            @if ($heading !== '')
                <div class="border-b border-line-soft pb-4">
                    <h2 class="text-h3 font-semibold text-navy">{{ $heading }}</h2>
                    @if ($subheading !== '')
                        <p class="mt-1 text-meta text-muted">{{ $subheading }}</p>
                    @endif
                </div>
            @endif

            <div class="mt-5 max-w-xl">
                {{ $slot }}
            </div>
        </x-ui.card>

        @isset($after)
            {{ $after }}
        @endisset
    </div>
</div>
