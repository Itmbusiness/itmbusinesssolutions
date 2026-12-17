<section class="py-6 sm:py-8" aria-label="{{ __('How we work') }}">
    <div class="page-shell-wide">
        <div class="itm-dark-surface grid divide-y divide-white/12 rounded-[20px] px-6 py-6 shadow-sm sm:px-8 lg:grid-cols-3 lg:divide-x lg:divide-y-0 lg:px-2 lg:py-7">
            @foreach ([
                ['file-text', __('Clear requirements'), __('Know what you need before you start.')],
                ['tag', __('Written quotation first'), __('Approve the scope and charges before payment.')],
                ['chat-circle', __('Clear communication'), __('A consultant reviews your request.')],
            ] as [$icon, $title, $body])
                <div class="flex items-start gap-4 py-4 first:pt-0 last:pb-0 lg:px-7 lg:py-1">
                    <span class="flex size-11 flex-none items-center justify-center rounded-xl border border-teal-300/35 bg-teal/20 text-teal-200">
                        <x-ui.icon :name="$icon" size="22px" />
                    </span>
                    <div class="min-w-0">
                        <h2 class="text-base font-semibold text-white">{{ $title }}</h2>
                        <p class="mt-1 text-meta leading-relaxed text-white/75">{{ $body }}</p>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</section>
