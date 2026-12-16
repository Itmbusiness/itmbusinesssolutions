<?php

use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Appearance settings')] class extends Component
{
    //
}; ?>

<section class="page-shell py-8">
    @include('partials.settings-heading')

    <h2 class="sr-only">{{ __('Appearance settings') }}</h2>

    <x-pages::settings.layout :heading="__('Appearance')" :subheading="__('Choose how ITM Business Solutions looks on this device')">
        <div
            x-data="{
                mode: window.localStorage.getItem('flux.appearance') || 'system',
                init() {
                    const sync = () => {
                        this.mode = window.localStorage.getItem('flux.appearance') || 'system';
                    };
                    const observer = new MutationObserver(sync);
                    observer.observe(document.documentElement, { attributes: true, attributeFilter: ['class'] });
                },
                setMode(value) {
                    this.mode = value;
                    if (window.Flux && typeof window.Flux.applyAppearance === 'function') {
                        window.Flux.applyAppearance(value);
                    }
                    if (value === 'system') {
                        window.localStorage.removeItem('theme');
                    } else {
                        window.localStorage.setItem('theme', value);
                    }
                }
            }"
            class="grid gap-3 sm:grid-cols-3"
            role="radiogroup"
            aria-label="{{ __('Appearance theme') }}"
        >
            @foreach ([
                ['value' => 'light', 'label' => __('Light'), 'desc' => __('Crisp daytime workspace'), 'icon' => 'sun'],
                ['value' => 'dark', 'label' => __('Dark'), 'desc' => __('Deep navy low-glare view'), 'icon' => 'moon'],
                ['value' => 'system', 'label' => __('System'), 'desc' => __('Match device setting'), 'icon' => 'desktop'],
            ] as $opt)
                <button
                    type="button"
                    role="radio"
                    :aria-checked="(mode === '{{ $opt['value'] }}').toString()"
                    @click="setMode('{{ $opt['value'] }}')"
                    :class="mode === '{{ $opt['value'] }}'
                        ? 'border-teal bg-teal-tint text-navy ring-1 ring-teal dark:bg-teal/20 dark:text-white'
                        : 'border-line bg-page/50 text-ink hover:border-teal/50 dark:bg-white/4'"
                    class="flex flex-col items-start gap-2 rounded-card border p-4 text-start transition-colors"
                >
                    <x-ui.icon :name="$opt['icon']" size="20px" class="text-teal" />
                    <span class="font-semibold text-navy">{{ $opt['label'] }}</span>
                    <span class="text-xs text-muted">{{ $opt['desc'] }}</span>
                </button>
            @endforeach
        </div>
    </x-pages::settings.layout>
</section>
