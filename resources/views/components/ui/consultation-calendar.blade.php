@props(['month', 'weeks', 'slots', 'routeName', 'horizon' => 6, 'staff' => false, 'queryParams' => []])
@php
    $first = \Illuminate\Support\Carbon::now(\App\Models\ConsultationSlot::TIMEZONE)->startOfMonth();
    $last = $first->copy()->addMonths($horizon);
@endphp

<section {{ $attributes->class('card consultation-calendar') }} aria-label="{{ __('Consultation calendar') }}">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <p class="card-kicker">{{ $staff ? __('Staff schedule') : __('Choose a date') }}</p>
            <h2 class="mt-1 text-h3">{{ $month->format('F Y') }}</h2>
            <p class="card-meta mt-1">{{ __('Times shown in Zimbabwe time') }}</p>
        </div>
        <nav class="flex gap-2" aria-label="{{ __('Calendar months') }}">
            @if ($month->greaterThan($first))
                <a class="calendar-month-link" href="{{ route($routeName, array_merge($queryParams, ['month' => $month->copy()->subMonth()->format('Y-m')])) }}">{{ __('Previous month') }}</a>
            @endif
            @if ($month->lessThan($last))
                <a class="calendar-month-link" href="{{ route($routeName, array_merge($queryParams, ['month' => $month->copy()->addMonth()->format('Y-m')])) }}">{{ __('Next month') }}</a>
            @endif
        </nav>
    </div>

    <div class="mt-5 overflow-x-auto">
        <table class="calendar-grid">
            <caption class="sr-only">{{ __('Consultation availability for :month', ['month' => $month->format('F Y')]) }}</caption>
            <thead><tr>
                @foreach (['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'] as $weekday)
                    <th scope="col">{{ __($weekday) }}</th>
                @endforeach
            </tr></thead>
            <tbody>
                @foreach ($weeks as $week)
                    <tr>
                        @foreach ($week as $day)
                            @php $daySlots = $day ? ($slots[$day->toDateString()] ?? collect()) : collect(); @endphp
                            <td @class(['calendar-day', 'calendar-day-empty' => ! $day])>
                                @if ($day)
                                    @if ($daySlots->isNotEmpty())
                                        <a href="#day-{{ $day->toDateString() }}" aria-label="{{ $day->format('j F') }}: {{ $daySlots->count() }} {{ $staff ? __('scheduled times') : __('available times') }}">
                                            <span class="calendar-day-number">{{ $day->day }}</span>
                                            <span class="calendar-day-count">{{ $daySlots->count() }} {{ $staff ? __('times') : __('available') }}</span>
                                        </a>
                                    @else
                                        <span class="calendar-day-number">{{ $day->day }}</span>
                                    @endif
                                @endif
                            </td>
                        @endforeach
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <div class="mt-5 border-t border-line-soft pt-4">
        @forelse ($slots as $date => $daySlots)
            <div id="day-{{ $date }}" class="calendar-slot-day scroll-mt-24">
                <h3 class="font-semibold">{{ $daySlots->first()->startsInHarare()->format('l, j F') }}</h3>
                <ul class="mt-2 flex flex-wrap gap-2">
                    @foreach ($daySlots as $slot)
                        <li>
                            @if ($staff)
                                <span class="calendar-slot-label">{{ $slot->startsInHarare()->format('H:i') }} · {{ $slot->service->name }} · {{ ucfirst($slot->status) }}</span>
                            @else
                                <a class="calendar-slot-link" href="{{ route('consultations.create', $slot) }}">{{ $slot->startsInHarare()->format('H:i') }} · {{ $slot->service->name }} · {{ $slot->channel === 'online' ? __('Online') : __('At ITM’s office') }}</a>
                            @endif
                        </li>
                    @endforeach
                </ul>
            </div>
        @empty
            <p class="text-muted">{{ $staff ? __('No consultation times are scheduled this month.') : __('No published times this month. Try the next month or contact ITM Business Solutions.') }}</p>
        @endforelse
    </div>
</section>
