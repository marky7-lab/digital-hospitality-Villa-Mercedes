@if (! $facility->is_active)
    <span class="text-text-muted">Hidden · Inactive</span>
@elseif (! $facility->is_listed)
    <span class="text-text-muted">Hidden · Inventory only</span>
@else
    <span class="text-text">Listed</span>
@endif
