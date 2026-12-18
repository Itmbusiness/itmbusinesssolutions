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
    'catalogueItems' => [],
    'fromEmail' => 'info@itmbusinesssolutions.co.zw',
])

<div
    x-data="{
        detailsOpen: false,
        composeOpen: @js($errors->compose->any()),
    }"
    @keydown.escape.window="detailsOpen = false; composeOpen = false"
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
        :catalogue-items="$catalogueItems"
        @class(['hidden lg:flex' => ! $explicitSelection])
    />

    <x-admin.inbox.inspector-pane
        :conversation="$activeConversation"
        :assignees="$assignees"
        :leads="$leads"
    />

    <x-admin.inbox.compose-modal
        :catalogue-items="$catalogueItems"
        :from-email="$fromEmail"
        :quick-replies="$quickReplies"
    />
</div>
