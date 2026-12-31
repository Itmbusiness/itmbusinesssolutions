@php
    $hasOptionalDetails = filled(old('organisation_name', $prefilledOrganisationName))
        || filled(old('organisation_status', $selectedOrgStatus))
        || filled(old('goal', $selectedGoal))
        || filled(old('urgency'))
        || filled(old('message', $prefilledMessage))
        || $errors->hasAny(['organisation_name', 'organisation_status', 'goal', 'urgency', 'message']);

    $flatServices = $services->flatten();
@endphp

<x-layouts::public
    :title="__('Instant Quick Quotation')"
    :meta-description="__('Get an instant indicative quotation from ITM Business Solutions in seconds. Pick a priced service or package, enter your contact details, and download your written estimate right away.')"
    :indexable="false"
>
    <x-public.page-header
        compact
        image="quotation"
        :eyebrow="__('Instant Quick Quotation · 30 seconds')"
        :heading="$service ? __('Request a quotation for :service', ['service' => $service->name]) : __('Request a quotation')"
        :lead="__('Pick a service or package to see our published price immediately. We only need your basic contact details now — we can gather any extra company details once we start talking.')"
    />

    <div class="page-shell section-tight public-task-section">
        @if ($errors->any())
            <x-ui.alert variant="problem" title="{{ __('Please check the form') }}" class="mb-8">
                {{ __('Some details need attention before your quotation can be generated.') }}
            </x-ui.alert>
        @elseif ($sourceTool || $prefilledMessage)
            <x-ui.alert variant="info" title="{{ __('Details carried over for you') }}" class="mb-8">
                {{ __('We have pre-filled your summary below. Just enter your contact details to get your quotation right away.') }}
            </x-ui.alert>
        @endif

        <div class="public-quote-layout">
            <form method="POST" action="{{ route('quote.store') }}" data-analytics-form="quote" class="flex min-w-0 flex-col gap-6" x-data="{ submitting: false }" x-on:submit="submitting = true" x-bind:aria-busy="submitting">
                @csrf

                {{-- Honeypot: hidden from people, irresistible to bots. --}}
                <div class="hidden" aria-hidden="true">
                    <label for="website">{{ __('Leave this field empty') }}</label>
                    <input type="text" id="website" name="website" tabindex="-1" autocomplete="off">
                </div>

                {{-- Step 1: Pick a priced service or package --}}
                <x-ui.card>
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <h2 class="text-h3 font-semibold tracking-tight">{{ __('1. What do you need?') }}</h2>
                        <span class="rounded-full bg-teal-100 px-3 py-0.5 text-xs font-semibold text-teal-700 dark:bg-teal/20 dark:text-teal-200">
                            {{ __('Instant pricing shown below') }}
                        </span>
                    </div>

                    <div class="mt-5 flex flex-col gap-5">
                        @if ($packages->isNotEmpty() || $errors->has('package_slug'))
                            @foreach ($packages as $option)
                                <input type="hidden" name="package_versions[{{ $option->slug }}]" value="{{ $option->offerVersion() }}">
                            @endforeach
                            <x-ui.field :label="__('Package (optional)')" for="package_slug" :error="$errors->first('package_slug')"
                                hint="{{ __('Choose a bundle or leave blank to pick a single service below.') }}">
                                <x-ui.select id="package_slug" name="package_slug"
                                    :aria-describedby="$errors->has('package_slug') ? 'package_slug-error' : 'package_slug-hint'"
                                    :invalid="$errors->has('package_slug')">
                                    <option value="">{{ __('No package selected') }}</option>
                                    @foreach ($packages as $option)
                                        <option value="{{ $option->slug }}" @selected(old('package_slug', $selectedPackageSlug) === $option->slug)>
                                            {{ $option->name }}
                                            @if ($option->pricing_lines)
                                                · {{ $option->formatUsd($option->firstYearCents()) }} {{ $option->hasAnnualPricing() ? __('year one') : __('once') }}
                                                @if ($option->hasAnnualPricing())
                                                    · {{ $option->formatUsd($option->renewalCents()) }} {{ __('annual renewal') }}
                                                @endif
                                            @endif
                                        </option>
                                    @endforeach
                                </x-ui.select>
                            </x-ui.field>

                            @foreach ($packages as $option)
                                @if ($option->pricing_lines)
                                    <div data-package-summary data-package-slug="{{ $option->slug }}" @if (old('package_slug', $selectedPackageSlug) !== $option->slug) hidden @endif class="package-price-summary rounded-card border border-teal-300 bg-teal-100 p-4 dark:border-teal/40 dark:bg-teal/15" aria-live="polite">
                                        <div class="flex flex-wrap items-baseline justify-between gap-2">
                                            <p class="text-meta font-semibold text-teal-700 dark:text-teal-200">{{ $option->name }}</p>
                                            <p class="text-h3 font-semibold text-navy">{{ $option->formatUsd($option->firstYearCents()) }} <span class="text-xs font-normal text-muted">{{ $option->hasAnnualPricing() ? __('year one') : __('once') }}</span></p>
                                        </div>
                                        @if ($option->hasAnnualPricing())
                                            <p class="mt-1 text-meta text-muted">{{ $option->formatUsd($option->renewalCents()) }} {{ __('annual renewal') }}</p>
                                        @endif
                                    </div>
                                @endif
                            @endforeach
                        @endif

                        <x-ui.field :label="__('Individual service (optional)')" for="service_id" :error="$errors->first('service_id')"
                            hint="{{ __('Published ITM professional fees appear beside each service.') }}">
                            <x-ui.select id="service_id" name="service_id">
                                <option value="">{{ __('Select a service (or leave blank)') }}</option>
                                @foreach ($services as $categoryName => $group)
                                    <optgroup label="{{ $categoryName }}">
                                        @foreach ($group as $option)
                                            <option value="{{ $option->id }}" @selected(old('service_id', $service?->id) == $option->id)>
                                                {{ $option->name }}@if ($option->formattedPrice()) — {{ $option->formattedPrice() }}@endif
                                            </option>
                                        @endforeach
                                    </optgroup>
                                @endforeach
                            </x-ui.select>
                        </x-ui.field>

                        @foreach ($flatServices as $option)
                            <div data-service-summary data-service-id="{{ $option->id }}" @if ((string) old('service_id', $service?->id) !== (string) $option->id) hidden @endif class="rounded-card border border-teal-300 bg-teal-100/70 p-4 dark:border-teal/40 dark:bg-teal/15" aria-live="polite">
                                <div class="flex flex-wrap items-baseline justify-between gap-2">
                                    <p class="text-meta font-semibold text-teal-700 dark:text-teal-200">{{ $option->name }}</p>
                                    <p class="text-h3 font-semibold text-navy">
                                        {{ $option->formattedPrice() ?: __('Quoted after quick chat') }}
                                    </p>
                                </div>
                                @if ($option->statutory_fee_summary || $option->typical_turnaround)
                                    <p class="mt-1.5 text-xs text-muted">
                                        {{ collect([$option->statutory_fee_summary, $option->typical_turnaround])->filter()->implode(' · ') }}
                                    </p>
                                @endif
                            </div>
                        @endforeach
                    </div>
                </x-ui.card>

                {{-- Step 2: Essential contact details only --}}
                <x-ui.card>
                    <h2 class="text-h3 font-semibold tracking-tight">{{ __('2. Where should we send your instant quote?') }}</h2>
                    <p class="card-body mt-1 text-meta">{{ __('No account or documents required — your instant quotation appears on the next screen and is emailed to you immediately.') }}</p>

                    <div class="mt-5 grid gap-5 sm:grid-cols-2">
                        <x-ui.field :label="__('Your name')" for="name" :error="$errors->first('name')">
                            <x-ui.input id="name" name="name" :value="old('name', auth()->user()?->name)" :invalid="$errors->has('name')" required autocomplete="name" placeholder="e.g. Tendai Moyo" />
                        </x-ui.field>

                        <x-ui.field :label="__('WhatsApp or phone number')" for="phone" :error="$errors->first('phone')">
                            <x-ui.input id="phone" name="phone" type="tel" :value="old('phone')" :invalid="$errors->has('phone')" autocomplete="tel" placeholder="+263 77 ..." />
                        </x-ui.field>

                        <x-ui.field :label="__('Email address')" for="email" :error="$errors->first('email')" class="sm:col-span-2">
                            <x-ui.input id="email" name="email" type="email" :value="old('email', auth()->user()?->email)" :invalid="$errors->has('email')" required autocomplete="email" placeholder="you@company.co.zw" />
                        </x-ui.field>

                        <x-ui.field legend="{{ __('Preferred reply channel') }}" :error="$errors->first('preferred_channel')" class="sm:col-span-2">
                            <div class="flex flex-wrap gap-2">
                                @foreach (['whatsapp' => __('WhatsApp'), 'email' => __('Email'), 'phone' => __('Phone call')] as $value => $label)
                                    <x-ui.choice name="preferred_channel" :value="$value"
                                        :checked="old('preferred_channel', 'whatsapp') === $value" :required="$loop->first">
                                        {{ $label }}
                                    </x-ui.choice>
                                @endforeach
                            </div>
                        </x-ui.field>
                    </div>
                </x-ui.card>

                {{-- Optional extra details tucked neatly away so the main flow stays ultra-fast --}}
                <x-ui.card>
                    <details @if ($hasOptionalDetails) open @endif>
                        <summary class="flex cursor-pointer list-none items-center justify-between gap-3 font-semibold text-navy">
                            <div>
                                <span class="block text-meta font-semibold text-navy">{{ __('Add optional project or company details') }}</span>
                                <span class="block text-xs font-normal text-muted">{{ __('Skip this if you are in a hurry — our consultant can gather these once we start talking.') }}</span>
                            </div>
                            <x-ui.icon name="caret-down" size="16px" class="flex-none text-teal" />
                        </summary>

                        <div class="mt-5 flex flex-col gap-5 border-t border-line-soft pt-5">
                            <x-ui.field :label="__('Organisation name')" for="organisation_name" :error="$errors->first('organisation_name')"
                                hint="{{ __('Optional. If not registered yet, use your preferred name.') }}">
                                <x-ui.input id="organisation_name" name="organisation_name" :value="old('organisation_name', $prefilledOrganisationName)" :invalid="$errors->has('organisation_name')" />
                            </x-ui.field>

                            <x-ui.field legend="{{ __('Is it already registered?') }}" :error="$errors->first('organisation_status')">
                                <div class="flex flex-wrap gap-2">
                                    @foreach ([
                                        'not-registered' => __('Not registered yet'),
                                        'registered' => __('Already registered'),
                                        'unsure' => __('I am not sure'),
                                    ] as $value => $label)
                                        <x-ui.choice name="organisation_status" :value="$value" :checked="old('organisation_status', $selectedOrgStatus) === $value">
                                            {{ $label }}
                                        </x-ui.choice>
                                    @endforeach
                                </div>
                            </x-ui.field>

                            <x-ui.field legend="{{ __('What is your goal?') }}" :error="$errors->first('goal')">
                                <div class="flex flex-wrap gap-2">
                                    @foreach ($goals as $goal)
                                        <x-ui.choice name="goal" :value="$goal->value" :checked="old('goal', $selectedGoal) === $goal->value">
                                            {{ $goal->label() }}
                                        </x-ui.choice>
                                    @endforeach
                                </div>
                            </x-ui.field>

                            <x-ui.field legend="{{ __('How soon do you need this?') }}" :error="$errors->first('urgency')">
                                <div class="flex flex-wrap gap-2">
                                    @foreach ([
                                        'exploring' => __('Just exploring'),
                                        'this-month' => __('This month'),
                                        'urgent' => __('Urgent'),
                                    ] as $value => $label)
                                        <x-ui.choice name="urgency" :value="$value" :checked="old('urgency') === $value">
                                            {{ $label }}
                                        </x-ui.choice>
                                    @endforeach
                                </div>
                            </x-ui.field>

                            <x-ui.field :label="__('Notes (optional)')" for="message" :error="$errors->first('message')"
                                hint="{{ __('Do not include passwords, banking PINs or one-time codes.') }}">
                                <x-ui.textarea id="message" name="message" rows="3" :invalid="$errors->has('message')">{{ old('message', $prefilledMessage) }}</x-ui.textarea>
                            </x-ui.field>
                        </div>
                    </details>
                </x-ui.card>

                <x-ui.card class="p-4!">
                    <div class="flex flex-col gap-4">
                        <x-ui.field :error="$errors->first('consent')">
                            <x-ui.choice type="checkbox" name="consent" value="1" :checked="(bool) old('consent')" required>
                                {{ __('I agree that ITM Business Solutions may contact me about this quotation and store the details I provided.') }}
                            </x-ui.choice>
                        </x-ui.field>

                        <x-public.marketing-opt-in />
                    </div>
                </x-ui.card>

                <div class="flex flex-wrap items-center gap-4">
                    <x-ui.button type="submit" icon="lightning" class="btn-pill px-7" x-bind:disabled="submitting">
                        <span x-show="!submitting">{{ __('Get Instant Quotation') }}</span>
                        <span x-cloak x-show="submitting">{{ __('Generating quote...') }}</span>
                    </x-ui.button>
                    <p class="text-meta text-muted">{{ __('Instant PDF estimate shown immediately · Zero payment required to start.') }}</p>
                </div>
            </form>
            <x-public.quote-next />
        </div>
    </div>
</x-layouts::public>
