<x-admin-layout>
    <x-slot name="header">Rates and pricing</x-slot>

    @php
        $hasRateFilters = request()->anyFilled(['search', 'facility_id', 'facility_type', 'type', 'active']);
    @endphp

    <x-admin.page-header
        title="Rates and pricing"
    >
        <x-slot:actions>
            <x-admin.button :href="route('admin.rates.create')">Add a rate</x-admin.button>
        </x-slot:actions>
    </x-admin.page-header>

    <x-admin.live-filter :action="route('admin.rates.index')">
        <x-admin.filter-form
            :action="route('admin.rates.index')"
            :active="$hasRateFilters"
            label="Search rates"
        >
            <label for="search" class="admin-label">Find a rate</label>
            <p id="rate-search-help" class="admin-help mb-2">Matches the rate name or the facility it belongs to.</p>

            <div class="flex flex-col gap-3 sm:flex-row">
                <input
                    type="search"
                    name="search"
                    id="search"
                    value="{{ request('search') }}"
                    placeholder="Standard Rate, Deluxe Room"
                    autocomplete="off"
                    enterkeyhint="search"
                    aria-describedby="rate-search-help"
                    class="admin-input sm:flex-1"
                >

                <div class="sm:w-56">
                    <label for="type" class="sr-only">Rate type</label>
                    <select name="type" id="type" class="admin-input">
                        <option value="">Any rate type</option>
                        @foreach (\App\Enums\RateType::cases() as $rateType)
                            <option value="{{ $rateType->value }}" @selected(request('type') === $rateType->value)>{{ $rateType->label() }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <x-slot:more>
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                    <div>
                        <label for="facility_id" class="admin-label">Facility</label>
                        <select name="facility_id" id="facility_id" class="admin-input mt-1">
                            <option value="">Any facility</option>
                            @foreach ($facilities as $facility)
                                <option value="{{ $facility->id }}" @selected((string) request('facility_id') === (string) $facility->id)>
                                    {{ $facility->name }}{{ $facility->trashed() ? ' (archived)' : '' }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="facility_type" class="admin-label">Facility type</label>
                        <select name="facility_type" id="facility_type" class="admin-input mt-1">
                            <option value="">Any type</option>
                            @foreach ($facilityTypes as $type)
                                <option value="{{ $type->slug }}" @selected(request('facility_type') === $type->slug)>{{ $type->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="active" class="admin-label">Pricing setting</label>
                        <select name="active" id="active" class="admin-input mt-1">
                            <option value="">Enabled and disabled</option>
                            <option value="1" @selected(request('active') === '1')>Enabled only</option>
                            <option value="0" @selected(request('active') === '0')>Disabled only</option>
                        </select>
                    </div>
                </div>
            </x-slot:more>
        </x-admin.filter-form>

        <x-admin.live-filter-results>
            @include('admin.rates.partials.results')
        </x-admin.live-filter-results>
    </x-admin.live-filter>
</x-admin-layout>
