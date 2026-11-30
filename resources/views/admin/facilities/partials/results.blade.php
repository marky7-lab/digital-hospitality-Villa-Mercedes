@php
    $hasFilters = request()->anyFilled(['search', 'type', 'status', 'listing', 'active']);
@endphp

@if ($facilities->isEmpty())
    <div class="rounded-xl border border-border bg-surface">
        <x-admin.empty
            icon="facilities"
            title="{{ $hasFilters ? 'No facilities match these filters' : 'No facilities yet' }}"
            description="{{ $hasFilters ? 'Clear a filter or try a different facility name.' : 'Add a room, cottage, hall, or package to manage its details and booking setup.' }}"
        >
            <x-slot:action>
                @unless ($hasFilters)
                    <x-admin.button :href="route('admin.facilities.create')">Add a facility</x-admin.button>
                @endunless
            </x-slot:action>
        </x-admin.empty>
    </div>
@else
    <p class="mb-3 text-sm text-text-muted">{{ $facilities->total() }} {{ Str::plural('facility', $facilities->total()) }}</p>
    <div class="hidden xl:block">
        <x-admin.table tabindex="0" role="region" aria-label="Facility inventory">
            <caption class="sr-only">Facilities and operational status</caption>
            <x-admin.table-head>
                <x-admin.table-cell :isHeader="true">Facility</x-admin.table-cell>
                <x-admin.table-cell :isHeader="true">Type</x-admin.table-cell>
                <x-admin.table-cell :isHeader="true">Operational status</x-admin.table-cell>
                <x-admin.table-cell :isHeader="true">Public listing</x-admin.table-cell>
                <x-admin.table-cell :isHeader="true" numeric>Maximum guests</x-admin.table-cell>
                <x-admin.table-cell :isHeader="true" numeric>Amenities</x-admin.table-cell>
                <x-admin.table-cell :isHeader="true"><span class="sr-only">Actions</span></x-admin.table-cell>
            </x-admin.table-head>
            <x-admin.table-body>
                @foreach ($facilities as $facility)
                    <x-admin.table-row>
                        <x-admin.table-cell>
                            <div class="flex min-w-0 items-center gap-3">
                                @if ($facility->galleryImages->first())
                                    <img src="{{ $facility->galleryImages->first()->url() }}" alt="" class="h-12 w-16 shrink-0 rounded-lg object-cover" loading="lazy">
                                @else
                                    <span class="flex h-12 w-16 shrink-0 items-center justify-center rounded-lg bg-secondary-light text-primary" aria-hidden="true">
                                        <x-admin.nav-icon name="facilities" class="h-5 w-5" />
                                    </span>
                                @endif
                                <span class="min-w-0">
                                    <a href="{{ route('admin.facilities.show', $facility) }}" class="rounded font-semibold text-text hover:text-primary focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary focus-visible:ring-offset-2">
                                        {{ $facility->name }}
                                    </a>
                                    <span class="mt-0.5 block font-mono text-xs text-text-muted">{{ $facility->slug }}</span>
                                </span>
                            </div>
                        </x-admin.table-cell>

                        <x-admin.table-cell nowrap>
                            {{ $facility->facilityType->name }}
                        </x-admin.table-cell>

                        <x-admin.table-cell nowrap>
                            <div class="flex flex-col items-start gap-1">
                                @include('admin.facilities.partials.operational-status')
                            </div>
                        </x-admin.table-cell>

                        <x-admin.table-cell nowrap>
                            @include('admin.facilities.partials.listing-state')
                        </x-admin.table-cell>

                        <x-admin.table-cell numeric>
                            {{ $facility->effectiveMaxCapacity() ?? 'No fixed limit' }}
                        </x-admin.table-cell>

                        <x-admin.table-cell numeric>
                            {{ $facility->amenities_count }}
                        </x-admin.table-cell>

                        <x-admin.table-cell nowrap>

                            <a href="{{ route('admin.facilities.edit', $facility) }}" aria-label="Edit {{ $facility->name }}" class="rounded font-semibold text-text-muted hover:text-text focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary focus-visible:ring-offset-2">
                                Edit
                            </a>
                        </x-admin.table-cell>
                    </x-admin.table-row>
                @endforeach
            </x-admin.table-body>
        </x-admin.table>
    </div>

    <ul class="space-y-3 xl:hidden">
        @foreach ($facilities as $facility)
            <li class="rounded-xl border border-border bg-surface p-4">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div class="flex min-w-0 items-center gap-3">
                        @if ($facility->galleryImages->first())
                            <img src="{{ $facility->galleryImages->first()->url() }}" alt="" class="h-12 w-16 shrink-0 rounded-lg object-cover" loading="lazy">
                        @else
                            <span class="flex h-12 w-16 shrink-0 items-center justify-center rounded-lg bg-secondary-light text-primary" aria-hidden="true">
                                <x-admin.nav-icon name="facilities" class="h-5 w-5" />
                            </span>
                        @endif
                        <div class="min-w-0">
                            <a href="{{ route('admin.facilities.show', $facility) }}" class="block break-words font-semibold text-primary hover:underline">
                                {{ $facility->name }}
                            </a>
                            <p class="truncate text-sm text-text-muted">{{ $facility->facilityType->name }}</p>
                        </div>
                    </div>
                    <div class="flex flex-wrap gap-1">
                        @include('admin.facilities.partials.operational-status')
                    </div>
                </div>

                <dl class="mt-3 space-y-1.5 text-sm">
                    <div class="flex items-baseline justify-between gap-3">
                        <dt class="text-xs text-text-muted">Maximum guests</dt>
                        <dd class="text-right tabular-nums text-text">
                            {{ $facility->effectiveMaxCapacity() ?? 'No fixed limit' }}
                        </dd>
                    </div>
                    <div class="flex items-baseline justify-between gap-3">
                        <dt class="text-xs text-text-muted">Public listing</dt>
                        <dd class="text-right text-text">@include('admin.facilities.partials.listing-state')</dd>
                    </div>
                </dl>

                <div class="mt-4 flex justify-end border-t border-border pt-3">
                    <x-admin.button variant="ghost" :href="route('admin.facilities.edit', $facility)" aria-label="Edit {{ $facility->name }}">Edit</x-admin.button>
                </div>
            </li>
        @endforeach
    </ul>

    @if ($facilities->hasPages())
        <div class="mt-6">
            {{ $facilities->withQueryString()->links() }}
        </div>
    @endif
@endif
