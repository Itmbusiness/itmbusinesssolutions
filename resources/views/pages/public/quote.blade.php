<x-layouts::public
    :title="__('Request a Quotation')"
    :meta-description="__('Tell ITM Business Solutions what you need. No account, no documents and no payment to start — a consultant reviews every request and replies with a written quotation.')"
    :indexable="false"
>
    <x-public.page-header
        compact
        image="quotation"
        :eyebrow="__('Step 1 of the process')"
        :heading="$service ? __('Request a quotation for :service', ['service' => $service->name]) : __('Request a quotation')"
        :lead="__('Tell us what you need. No payment or documents are needed to start.')"
    />

    <div class="page-shell section-tight public-task-section">
        @if ($errors->any())
            <x-ui.alert variant="problem" title="{{ __('Please check the form') }}" class="mb-8">
                {{ __('Some details need attention before this request can be sent.') }}
            </x-ui.alert>
        @elseif ($sourceTool || $prefilledMessage)
            <x-ui.alert variant="info" title="{{ __('Details carried over for you') }}" class="mb-8">
                {{ __('We have pre-filled your request summary below. Review or adjust any details before sending.') }}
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

            <x-ui.card>
                <h2 class="text-h3 font-semibold tracking-tight">{{ __('What do you need?') }}</h2>

                <div class="mt-5 flex flex-col gap-6">
                    @if ($packages->isNotEmpty() || $errors->has('package_slug'))
                        @foreach ($packages as $option)
                            <input type="hidden" name="package_versions[{{ $option->slug }}]" value="{{ $option->offerVersion() }}">
                        @endforeach
                        <x-ui.field :label="__('Package')" for="package_slug" :error="$errors->first('package_slug')"
                            hint="{{ __('The price is for the advertised scope. ITM confirms the final total in your written quotation.') }}">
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
                                <div data-package-summary data-package-slug="{{ $option->slug }}" @if (old('package_slug', $selectedPackageSlug) !== $option->slug) hidden @endif class="package-price-summary rounded-card border border-teal-300 bg-teal-100 p-4" aria-live="polite">
                                    <p class="text-meta font-semibold text-teal-700">{{ $option->name }}</p>
                                    <p class="mt-1 font-semibold text-navy">{{ $option->formatUsd($option->firstYearCents()) }} {{ $option->hasAnnualPricing() ? __('year one') : __('once') }}</p>
                                    @if ($option->hasAnnualPricing())
                                        <p class="text-meta text-muted">{{ $option->formatUsd($option->renewalCents()) }} {{ __('annual renewal') }}</p>
                                    @endif
                                </div>
                            @endif
                        @endforeach
                    @endif

                    <x-ui.field :label="__('Service')" for="service_id" :error="$errors->first('service_id')"
                        hint="{{ __('Not sure? Leave this blank and describe your goal below.') }}">
                        <x-ui.select id="service_id" name="service_id">
                            <option value="">{{ __('I am not sure yet') }}</option>
                            @foreach ($services as $categoryName => $group)
                                <optgroup label="{{ $categoryName }}">
                                    @foreach ($group as $option)
                                        <option value="{{ $option->id }}" @selected(old('service_id', $service?->id) == $option->id)>
                                            {{ $option->name }}
                                        </option>
                                    @endforeach
                                </optgroup>
                            @endforeach
                        </x-ui.select>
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

                    <x-ui.field :label="__('Anything specific we should know?')" for="message" :error="$errors->first('message')"
                        hint="{{ __('Optional. Do not include passwords, banking PINs or one-time codes.') }}">
                        <x-ui.textarea id="message" name="message" :invalid="$errors->has('message')">{{ old('message', $prefilledMessage) }}</x-ui.textarea>
                    </x-ui.field>
                </div>
            </x-ui.card>

            <x-ui.card>
                <h2 class="text-h3 font-semibold tracking-tight">{{ __('About your organisation') }}</h2>

                <div class="mt-5 flex flex-col gap-6">
                    <x-ui.field :label="__('Organisation name')" for="organisation_name" :error="$errors->first('organisation_name')"
                        hint="{{ __('If you have not registered yet, use your preferred name.') }}">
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
                </div>
            </x-ui.card>

            <x-ui.card>
                <h2 class="text-h3 font-semibold tracking-tight">{{ __('How can we reach you?') }}</h2>

                <div class="mt-5 flex flex-col gap-6">
                    <x-ui.field :label="__('Your name')" for="name" :error="$errors->first('name')">
                        <x-ui.input id="name" name="name" :value="old('name', auth()->user()?->name)" :invalid="$errors->has('name')" required autocomplete="name" />
                    </x-ui.field>

                    <x-ui.field :label="__('Email address')" for="email" :error="$errors->first('email')">
                        <x-ui.input id="email" name="email" type="email" :value="old('email', auth()->user()?->email)" :invalid="$errors->has('email')" required autocomplete="email" />
                    </x-ui.field>

                    <x-ui.field :label="__('Phone or WhatsApp number')" for="phone" :error="$errors->first('phone')">
                        <x-ui.input id="phone" name="phone" type="tel" :value="old('phone')" :invalid="$errors->has('phone')" autocomplete="tel" />
                    </x-ui.field>

                    <x-ui.field legend="{{ __('Preferred channel') }}" :error="$errors->first('preferred_channel')">
                        <div class="flex flex-wrap gap-2">
                            @foreach (['whatsapp' => __('WhatsApp'), 'email' => __('Email'), 'phone' => __('Phone call')] as $value => $label)
                                <x-ui.choice name="preferred_channel" :value="$value"
                                    :checked="old('preferred_channel', 'whatsapp') === $value" :required="$loop->first">
                                    {{ $label }}
                                </x-ui.choice>
                            @endforeach
                        </div>
                    </x-ui.field>

                    <x-ui.field :error="$errors->first('consent')">
                        <x-ui.choice type="checkbox" name="consent" value="1" :checked="(bool) old('consent')" required>
                            {{ __('I agree that ITM Business Solutions may contact me about this request and store the information I have provided.') }}
                        </x-ui.choice>
                    </x-ui.field>

                    <x-public.marketing-opt-in />
                </div>
            </x-ui.card>

            <div class="flex flex-wrap items-center gap-4">
                <x-ui.button type="submit" icon="paper-plane-tilt" class="btn-pill px-7" x-bind:disabled="submitting"><span x-show="!submitting">{{ __('Send Request') }}</span><span x-cloak x-show="submitting">{{ __('Sending...') }}</span></x-ui.button>
                <p class="text-meta text-muted">{{ __('No payment is requested until you approve a written quotation.') }}</p>
            </div>
        </form>
        <x-public.quote-next />
        </div>
    </div>
</x-layouts::public>
