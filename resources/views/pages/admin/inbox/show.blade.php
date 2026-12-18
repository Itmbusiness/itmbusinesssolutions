<x-layouts::admin :title="$activeConversation?->displayName() ?? __('Conversation')" :flush="true">
    <x-admin.inbox.workbench
        :conversations="$conversations"
        :active-conversation="$activeConversation"
        :explicit-selection="$explicitSelection"
        :connections="$connections"
        :email-sync="$emailSync"
        :assignees="$assignees"
        :leads="$leads"
        :queue-counts="$queueCounts"
        :queue="$queue"
        :channel="$channel"
        :search="$search"
        :filter-params="$filterParams"
        :quick-replies="$quickReplies"
        :from-email="$fromEmail"
    />
</x-layouts::admin>
