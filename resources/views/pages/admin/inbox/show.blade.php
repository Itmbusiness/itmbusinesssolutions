<x-layouts::admin title="Conversation">
    <a href="{{ route('admin.inbox.index') }}" class="text-meta font-semibold text-teal-800">← {{ __('Inbox') }}</a>
    <div class="mt-4 grid gap-6 xl:grid-cols-[minmax(0,1fr)_20rem]">
        <div>
            <div class="rounded-card border border-slate-200 bg-white p-5">
                <div class="mb-5 border-b border-slate-100 pb-4"><p class="text-eyebrow capitalize">{{ $conversation->channel }} · {{ $conversation->status }}</p><h1 class="text-h2 text-navy-900">{{ $conversation->contact_name ?: ($conversation->contact_email ?: ($conversation->contact_phone ?: $conversation->external_key)) }}</h1></div>
                <div aria-label="{{ __('Messages') }}" class="space-y-4">
                    @foreach ($conversation->messages as $message)
                        <article @class(['max-w-[90%] rounded-card p-4', 'bg-teal-50 ms-auto' => $message->direction === 'outbound', 'bg-amber-50' => $message->direction === 'note', 'bg-slate-50' => $message->direction === 'inbound'])>
                            <div class="mb-1 flex justify-between gap-2 text-xs font-semibold uppercase tracking-wide text-slate-600"><span>{{ $message->direction === 'note' ? __('Internal note') : $message->direction }}</span><time datetime="{{ $message->occurred_at?->toIso8601String() }}">{{ $message->occurred_at?->format('d M Y H:i') }}</time></div>
                            @if ($message->subject)<p class="font-semibold text-navy-900">{{ $message->subject }}</p>@endif
                            <p class="whitespace-pre-wrap break-words text-meta text-navy-900">{{ $message->body }}</p>
                            @if ($message->status === 'failed')<p class="mt-2 text-sm text-red-700">{{ __('Failed:') }} {{ $message->error }}</p>@endif
                        </article>
                    @endforeach
                </div>
            </div>
            <div class="mt-5 grid gap-5 md:grid-cols-2">
                <form method="POST" action="{{ route('admin.inbox.reply', $conversation) }}" class="rounded-card border border-slate-200 bg-white p-5">@csrf<h2 class="font-semibold text-navy-900">{{ __('Reply') }}</h2><p class="mb-3 text-sm text-slate-600">{{ __('Social replies are available within the platform reply window.') }}</p><label for="reply-body" class="mb-1 block font-semibold">{{ __('Message') }}</label><textarea id="reply-body" name="body" rows="5" required maxlength="4000" class="w-full rounded-control border border-slate-300 px-3 py-2">{{ old('body') }}</textarea><button class="mt-3 rounded-control bg-navy-900 px-4 py-2 font-semibold text-white">{{ __('Send reply') }}</button></form>
                <form method="POST" action="{{ route('admin.inbox.notes.store', $conversation) }}" class="rounded-card border border-slate-200 bg-white p-5">@csrf<h2 class="mb-3 font-semibold text-navy-900">{{ __('Internal note') }}</h2><label for="note-body" class="mb-1 block font-semibold">{{ __('Note for ITM Business Solutions staff') }}</label><textarea id="note-body" name="body" rows="5" required maxlength="10000" class="w-full rounded-control border border-slate-300 px-3 py-2"></textarea><button class="mt-3 rounded-control border border-navy-900 px-4 py-2 font-semibold text-navy-900">{{ __('Save note') }}</button></form>
            </div>
        </div>
        <aside><form method="POST" action="{{ route('admin.inbox.update', $conversation) }}" class="space-y-4 rounded-card border border-slate-200 bg-white p-5">@csrf @method('PATCH')
            <h2 class="font-semibold text-navy-900">{{ __('Conversation details') }}</h2>
            <div><label for="contact-name" class="mb-1 block text-sm font-semibold">{{ __('Name') }}</label><input id="contact-name" name="contact_name" value="{{ old('contact_name', $conversation->contact_name) }}" class="w-full rounded-control border border-slate-300 px-3 py-2"></div>
            <div><label for="contact-email" class="mb-1 block text-sm font-semibold">{{ __('Email') }}</label><input id="contact-email" type="email" name="contact_email" value="{{ old('contact_email', $conversation->contact_email) }}" class="w-full rounded-control border border-slate-300 px-3 py-2"></div>
            <div><label for="contact-phone" class="mb-1 block text-sm font-semibold">{{ __('Phone') }}</label><input id="contact-phone" name="contact_phone" value="{{ old('contact_phone', $conversation->contact_phone) }}" class="w-full rounded-control border border-slate-300 px-3 py-2"></div>
            <div><label for="conversation-status" class="mb-1 block text-sm font-semibold">{{ __('Status') }}</label><select id="conversation-status" name="status" class="w-full rounded-control border border-slate-300 px-3 py-2">@foreach (['open' => 'Open', 'pending' => 'Awaiting contact', 'closed' => 'Closed'] as $value => $label)<option value="{{ $value }}" @selected($conversation->status === $value)>{{ $label }}</option>@endforeach</select></div>
            <div><label for="conversation-assignee" class="mb-1 block text-sm font-semibold">{{ __('Assigned to') }}</label><select id="conversation-assignee" name="assigned_to" class="w-full rounded-control border border-slate-300 px-3 py-2"><option value="">{{ __('Unassigned') }}</option>@foreach ($assignees as $assignee)<option value="{{ $assignee->id }}" @selected($conversation->assigned_to === $assignee->id)>{{ $assignee->name }}</option>@endforeach</select></div>
            <div><label for="conversation-lead" class="mb-1 block text-sm font-semibold">{{ __('Linked lead') }}</label><select id="conversation-lead" name="lead_id" class="w-full rounded-control border border-slate-300 px-3 py-2"><option value="">{{ __('No lead') }}</option>@if ($conversation->lead && ! $leads->contains('id', $conversation->lead_id))<option value="{{ $conversation->lead_id }}" selected>{{ $conversation->lead->reference }} · {{ $conversation->lead->name }}</option>@endif @foreach ($leads as $lead)<option value="{{ $lead->id }}" @selected($conversation->lead_id === $lead->id)>{{ $lead->reference }} · {{ $lead->name }}</option>@endforeach</select></div>
            @if ($conversation->lead)<a href="{{ route('admin.leads.show', $conversation->lead) }}" class="block text-sm font-semibold text-teal-800">{{ __('View linked lead') }} →</a>@endif
            <button class="w-full rounded-control bg-navy-900 px-4 py-2 font-semibold text-white">{{ __('Save details') }}</button>
        </form></aside>
    </div>
</x-layouts::admin>
