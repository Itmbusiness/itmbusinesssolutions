@php $prefix = 'obligation-'.($obligation?->id ?? 'new'); @endphp
<div class="grid gap-3 sm:grid-cols-2">
    <x-ui.field label="Service" :for="$prefix.'-type'">
        <x-ui.select :id="$prefix.'-type'" name="type">
            @foreach (\App\Enums\ComplianceType::cases() as $type)
                <option value="{{ $type->value }}" @selected($obligation?->type === $type)>{{ $type->label() }}</option>
            @endforeach
        </x-ui.select>
    </x-ui.field>
    <x-ui.field label="Reporting period" :for="$prefix.'-period'">
        <x-ui.input :id="$prefix.'-period'" name="period" :value="$obligation?->period" placeholder="e.g. 2027 Q1" required />
    </x-ui.field>
    <x-ui.field label="Due date" :for="$prefix.'-due'">
        <x-ui.input :id="$prefix.'-due'" name="due_on" type="date" :value="$obligation?->due_on?->toDateString()" required />
    </x-ui.field>
    <x-ui.field label="Client records due" :for="$prefix.'-records'">
        <x-ui.input :id="$prefix.'-records'" name="records_due_on" type="date" :value="$obligation?->records_due_on?->toDateString()" />
    </x-ui.field>
    <x-ui.field label="Status" :for="$prefix.'-status'">
        <x-ui.select :id="$prefix.'-status'" name="status">
            @foreach (\App\Enums\ComplianceStatus::cases() as $status)
                <option value="{{ $status->value }}" @selected($obligation?->status === $status)>{{ $status->label() }}</option>
            @endforeach
        </x-ui.select>
    </x-ui.field>
    <x-ui.field label="Filed or completed on" :for="$prefix.'-filed'">
        <x-ui.input :id="$prefix.'-filed'" name="filed_on" type="date" :value="$obligation?->filed_on?->toDateString()" />
    </x-ui.field>
    <x-ui.field label="Client-visible filing reference" :for="$prefix.'-reference'">
        <x-ui.input :id="$prefix.'-reference'" name="filing_reference" :value="$obligation?->filing_reference" />
    </x-ui.field>
</div>
