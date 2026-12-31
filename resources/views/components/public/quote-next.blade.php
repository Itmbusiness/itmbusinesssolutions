<aside class="public-quote-next overflow-hidden" aria-labelledby="quote-next-heading">
    <div class="relative z-10 p-7">
        <span class="inline-flex size-11 items-center justify-center rounded-full border border-teal-300/30 bg-teal-500/15 text-teal-300">
            <x-ui.icon name="file-text" size="22px" />
        </span>
        <h2 id="quote-next-heading" class="mt-5 text-h3 font-semibold text-white">{{ __('What happens next') }}</h2>
        <ol class="mt-6 flex flex-col gap-5">
            @foreach ([['lightning', __('Instant price & PDF quote right away')], ['chats-circle', __('We gather extra details when we chat')], ['check-circle', __('You approve before payment')]] as [$icon, $label])
                <li class="flex items-start gap-3">
                    <span class="flex size-8 flex-none items-center justify-center rounded-full border border-white/15 bg-white/6 text-teal-300">
                        <x-ui.icon :name="$icon" size="16px" />
                    </span>
                    <span class="pt-1 text-meta font-semibold text-slate-100">{{ $label }}</span>
                </li>
            @endforeach
        </ol>
    </div>
    <x-public.media subject="quotation" class="public-quote-next-image" />
</aside>
