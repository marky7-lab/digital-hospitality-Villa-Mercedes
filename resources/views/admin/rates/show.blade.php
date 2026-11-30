@php
    $facility = $rate->facility;
    $unit = \App\Enums\RateUnit::normalize($rate->unit);
    $today = \App\Support\ResortTime::today()->toDateString();
@endphp

<x-admin-layout>
    <x-slot name="header">{{ $rate->name }}</x-slot>

    <x-admin.page-header
        title="{{ $rate->name }}"
        :breadcrumbs="[
            ['label' => 'Rates', 'url' => route('admin.rates.index')],
            ['label' => $rate->name],
        ]"
    >
        <x-slot:actions>
            @unless ($facility->trashed())
                <x-admin.button variant="secondary" :href="route('admin.rates.edit', $rate)">Edit rate</x-admin.button>
                <x-admin.button variant="secondary" :href="route('admin.rates.create', ['facility_id' => $rate->facility_id])">Add another rate</x-admin.button>
            @endunless
            <x-admin.button variant="ghost" :href="route('admin.rates.index', ['facility_id' => $rate->facility_id])">Rates for this facility</x-admin.button>
        </x-slot:actions>
    </x-admin.page-header>

    <div class="grid grid-cols-1 items-start gap-6 lg:grid-cols-3">
        <div class="space-y-6 lg:col-span-2">
            <x-admin.panel title="Rate details">
                <dl class="grid grid-cols-1 gap-x-6 gap-y-4 sm:grid-cols-2">
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wide text-text-muted">Rate name</dt>
                        <dd class="mt-1 text-sm font-semibold text-text">{{ $rate->name }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wide text-text-muted">Facility</dt>
                        <dd class="mt-1 text-sm">
                            @if ($facility->trashed())
                                {{ $facility->name }}
                            @else
                                <a href="{{ route('admin.facilities.show', $facility) }}" class="rounded font-medium text-primary hover:underline">{{ $facility->name }}</a>
                            @endif
                            <span class="mt-0.5 block text-xs text-text-muted">{{ $facility->facilityType->name ?? '' }}</span>
                        </dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wide text-text-muted">Rate type</dt>
                        <dd class="mt-1 text-sm text-text">{{ $rate->type->label() }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wide text-text-muted">Amount</dt>
                        <dd class="mt-1 text-lg font-semibold text-text"><x-amount :value="$rate->amount" /></dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wide text-text-muted">Charged per</dt>
                        <dd class="mt-1 text-sm text-text">{{ $unit }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wide text-text-muted">Pricing</dt>
                        <dd class="mt-1 text-sm">@include('admin.rates.partials.status')</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wide text-text-muted">Effective period</dt>
                        <dd class="mt-1 text-sm">@include('admin.rates.partials.effective-period')</dd>
                    </div>
                </dl>
            </x-admin.panel>

            {{-- The one thing the facts above cannot say: a change here cannot
                 reach back into a stay that was already priced. --}}
            <p class="max-w-[70ch] text-sm text-text-muted">Changing or deactivating a rate affects future pricing only. Reservations that were already priced keep the amount they were booked at.</p>
        </div>

        <div class="space-y-6 lg:sticky lg:top-24">
            <x-admin.panel
                title="Rate status"
                description="Inactive rates stay on file and are ignored when a booking is priced."
            >
                @if ($facility->trashed())
                    <p class="text-sm text-text-muted">This rate is retained for reference because the facility is archived.</p>
                @elseif ($rate->is_active)
                    <p class="text-sm text-text-muted">{{ $rate->type === \App\Enums\RateType::Seasonal ? 'This rate is enabled for check-ins in its effective period.' : 'This rate is enabled for pricing when its rate type applies.' }}</p>
                    <div class="mt-4">
                        <x-admin.confirm-action
                            :action="route('admin.rates.deactivate', $rate)"
                            method="PATCH"
                            label="Deactivate rate"
                            title="Deactivate {{ $rate->name }}?"
                            :consequence="$rate->type === \App\Enums\RateType::Base
                                ? 'Quotes need another applicable base or seasonal rate. Existing reservations keep their price.'
                                : 'New quotes stop using this rate. Existing reservations keep their price.'"
                            confirm="Deactivate rate"
                        />
                    </div>
                @else
                    <p class="text-sm text-text-muted">Pricing ignores this rate while it is inactive.</p>
                    <div class="mt-4">
                        <x-admin.confirm-action
                            :action="route('admin.rates.activate', $rate)"
                            method="PATCH"
                            label="Activate rate"
                            title="Activate {{ $rate->name }}?"
                            :consequence="$rate->type === \App\Enums\RateType::Seasonal
                                ? 'This rate will apply to check-ins within its effective period if it does not overlap another enabled seasonal rate.'
                                : 'This rate can be used in new quotes when its rate type applies.'"
                            confirm="Activate rate"
                            tone="primary"
                        />
                    </div>
                @endif
            </x-admin.panel>

        </div>
    </div>
</x-admin-layout>
