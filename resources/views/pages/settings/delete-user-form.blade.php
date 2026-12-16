<?php

use Livewire\Component;

new class extends Component {}; ?>

<section class="card card-danger">
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div class="min-w-0">
            <p class="text-eyebrow uppercase text-red-700 dark:text-red-300">{{ __('Danger zone') }}</p>
            <h3 class="mt-1 text-h3 font-semibold text-navy">{{ __('Delete account') }}</h3>
            <p class="mt-1 text-meta text-muted">{{ __('Permanently delete your account and all of its associated resources.') }}</p>
        </div>

        <div class="flex-none">
            <flux:modal.trigger name="confirm-user-deletion">
                <flux:button variant="danger" data-test="delete-user-button">
                    {{ __('Delete account') }}
                </flux:button>
            </flux:modal.trigger>
        </div>
    </div>

    <livewire:pages::settings.delete-user-modal />
</section>
