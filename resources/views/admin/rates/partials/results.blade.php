@php
    $hasFilters = request()->anyFilled(['search', 'facility_id', 'facility_type', 'type', 'active']);
    $today = \App\Support\ResortTime::today()->toDateString();
@endphp

@if ($rates->isEmpty())
    <div class="rounded-xl border border-border bg-surface">
        <x-admin.empty
            icon="rates"
            title="{{ $hasFilters ? 'No rates match these filters' : 'No rates yet' }}"
            description="{{ $hasFilters ? 'Clear a filter or search by a different rate or facility name.' : 'A facility can be viewed but not booked until it has a base rate. Add the base rate first, then seasonal or extra-person charges.' }}"
        >
            <x-slot:action>
                @unless ($hasFilters)
                    <x-admin.button :href="route('admin.rates.create', ['facility_id' => request('facility_id')])">Add a rate</x-admin.button>
                @endunless
            </x-slot:action>
        </x-admin.empty>
    </div>
@else
    <p class="mb-3 text-sm text-text-muted">{{ $rates->total() }} {{ Str::plural('rate', $rates->total()) }}</p>
    <div class="hidden xl:block">
        <x-admin.table tabindex="0" role="region" aria-label="Rates list">
            <caption class="sr-only">Facility rates, effective periods, and pricing status</caption>
            <x-admin.table-head>
                <x-admin.table-cell :isHeader="true">Rate</x-admin.table-cell>
                <x-admin.table-cell :isHeader="true">Facility</x-admin.table-cell>
                <x-admin.table-cell :isHeader="true" numeric>Amount</x-admin.table-cell>
                <x-admin.table-cell :isHeader="true">Effective period</x-admin.table-cell>
                <x-admin.table-cell :isHeader="true">Status</x-admin.table-cell>
                <x-admin.table-cell :isHeader="true"><span class="sr-only">Actions</span></x-admin.table-cell>
            </x-admin.table-head>
            <x-admin.table-body>
                @foreach ($rates as $rate)
                    <x-admin.table-row>
                        <x-admin.table-cell>
                            <a href="{{ route('admin.rates.show', $rate) }}" class="rounded font-semibold text-text hover:text-primary focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary focus-visible:ring-offset-2">
                                {{ $rate->name }}
                            </a>
                            <span class="mt-0.5 block text-xs text-text-muted">{{ $rate->type->label() }}</span>
                        </x-admin.table-cell>

                        <x-admin.table-cell>
                            @if ($rate->facility->trashed())
                                {{ $rate->facility->name }}
                            @else
                                <a href="{{ route('admin.facilities.show', $rate->facility) }}" class="rounded text-primary hover:underline">{{ $rate->facility->name }}</a>
                            @endif
                            <span class="mt-0.5 block text-xs text-text-muted">{{ $rate->facility->facilityType->name ?? '' }}</span>
                        </x-admin.table-cell>

                        <x-admin.table-cell numeric>
                            <x-amount :value="$rate->amount" />
                            <span class="block text-xs text-text-muted">{{ $rate->unit }}</span>
                        </x-admin.table-cell>

                        <x-admin.table-cell nowrap>
                            @include('admin.rates.partials.effective-period')
                        </x-admin.table-cell>

                        <x-admin.table-cell nowrap>
                            @include('admin.rates.partials.status')
                        </x-admin.table-cell>

                        <x-admin.table-cell nowrap>
                            @unless ($rate->facility->trashed())
                                <a href="{{ route('admin.rates.edit', $rate) }}" aria-label="Edit {{ $rate->name }} for {{ $rate->facility->name }}" class="rounded font-semibold text-primary hover:underline">Edit</a>
                            @endunless
                        </x-admin.table-cell>
                    </x-admin.table-row>
                @endforeach
            </x-admin.table-body>
        </x-admin.table>
    </div>

    <ul class="space-y-3 xl:hidden">
        @foreach ($rates as $rate)
            <li class="rounded-xl border border-border bg-surface p-4">
                <div class="flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <a href="{{ route('admin.rates.show', $rate) }}" class="block break-words font-semibold text-primary hover:underline">
                            {{ $rate->name }}
                        </a>
                        <p class="break-words text-sm text-text-muted">{{ $rate->facility->name }}</p>
                    </div>
                    <span class="shrink-0 text-right">
                        <x-amount :value="$rate->amount" class="font-semibold" />
                        <span class="mt-0.5 block text-xs text-text-muted">{{ str_replace('_', ' ', $rate->unit) }}</span>
                    </span>
                </div>

                <dl class="mt-3 space-y-1.5 text-sm">
                    <div class="flex items-baseline justify-between gap-3">
                        <dt class="text-xs text-text-muted">Type</dt>
                        <dd class="text-right text-text">{{ $rate->type->label() }}</dd>
                    </div>
                    <div class="flex items-baseline justify-between gap-3">
                        <dt class="text-xs text-text-muted">Status</dt>
                        <dd class="text-right text-text">@include('admin.rates.partials.status')</dd>
                    </div>
                    <div class="flex flex-wrap items-baseline justify-between gap-2">
                        <dt class="text-xs text-text-muted">Effective period</dt>
                        <dd class="text-sm">@include('admin.rates.partials.effective-period')</dd>
                    </div>
                </dl>

                @unless ($rate->facility->trashed())
                    <div class="mt-4 flex justify-end border-t border-border pt-3">
                        <x-admin.button variant="ghost" :href="route('admin.rates.edit', $rate)" aria-label="Edit {{ $rate->name }} for {{ $rate->facility->name }}">Edit</x-admin.button>
                    </div>
                @endunless
            </li>
        @endforeach
    </ul>

    @if ($rates->hasPages())
        <div class="mt-6">
            {{ $rates->withQueryString()->links() }}
        </div>
    @endif
@endif
