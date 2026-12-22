<x-layouts::admin title="Document templates">
    <h1 class="text-h2">Document templates</h1>
    <p class="mt-2 text-muted">Create reusable drafts for ITM Business Solutions client work. Generated copies remain fixed when a template changes.</p>
    <x-ui.card class="mt-5">
        <h2 class="card-title">Quotations, invoices and receipts</h2>
        <p class="card-body mt-2">Create numbered A4 business documents from a customer record. Record a confirmed invoice payment there to issue a receipt.</p>
        <x-ui.button variant="secondary" class="mt-4" :href="route('admin.customers.index')">Open customers</x-ui.button>
    </x-ui.card>

    <div class="mt-6 grid gap-6 lg:grid-cols-2">
        <x-ui.card>
            <h2 class="card-title">Available templates</h2>
            <ul class="mt-4 space-y-3">
                @foreach ($templates as $template)
                    <li class="flex items-center justify-between gap-3 border-b pb-3">
                        <a href="{{ route('admin.documents.edit', $template) }}" class="font-semibold text-teal">{{ $template->name }}</a>
                        <span class="card-meta">v{{ $template->version }} · {{ $template->is_active ? 'Active' : 'Inactive' }}</span>
                    </li>
                @endforeach
            </ul>
        </x-ui.card>
        <x-ui.card>
            <h2 class="card-title">New template</h2>
            <form method="POST" action="{{ route('admin.documents.store') }}" class="mt-4 space-y-4">
                @csrf
                <x-ui.field label="Name" for="template-name"><x-ui.input id="template-name" name="name" :value="old('name')" required maxlength="255" /></x-ui.field>
                <x-ui.field label="Body" for="template-body" hint="Use placeholders such as @{{contact_name}}, @{{company_name}} and @{{lead_reference}}."><x-ui.textarea id="template-body" name="body" rows="12" required>{{ old('body') }}</x-ui.textarea></x-ui.field>
                <x-ui.button type="submit">Create template</x-ui.button>
            </form>
        </x-ui.card>
    </div>
</x-layouts::admin>
