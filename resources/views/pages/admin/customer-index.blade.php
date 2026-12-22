<x-layouts::admin title="Customers">
    <x-admin.header title="Customers">
        <form method="GET" action="{{ route('admin.customers.index') }}" class="flex flex-wrap items-end gap-2">
            <x-ui.field label="Search customers" for="customer-search"><x-ui.input id="customer-search" name="q" :value="request('q')" placeholder="Name, company, email or phone" /></x-ui.field>
            <x-ui.button type="submit" variant="secondary">Search</x-ui.button>
        </form>
    </x-admin.header>
    <p class="mt-3 text-muted">Manage ITM Business Solutions customers here. Enquiries remain under Leads until linked to a customer record.</p>
    <div class="mt-6 grid gap-6 xl:grid-cols-[minmax(0,1fr)_320px]">
        <div>
            @if ($customers->isEmpty())
                <x-ui.empty-state title="No customers found">Add your first customer or link an enquiry from its lead page.</x-ui.empty-state>
            @else
                <x-ui.table caption="ITM Business Solutions customers">
                    <thead><tr><th scope="col">Customer</th><th scope="col">Contact</th><th scope="col">Enquiries</th><th scope="col">Documents</th><th scope="col">Updated</th></tr></thead>
                    <tbody>
                        @foreach ($customers as $customer)
                            <tr>
                                <th scope="row"><a href="{{ route('admin.customers.show', $customer) }}">{{ $customer->displayName() }}</a><span class="block card-meta">{{ $customer->name }}</span></th>
                                <td>{{ $customer->email ?: '—' }}<span class="block card-meta">{{ $customer->phone }}</span></td>
                                <td>{{ $customer->leads_count }}</td><td>{{ $customer->documents_count }}</td><td>{{ $customer->updated_at->format('j M Y') }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </x-ui.table>
                <div class="mt-5">{{ $customers->links() }}</div>
            @endif
        </div>
        <x-ui.card>
            <h2 class="card-title">Add customer</h2>
            @if ($errors->any())<x-ui.alert class="mt-3" variant="problem" title="Check customer details">{{ $errors->first() }}</x-ui.alert>@endif
            <form method="POST" action="{{ route('admin.customers.store') }}" class="mt-4 grid gap-3">
                @csrf
                <x-ui.field label="Contact name" for="new-customer-name"><x-ui.input id="new-customer-name" name="name" :value="old('name')" required /></x-ui.field>
                <x-ui.field label="Company or trading name" for="new-customer-company"><x-ui.input id="new-customer-company" name="organisation_name" :value="old('organisation_name')" /></x-ui.field>
                <x-ui.field label="Email" for="new-customer-email"><x-ui.input id="new-customer-email" name="email" type="email" :value="old('email')" /></x-ui.field>
                <x-ui.field label="Phone" for="new-customer-phone"><x-ui.input id="new-customer-phone" name="phone" :value="old('phone')" /></x-ui.field>
                <x-ui.button type="submit">Add customer</x-ui.button>
            </form>
        </x-ui.card>
    </div>
</x-layouts::admin>
