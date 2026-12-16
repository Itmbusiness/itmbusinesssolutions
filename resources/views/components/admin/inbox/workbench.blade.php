@props([
    'conversations',
    'activeConversation' => null,
    'explicitSelection' => false,
    'connections' => [],
    'emailSync' => null,
    'assignees' => [],
    'leads' => [],
    'queueCounts' => [],
    'queue' => 'all',
    'channel' => '',
    'search' => '',
    'filterParams' => [],
    'quickReplies' => [],
])

<div
    x-data="{ detailsOpen: false }"
    @keydown.escape.window="detailsOpen = false"
    class="flex min-h-0 flex-1 overflow-hidden"
>
    <x-admin.inbox.queue-pane
        :conversations="$conversations"
        :active-conversation="$activeConversation"
        :connections="$connections"
        :email-sync="$emailSync"
        :queue-counts="$queueCounts"
        :queue="$queue"
        :channel="$channel"
        :search="$search"
        :filter-params="$filterParams"
        @class(['hidden lg:flex' => $explicitSelection])
    />

    <x-admin.inbox.thread-pane
        :conversation="$activeConversation"
        :filter-params="$filterParams"
        :quick-replies="$quickReplies"
        @class(['hidden lg:flex' => ! $explicitSelection])
    />

    <x-admin.inbox.inspector-pane
        :conversation="$activeConversation"
        :assignees="$assignees"
        :leads="$leads"
    />
</div>
