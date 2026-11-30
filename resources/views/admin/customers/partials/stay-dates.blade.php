@if ($customer->next_confirmed_check_in)
    <p class="text-xs text-text-muted">
        Next confirmed stay <x-admin.date-time :value="\Carbon\Carbon::parse($customer->next_confirmed_check_in)" format="date" />
    </p>
@endif
@if ($customer->last_completed_check_out)
    <p class="text-xs text-text-muted">
        Last completed stay <x-admin.date-time :value="\Carbon\Carbon::parse($customer->last_completed_check_out)" format="date" />
    </p>
@endif
@if (! $customer->next_confirmed_check_in && ! $customer->last_completed_check_out)
    <p class="text-xs text-text-muted">No confirmed or completed stay dates</p>
@endif
