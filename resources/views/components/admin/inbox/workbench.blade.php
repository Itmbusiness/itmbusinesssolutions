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
    'whatsappTemplates' => [],
    'fromEmail' => 'info@itmbusinesssolutions.co.zw',
])

@php
    $composeParam = request()->string('compose')->toString();
    $initialComposeOpen = $errors->compose->any()
        || $errors->composeWhatsapp->any()
        || in_array($composeParam, ['email', 'whatsapp'], true);
    $initialComposeChannel = ($errors->composeWhatsapp->any() || $composeParam === 'whatsapp') ? 'whatsapp' : 'email';
@endphp

<div
    x-data="{
        detailsOpen: false,
        composeOpen: @js($initialComposeOpen),
        composeChannel: @js($initialComposeChannel),
        openComposeEmail(email = '', name = '') {
            this.composeChannel = 'email';
            this.composeOpen = true;
            this.$nextTick(() => {
                const emailInput = document.getElementById('compose-to-email');
                const nameInput = document.getElementById('compose-to-name');
                if (emailInput && email) emailInput.value = email;
                if (nameInput && name) nameInput.value = name;
                (emailInput || nameInput)?.focus();
            });
        },
        openComposeWhatsapp(phone = '', name = '') {
            this.composeChannel = 'whatsapp';
            this.composeOpen = true;
            this.$nextTick(() => {
                const phoneInput = document.getElementById('compose-wa-phone');
                const nameInput = document.getElementById('compose-wa-name');
                if (phoneInput && phone) phoneInput.value = phone;
                if (nameInput && name) nameInput.value = name;
                (phoneInput || nameInput)?.focus();
            });
        }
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
        :whatsapp-templates="$whatsappTemplates"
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
        :whatsapp-templates="$whatsappTemplates"
    />
</div>
