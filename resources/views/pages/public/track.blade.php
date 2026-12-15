<x-layouts::public
    :title="__('Track Application')"
    :meta-description="__('Check the progress of an ITM Business Solutions request using your reference and email address.')"
    :indexable="false"
>
    <x-public.page-header
        :eyebrow="__('Track')"
        :heading="__('Check your request')"
        :lead="__('Enter the reference from your confirmation together with the email address you used.')"
    />

    <div class="page-shell section-tight">
        <div class="public-split-form grid overflow-hidden lg:grid-cols-[minmax(0,0.92fr)_minmax(0,1.08fr)]">
            <aside class="public-split-showcase relative flex flex-col justify-between p-8 text-white sm:p-10">
                <div class="auth-orbital-rings" aria-hidden="true"></div>
                <div class="relative z-10">
                    <p class="eyebrow-rule text-teal-300">{{ __('Live status check') }}</p>
                    <h2 class="mt-4 text-h2 font-semibold tracking-tight text-white">
                        {{ __('Visible progress from request to filing.') }}
                    </h2>
                    <p class="mt-3 text-meta leading-relaxed text-slate-300">
                        {{ __('Both your reference and email address are required so only you can view your enquiry status.') }}
                    </p>
                </div>

                <ol class="relative z-10 mt-8 flex flex-col gap-4 border-t border-white/12 pt-6 text-meta">
                    @foreach ([
                        ['01', __('Received & assigned'), __('A consultant reviews your details and requirements.')],
                        ['02', __('Written quotation sent'), __('Professional and statutory fees itemized separately.')],
                        ['03', __('Approved & in progress'), __('Work proceeds after your written approval.')],
                    ] as [$step, $label, $desc])
                        <li class="flex items-start gap-3">
                            <span class="flex size-7 flex-none items-center justify-center rounded-full border border-teal-300/35 bg-teal-500/15 font-mono text-[11px] font-semibold text-teal-300">{{ $step }}</span>
                            <span>
                                <span class="block font-semibold text-white">{{ $label }}</span>
                                <span class="block text-[12px] text-slate-300">{{ $desc }}</span>
                            </span>
                        </li>
                    @endforeach
                </ol>
            </aside>

            <div class="public-split-body form-pill-inputs p-8 sm:p-10">
                <h2 class="text-h3 font-semibold tracking-tight text-navy">{{ __('Look up your reference') }}</h2>
                <p class="card-body mt-1">{{ __('Find your reference in the confirmation email or WhatsApp message from ITM.') }}</p>

                <form method="POST" action="{{ route('track.lookup') }}" class="mt-6 flex flex-col gap-5">
                    @csrf

                    <x-ui.field :label="__('Reference')" for="reference" :error="$errors->first('reference')"
                        hint="{{ __('For example, LEAD-4B7K2M.') }}">
                        <x-ui.input id="reference" name="reference" :value="old('reference')" :invalid="$errors->has('reference')" placeholder="LEAD-4B7K2M" required />
                    </x-ui.field>

                    <x-ui.field :label="__('Email address')" for="email" :error="$errors->first('email')">
                        <x-ui.input id="email" name="email" type="email" :value="old('email')" :invalid="$errors->has('email')" placeholder="email@example.com" required autocomplete="email" />
                    </x-ui.field>

                    <div class="pt-1">
                        <x-ui.button type="submit" icon="magnifying-glass" class="btn-block btn-pill">{{ __('Check progress') }}</x-ui.button>
                    </div>
                </form>
            </div>
        </div>

        @if ($searched)
            <div class="mt-8">
                @if ($lead)
                    <x-ui.card class="elev-md">
                        <div class="flex flex-wrap items-start justify-between gap-4">
                            <div>
                                <p class="card-kicker text-teal">{{ $lead->reference }}</p>
                                <h2 class="card-title mt-2">{{ $lead->service?->name ?? __('Service being confirmed') }}</h2>
                            </div>
                            <x-ui.badge :variant="$lead->status->badge()">{{ $lead->status->label() }}</x-ui.badge>
                        </div>

                        <dl class="mt-5 grid gap-3 sm:grid-cols-2">
                            <div>
                                <dt class="card-meta">{{ __('Requested') }}</dt>
                                <dd class="text-ink">{{ $lead->created_at->format('j M Y') }}</dd>
                            </div>
                            <div>
                                <dt class="card-meta">{{ __('Preferred channel') }}</dt>
                                <dd class="text-ink">{{ Str::headline($lead->preferred_channel) }}</dd>
                            </div>
                        </dl>

                        {{-- Guest tracking deliberately shows status only. Internal
                             notes and assignee never appear here (FR-09). --}}
                        <p class="field-hint mt-5">
                            {{ __('This view shows progress only. For full detail, sign in to your workspace or reply on your preferred channel.') }}
                        </p>
                    </x-ui.card>
                @else
                    <x-ui.alert variant="attention" :title="__('No matching request found')">
                        {{ __('Check that the reference and email address match the ones on your confirmation. If you are still stuck, contact us and we will find it for you.') }}
                    </x-ui.alert>
                @endif
            </div>
        @endif
    </div>
</x-layouts::public>
