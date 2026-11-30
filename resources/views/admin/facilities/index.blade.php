<x-admin-layout>
    <x-slot name="header">Facilities</x-slot>

    @php
        $hasFacilityFilters = request()->anyFilled(['search', 'type', 'status', 'listing', 'active']);
        $listing = request('listing', request('active'));
    @endphp

    <x-admin.page-header
        title="Facilities"
    >
        <x-slot:actions>
            <x-admin.button :href="route('admin.facilities.create')">Add a facility</x-admin.button>
        </x-slot:actions>
    </x-admin.page-header>

    <x-admin.live-filter :action="route('admin.facilities.index')">
        <x-admin.filter-form
            :action="route('admin.facilities.index')"
            :active="$hasFacilityFilters"
            label="Search facilities"
        >
            <label for="search" class="admin-label">Find a facility</label>
            <p id="facility-search-help" class="admin-help mb-2">Search by name, slug, or type.</p>

            <div class="flex flex-col gap-3 sm:flex-row">
                <input
                    type="search"
                    name="search"
                    id="search"
                    value="{{ request('search') }}"
                    placeholder="Deluxe Room, diamond-hall"
                    autocomplete="off"
                    enterkeyhint="search"
                    aria-describedby="facility-search-help"
                    class="admin-input sm:flex-1"
                >

                <div class="sm:w-52">
                    <label for="status" class="sr-only">Status</label>
                    <select name="status" id="status" class="admin-input">
                        <option value="">Any operational status</option>
                        @foreach (\App\Enums\FacilityStatus::cases() as $status)
                            <option value="{{ $status->value }}" @selected(request('status') === $status->value)>{{ $status->label() }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <x-slot:more>
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label for="type" class="admin-label">Space type</label>
                        <select name="type" id="type" class="admin-input mt-1">
                            <option value="">Any type</option>
                            @foreach ($facilityTypes as $type)
                                <option value="{{ $type->slug }}" @selected(request('type') === $type->slug)>{{ $type->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="listing" class="admin-label">Public listing</label>
                        <select name="listing" id="listing" class="admin-input mt-1">
                            <option value="">Listed and hidden</option>
                            <option value="1" @selected($listing === '1')>Listed on the public site</option>
                            <option value="0" @selected($listing === '0')>Hidden from the public site</option>
                        </select>
                    </div>
                </div>
            </x-slot:more>
        </x-admin.filter-form>

        <x-admin.live-filter-results>
            @include('admin.facilities.partials.results')
        </x-admin.live-filter-results>
    </x-admin.live-filter>
</x-admin-layout>
