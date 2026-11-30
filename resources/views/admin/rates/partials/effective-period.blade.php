@if ($rate->type !== \App\Enums\RateType::Seasonal)
    <span class="text-text-muted">Any check-in date</span>
@elseif ($rate->effective_from && $rate->effective_until)
    <x-admin.date-range :from="$rate->effective_from" :to="$rate->effective_until" :time="false" />
@elseif ($rate->effective_from)
    From <x-admin.date-time :value="$rate->effective_from" format="date" />
@elseif ($rate->effective_until)
    Through <x-admin.date-time :value="$rate->effective_until" format="date" />
@else
    <span class="text-text-muted">Any check-in date</span>
@endif
