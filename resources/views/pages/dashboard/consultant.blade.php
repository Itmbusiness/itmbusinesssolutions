<div class="page-shell py-8">
    <header class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <p class="text-eyebrow uppercase text-teal">My business</p>
            <h1 class="mt-2 text-h2">{{ __('Your business') }}</h1>
            <p class="mt-2 text-muted">{{ __('Customers and follow-ups in your own book.') }}</p>
        </div>

    </header>

    @if (session('status'))
        <x-ui.alert class="mt-6" variant="success" title="{{ session('status') }}" />
    @endif

    <section class="priority-panel mt-6" aria-labelledby="consultant-priority-heading">
        <div>
            <p class="card-kicker">{{ __('Your next step') }}</p>
            <h2 id="consultant-priority-heading" class="mt-2 text-h3 font-semibold">{{ $overdueTaskCount > 0 ? __('Follow up on overdue work') : ($openTaskCount > 0 ? __('Review your next follow-ups') : ($customerCount === 0 ? __('Add your first customer') : __('Your follow-ups are clear'))) }}</h2>
            <p class="mt-2 text-ink">{{ $customerCount === 0 ? __('Build your customer book to start tracking follow-ups.') : __(':overdue overdue · :open open follow-ups', ['overdue' => $overdueTaskCount, 'open' => $openTaskCount]) }}</p>
        </div>
        <x-ui.button :href="$openTaskCount > 0 ? '#dash-tasks' : ($customerCount === 0 ? route('consultant.customers.create') : route('consultant.customers.index'))">{{ $openTaskCount > 0 ? __('View follow-ups') : ($customerCount === 0 ? __('Add customer') : __('View customers')) }}</x-ui.button>
    </section>

    <section class="mt-8" aria-labelledby="consultant-summary-heading">
    <h2 id="consultant-summary-heading" class="text-h3">{{ __('At a glance') }}</h2>
    {{--
        This is entirely the consultant's own book — never ITM's leads,
        quotations or clients. See docs/dashboards-spec.md.
    --}}
    <div class="mt-6 grid gap-4 sm:grid-cols-3">
        <x-ui.dashboard-stat :label="__('Customers')" :value="$customerCount" :note="__('Total in your book')" :href="route('consultant.customers.index')" icon="users" />
        <x-ui.dashboard-stat :label="__('Open follow-ups')" :value="$openTaskCount" :note="__('Incomplete tasks')" href="#dash-tasks" icon="list-checks" />
        <x-ui.dashboard-stat :label="__('Overdue follow-ups')" :value="$overdueTaskCount" :note="__('Due before today')" href="#dash-tasks" icon="clock" />
    </div>
    </section>

    <div class="mt-8 grid gap-6 lg:grid-cols-2">
        <section aria-labelledby="dash-customers">
            <h2 id="dash-customers" class="text-h3">{{ __('Recent customers') }}</h2>

            @if ($customers->isEmpty())
                <x-ui.empty-state class="mt-3.5" icon="users" title="No customers yet">
                    Add your first customer to start tracking your own work here.

                    <x-slot:action>
                        <x-ui.button variant="secondary" icon="user-plus" href="{{ route('consultant.customers.create') }}">
                            {{ __('Add customer') }}
                        </x-ui.button>
                    </x-slot:action>
                </x-ui.empty-state>
            @else
                <ul class="mt-3.5 flex flex-col gap-2">
                    @foreach ($customers as $customer)
                        <li class="card flex items-center justify-between gap-3 p-3">
                            <a href="{{ route('consultant.customers.show', $customer) }}" class="text-sm font-medium">
                                {{ $customer->name }}
                            </a>
                            <x-ui.badge :variant="$customer->stage->badge()">{{ $customer->stage->label() }}</x-ui.badge>
                        </li>
                    @endforeach
                </ul>

                <x-ui.button class="mt-3.5" variant="secondary" href="{{ route('consultant.customers.index') }}">
                    {{ __('View all customers') }}
                </x-ui.button>
            @endif
        </section>

        <section aria-labelledby="dash-tasks">
            <h2 id="dash-tasks" class="text-h3">{{ __('Next follow-ups') }}</h2>

            @if ($tasks->isEmpty())
                <x-ui.empty-state class="mt-3.5" icon="check-circle" title="No open follow-ups">
                    Follow-up reminders you add for a customer will appear here.
                </x-ui.empty-state>
            @else
                <ul class="mt-3.5 flex flex-col gap-2">
                    @foreach ($tasks as $task)
                        <li class="card flex items-center justify-between gap-3 p-3">
                            <div class="flex items-center gap-3">
                                <form method="POST" action="{{ route('consultant.tasks.toggle', $task) }}">
                                    @csrf
                                    @method('PATCH')
                                    <x-ui.button type="submit" variant="icon" icon="circle" aria-label="{{ __('Mark task done') }}" />
                                </form>
                                <div>
                                    <p class="text-sm">{{ $task->title }}</p>
                                    <p class="card-meta">
                                        {{ $task->customer->name }}
                                        @if ($task->due_on)
                                            · {{ __('Due') }} {{ $task->due_on->format('j M Y') }}
                                            @if ($task->due_on->isPast() && ! $task->due_on->isToday())
                                                · {{ __('Overdue') }}
                                            @endif
                                        @endif
                                    </p>
                                </div>
                            </div>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>
    </div>
</div>
