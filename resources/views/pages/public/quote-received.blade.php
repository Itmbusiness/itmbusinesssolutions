<x-layouts::public :title="__('Instant Quotation Ready')" :indexable="false">
    <x-public.page-header
        compact
        :eyebrow="$instantQuote && $instantQuote['has_priced_items'] ? __('Instant Quotation Ready') : __('Request received')"
        :heading="$instantQuote && $instantQuote['has_priced_items'] ? __('Your instant quotation is ready.') : __('Thank you — your request is with a consultant.')"
        :lead="$instantQuote && $instantQuote['has_priced_items'] ? __('Download your PDF quotation below or tap WhatsApp to start talking right away. We will collect any remaining details once you are ready.') : __('A consultant reviews every request personally. You will hear from us on your preferred channel.')"
    />

    <div class="page-shell section-tight">
        @if ($marketingConfirmationPending)
            <x-ui.alert variant="info" :title="__('Confirm email updates')" class="mb-6">
                {{ __('We have sent a separate confirmation email for the optional updates you requested. Your quotation does not depend on confirming it.') }}
            </x-ui.alert>
        @endif

        @if ($instantQuote)
            {{-- Official Instant Quotation Card --}}
            <x-ui.card class="elev-md overflow-hidden p-0!">
                <div class="ground-navy flex flex-wrap items-center justify-between gap-4 px-6 py-5 text-white">
                    <div>
                        <p class="text-[11px] font-semibold uppercase tracking-widest text-teal-300">
                            {{ __('Instant Indicative Quotation') }}
                        </p>
                        <p class="mt-1 font-mono text-h2 font-semibold tracking-tight text-white">
                            {{ $instantQuote['reference'] }}
                        </p>
                    </div>
                    <div class="text-meta text-navy-200 sm:text-end">
                        <p>{{ __('Prepared for') }} <strong class="text-white">{{ $instantQuote['client_name'] }}</strong></p>
                        <p class="text-xs">{{ __('Issued :issued · Valid until :valid', ['issued' => $instantQuote['issued_date'], 'valid' => $instantQuote['valid_until']]) }}</p>
                    </div>
                </div>

                <div class="p-6">
                    @if ($instantQuote['lines'] !== [])
                        <div class="divide-y divide-line-soft">
                            @foreach ($instantQuote['lines'] as $line)
                                <div class="flex flex-wrap items-start justify-between gap-3 py-3.5 first:pt-0">
                                    <div class="min-w-0 flex-1">
                                        <p class="font-semibold text-navy">{{ $line['label'] }}</p>
                                        @if ($line['description'])
                                            <p class="mt-0.5 text-meta text-muted">{{ $line['description'] }}</p>
                                        @endif
                                    </div>
                                    <span class="shrink-0 font-mono text-base font-semibold text-teal">
                                        {{ $line['amount_label'] }}
                                    </span>
                                </div>
                            @endforeach
                        </div>

                        @if ($instantQuote['subtotal_label'])
                            <div class="mt-4 flex flex-wrap items-baseline justify-between gap-3 rounded-card border border-teal/30 bg-teal-100/60 px-4 py-3.5 dark:bg-teal/15">
                                <div>
                                    <p class="text-meta font-semibold text-navy">{{ __('Indicative ITM Total') }}</p>
                                    @if ($instantQuote['renewal_label'])
                                        <p class="text-xs text-muted">{{ __('Annual renewal from year 2: :renewal', ['renewal' => $instantQuote['renewal_label']]) }}</p>
                                    @endif
                                </div>
                                <p class="font-mono text-h2 font-semibold text-navy">{{ $instantQuote['subtotal_label'] }}</p>
                            </div>
                        @endif
                    @else
                        <p class="card-body">
                            {{ __('Your request has been logged under reference :ref. Our consultant will follow up shortly with a tailored written quotation.', ['ref' => $instantQuote['reference']]) }}
                        </p>
                    @endif

                    @if ($instantQuote['statutory_note'] || $instantQuote['turnaround'])
                        <div class="mt-4 rounded-control border border-line bg-page/70 px-4 py-3 text-xs text-muted dark:bg-white/4">
                            @if ($instantQuote['statutory_note'])
                                <p><strong class="text-navy">{{ __('Statutory fees:') }}</strong> {{ $instantQuote['statutory_note'] }}</p>
                            @endif
                            @if ($instantQuote['turnaround'])
                                <p class="mt-1"><strong class="text-navy">{{ __('Typical turnaround:') }}</strong> {{ $instantQuote['turnaround'] }}</p>
                            @endif
                        </div>
                    @endif

                    {{-- Immediate Actions --}}
                    <div class="mt-6 flex flex-wrap items-center gap-3">
                        <x-ui.button href="{{ $instantQuote['pdf_url'] }}" icon="file-pdf">
                            {{ __('Download Instant Quote (PDF)') }}
                        </x-ui.button>

                        @if ($instantQuote['whatsapp_url'])
                            <x-ui.button
                                variant="whatsapp"
                                icon="whatsapp-logo"
                                href="{{ $instantQuote['whatsapp_url'] }}"
                                target="_blank"
                                rel="noopener"
                                data-analytics-event="whatsapp_cta_click"
                                data-analytics-label="instant-quote-received"
                            >
                                {{ __('Continue on WhatsApp') }}
                            </x-ui.button>
                        @endif

                        <x-ui.button variant="secondary" href="{{ route('track') }}">
                            {{ __('Track this request') }}
                        </x-ui.button>
                    </div>

                    <p class="mt-4 text-xs text-muted">
                        {{ __('A copy of this instant quotation has also been sent to :email. No payment is needed until you approve the final written scope with your consultant.', ['email' => $instantQuote['client_email']]) }}
                    </p>
                </div>
            </x-ui.card>
        @elseif ($reference)
            <x-ui.card class="elev-md">
                <p class="card-kicker text-teal">{{ __('Your reference') }}</p>
                <p class="mt-2 font-mono text-h2 tracking-tight text-navy">{{ $reference }}</p>
                <p class="card-body mt-3">
                    {{ __('Keep this reference. You can use it with your email address to check progress at any time.') }}
                </p>
                <x-ui.button variant="secondary" href="{{ route('track') }}" class="mt-5">
                    {{ __('Track this request') }}
                </x-ui.button>
            </x-ui.card>
        @else
            <x-ui.alert variant="info" :title="__('Your request was sent')">
                {{ __('A consultant will be in touch shortly.') }}
            </x-ui.alert>
        @endif

        <section class="mt-10">
            <h2 class="text-h3 font-semibold tracking-tight">{{ __('What happens next') }}</h2>
            <ol class="mt-5 flex flex-col gap-5">
                @foreach ([
                    __('We have already sent your instant quotation and logged your request in our team inbox.'),
                    __('A consultant reaches out on your preferred channel to collect any remaining company details.'),
                    __('We confirm any official statutory authority fees in writing before you pay.'),
                    __('Once you approve, we file and keep you updated until your certificates are delivered.'),
                ] as $index => $step)
                    <li class="flex gap-4">
                        <span class="flex size-8 flex-none items-center justify-center rounded-full border border-line bg-white font-mono text-meta font-semibold text-teal">
                            {{ $index + 1 }}
                        </span>
                        <span class="pt-1 text-ink">{{ $step }}</span>
                    </li>
                @endforeach
            </ol>
        </section>

        <x-ui.alert variant="info" class="mt-10" :title="__('Staying safe')">
            <x-public.safety-note class="text-meta" />
        </x-ui.alert>

        <div class="mt-10 flex flex-wrap gap-3">
            <x-ui.button variant="secondary" href="{{ route('services.index') }}">{{ __('Browse services') }}</x-ui.button>
            <x-ui.button variant="quiet" href="{{ route('consultations.index') }}">{{ __('Book a consultation') }}</x-ui.button>
        </div>
    </div>
</x-layouts::public>
