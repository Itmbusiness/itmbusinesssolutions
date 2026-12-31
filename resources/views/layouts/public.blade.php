@props([
    'title' => null,
    'metaDescription' => null,
    'canonical' => null,
    'indexable' => true,
    'schema' => null,
])

@inject('chrome', 'App\Support\SiteChrome')
@php
    $canonicalUrl = \App\Support\Seo::url($canonical ?? url()->current());
    $shareImage = \App\Support\Seo::url(asset(\App\Support\PublicMedia::path('registration') ?? 'images/itm-logo.png'));
@endphp

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    @include('partials.head', ['title' => $title])

    @if ($metaDescription)
        <meta name="description" content="{{ $metaDescription }}">
    @endif

    <link rel="canonical" href="{{ $canonicalUrl }}">

    @unless ($indexable && app()->isProduction())
        <meta name="robots" content="noindex, follow">
    @endunless

    <meta property="og:site_name" content="{{ config('app.name') }}">
    <meta property="og:title" content="{{ $title ?? config('app.name') }}">
    @if ($metaDescription)
        <meta property="og:description" content="{{ $metaDescription }}">
    @endif
    <meta property="og:type" content="website">
    <meta property="og:url" content="{{ $canonicalUrl }}">
    <meta property="og:image" content="{{ $shareImage }}">
    <meta name="twitter:card" content="summary_large_image">

    <script type="application/ld+json">@json(\App\Support\Seo::graph($schema), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)</script>

    @if (app()->isProduction() && ($ga4Id = $chrome->ga4Id()))
        <script async src="https://www.googletagmanager.com/gtag/js?id={{ $ga4Id }}"></script>
        <script>
            window.dataLayer = window.dataLayer || [];
            function gtag(){dataLayer.push(arguments);}
            gtag('js', new Date());
            gtag('config', @json($ga4Id));
        </script>
    @endif
</head>
<body>
    <a href="#main" class="sr-only focus:not-sr-only focus:absolute focus:z-60 focus:m-3 focus:rounded-control focus:bg-white focus:px-4 focus:py-2">
        {{ __('Skip to content') }}
    </a>

    {{-- ── Utility bar ─────────────────────────────────────────────── --}}
    <div class="site-utility-bar border-b border-white/10 bg-navy-900 text-navy-100">
        <div class="page-shell-wide flex flex-wrap items-center gap-x-6 gap-y-1.5 py-2 text-meta">
            @if ($chrome->has('contact.phone'))
                <a href="tel:{{ preg_replace('/[^\d+]/', '', (string) $chrome->setting('contact.phone')) }}" class="inline-flex items-center gap-1.5 text-navy-100 no-underline hover:text-white hover:no-underline">
                    <x-ui.icon name="phone" size="14px" class="text-teal-300" />{{ $chrome->setting('contact.phone') }}
                </a>
            @endif
            @if ($chrome->has('contact.hours'))
                <span class="hidden items-center gap-1.5 text-slate-300 md:inline-flex">
                    <x-ui.icon name="clock" size="14px" class="text-teal-300" />{{ $chrome->setting('contact.hours') }}
                </span>
            @endif
            <div class="ms-auto flex items-center gap-5">
                @if ($headerWhatsappUrl = $chrome->whatsappUrl())
                    <a href="{{ $headerWhatsappUrl }}" target="_blank" rel="noopener" data-analytics-event="whatsapp_cta_click" data-analytics-label="utility-bar" class="hidden items-center gap-1.5 text-teal-300 no-underline hover:text-white hover:no-underline sm:inline-flex">
                        <x-ui.icon name="whatsapp-logo" size="15px" />{{ __('WhatsApp') }}
                    </a>
                @endif
                <a href="{{ route('track') }}" class="inline-flex items-center gap-1.5 font-medium text-white no-underline hover:text-teal-300 hover:no-underline">
                    <x-ui.icon name="magnifying-glass" size="14px" class="text-teal-300" />{{ __('Track Application') }}
                </a>
            </div>
        </div>
    </div>

    {{-- ── Header ──────────────────────────────────────────────────── --}}
    <header class="site-header border-b border-line-soft">
        <div class="page-shell-wide relative flex items-center justify-between gap-4 py-3">
            <a href="{{ route('home') }}" class="flex min-w-0 flex-none items-center gap-2.5 no-underline hover:no-underline">
                <img src="{{ asset('images/itm-logo.webp') }}" alt="" width="40" height="40" class="size-9 flex-none rounded-control object-cover sm:size-10">
                <span class="min-w-0 leading-tight">
                    <span class="block whitespace-nowrap text-[14px] font-semibold tracking-tight text-navy sm:text-[15px]">{{ config('app.name') }}</span>
                    @if ($chrome->has('site.tagline'))
                        <span class="hidden max-w-[24ch] truncate text-[11px] text-muted 2xl:block">{{ $chrome->setting('site.tagline') }}</span>
                    @endif
                </span>
            </a>

            <nav aria-label="{{ __('Primary') }}" class="hidden min-w-0 items-center justify-center gap-4 text-meta font-medium xl:flex 2xl:gap-6">
                <a href="{{ route('home') }}" @class(['site-nav-link hidden whitespace-nowrap no-underline hover:no-underline 2xl:inline-flex', 'is-active text-teal' => request()->routeIs('home'), 'text-navy hover:text-teal' => ! request()->routeIs('home')])>{{ __('Home') }}</a>
                <x-public.services-menu :categories="$chrome->categoriesWithServices()" />
                <a href="{{ route('catalogue.index') }}" @class(['site-nav-link whitespace-nowrap no-underline hover:no-underline', 'is-active text-teal' => request()->routeIs('catalogue.index'), 'text-navy hover:text-teal' => ! request()->routeIs('catalogue.index')])>{{ __('Catalogue') }}</a>
                <a href="{{ route('packages') }}" @class(['site-nav-link whitespace-nowrap no-underline hover:no-underline', 'is-active text-teal' => request()->routeIs('packages'), 'text-navy hover:text-teal' => ! request()->routeIs('packages')])>{{ __('Packages') }}</a>
                <a href="{{ route('tools.index') }}" @class(['site-nav-link whitespace-nowrap no-underline hover:no-underline', 'is-active text-teal' => request()->routeIs('tools.*'), 'text-navy hover:text-teal' => ! request()->routeIs('tools.*')])>{{ __('Tools') }}</a>
                <a href="{{ route('consultations.index') }}" @class(['site-nav-link whitespace-nowrap no-underline hover:no-underline', 'is-active text-teal' => request()->routeIs('consultations.*'), 'text-navy hover:text-teal' => ! request()->routeIs('consultations.*')])>{{ __('Consultations') }}</a>
                <a href="{{ route('page', 'requirements') }}" @class(['site-nav-link whitespace-nowrap no-underline hover:no-underline', 'is-active text-teal' => request()->is('requirements'), 'text-navy hover:text-teal' => ! request()->is('requirements')])>{{ __('Requirements') }}</a>
                <a href="{{ route('articles.index') }}" @class(['site-nav-link whitespace-nowrap no-underline hover:no-underline', 'is-active text-teal' => request()->routeIs('articles.*'), 'text-navy hover:text-teal' => ! request()->routeIs('articles.*')])>{{ __('Resources') }}</a>
                <a href="{{ route('page', 'about') }}" @class(['site-nav-link whitespace-nowrap no-underline hover:no-underline', 'is-active text-teal' => request()->is('about'), 'text-navy hover:text-teal' => ! request()->is('about')])>{{ __('About') }}</a>
            </nav>

            <div class="flex flex-none items-center gap-2 sm:gap-2.5">
                <x-ui.theme-toggle />
                @auth
                    <x-public.account-menu class="hidden sm:flex" />
                @else
                    <a href="{{ route('login') }}" class="hidden whitespace-nowrap rounded-control px-3 py-2 text-meta font-semibold text-navy no-underline hover:text-teal hover:no-underline md:inline-flex">
                        {{ __('Sign in') }}
                    </a>
                    <x-ui.button variant="secondary" href="{{ route('register') }}" class="site-header-btn hidden sm:inline-flex">
                        {{ __('Register') }}
                    </x-ui.button>
                @endauth
                <x-ui.button href="{{ route('quote.create') }}" icon-trailing="arrow-right" class="site-header-btn hidden whitespace-nowrap md:inline-flex">
                    {{ __('Start Application') }}
                </x-ui.button>

                <x-public.mobile-nav part="trigger" :categories="$chrome->categories()" />
            </div>
        </div>

        <div class="scroll-rail h-px w-full" aria-hidden="true"></div>
    </header>

    <x-public.mobile-nav part="panel" :categories="$chrome->categories()" />

    <main id="main">
        {{ $slot }}
    </main>

    {{-- ── Footer ──────────────────────────────────────────────────── --}}
    <footer class="site-footer edge-light">
        <div class="page-shell-wide">
            {{-- Top brand & quick-action band --}}
            <div class="flex flex-wrap items-center justify-between gap-6 border-b border-white/12 pb-8">
                <a href="{{ route('home') }}" class="flex items-center gap-3 no-underline hover:no-underline">
                    <img src="{{ asset('images/itm-logo.webp') }}" alt="" width="44" height="44" loading="lazy" decoding="async" class="size-11 rounded-control object-cover ring-1 ring-white/15">
                    <div>
                        <span class="block text-base font-semibold tracking-tight text-white">{{ config('app.name') }}</span>
                        @if ($chrome->has('site.tagline'))
                            <span class="mt-0.5 block text-meta text-slate-300">{{ $chrome->setting('site.tagline') }}</span>
                        @endif
                    </div>
                </a>

                <div class="flex flex-wrap items-center gap-3">
                    <x-ui.button href="{{ route('quote.create') }}" icon-trailing="arrow-right">
                        {{ __('Request a Quotation') }}
                    </x-ui.button>
                    @if ($footerWhatsappUrl = $chrome->whatsappUrl())
                        <x-ui.button variant="secondary" class="on-navy" icon="whatsapp-logo" :href="$footerWhatsappUrl" target="_blank" rel="noopener" data-analytics-event="whatsapp_cta_click" data-analytics-label="footer">
                            {{ __('Chat on WhatsApp') }}
                        </x-ui.button>
                    @endif
                </div>
            </div>

            {{-- Main 4-column directory --}}
            <div class="grid gap-10 border-b border-white/12 py-12 sm:grid-cols-2 lg:grid-cols-12">
                {{-- Column 1: About & direct contact --}}
                <div class="lg:col-span-4">
                    <p class="text-[11px] font-semibold uppercase tracking-[0.14em] text-gold">{{ __('Direct contact') }}</p>
                    <p class="mt-3 max-w-[38ch] text-meta leading-relaxed text-slate-300">
                        {{ __('Company registration, tax compliance, employer filings, licensing and corporate documents for Zimbabwean businesses, trusts and organisations.') }}
                    </p>

                    <dl class="mt-6 flex flex-col gap-3 text-meta">
                        @if ($chrome->has('contact.phone'))
                            <div class="flex items-start gap-2.5">
                                <dt class="sr-only">{{ __('Phone') }}</dt>
                                <x-ui.icon name="phone" size="16px" class="mt-0.5 flex-none text-teal-300" />
                                <dd><a href="tel:{{ preg_replace('/[^\d+]/', '', (string) $chrome->setting('contact.phone')) }}" class="text-navy-100 no-underline hover:text-white hover:underline">{{ $chrome->setting('contact.phone') }}</a></dd>
                            </div>
                        @endif
                        @if ($chrome->has('contact.email'))
                            <div class="flex items-start gap-2.5">
                                <dt class="sr-only">{{ __('Email') }}</dt>
                                <x-ui.icon name="envelope-simple" size="16px" class="mt-0.5 flex-none text-teal-300" />
                                <dd><a href="mailto:{{ $chrome->setting('contact.email') }}" class="text-navy-100 no-underline hover:text-white hover:underline">{{ $chrome->setting('contact.email') }}</a></dd>
                            </div>
                        @endif
                        @if ($chrome->has('contact.hours'))
                            <div class="flex items-start gap-2.5">
                                <dt class="sr-only">{{ __('Office hours') }}</dt>
                                <x-ui.icon name="clock" size="16px" class="mt-0.5 flex-none text-teal-300" />
                                <dd class="text-slate-300">{{ $chrome->setting('contact.hours') }}</dd>
                            </div>
                        @endif
                        @if ($chrome->has('contact.address'))
                            <div class="flex items-start gap-2.5">
                                <dt class="sr-only">{{ __('Address') }}</dt>
                                <x-ui.icon name="map-pin" size="16px" class="mt-0.5 flex-none text-teal-300" />
                                <dd class="text-slate-300">{{ $chrome->setting('contact.address') }}</dd>
                            </div>
                        @endif
                    </dl>
                </div>

                {{-- Column 2: Services --}}
                <div class="lg:col-span-3">
                    <p class="text-[11px] font-semibold uppercase tracking-[0.14em] text-white">{{ __('Services') }}</p>
                    <ul class="mt-4 flex flex-col gap-2.5 text-meta">
                        @foreach ($chrome->categories() as $category)
                            <li>
                                <a href="{{ route('services.category', $category) }}" class="site-footer-link">
                                    {{ $category->name }}
                                </a>
                            </li>
                        @endforeach
                        <li>
                            <a href="{{ route('services.index') }}" class="inline-flex items-center gap-1.5 font-semibold text-teal-300 no-underline hover:text-white hover:no-underline">
                                {{ __('All services') }}
                                <x-ui.icon name="arrow-right" size="13px" />
                            </a>
                        </li>
                        <li><a href="{{ route('catalogue.index') }}" class="site-footer-link">{{ __('Services catalogue') }}</a></li>
                    </ul>
                </div>

                {{-- Column 3: Explore --}}
                <div class="lg:col-span-2">
                    <p class="text-[11px] font-semibold uppercase tracking-[0.14em] text-white">{{ __('Explore') }}</p>
                    <ul class="mt-4 flex flex-col gap-2.5 text-meta">
                        @foreach ([
                            'Packages & Prices' => ['packages', null],
                            'Solutions by Business' => ['solutions.index', null],
                            'Statutory Fees Guide' => ['statutory-fees-guide', null],
                            'Interactive Tools' => ['tools.index', null],
                            'Consultations' => ['consultations.index', null],
                            'Requirements' => ['page', 'requirements'],
                            'Resources' => ['articles.index', null],
                            'About ITM' => ['page', 'about'],
                            'Contact' => ['page', 'contact'],
                            'Track Application' => ['track', null],
                        ] as $label => [$routeName, $param])
                            <li>
                                <a href="{{ $param ? route($routeName, $param) : route($routeName) }}" class="site-footer-link">
                                    {{ __($label) }}
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </div>

                {{-- Column 4: Legal & client protection --}}
                <div class="lg:col-span-3">
                    <p class="text-[11px] font-semibold uppercase tracking-[0.14em] text-white">{{ __('Governance & Legal') }}</p>
                    <ul class="mt-4 flex flex-col gap-2.5 text-meta">
                        @foreach (['Privacy Policy' => 'privacy', 'Terms of Service' => 'terms', 'Document Handling' => 'document-handling'] as $label => $slug)
                            <li>
                                <a href="{{ route('page', $slug) }}" class="site-footer-link">
                                    {{ __($label) }}
                                </a>
                            </li>
                        @endforeach
                        @auth
                            <li><a href="{{ route('dashboard') }}" class="site-footer-link">{{ __('My Workspace') }}</a></li>
                        @else
                            <li><a href="{{ route('login') }}" class="site-footer-link">{{ __('Client Sign In') }}</a></li>
                        @endauth
                    </ul>

                    @if ($chrome->has('site.safety_note'))
                        <div class="mt-6 rounded-card border border-white/12 bg-white/4 p-4">
                            <p class="flex items-center gap-2 text-[12px] font-semibold text-gold">
                                <x-ui.icon name="shield-check" size="15px" />
                                {{ __('Client protection') }}
                            </p>
                            <p class="mt-1.5 text-[13px] leading-relaxed text-slate-300">
                                {{ $chrome->setting('site.safety_note') }}
                            </p>
                        </div>
                    @endif
                </div>
            </div>

            {{-- Accepted payment channels --}}
            <x-public.payment-methods variant="footer" />

            {{-- Bottom copyright strip --}}
            <div class="flex flex-wrap items-center justify-between gap-4 pt-6 text-[13px] text-slate-300">
                <p>&copy; {{ date('Y') }} {{ config('app.name') }}. {{ __('All rights reserved.') }}</p>
                <p class="text-slate-400">{{ __('Written quotations issued before payment · Harare, Zimbabwe') }}</p>
            </div>
        </div>
    </footer>

    <x-public.whatsapp-float :url="$chrome->whatsappUrl()" />
</body>
</html>
