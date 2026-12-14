<x-layouts::public :title="$slot->service->name" :indexable="false">
    <x-public.page-header image="quotation" :heading="$slot->service->name" />

    <div class="page-shell section-tight">
        <a class="text-meta text-teal" href="{{ route('consultations.index') }}">&larr; Choose another time</a>
        <x-ui.card class="mt-4">
            <h2 class="text-h3 font-semibold">{{ $slot->startsInHarare()->format('l, j M Y · H:i') }}</h2>
            <p class="card-body mt-2">Zimbabwe time · {{ $slot->service->duration_minutes }} minutes · {{ $slot->channel === 'online' ? 'Online' : 'At ITM’s office' }}</p>
            <p class="mt-3 font-semibold">{{ $slot->service->price_cents > 0 ? \App\Models\Package::formatUsd($slot->service->price_cents) : 'Free' }}</p>
            <p class="card-body mt-2">ITM will confirm the time and any payment arrangements by email.</p>
            @error('slot')
                <x-ui.alert class="mt-4" variant="problem" :title="$message" />
            @enderror
            <form method="POST" action="{{ route('consultations.store', $slot) }}" class="mt-5 flex flex-col gap-4">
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
                <x-ui.button type="submit" class="self-start">Request this session</x-ui.button>
            </form>
        </x-ui.card>
    </div>
</x-layouts::public>
