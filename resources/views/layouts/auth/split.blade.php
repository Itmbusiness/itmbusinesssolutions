<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        @include('partials.head')
    </head>
    <body class="auth-stage min-h-screen antialiased">
        <div class="mx-auto flex min-h-svh w-full max-w-[1140px] items-center justify-center px-4 py-6 sm:px-6 lg:py-10">
            <div class="auth-frame grid w-full min-w-0 grid-cols-1 overflow-hidden lg:grid-cols-2">
                {{-- ── Left showcase panel (inspired by modern fintech split cards, crafted in ITM navy/teal/gold) ── --}}
                <aside class="auth-showcase relative hidden flex-col justify-between overflow-hidden p-10 text-white lg:flex xl:p-12" aria-label="{{ __('About ITM Business Solutions') }}">
                    <div class="auth-orbital-rings" aria-hidden="true"></div>

                    <p class="relative z-10 text-center text-[13px] tracking-wide text-slate-300">
                        {{ __('Company registration & compliance made clear — Zimbabwe.') }}
                    </p>

                    <div class="relative z-10 my-auto flex flex-col items-center py-8 text-center">
                        <h2 class="max-w-[14ch] text-balance text-[2.5rem] font-semibold leading-[1.08] tracking-[-0.03em] text-white xl:text-[2.75rem]">
                            {{ __('Manage your compliance') }}
                        </h2>
                        <p class="mt-3 max-w-[34ch] text-meta leading-relaxed text-slate-300">
                            {{ __('Track applications, review written quotations and stay ahead of every statutory filing in one workspace.') }}
                        </p>

                        {{-- Floating ITM workspace preview mockup --}}
                        <div class="auth-preview-card mt-9 w-full max-w-[330px] text-left">
                            <div class="flex items-center justify-between border-b border-white/10 pb-3">
                                <div>
                                    <p class="text-[11px] font-semibold uppercase tracking-[0.12em] text-teal-300">{{ __('Client workspace') }}</p>
                                    <p class="mt-0.5 text-[15px] font-semibold text-white">{{ __('Pvt Ltd Launch') }}</p>
                                </div>
                                <span class="rounded-full border border-teal-300/30 bg-teal-500/15 px-2.5 py-1 font-mono text-[12px] font-semibold text-teal-300">US$150</span>
                            </div>

                            {{-- Mini compliance cadence bar chart --}}
                            <div class="mt-4 flex items-end justify-between gap-2 px-1" aria-hidden="true">
                                @foreach ([
                                    ['Q1', 64, true],
                                    ['Q2', 82, true],
                                    ['TIN', 95, true],
                                    ['Q3', 70, false],
                                    ['AR', 88, false],
                                    ['Q4', 58, false],
                                ] as [$label, $height, $active])
                                    <div class="flex flex-1 flex-col items-center gap-1.5">
                                        <div class="flex h-16 w-full items-end rounded-md bg-white/[0.06] p-1">
                                            <span
                                                class="block w-full rounded-sm {{ $active ? 'bg-linear-to-t from-teal-700 to-teal-300' : 'bg-white/20' }}"
                                                @style(["height: {$height}%"])
                                            ></span>
                                        </div>
                                        <span class="text-[10px] font-medium text-slate-400">{{ $label }}</span>
                                    </div>
                                @endforeach
                            </div>

                            <ul class="mt-4 flex flex-col gap-2 border-t border-white/10 pt-3.5 text-[12px]">
                                <li class="flex items-center justify-between gap-3">
                                    <span class="inline-flex items-center gap-2 text-slate-200">
                                        <x-ui.icon name="check-circle" weight="fill" size="15px" class="text-teal-300" />
                                        {{ __('Company incorporation') }}
                                    </span>
                                    <span class="font-medium text-teal-300">{{ __('Filed') }}</span>
                                </li>
                                <li class="flex items-center justify-between gap-3">
                                    <span class="inline-flex items-center gap-2 text-slate-200">
                                        <x-ui.icon name="shield-check" weight="fill" size="15px" class="text-gold" />
                                        {{ __('ZIMRA tax clearance') }}
                                    </span>
                                    <span class="font-medium text-gold">{{ __('Active') }}</span>
                                </li>
                            </ul>
                        </div>
                    </div>

                    <div class="relative z-10 flex items-center justify-between gap-4 text-[12px] text-slate-400">
                        <span class="inline-flex items-center gap-2">
                            <x-ui.icon name="lock-key" size="15px" class="text-teal-300" />
                            {{ __('No payment requested before written quote approval.') }}
                        </span>
                    </div>
                </aside>

                {{-- ── Right form panel ── --}}
                <div class="auth-panel flex min-w-0 flex-col justify-between p-6 sm:p-10 xl:p-12">
                    {{-- Top bar inside form panel --}}
                    <div class="flex items-center justify-between gap-2 sm:gap-3">
                        <a href="{{ route('home') }}" class="flex min-w-0 items-center gap-2 no-underline hover:no-underline sm:gap-2.5" wire:navigate>
                            <img src="{{ asset('images/itm-logo.webp') }}" alt="" width="36" height="36" class="size-8 flex-none rounded-control object-cover sm:size-9">
                            <span class="truncate text-[14px] font-semibold tracking-tight text-navy sm:text-[15px]">{{ config('app.name') }}</span>
                        </a>

                        <div class="flex flex-none items-center gap-1.5 sm:gap-2">
                            <x-ui.theme-toggle class="auth-theme-toggle" />
                            @if (request()->routeIs('login'))
                                @if (Route::has('register'))
                                    <a href="{{ route('register') }}" class="hidden shrink-0 items-center gap-1.5 whitespace-nowrap rounded-full px-2.5 py-2 text-meta font-semibold text-navy no-underline hover:text-teal hover:no-underline sm:inline-flex sm:px-3" wire:navigate>
                                        <x-ui.icon name="user-plus" size="16px" class="text-teal" />
                                        {{ __('Sign up') }}
                                    </a>
                                @endif
                            @else
                                <a href="{{ route('login') }}" class="hidden shrink-0 items-center gap-1.5 whitespace-nowrap rounded-full px-2.5 py-2 text-meta font-semibold text-navy no-underline hover:text-teal hover:no-underline sm:inline-flex sm:px-3" wire:navigate>
                                    <x-ui.icon name="sign-in" size="16px" class="text-teal" />
                                    {{ __('Sign in') }}
                                </a>
                            @endif
                        </div>
                    </div>

                    {{-- Centered auth form content --}}
                    <main class="mx-auto my-auto flex w-full min-w-0 max-w-[380px] flex-col gap-6 py-8">
                        {{ $slot }}
                    </main>

                    {{-- Bottom utility strip inside form panel --}}
                    <footer class="flex flex-wrap items-center justify-between gap-3 border-t border-line-soft pt-5 text-[12px] text-muted">
                        <span>&copy; {{ date('Y') }} {{ config('app.name') }}</span>
                        <div class="flex items-center gap-4">
                            <a href="{{ route('track') }}" class="text-muted no-underline hover:text-teal hover:no-underline">{{ __('Track Application') }}</a>
                            <a href="{{ route('page', 'contact') }}" class="text-muted no-underline hover:text-teal hover:no-underline">{{ __('Contact Us') }}</a>
                        </div>
                    </footer>
                </div>
            </div>
        </div>

        @persist('toast')
            <flux:toast.group>
                <flux:toast />
            </flux:toast.group>
        @endpersist

        @fluxScripts
    </body>
</html>
