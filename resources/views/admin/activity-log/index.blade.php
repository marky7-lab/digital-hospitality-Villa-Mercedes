<x-admin-layout>
    <x-slot name="header">Staff activity</x-slot>

    @php($hasFilters = request()->anyFilled(['search', 'staff_id', 'action_type', 'date_from', 'date_until']))

    <x-admin.page-header title="Staff activity"
                         description="Activity is recorded automatically and cannot be edited or deleted." />

    <x-admin.live-filter :action="route('admin.activity-log.index')">
        <x-admin.filter-form :action="route('admin.activity-log.index')" :active="$hasFilters" label="Filter activity">
            <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
                <div class="sm:col-span-2 xl:col-span-4">
                    <label for="activity_search" class="admin-label">Search activity descriptions</label>
                    <input type="search" name="search" id="activity_search" value="{{ request('search') }}"
                           maxlength="120" placeholder="For example, signed in" class="admin-input mt-1">
                </div>

                <div>
                    <label for="staff_id" class="admin-label">Staff member</label>
                    <select name="staff_id" id="staff_id" class="admin-input mt-1">
                        <option value="">Any staff member</option>
                        @foreach ($staffMembers as $staff)
                            <option value="{{ $staff->id }}" @selected((string) request('staff_id') === (string) $staff->id)>{{ $staff->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="action_type" class="admin-label">Action type</label>
                    <select name="action_type" id="action_type" class="admin-input mt-1">
                        <option value="">Any action</option>
                        @foreach (\App\Enums\ActivityActionType::cases() as $actionType)
                            <option value="{{ $actionType->value }}" @selected(request('action_type') === $actionType->value)>{{ $actionType->label() }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="date_from" class="admin-label">From date</label>
                    <input type="date" name="date_from" id="date_from" value="{{ request('date_from') }}" class="admin-input mt-1">
                </div>
                <div>
                    <label for="date_until" class="admin-label">Through date</label>
                    <input type="date" name="date_until" id="date_until" value="{{ request('date_until') }}" class="admin-input mt-1">
                </div>
            </div>

            <noscript>
                <div class="mt-4 flex flex-wrap gap-2">
                    <x-admin.button type="submit" size="sm">Apply filters</x-admin.button>
                    @if ($hasFilters)
                        <x-admin.button variant="secondary" :href="route('admin.activity-log.index')" size="sm">Clear filters</x-admin.button>
                    @endif
                </div>
            </noscript>
        </x-admin.filter-form>

        <x-admin.live-filter-results>
            @include('admin.activity-log.partials.results')
        </x-admin.live-filter-results>
    </x-admin.live-filter>
</x-admin-layout>
