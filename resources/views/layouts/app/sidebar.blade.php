<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        @include('partials.head')
    </head>
    <body class="min-h-screen bg-page" x-data="{ navOpen: false }" @keydown.escape.window="navOpen = false">
        {{-- ── Mobile Top Bar (< lg) ─────────────────────────────────── --}}
        <header class="ground-navy sticky top-0 z-40 flex items-center justify-between gap-3 border-b border-white/10 px-4 py-3 lg:hidden">
            <a href="{{ route('dashboard') }}" class="flex min-w-0 items-center gap-2.5 no-underline hover:no-underline">
                <img src="{{ asset('images/itm-logo.webp') }}" alt="" width="32" height="32" class="size-8 flex-none rounded-control object-cover">
                <span class="min-w-0 leading-tight">
                    <span class="block truncate text-meta font-semibold text-white">{{ $title ?? config('app.name') }}</span>
                    <span class="block text-[11px] text-navy-300">{{ __('Workspace') }}</span>
                </span>
            </a>

            <div class="flex flex-none items-center gap-2">
                <x-ui.theme-toggle />
                <button
                    type="button"
                    @click="navOpen = !navOpen"
                    aria-controls="workspace-sidebar"
                    :aria-expanded="navOpen.toString()"
                    class="flex size-10 items-center justify-center rounded-control border border-white/15 bg-white/6 text-white hover:bg-white/12"
                >
                    <span class="sr-only" x-text="navOpen ? '{{ __('Close menu') }}' : '{{ __('Open menu') }}'">{{ __('Open menu') }}</span>
                    <x-ui.icon x-show="!navOpen" name="list" size="20px" />
                    <x-ui.icon x-cloak x-show="navOpen" name="x" size="20px" />
                </button>
            </div>
        </header>

        {{-- ── Mobile Backdrop ───────────────────────────────────────── --}}
        <div
            x-cloak
            x-show="navOpen"
            @click="navOpen = false"
            class="fixed inset-0 z-40 bg-navy-900/60 backdrop-blur-xs lg:hidden"
            aria-hidden="true"
        ></div>

        <div class="flex min-h-screen flex-col lg:flex-row">
            {{-- ── Sidebar (drawer on < lg, sticky rail on lg+) ─────── --}}
            <aside
                id="workspace-sidebar"
                :class="navOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0'"
                class="ground-navy fixed inset-y-0 start-0 z-50 flex h-screen w-72 flex-none flex-col overflow-hidden border-e border-white/10 transition-transform duration-200 lg:sticky lg:top-0 lg:z-auto lg:w-64"
            >
                <div class="flex flex-none items-center justify-between gap-3 px-5 py-4">
                    <a href="{{ route('dashboard') }}" class="flex min-w-0 items-center gap-3 no-underline hover:no-underline" wire:navigate>
                        <img src="{{ asset('images/itm-logo.webp') }}" alt="" width="36" height="36" class="size-9 flex-none rounded-control object-cover">
                        <span class="min-w-0 leading-tight">
                            <span class="block truncate text-meta font-semibold text-white">{{ config('app.name') }}</span>
                            <span class="block text-[11px] text-navy-300">{{ __('Workspace') }}</span>
                        </span>
                    </a>
                    <button
                        type="button"
                        @click="navOpen = false"
                        class="flex size-8 items-center justify-center rounded-control text-navy-300 hover:bg-white/10 hover:text-white lg:hidden"
                    >
                        <span class="sr-only">{{ __('Close menu') }}</span>
                        <x-ui.icon name="x" size="18px" />
                    </button>
                </div>

                @php
                    $isOverview = request()->routeIs('dashboard');
                    $isCustomers = request()->routeIs('consultant.customers.*');
                    $isRequests = request()->routeIs('service-requests.*');
                    $isQuotes = request()->routeIs('client-quotes.*');
                    $isSettings = request()->routeIs('profile.edit', 'appearance.edit', 'security.edit');
                @endphp

                <nav aria-label="{{ __('Workspace') }}" class="min-h-0 flex-1 overflow-y-auto px-3 pb-3">
                    <div>
                        <p class="px-3 pb-1.5 text-[11px] font-semibold uppercase tracking-widest text-navy-300/80">
                            {{ __('Workspace') }}
                        </p>

                        <a
                            href="{{ route('dashboard') }}"
                            wire:navigate
                            @click="navOpen = false"
                            @class([
                                'mt-0.5 flex items-center gap-3 rounded-control px-3 py-2 text-meta no-underline hover:no-underline transition-colors',
                                'bg-white/12 font-semibold text-white' => $isOverview,
                                'text-navy-300 hover:bg-white/6 hover:text-white' => ! $isOverview,
                            ])
                            @if ($isOverview) aria-current="page" @endif
                        >
                            <x-ui.icon name="house" size="17px" class="flex-none" />
                            <span class="truncate">{{ __('Overview') }}</span>
                        </a>

                        @if (auth()->user()->isConsultant())
                            <a
                                href="{{ route('consultant.customers.index') }}"
                                wire:navigate
                                @click="navOpen = false"
                                @class([
                                    'mt-0.5 flex items-center gap-3 rounded-control px-3 py-2 text-meta no-underline hover:no-underline transition-colors',
                                    'bg-white/12 font-semibold text-white' => $isCustomers,
                                    'text-navy-300 hover:bg-white/6 hover:text-white' => ! $isCustomers,
                                ])
                                @if ($isCustomers) aria-current="page" @endif
                            >
                                <x-ui.icon name="users" size="17px" class="flex-none" />
                                <span class="truncate">{{ __('My customers') }}</span>
                            </a>
                        @elseif (auth()->user()->isClient())
                            <a
                                href="{{ route('service-requests.index') }}"
                                wire:navigate
                                @click="navOpen = false"
                                @class([
                                    'mt-0.5 flex items-center gap-3 rounded-control px-3 py-2 text-meta no-underline hover:no-underline transition-colors',
                                    'bg-white/12 font-semibold text-white' => $isRequests,
                                    'text-navy-300 hover:bg-white/6 hover:text-white' => ! $isRequests,
                                ])
                                @if ($isRequests) aria-current="page" @endif
                            >
                                <x-ui.icon name="file-text" size="17px" class="flex-none" />
                                <span class="truncate">{{ __('My requests') }}</span>
                            </a>

                            <a
                                href="{{ route('client-quotes.index') }}"
                                wire:navigate
                                @click="navOpen = false"
                                @class([
                                    'mt-0.5 flex items-center gap-3 rounded-control px-3 py-2 text-meta no-underline hover:no-underline transition-colors',
                                    'bg-white/12 font-semibold text-white' => $isQuotes,
                                    'text-navy-300 hover:bg-white/6 hover:text-white' => ! $isQuotes,
                                ])
                                @if ($isQuotes) aria-current="page" @endif
                            >
                                <x-ui.icon name="receipt" size="17px" class="flex-none" />
                                <span class="truncate">{{ __('Written quotes') }}</span>
                            </a>
                        @endif

                        <a
                            href="{{ route('profile.edit') }}"
                            wire:navigate
                            @click="navOpen = false"
                            @class([
                                'mt-0.5 flex items-center gap-3 rounded-control px-3 py-2 text-meta no-underline hover:no-underline transition-colors',
                                'bg-white/12 font-semibold text-white' => $isSettings,
                                'text-navy-300 hover:bg-white/6 hover:text-white' => ! $isSettings,
                            ])
                            @if ($isSettings) aria-current="page" @endif
                        >
                            <x-ui.icon name="gear" size="17px" class="flex-none" />
                            <span class="truncate">{{ __('Settings') }}</span>
                        </a>
                    </div>

                    @if (auth()->user()->isAdmin())
                        <div class="mt-5">
                            <p class="px-3 pb-1.5 text-[11px] font-semibold uppercase tracking-widest text-navy-300/80">
                                {{ __('Administration') }}
                            </p>
                            <a
                                href="{{ route('admin.dashboard') }}"
                                @click="navOpen = false"
                                class="mt-0.5 flex items-center gap-3 rounded-control px-3 py-2 text-meta text-navy-300 no-underline transition-colors hover:bg-white/6 hover:text-white hover:no-underline"
                            >
                                <x-ui.icon name="shield-check" size="17px" class="flex-none text-teal-300" />
                                <span class="truncate">{{ __('Site admin') }}</span>
                            </a>
                        </div>
                    @endif
                </nav>

                <div class="flex-none border-t border-white/10 px-3 py-3">
                    <div class="mb-2 flex items-center gap-2.5 rounded-control bg-white/6 px-3 py-2">
                        <span class="flex size-8 flex-none items-center justify-center rounded-full bg-teal/25 text-xs font-semibold text-teal-200">
                            {{ auth()->user()->initials() }}
                        </span>
                        <span class="min-w-0 flex-1 leading-tight">
                            <span class="block truncate text-meta font-semibold text-white">{{ auth()->user()->name }}</span>
                            <span class="block truncate text-[11px] text-navy-300">{{ auth()->user()->email }}</span>
                        </span>
                    </div>

                    <div class="hidden lg:block">
                        <x-ui.theme-toggle class="mb-1.5" />
                    </div>

                    <a href="{{ route('home') }}" class="flex items-center gap-3 rounded-control px-3 py-1.5 text-meta text-navy-300 no-underline hover:bg-white/6 hover:text-white hover:no-underline">
                        <x-ui.icon name="arrow-left" size="17px" class="flex-none" />
                        <span>{{ __('Back to website') }}</span>
                    </a>

                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" data-test="logout-button" class="flex w-full items-center gap-3 rounded-control px-3 py-1.5 text-meta text-navy-300 hover:bg-white/6 hover:text-white">
                            <x-ui.icon name="sign-out" size="17px" class="flex-none" />
                            <span>{{ __('Log out') }}</span>
                        </button>
                    </form>
                </div>
            </aside>

            {{-- ── Content ─────────────────────────────────────────── --}}
            <main class="min-w-0 flex-1">
                {{ $slot }}
            </main>
        </div>

        @persist('toast')
            <flux:toast.group>
                <flux:toast />
            </flux:toast.group>
        @endpersist

        @fluxScripts
    </body>
</html>
