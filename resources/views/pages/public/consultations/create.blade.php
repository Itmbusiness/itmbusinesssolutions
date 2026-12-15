<x-layouts::public :title="$slot->service->name" :indexable="false">
    <x-public.page-header image="quotation" :eyebrow="__('Consultations')" :heading="$slot->service->name" />

    <div class="page-shell section-tight">
        <a class="inline-flex items-center gap-1.5 text-meta font-semibold text-teal no-underline hover:underline" href="{{ route('consultations.index') }}">
            <x-ui.icon name="arrow-left" size="14px" />
            {{ __('Choose another time') }}
        </a>

        <div class="public-split-form mt-5 grid overflow-hidden lg:grid-cols-[minmax(0,0.9fr)_minmax(0,1.1fr)]">
            <aside class="public-split-showcase relative flex flex-col justify-between p-8 text-white sm:p-10">
                <div class="auth-orbital-rings" aria-hidden="true"></div>
                <div class="relative z-10">
                    <p class="eyebrow-rule text-gold">{{ __('Selected session') }}</p>
                    <h2 class="mt-4 text-h2 font-semibold tracking-tight text-white">
                        {{ $slot->startsInHarare()->format('l, j M Y · H:i') }}
                    </h2>
                    <p class="mt-2 text-meta text-slate-300">
                        Zimbabwe time · {{ $slot->service->duration_minutes }} minutes · {{ $slot->channel === 'online' ? 'Online' : 'At ITM’s office' }}
                    </p>

                    <div class="mt-6 inline-flex items-baseline gap-2 rounded-card border border-white/15 bg-white/[0.06] px-4 py-3">
                        <span class="text-meta text-slate-300">{{ __('Session fee:') }}</span>
                        <span class="text-h3 font-semibold text-white">{{ $slot->service->price_cents > 0 ? \App\Models\Package::formatUsd($slot->service->price_cents) : 'Free' }}</span>
                    </div>
                </div>

                <div class="relative z-10 mt-8 border-t border-white/12 pt-5 text-meta text-slate-300">
                    <p class="flex items-start gap-2.5">
                        <x-ui.icon name="shield-check" size="18px" class="mt-0.5 flex-none text-teal-300" />
                        <span>{{ __('ITM will confirm the time and any payment arrangements by email.') }}</span>
                    </p>
                </div>
            </aside>

            <div class="public-split-body form-pill-inputs p-8 sm:p-10">
                <h2 class="text-h3 font-semibold tracking-tight text-navy">{{ __('Your booking details') }}</h2>

                @error('slot')
                    <x-ui.alert class="mt-4" variant="problem" :title="$message" />
                @enderror

                <form method="POST" action="{{ route('consultations.store', $slot) }}" class="mt-6 flex flex-col gap-4">
                    @csrf
                    <input type="hidden" name="service_version" value="{{ $slot->service->snapshotKey() }}">
                    <div hidden aria-hidden="true"><input name="website" tabindex="-1" autocomplete="off" aria-label="Leave blank"></div>

                    <x-ui.field label="Your name" for="name" :error="$errors->first('name')">
                        <x-ui.input id="name" name="name" :value="old('name', auth()->user()?->name)" autocomplete="name" required />
                    </x-ui.field>
                    <x-ui.field label="Email address" for="email" :error="$errors->first('email')">
                        <x-ui.input id="email" name="email" type="email" :value="old('email', auth()->user()?->email)" autocomplete="email" required />
                    </x-ui.field>
                    <x-ui.field label="Phone number (optional)" for="phone" :error="$errors->first('phone')">
                        <x-ui.input id="phone" name="phone" type="tel" :value="old('phone')" autocomplete="tel" />
                    </x-ui.field>
                    <x-ui.field label="What would you like to discuss?" for="topic" hint="Optional. Please leave out passwords and sensitive records." :error="$errors->first('topic')">
                        <x-ui.textarea id="topic" name="topic" maxlength="800">{{ old('topic') }}</x-ui.textarea>
                    </x-ui.field>
                    <x-ui.field :error="$errors->first('consent')">
                        <x-ui.choice type="checkbox" name="consent" value="1" :checked="(bool) old('consent')" required>I agree that ITM may use these details to manage my booking.</x-ui.choice>
                    </x-ui.field>

                    <div class="pt-2">
                        <x-ui.button type="submit" icon="calendar-check" class="btn-block btn-pill">Request this session</x-ui.button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-layouts::public>
