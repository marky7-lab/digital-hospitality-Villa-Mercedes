@if ($rate->facility->trashed())
    <span class="text-text-muted">Archived facility</span>
@elseif (! $rate->is_active)
    <span class="text-text-muted">Inactive</span>
@elseif ($rate->type === \App\Enums\RateType::Seasonal && $rate->effective_from && $rate->effective_from->toDateString() > $today)
    <span class="font-medium text-text">Scheduled</span>
@elseif ($rate->type === \App\Enums\RateType::Seasonal && $rate->effective_until && $rate->effective_until->toDateString() < $today)
    <span class="text-text-muted">Season ended</span>
@else
    <span class="font-medium text-success">Active</span>
@endif
