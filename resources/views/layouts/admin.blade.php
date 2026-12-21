@props([
    'title' => null,
    'flush' => false,
])
@inject('adminNav', 'App\Support\AdminNavigation')

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    @include('partials.head', ['title' => $title ? $title.' · Admin' : 'Admin'])
    <meta name="robots" content="noindex, nofollow">
</head>
<body @class(['min-h-screen bg-page', 'lg:overflow-hidden' => $flush]) x-data="{ navOpen: false }" @keydown.escape.window="navOpen = false">
    {{-- ── Mobile Top Bar (< lg) ─────────────────────────────────── --}}
    <header class="ground-navy sticky top-0 z-40 flex items-center justify-between gap-3 border-b border-white/10 px-4 py-3 lg:hidden">
        <a href="{{ route('admin.dashboard') }}" class="flex min-w-0 items-center gap-2.5 no-underline hover:no-underline">
            <img src="{{ asset('images/itm-logo.webp') }}" alt="" width="32" height="32" class="size-8 flex-none rounded-control object-cover">
            <span class="min-w-0 leading-tight">
                <span class="block truncate text-meta font-semibold text-white">{{ $title ?? config('app.name') }}</span>
                <span class="block text-[11px] text-navy-300">{{ __('Admin') }}</span>
            </span>
        </a>

        <div class="flex flex-none items-center gap-2">
            <x-ui.theme-toggle />
            <button
                type="button"
                @click="navOpen = !navOpen"
                aria-controls="admin-sidebar"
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
            id="admin-sidebar"
            :class="navOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0'"
            @class([
                'ground-navy fixed inset-y-0 start-0 z-50 flex h-screen w-72 flex-none flex-col overflow-hidden border-e border-white/10 transition-transform duration-200 lg:sticky lg:top-0 lg:z-auto',
                'lg:w-18' => $flush,
                'lg:w-64' => ! $flush,
            ])
        >
            <div @class([
                'flex flex-none items-center justify-between gap-3 py-3.5',
                'px-5 lg:justify-center lg:px-2' => $flush,
                'px-5' => ! $flush,
            ])>
                <a
                    href="{{ route('admin.dashboard') }}"
                    title="{{ config('app.name') }} · {{ __('Admin') }}"
                    class="flex min-w-0 items-center gap-3 no-underline hover:no-underline"
                >
                    <img src="{{ asset('images/itm-logo.webp') }}" alt="" width="36" height="36" class="size-9 flex-none rounded-control object-cover">
                    <span @class(['min-w-0 leading-tight', 'lg:hidden' => $flush])>
                        <span class="block truncate text-meta font-semibold text-white">{{ config('app.name') }}</span>
                        <span class="block text-[11px] text-navy-300">{{ __('Admin') }}</span>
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

            <div @class([
                'flex-none border-b border-white/10 pb-3',
                'px-3 lg:px-2' => $flush,
                'px-3' => ! $flush,
            ])>
                <a
                    href="{{ route('home') }}"
                    title="{{ __('Back to website') }}"
                    @class([
                        'flex min-h-10 items-center gap-3 rounded-control border border-white/15 bg-white/8 px-3 py-2 text-meta font-semibold text-white no-underline transition-colors hover:border-teal-300/50 hover:bg-white/15 hover:text-white hover:no-underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-teal-300',
                        'lg:mx-auto lg:size-11 lg:justify-center lg:px-0 lg:py-0' => $flush,
                    ])
                >
                    <x-ui.icon name="arrow-left" size="18px" class="flex-none text-teal-200" />
                    <span @class(['lg:sr-only' => $flush])>{{ __('Back to website') }}</span>
                </a>
            </div>

            <nav aria-label="{{ __('Admin') }}" @class([
                'min-h-0 flex-1 overflow-y-auto pb-3',
                'navy-rail-scroll px-3 lg:px-2' => $flush,
                'px-3' => ! $flush,
            ])>
                @foreach ($adminNav->groups() as $group)
                    <div @class([
                        'mt-4' => ! $loop->first && ! $flush,
                        'mt-4 lg:mt-2 lg:border-t lg:border-white/10 lg:pt-2' => ! $loop->first && $flush,
                    ])>
                        <p @class([
                            'px-3 pb-1 text-[11px] font-semibold uppercase tracking-widest text-navy-300/80',
                            'lg:hidden' => $flush,
                        ])>
                            {{ __($group['heading']) }}
                        </p>
                        @foreach ($group['items'] as $item)
                            @php $active = $item['pattern'] ? request()->routeIs($item['pattern']) : request()->routeIs($item['route']); @endphp
                            <a href="{{ route($item['route']) }}"
                                title="{{ __($item['label']) }}"
                                @click="navOpen = false"
                                @class([
                                    'relative mt-0.5 flex items-center justify-between gap-2 rounded-control px-3 py-1.5 text-meta no-underline transition-colors hover:no-underline',
                                    'lg:mx-auto lg:size-11 lg:justify-center lg:px-0 lg:py-0' => $flush,
                                    'bg-teal text-white shadow-xs lg:bg-teal' => $active && $flush,
                                    'bg-white/12 font-semibold text-white' => $active && ! $flush,
                                    'text-navy-300 hover:bg-white/8 hover:text-white' => ! $active,
                                ])
                                @if ($active) aria-current="page" @endif
                            >
                                <span class="flex min-w-0 items-center gap-3">
                                    <x-ui.icon :name="$item['icon']" :size="$flush ? '19px' : '17px'" class="flex-none" />
                                    <span @class(['truncate', 'lg:sr-only' => $flush])>{{ __($item['label']) }}</span>
                                </span>
                                @if ($item['badge'] > 0)
                                    <span @class([
                                        'inline-flex min-w-5 items-center justify-center rounded-full bg-teal px-1.5 py-0.5 text-[11px] font-semibold text-white',
                                        'lg:absolute lg:-top-1 lg:-end-1 lg:min-w-4.5 lg:border lg:border-navy lg:px-1 lg:py-0 lg:text-[10px]' => $flush,
                                    ])>
                                        {{ $item['badge'] }}
                                    </span>
                                @endif
                            </a>
                        @endforeach
                    </div>
                @endforeach
            </nav>

            <div @class([
                'flex-none border-t border-white/10 py-3',
                'px-3 lg:flex lg:flex-col lg:items-center lg:gap-1.5 lg:px-2' => $flush,
                'px-3' => ! $flush,
            ])>
                <div @class(['hidden lg:block', 'lg:w-auto' => $flush])>
                    @if ($flush)
                        <button
                            type="button"
                            data-theme-toggle
                            class="flex size-10 items-center justify-center rounded-control border border-white/15 bg-white/6 text-navy-200 transition-colors hover:bg-white/12 hover:text-white"
                            aria-label="{{ __('Toggle colour theme') }}"
                            title="{{ __('Toggle colour theme') }}"
                        >
                            <i class="ph ph-moon theme-icon-light text-lg" aria-hidden="true"></i>
                            <i class="ph ph-sun theme-icon-dark text-lg" aria-hidden="true"></i>
                        </button>
                    @else
                        <x-ui.theme-toggle class="mb-1.5" />
                    @endif
                </div>
                <form method="POST" action="{{ route('logout') }}" @class(['w-full' => ! $flush])>
                    @csrf
                    <button
                        type="submit"
                        title="{{ __('Log out') }}"
                        @class([
                            'flex w-full items-center gap-3 rounded-control px-3 py-1.5 text-meta text-navy-300 hover:bg-white/8 hover:text-white',
                            'lg:size-10 lg:w-10 lg:justify-center lg:px-0 lg:py-0' => $flush,
                        ])
                    >
                        <x-ui.icon name="sign-out" size="18px" class="flex-none" />
                        <span @class(['lg:sr-only' => $flush])>{{ __('Log out') }}</span>
                    </button>
                </form>
            </div>
        </aside>

        {{-- ── Content ─────────────────────────────────────────── --}}
        <main class="min-w-0 flex-1">
            @if ($flush)
                <div class="flex h-[calc(100dvh-4.125rem)] flex-col overflow-hidden lg:h-screen">
                    @if (session('status') || $errors->any())
                        <div class="flex-none border-b border-line bg-white px-4 py-2.5 dark:bg-navy-900">
                            @if (session('status'))
                                <x-ui.alert :variant="session('status_variant', 'success')" :title="session('status')" />
                            @endif

                            @if ($errors->any())
                                <x-ui.alert variant="problem" :title="__('Please check the form')">
                                    <ul class="mt-1 list-disc ps-5">
                                        @foreach ($errors->all() as $error)
                                            <li>{{ $error }}</li>
                                        @endforeach
                                    </ul>
                                </x-ui.alert>
                            @endif
                        </div>
                    @endif

                    {{ $slot }}
                </div>
            @else
                <div class="page-shell-wide py-8">
                    @if (session('status'))
                        <x-ui.alert :variant="session('status_variant', 'success')" class="mb-6" :title="session('status')" />
                    @endif

                    @if ($errors->any())
                        <x-ui.alert variant="problem" class="mb-6" :title="__('Please check the form')">
                            <ul class="mt-1 list-disc ps-5">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </x-ui.alert>
                    @endif

                    {{ $slot }}
                </div>
            @endif
        </main>
    </div>

    @fluxScripts
</body>
</html>
