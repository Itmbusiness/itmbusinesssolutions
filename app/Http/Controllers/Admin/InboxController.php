<?php

namespace App\Http\Controllers\Admin;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\CatalogueItem;
use App\Models\InboxAttachment;
use App\Models\InboxConversation;
use App\Models\InboxMessage;
use App\Models\Lead;
use App\Models\User;
use App\Support\Inbox\SendReply;
use App\Support\Integrations\IntegrationStore;
use App\Support\Sql;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\File;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use RuntimeException;
use Throwable;

class InboxController extends Controller
{
    public function index(Request $request, IntegrationStore $integrations): View
    {
        return view('pages.admin.inbox.index', $this->workbenchData($request, $integrations));
    }

    public function show(Request $request, InboxConversation $conversation, IntegrationStore $integrations): View
    {
        return view('pages.admin.inbox.show', $this->workbenchData($request, $integrations, $conversation, explicitSelection: true));
    }

    public function update(Request $request, InboxConversation $conversation): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['sometimes', 'required', Rule::in(['open', 'pending', 'closed'])],
            'assigned_to' => ['sometimes', 'nullable', Rule::exists('users', 'id')->where('role', UserRole::Admin->value)],
            'lead_id' => ['sometimes', 'nullable', Rule::exists('leads', 'id')],
            'contact_name' => ['sometimes', 'nullable', 'string', 'max:255'],
            'contact_email' => ['sometimes', 'nullable', 'email', 'max:255'],
            'contact_phone' => ['sometimes', 'nullable', 'string', 'max:50'],
        ]);

        if ($data !== []) {
            $conversation->update($data);
        }

        return back()->with('status', 'Conversation updated.');
    }

    public function note(Request $request, InboxConversation $conversation): RedirectResponse
    {
        $data = $request->validate(['body' => ['required', 'string', 'max:10000']]);
        $conversation->messages()->create([
            'channel' => $conversation->channel,
            'direction' => 'note',
            'status' => 'saved',
            'body' => $data['body'],
            'author_id' => $request->user()->id,
            'occurred_at' => now(),
        ]);
        $conversation->update(['last_message_at' => now()]);

        return back()->with('status', 'Internal note saved.');
    }

    public function compose(Request $request, SendReply $sender): RedirectResponse
    {
        $data = $request->validateWithBag('compose', [
            'to_email' => ['required', 'email', 'max:255'],
            'to_name' => ['nullable', 'string', 'max:255'],
            'subject' => ['required', 'string', 'max:255'],
            'body' => ['nullable', 'string', 'max:10000'],
            'files' => ['nullable', 'array', 'max:5'],
            'files.*' => ['file', File::types(['jpg', 'jpeg', 'png', 'pdf'])->max(10240)],
        ]);

        $email = strtolower(trim((string) $data['to_email']));
        $name = isset($data['to_name']) && trim((string) $data['to_name']) !== '' ? trim((string) $data['to_name']) : null;
        $subject = trim((string) $data['subject']);
        $body = trim((string) ($data['body'] ?? ''));
        $this->requireContent($body, $data['files'] ?? [], 'compose');

        $conversation = InboxConversation::firstOrCreate(
            ['channel' => 'email', 'external_key' => $email],
            [
                'contact_name' => $name,
                'contact_email' => $email,
                'lead_id' => Lead::where('email', $email)->latest()->value('id'),
                'assigned_to' => $request->user()->id,
                'status' => 'pending',
                'last_message_at' => now(),
            ],
        );

        $conversation->fill(array_filter([
            'contact_email' => $email,
            'contact_name' => $conversation->contact_name ?: $name,
            'assigned_to' => $conversation->assigned_to ?: $request->user()->id,
        ], fn ($value) => $value !== null && $value !== ''));
        $conversation->save();

        $message = $conversation->messages()->create([
            'channel' => 'email',
            'direction' => 'outbound',
            'status' => 'pending',
            'subject' => $subject,
            'body' => $body,
            'author_id' => $request->user()->id,
            'occurred_at' => now(),
        ]);

        try {
            $files = $this->storeFiles($message, $data['files'] ?? []);
            $externalId = $sender->send($conversation, $body, $subject, $files);
            $message->update(['status' => 'sent', 'external_id' => $externalId]);
            $conversation->update(['last_message_at' => now(), 'status' => 'pending']);

            if ($conversation->lead_id) {
                Lead::whereKey($conversation->lead_id)->whereNull('first_responded_at')->update([
                    'first_responded_at' => now(),
                    'response_recorded_by' => $request->user()->id,
                ]);
            }

            return redirect()
                ->route('admin.inbox.show', $conversation)
                ->with('status', "Email sent to {$email}.");
        } catch (Throwable $exception) {
            Log::error('Inbox compose email delivery failed.', [
                'conversation_id' => $conversation->id,
                'recipient' => $email,
                'exception' => $exception,
            ]);

            $safeMessage = $exception instanceof RuntimeException
                ? $exception->getMessage()
                : 'The email could not be delivered. Check the server logs and try again.';

            $message->update(['status' => 'failed', 'error' => $safeMessage]);

            return back()
                ->withInput()
                ->withErrors(['body' => $safeMessage], 'compose');
        }
    }

    public function reply(Request $request, InboxConversation $conversation, SendReply $sender): RedirectResponse
    {
        $data = $request->validate([
            'body' => ['nullable', 'string', 'max:4000'],
            'subject' => ['nullable', 'string', 'max:255'],
            'files' => ['nullable', 'array', 'max:5'],
            'files.*' => ['file', File::types(['jpg', 'jpeg', 'png', 'pdf'])->max(10240)],
        ]);
        $body = trim((string) ($data['body'] ?? ''));
        $files = $data['files'] ?? [];
        $this->requireContent($body, $files);
        if ($conversation->isSocialChannel() && count($files) > 1) {
            throw ValidationException::withMessages(['files' => 'Select one attachment per social message.']);
        }
        $subject = in_array($conversation->channel, ['email', 'website'], true) ? ($data['subject'] ?? null) : null;
        $message = $conversation->messages()->create([
            'channel' => $conversation->channel,
            'direction' => 'outbound',
            'status' => 'pending',
            'body' => $body,
            'subject' => $subject,
            'author_id' => $request->user()->id,
            'occurred_at' => now(),
        ]);
        try {
            $storedFiles = $this->storeFiles($message, $files);
            $externalId = $sender->send($conversation, $body, $subject, $storedFiles);
            $message->update(['status' => 'sent', 'external_id' => $externalId]);
            $conversation->update(['last_message_at' => now(), 'status' => 'pending']);
            if ($conversation->lead_id) {
                Lead::whereKey($conversation->lead_id)->whereNull('first_responded_at')->update([
                    'first_responded_at' => now(), 'response_recorded_by' => $request->user()->id,
                ]);
            }

            return back()->with('status', 'Reply sent.');
        } catch (Throwable $exception) {
            Log::error('Inbox reply delivery failed.', [
                'conversation_id' => $conversation->id,
                'channel' => $conversation->channel,
                'exception' => $exception,
            ]);

            $safeMessage = $exception instanceof RuntimeException
                ? $exception->getMessage()
                : 'The reply could not be delivered. Check the server logs and try again.';

            $message->update(['status' => 'failed', 'error' => $safeMessage]);

            return back()->withErrors(['body' => $safeMessage]);
        }
    }

    /** @param array<int, UploadedFile> $files */
    private function requireContent(string $body, array $files, string $bag = 'default'): void
    {
        if ($body === '' && $files === []) {
            throw ValidationException::withMessages(['body' => 'Write a message or attach a file.'])->errorBag($bag);
        }
        if (array_sum(array_map(fn (UploadedFile $file): int => $file->getSize(), $files)) > 20 * 1024 * 1024) {
            throw ValidationException::withMessages(['files' => 'Attachments must total 20 MB or less.'])->errorBag($bag);
        }
    }

    /** @param array<int, UploadedFile> $files
     * @return list<InboxAttachment>
     */
    private function storeFiles(InboxMessage $message, array $files): array
    {
        $stored = [];
        foreach ($files as $file) {
            $path = $file->storeAs('inbox/'.$message->id, Str::uuid().'.'.$file->guessExtension(), 'local');
            if (! is_string($path)) {
                throw new RuntimeException('Could not store the attachment. Please try again.');
            }
            $stored[] = $message->attachments()->create([
                'disk' => 'local',
                'path' => $path,
                'filename' => mb_substr(basename(str_replace('\\', '/', $file->getClientOriginalName())), 0, 180),
                'mime_type' => $file->getMimeType() ?: 'application/octet-stream',
                'size_bytes' => $file->getSize(),
            ]);
        }

        return $stored;
    }

    /**
     * @return array<string, mixed>
     */
    private function workbenchData(
        Request $request,
        IntegrationStore $integrations,
        ?InboxConversation $selected = null,
        bool $explicitSelection = false,
    ): array {
        $channel = $request->string('channel')->toString();
        $status = $request->string('status')->toString();
        $queue = $request->string('queue')->toString();
        $search = $request->string('q')->toString();

        if ($queue === '' && in_array($status, ['open', 'pending', 'closed'], true)) {
            $queue = $status;
        }
        if (! in_array($queue, ['all', 'open', 'mine', 'unassigned', 'pending', 'closed'], true)) {
            $queue = 'all';
        }

        $userId = (int) $request->user()->id;

        $conversations = InboxConversation::query()
            ->with(['assignee', 'lead', 'messages' => fn ($query) => $query->latest('occurred_at')->limit(1)])
            ->when(
                in_array($channel, ['website', 'email', 'whatsapp', 'messenger', 'instagram'], true),
                fn ($query) => $query->where('channel', $channel),
            )
            ->when($queue === 'open', fn ($query) => $query->where('status', 'open'))
            ->when($queue === 'pending', fn ($query) => $query->where('status', 'pending'))
            ->when($queue === 'closed', fn ($query) => $query->where('status', 'closed'))
            ->when($queue === 'mine', fn ($query) => $query->where('assigned_to', $userId)->where('status', '!=', 'closed'))
            ->when($queue === 'unassigned', fn ($query) => $query->whereNull('assigned_to')->where('status', '!=', 'closed'))
            ->when($search !== '', function ($query) use ($search): void {
                $term = Sql::likePattern($search);
                $query->where(fn ($q) => $q->where('contact_name', 'like', $term)
                    ->orWhere('contact_email', 'like', $term)
                    ->orWhere('contact_phone', 'like', $term)
                    ->orWhere('external_key', 'like', $term));
            })
            ->orderByDesc('last_message_at')
            ->paginate(25)
            ->withQueryString();

        $activeConversation = $selected ?? $conversations->first();

        if ($activeConversation instanceof InboxConversation) {
            $activeConversation->load([
                'messages' => fn ($query) => $query->with(['author', 'attachments'])->orderBy('occurred_at'),
                'lead.service',
                'assignee',
            ]);
        }

        $countsRow = DB::table('inbox_conversations')
            ->selectRaw('COUNT(*) as total_count')
            ->selectRaw("SUM(CASE WHEN status = 'open' THEN 1 ELSE 0 END) as open_count")
            ->selectRaw("SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending_count")
            ->selectRaw("SUM(CASE WHEN status = 'closed' THEN 1 ELSE 0 END) as closed_count")
            ->selectRaw("SUM(CASE WHEN assigned_to = ? AND status != 'closed' THEN 1 ELSE 0 END) as mine_count", [$userId])
            ->selectRaw("SUM(CASE WHEN assigned_to IS NULL AND status != 'closed' THEN 1 ELSE 0 END) as unassigned_count")
            ->first();

        $queueCounts = [
            'all' => (int) ($countsRow->total_count ?? 0),
            'open' => (int) ($countsRow->open_count ?? 0),
            'mine' => (int) ($countsRow->mine_count ?? 0),
            'unassigned' => (int) ($countsRow->unassigned_count ?? 0),
            'pending' => (int) ($countsRow->pending_count ?? 0),
            'closed' => (int) ($countsRow->closed_count ?? 0),
        ];

        $matchingLeads = collect();
        if ($activeConversation instanceof InboxConversation) {
            $matchingLeads = Lead::query()
                ->where(function ($query) use ($activeConversation): void {
                    if ($activeConversation->contact_email) {
                        $query->orWhere('email', $activeConversation->contact_email);
                    }
                    if ($activeConversation->contact_phone) {
                        $query->orWhere('phone', $activeConversation->contact_phone);
                    }
                    if ($activeConversation->lead_id) {
                        $query->orWhereKey($activeConversation->lead_id);
                    }
                })
                ->latest()
                ->limit(15)
                ->get();
        }

        $filterParams = array_filter([
            'queue' => $queue !== 'all' ? $queue : null,
            'channel' => $channel !== '' ? $channel : null,
            'q' => $search !== '' ? $search : null,
        ], fn (?string $value): bool => $value !== null);

        return [
            'connections' => $integrations->inboxChannelMap(),
            'emailSync' => DB::table('inbox_sync_states')->where('channel', 'email')->first(),
            'conversations' => $conversations,
            'activeConversation' => $activeConversation,
            'explicitSelection' => $explicitSelection,
            'assignees' => User::where('role', UserRole::Admin)->orderBy('name')->get(),
            'leads' => $matchingLeads,
            'queueCounts' => $queueCounts,
            'queue' => $queue,
            'channel' => $channel,
            'status' => $status,
            'search' => $search,
            'filterParams' => $filterParams,
            'quickReplies' => config('inbox_replies', []),
            'catalogueItems' => CatalogueItem::where('is_active', true)->orderBy('position')->get()->filter(fn (CatalogueItem $item): bool => $item->isShareable()),
            'fromEmail' => $integrations->emailInboxConfig()['address'] ?: (string) config('mail.from.address', 'info@itmbusinesssolutions.co.zw'),
        ];
    }
}
