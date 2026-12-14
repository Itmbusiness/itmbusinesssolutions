<x-layouts::admin title="Client compliance">
    <x-admin.header title="Client compliance" />

    <div class="mt-6 grid gap-6 lg:grid-cols-[minmax(0,2fr)_minmax(0,1fr)]">
        <x-ui.card>
            <h2 class="card-title">Companies</h2>
            @forelse ($companies as $company)
                <div class="mt-4 border-t border-line-soft pt-3">
                    <a class="font-semibold" href="{{ route('admin.compliance.show', $company) }}">{{ $company->name }}</a>
                    <p class="card-meta">{{ $company->user->email }} · {{ $company->engagement?->is_active ? 'Active' : 'No active engagement' }}</p>
                </div>
            @empty
                <p class="card-body mt-3">Add a company to begin compliance tracking.</p>
            @endforelse
            <div class="mt-5">{{ $companies->links() }}</div>
        </x-ui.card>

        <x-ui.card>
            <h2 class="card-title">Add a company</h2>
            <form method="POST" action="{{ route('admin.compliance.store') }}" class="mt-4 flex flex-col gap-4">
                @csrf
                <x-ui.field label="Verified client email" for="email" :error="$errors->first('email')">
                    <x-ui.input id="email" name="email" type="email" :value="old('email')" required />
                </x-ui.field>
                <x-ui.field label="Company name" for="name" :error="$errors->first('name')">
                    <x-ui.input id="name" name="name" :value="old('name')" required />
                </x-ui.field>
                <x-ui.field label="Company registration number" for="registration_number" :error="$errors->first('registration_number')">
                    <x-ui.input id="registration_number" name="registration_number" :value="old('registration_number')" />
                </x-ui.field>
                <x-ui.button type="submit">Add company</x-ui.button>
            </form>
        </x-ui.card>
    </div>
</x-layouts::admin>
