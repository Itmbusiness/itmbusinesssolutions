<x-layouts::admin :title="$template->name">
    <a href="{{ route('admin.documents.index') }}" class="text-meta text-teal">&larr; Document templates</a>
    <h1 class="mt-2 text-h2">{{ $template->name }}</h1>
    <p class="mt-2 text-muted">Version {{ $template->version }}. Editing the body creates a new version. Existing generated documents keep their original text.</p>
    <x-ui.card class="mt-6 max-w-4xl">
        <form method="POST" action="{{ route('admin.documents.update', $template) }}" class="space-y-4">
            @csrf @method('PUT')
            <x-ui.field label="Name" for="template-name"><x-ui.input id="template-name" name="name" :value="old('name', $template->name)" required maxlength="255" /></x-ui.field>
            <x-ui.field label="Body" for="template-body" hint="Available: @{{date}}, @{{lead_reference}}, @{{contact_name}}, @{{company_name}}, @{{package_name}}, @{{first_year_price}}, @{{renewal_price}}."><x-ui.textarea id="template-body" name="body" rows="20" required>{{ old('body', $template->body) }}</x-ui.textarea></x-ui.field>
            <label class="flex items-center gap-2"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $template->is_active))> Active for new documents</label>
            <x-ui.button type="submit">Save template</x-ui.button>
        </form>
    </x-ui.card>
</x-layouts::admin>
