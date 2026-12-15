<x-layouts::admin title="Inbox">
    <h1 class="text-h2 text-navy-900">{{ __('Inbox') }}</h1>
    <p class="mb-6 mt-2 text-meta text-slate-600">{{ __('Find a conversation, reply and track who owns the follow-up.') }}</p>
    <details class="inbox-connections mb-5 rounded-card border border-line p-4">
        <summary class="cursor-pointer font-semibold">{{ __('Channel connections') }} <span class="ms-2 text-meta font-normal text-muted">{{ collect($connections)->filter()->count() + 1 }} {{ __('active') }}</span></summary>
        <div class="mt-4 flex flex-wrap gap-2" aria-label="{{ __('Channel connection status') }}">
            <span class="rounded-full bg-teal-50 px-3 py-1 text-xs font-semibold text-teal-900">{{ __('Website active') }}</span>
            @foreach ($connections as $name => $connected)
                <span @class(['rounded-full px-3 py-1 text-xs font-semibold', 'bg-teal-50 text-teal-900' => $connected, 'bg-amber-50 text-amber-900' => ! $connected])>{{ $name }}: {{ $connected ? __('configured') : __('setup needed') }}</span>
            @endforeach
        </div>
    </details>
    @if ($emailSync?->last_error)<p class="mb-5 rounded-card bg-red-50 p-3 text-sm text-red-800">{{ __('Email sync needs attention:') }} {{ $emailSync->last_error }}</p>@endif
    <form method="GET" action="{{ route('admin.inbox.index') }}" class="mb-5 grid gap-3 rounded-card border border-slate-200 bg-white p-4 sm:grid-cols-4" aria-label="{{ __('Filter conversations') }}">
        <div><label for="inbox-search" class="mb-1 block font-semibold">{{ __('Search contact') }}</label><input id="inbox-search" name="q" value="{{ request('q') }}" class="w-full rounded-control border border-slate-300 px-3 py-2"></div>
        <div><label for="inbox-channel" class="mb-1 block font-semibold">{{ __('Channel') }}</label><select id="inbox-channel" name="channel" class="w-full rounded-control border border-slate-300 px-3 py-2"><option value="">{{ __('All channels') }}</option>@foreach (['website', 'email', 'whatsapp', 'messenger', 'instagram'] as $value)<option value="{{ $value }}" @selected($channel === $value)>{{ ucfirst($value) }}</option>@endforeach</select></div>
        <div><label for="inbox-status" class="mb-1 block font-semibold">{{ __('Status') }}</label><select id="inbox-status" name="status" class="w-full rounded-control border border-slate-300 px-3 py-2"><option value="">{{ __('All statuses') }}</option>@foreach (['open' => 'Open', 'pending' => 'Awaiting contact', 'closed' => 'Closed'] as $value => $label)<option value="{{ $value }}" @selected($status === $value)>{{ $label }}</option>@endforeach</select></div>
        <div class="flex items-end"><button class="w-full rounded-control bg-navy-900 px-4 py-2 font-semibold text-white">{{ __('Filter') }}</button></div>
    </form>
    <div class="overflow-hidden rounded-card border border-slate-200 bg-white">
        @forelse ($conversations as $conversation)
            <a href="{{ route('admin.inbox.show', $conversation) }}" class="block border-b border-slate-100 px-5 py-4 no-underline hover:bg-slate-50 last:border-b-0">
                <div class="flex items-start justify-between gap-3">
                    <div><span class="font-semibold text-navy-900">{{ $conversation->contact_name ?: ($conversation->contact_email ?: ($conversation->contact_phone ?: $conversation->external_key)) }}</span><span class="ms-2 rounded-full bg-teal-50 px-2 py-0.5 text-xs capitalize text-teal-900">{{ $conversation->channel }}</span><span class="ms-1 rounded-full bg-slate-100 px-2 py-0.5 text-xs capitalize text-slate-700">{{ $conversation->status }}</span><p class="mt-1 line-clamp-1 text-meta text-slate-600">{{ $conversation->messages->first()?->body }}</p></div>
                    <div class="text-end text-xs text-slate-500"><span>{{ $conversation->last_message_at?->format('d M Y H:i') }}</span>@if ($conversation->assignee)<span class="block">{{ $conversation->assignee->name }}</span>@endif @if ($conversation->lead)<span class="block">{{ $conversation->lead->reference }}</span>@endif</div>
                </div>
            </a>
        @empty
            <p class="p-6 text-slate-600">{{ __('No conversations match these filters.') }}</p>
        @endforelse
    </div>
    <div class="mt-5">{{ $conversations->links() }}</div>
</x-layouts::admin>
