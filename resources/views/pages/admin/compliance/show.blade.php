<x-layouts::admin :title="$company->name">
    <x-admin.header :title="$company->name" :back="route('admin.compliance.index')" back-label="Client compliance" />

    @if (session('status'))
        <x-ui.alert class="mt-5" variant="success" :title="session('status')" />
    @endif
    @if ($errors->any())
        <x-ui.alert class="mt-5" variant="problem" title="Check the form">
            <ul class="list-disc pl-5">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </x-ui.alert>
    @endif

    <x-ui.card class="mt-6">
        <h2 class="card-title">Engagement</h2>
        <p class="card-meta mt-1">{{ $company->user->email }}</p>

        @if ($engagement)
            <p class="mt-4 font-semibold">{{ $engagement->package_snapshot['name'] }}</p>
            <p class="card-body mt-1">Agreed first year {{ \App\Models\Package::formatUsd($engagement->package_snapshot['agreed_first_year_cents']) }} · Renewal {{ \App\Models\Package::formatUsd($engagement->package_snapshot['agreed_renewal_cents']) }}</p>
            <form method="POST" action="{{ route('admin.compliance.update', $company) }}" class="mt-4 grid items-end gap-3 sm:grid-cols-3">
                @csrf
                @method('PATCH')
                <x-ui.field label="Next renewal" for="renews_on">
                    <x-ui.input id="renews_on" name="renews_on" type="date" :value="$engagement->renews_on?->toDateString()" />
                </x-ui.field>
                <x-ui.field label="Engagement status" for="is_active">
                    <x-ui.select id="is_active" name="is_active">
                        <option value="1" @selected($engagement->is_active)>Active</option>
                        <option value="0" @selected(! $engagement->is_active)>Inactive</option>
                    </x-ui.select>
                </x-ui.field>
                <x-ui.button type="submit">Save engagement</x-ui.button>
            </form>
        @else
            <form method="POST" action="{{ route('admin.compliance.activate', $company) }}" class="mt-4 flex flex-col gap-4">
                @csrf
                <div class="grid gap-3 sm:grid-cols-2">
                    <x-ui.field label="Package" for="package_id">
                        <x-ui.select id="package_id" name="package_id" required>
                            <option value="">Select a package</option>
                            @foreach ($packages as $package)
                                <option value="{{ $package->id }}" @selected(old('package_id') == $package->id)>{{ $package->name }}</option>
                            @endforeach
                        </x-ui.select>
                    </x-ui.field>
                    <x-ui.field label="Client enquiry reference" for="lead_reference">
                        <x-ui.input id="lead_reference" name="lead_reference" :value="old('lead_reference')" />
                    </x-ui.field>
                    <x-ui.field label="Start date" for="starts_on">
                        <x-ui.input id="starts_on" name="starts_on" type="date" :value="old('starts_on')" required />
                    </x-ui.field>
                    <x-ui.field label="Next renewal" for="renews_on">
                        <x-ui.input id="renews_on" name="renews_on" type="date" :value="old('renews_on')" />
                    </x-ui.field>
                    <x-ui.field label="Agreed first-year price (USD)" for="agreed_first_year" hint="Leave blank to use the advertised price.">
                        <x-ui.input id="agreed_first_year" name="agreed_first_year" type="number" min="0" step="0.01" :value="old('agreed_first_year')" />
                    </x-ui.field>
                    <x-ui.field label="Agreed annual renewal (USD)" for="agreed_renewal" hint="Leave blank to use the advertised price.">
                        <x-ui.input id="agreed_renewal" name="agreed_renewal" type="number" min="0" step="0.01" :value="old('agreed_renewal')" />
                    </x-ui.field>
                </div>
                <x-ui.choice type="checkbox" name="accepted" value="1" required>The client accepted the written quotation.</x-ui.choice>
                <x-ui.button type="submit" class="self-start">Activate engagement</x-ui.button>
            </form>
        @endif
    </x-ui.card>

    @if ($engagement)
        <x-ui.card class="mt-6">
            <h2 class="card-title">Add a compliance obligation</h2>
            <form method="POST" action="{{ route('admin.compliance.obligations.store', $company) }}" class="mt-4 flex flex-col gap-4">
                @csrf
                @include('pages.admin.compliance.obligation-fields', ['obligation' => null])
                <x-ui.button type="submit" class="self-start">Add obligation</x-ui.button>
            </form>
        </x-ui.card>
        <section class="mt-6" aria-label="Compliance obligations">
            @foreach ($obligations as $obligation)
                <details class="card mt-3">
                    <summary class="cursor-pointer font-semibold">{{ $obligation->type->label() }} · {{ $obligation->period }} · {{ $obligation->status->label() }}</summary>
                    <form method="POST" action="{{ route('admin.compliance.obligations.update', [$company, $obligation]) }}" class="mt-4 flex flex-col gap-4">
                        @csrf
                        @method('PATCH')
                        @include('pages.admin.compliance.obligation-fields', ['obligation' => $obligation])
                        <x-ui.button type="submit" class="self-start">Save obligation</x-ui.button>
                    </form>
                </details>
            @endforeach
            <div class="mt-4">{{ $obligations->links() }}</div>
        </section>
    @endif
</x-layouts::admin>
