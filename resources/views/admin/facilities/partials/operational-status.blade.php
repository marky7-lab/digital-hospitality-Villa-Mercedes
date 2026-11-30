@if (! $facility->cleaning_required_at || $facility->status !== \App\Enums\FacilityStatus::Available)
    <x-badge :status="$facility->status" />
@endif
@if ($facility->cleaning_required_at)
    <span class="inline-flex rounded-full bg-muted px-2.5 py-1 text-xs font-semibold text-text">Awaiting cleaning</span>
@endif
