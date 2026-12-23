<x-layouts::admin :title="$customer->displayName()">
    <a href="{{ route('admin.customers.index') }}" class="text-meta text-teal">&larr; Customers</a>
    <div class="mt-2 flex flex-wrap items-start justify-between gap-3">
        <div><h1 class="text-h2">{{ $customer->displayName() }}</h1><p class="text-muted">{{ $customer->name }} · {{ $customer->email ?: 'No email recorded' }}</p></div>
        <a href="#create-document" class="btn btn-primary">Create business document</a>
    </div>
    @if ($errors->any())<x-ui.alert class="mt-5" variant="problem" title="Check the details">{{ $errors->first() }}</x-ui.alert>@endif
    <div class="mt-6 grid gap-5 xl:grid-cols-[minmax(0,1.4fr)_minmax(300px,0.6fr)]">
        <div class="space-y-5">
            <x-ui.card>
                <h2 class="card-title">Enquiries and work</h2>
                @forelse ($leads as $lead)
                    <div class="mt-3 flex flex-wrap items-center justify-between gap-2 border-b border-line-soft pb-3">
                        <div><a href="{{ route('admin.leads.show', $lead) }}" class="font-semibold text-teal">{{ $lead->reference }}</a><p class="card-meta">{{ $lead->service?->name ?: ($lead->package_snapshot['name'] ?? 'General enquiry') }}</p></div>
                        <x-ui.badge :variant="$lead->status->badge()">{{ $lead->status->label() }}</x-ui.badge>
                    </div>
                @empty
                    <p class="mt-3 text-muted">No enquiries linked yet. Link one from its lead page.</p>
                @endforelse
            </x-ui.card>
            <x-ui.card>
                <h2 class="card-title">Quotations, invoices and receipts</h2>
                @forelse ($documents as $document)
                    <div class="mt-3 flex flex-wrap justify-between gap-2 border-b border-line-soft pb-3">
                        <div><a href="{{ route('admin.business-documents.show', $document) }}" class="font-semibold text-teal">{{ $document->number }}</a><p class="card-meta">{{ ucfirst($document->type) }} · {{ ucfirst($document->layout) }} A4 · {{ $document->title }}</p></div>
                        <div class="text-right"><p class="font-semibold">{{ \App\Models\BusinessDocument::usd($document->total_cents) }}</p><p class="card-meta">{{ $document->type === 'invoice' ? 'Balance '.\App\Models\BusinessDocument::usd(max(0, $document->total_cents - ($document->paid_cents ?? 0))) : $document->issued_on->format('j M Y') }}</p></div>
                    </div>
                @empty
                    <p class="mt-3 text-muted">No business documents yet. Create a quotation or invoice below.</p>
                @endforelse
            </x-ui.card>
            <x-ui.card id="create-document">
                <h2 class="card-title">Create an A4 quotation or invoice</h2>
                <p class="card-meta mt-2">Amounts are in USD. Include any applicable taxes or authority fees as separate lines. Saved documents keep their original customer details and amounts.</p>
                <form method="POST" action="{{ route('admin.customers.documents.store', $customer) }}" class="mt-4 grid gap-4" x-data="{ rows: @js(old('items', [['description' => '', 'quantity' => 1, 'unit_price' => '']])) }">
                    @csrf
                    <div class="grid gap-3 sm:grid-cols-2">
                        <x-ui.field label="Document type" for="document-type"><x-ui.select id="document-type" name="type" required><option value="quotation" @selected(old('type') === 'quotation')>Quotation</option><option value="invoice" @selected(old('type') === 'invoice')>Invoice</option></x-ui.select></x-ui.field>
                        <x-ui.field label="Valid until / due date" for="document-due"><x-ui.input id="document-due" name="due_on" type="date" :value="old('due_on')" required /></x-ui.field>
                    </div>
                    <x-ui.field label="Title or service" for="document-title"><x-ui.input id="document-title" name="title" :value="old('title')" required maxlength="255" /></x-ui.field>
                    <x-ui.field label="Related enquiry (optional)" for="document-lead"><x-ui.select id="document-lead" name="lead_id"><option value="">No related enquiry</option>@foreach ($leads as $lead)<option value="{{ $lead->id }}" @selected((string) old('lead_id') === (string) $lead->id)>{{ $lead->reference }}</option>@endforeach</x-ui.select></x-ui.field>
                    <x-admin.document-layout-picker id-prefix="customer-document" :selected="old('layout', 'classic')" />
                    <div>
                        <p class="text-meta font-semibold">Line items</p>
                        <template x-for="(row, index) in rows" :key="index">
                            <div class="mt-2 grid gap-2 rounded-control border border-line p-3 sm:grid-cols-[minmax(0,1fr)_90px_130px_auto]">
                                <input class="input" :name="`items[${index}][description]`" x-model="row.description" placeholder="Description" aria-label="Description" required maxlength="255">
                                <input class="input" :name="`items[${index}][quantity]`" x-model="row.quantity" type="number" min="1" max="1000" aria-label="Quantity" required>
                                <input class="input" :name="`items[${index}][unit_price]`" x-model="row.unit_price" type="number" min="0" max="999999" step="0.01" placeholder="USD" aria-label="Unit price in USD" required>
                                <button type="button" class="btn btn-quiet" @click="rows.splice(index, 1)" x-show="rows.length > 1" aria-label="Remove line">&times;</button>
                            </div>
                        </template>
                        <button type="button" class="btn btn-secondary mt-3" @click="if (rows.length < 10) rows.push({ description: '', quantity: 1, unit_price: '' })">Add line</button>
                    </div>
                    <x-ui.field label="Scope, terms or payment instructions" for="document-notes"><x-ui.textarea id="document-notes" name="notes" rows="4" maxlength="2000">{{ old('notes') }}</x-ui.textarea></x-ui.field>
                    <x-ui.button type="submit" class="self-start">Create document</x-ui.button>
                </form>
            </x-ui.card>
            <x-ui.card>
                <h2 class="card-title">Record a payment and create receipt</h2>
                <p class="card-meta mt-2">Only record a payment after confirming it was received. A receipt cannot exceed the remaining invoice balance.</p>
                @php $openInvoices = $invoices->filter(fn ($invoice) => $invoice->total_cents > ($invoice->paid_cents ?? 0)); @endphp
                @if ($openInvoices->isEmpty())
                    <p class="mt-3 text-muted">Create an invoice to record its payment here.</p>
                @else
                <form method="POST" action="{{ route('admin.customers.receipts.store', $customer) }}" class="mt-4 grid gap-3 sm:grid-cols-2">
                    @csrf
                    <x-ui.field label="Invoice" for="receipt-invoice"><x-ui.select id="receipt-invoice" name="invoice_id" required><option value="">Choose an invoice</option>@foreach ($openInvoices as $invoice)<option value="{{ $invoice->id }}" @selected((string) old('invoice_id') === (string) $invoice->id)>{{ $invoice->number }} · Due {{ \App\Models\BusinessDocument::usd($invoice->total_cents - ($invoice->paid_cents ?? 0)) }}</option>@endforeach</x-ui.select></x-ui.field>
                    <x-ui.field label="Amount received (USD)" for="receipt-amount"><x-ui.input id="receipt-amount" name="amount" type="number" min="0.01" step="0.01" :value="old('amount')" required /></x-ui.field>
                    <x-ui.field label="Date received" for="receipt-date"><x-ui.input id="receipt-date" name="paid_on" type="date" :value="old('paid_on', today('Africa/Harare')->toDateString())" required /></x-ui.field>
                    <x-ui.field label="Payment method" for="receipt-method"><x-ui.input id="receipt-method" name="payment_method" :value="old('payment_method')" placeholder="Bank transfer, cash, etc." required /></x-ui.field>
                    <x-ui.field label="Payment reference" for="receipt-reference"><x-ui.input id="receipt-reference" name="payment_reference" :value="old('payment_reference')" required /></x-ui.field>
                    <div class="sm:col-span-2"><x-admin.document-layout-picker id-prefix="customer-receipt" :selected="old('layout', 'classic')" /></div>
                    <label class="flex items-center gap-2 text-meta sm:col-span-2"><input type="checkbox" name="confirmed" value="1" required> I confirm this payment was received.</label>
                    <x-ui.button type="submit" class="self-start sm:col-span-2">Record payment and create receipt</x-ui.button>
                </form>
                @endif
            </x-ui.card>
        </div>
        <x-ui.card class="self-start">
            <h2 class="card-title">Customer details</h2>
            <form method="POST" action="{{ route('admin.customers.update', $customer) }}" class="mt-4 grid gap-3">
                @csrf @method('PATCH')
                <x-ui.field label="Contact name" for="customer-name"><x-ui.input id="customer-name" name="name" :value="old('name', $customer->name)" required /></x-ui.field>
                <x-ui.field label="Company or trading name" for="customer-company"><x-ui.input id="customer-company" name="organisation_name" :value="old('organisation_name', $customer->organisation_name)" /></x-ui.field>
                <x-ui.field label="Email" for="customer-email"><x-ui.input id="customer-email" name="email" type="email" :value="old('email', $customer->email)" /></x-ui.field>
                <x-ui.field label="Phone" for="customer-phone"><x-ui.input id="customer-phone" name="phone" :value="old('phone', $customer->phone)" /></x-ui.field>
                <x-ui.field label="Billing address" for="customer-address"><x-ui.textarea id="customer-address" name="billing_address" rows="3">{{ old('billing_address', $customer->billing_address) }}</x-ui.textarea></x-ui.field>
                <x-ui.field label="Internal notes" for="customer-notes"><x-ui.textarea id="customer-notes" name="internal_notes" rows="4">{{ old('internal_notes', $customer->internal_notes) }}</x-ui.textarea></x-ui.field>
                <x-ui.button type="submit">Save customer</x-ui.button>
            </form>
        </x-ui.card>
    </div>
</x-layouts::admin>
