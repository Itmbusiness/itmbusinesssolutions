<?php

namespace App\Http\Controllers\Admin;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\InboxConversation;
use App\Models\Lead;
use App\Models\User;
use App\Support\Inbox\SendReply;
use App\Support\Sql;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use RuntimeException;
use Throwable;

class InboxController extends Controller
{
    public function index(Request $request): View
    {
        $channel = $request->string('channel')->toString();
        $status = $request->string('status')->toString();

        return view('pages.admin.inbox.index', [
            'connections' => [
                'Email' => (bool) (config('inbox.email.imap_host') && config('inbox.email.imap_user') && config('inbox.email.imap_password') && config('inbox.email.address')),
                'WhatsApp' => (bool) (config('inbox.meta.app_secret') && config('inbox.meta.whatsapp_phone_id') && config('inbox.meta.whatsapp_token')),
                'Messenger' => (bool) (config('inbox.meta.app_secret') && config('inbox.meta.facebook_page_id') && config('inbox.meta.facebook_page_token')),
                'Instagram' => (bool) (config('inbox.meta.app_secret') && config('inbox.meta.instagram_account_id') && config('inbox.meta.instagram_token')),
            ],
            'emailSync' => DB::table('inbox_sync_states')->where('channel', 'email')->first(),
            'conversations' => InboxConversation::query()
                ->with(['assignee', 'lead', 'messages' => fn ($query) => $query->latest('occurred_at')->limit(1)])
                ->when(in_array($channel, ['website', 'email', 'whatsapp', 'messenger', 'instagram'], true), fn ($query) => $query->where('channel', $channel))
                ->when(in_array($status, ['open', 'pending', 'closed'], true), fn ($query) => $query->where('status', $status))
                ->when($request->filled('q'), function ($query) use ($request): void {
                    $term = Sql::likePattern($request->string('q')->toString());
                    $query->where(fn ($q) => $q->where('contact_name', 'like', $term)
                        ->orWhere('contact_email', 'like', $term)->orWhere('contact_phone', 'like', $term));
                })
                ->orderByDesc('last_message_at')->paginate(25)->withQueryString(),
            'channel' => $channel,
            'status' => $status,
        ]);
    }

    public function show(InboxConversation $conversation): View
    {
        return view('pages.admin.inbox.show', [
            'conversation' => $conversation->load(['messages' => fn ($query) => $query->orderBy('occurred_at'), 'lead', 'assignee']),
            'assignees' => User::where('role', UserRole::Admin)->orderBy('name')->get(),
            'leads' => Lead::query()->where(function ($query) use ($conversation): void {
                if ($conversation->contact_email) {
                    $query->orWhere('email', $conversation->contact_email);
                }
                if ($conversation->contact_phone) {
                    $query->orWhere('phone', $conversation->contact_phone);
                }
            })->latest()->limit(15)->get(),
        ]);
    }

    public function update(Request $request, InboxConversation $conversation): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(['open', 'pending', 'closed'])],
            'assigned_to' => ['nullable', Rule::exists('users', 'id')->where('role', UserRole::Admin->value)],
            'lead_id' => ['nullable', Rule::exists('leads', 'id')],
            'contact_name' => ['nullable', 'string', 'max:255'],
            'contact_email' => ['nullable', 'email', 'max:255'],
            'contact_phone' => ['nullable', 'string', 'max:50'],
        ]);
        $conversation->update($data);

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

    public function reply(Request $request, InboxConversation $conversation, SendReply $sender): RedirectResponse
    {
        $data = $request->validate(['body' => ['required', 'string', 'max:4000']]);
        $message = $conversation->messages()->create([
            'channel' => $conversation->channel,
            'direction' => 'outbound',
            'status' => 'pending',
            'body' => $data['body'],
            'author_id' => $request->user()->id,
            'occurred_at' => now(),
        ]);
        try {
            $externalId = $sender->send($conversation, $data['body']);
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
}
