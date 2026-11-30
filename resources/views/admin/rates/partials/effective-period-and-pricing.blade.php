<x-admin.panel
    title="Effective period"
    description="Required for seasonal rates. Both dates are included, based on the guest’s check-in date."
    x-show="type === '{{ \App\Enums\RateType::Seasonal->value }}'"
>
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
        <div>
            <label for="effective_from" class="admin-label">Effective from</label>
            <x-date-picker>
                <input type="date" id="effective_from" name="effective_from" value="{{ old('effective_from', $rate?->effective_from?->format('Y-m-d')) }}"
                       :required="type === 'seasonal'" :disabled="type !== 'seasonal'"
                       @error('effective_from') aria-invalid="true" @enderror class="admin-input mt-1">
            </x-date-picker>
            <x-input-error class="mt-1" :messages="$errors->get('effective_from')" />
        </div>

        <div>
            <label for="effective_until" class="admin-label">Effective until</label>
            <x-date-picker>
                <input type="date" id="effective_until" name="effective_until" value="{{ old('effective_until', $rate?->effective_until?->format('Y-m-d')) }}"
                       :required="type === 'seasonal'" :disabled="type !== 'seasonal'"
                       @error('effective_until') aria-invalid="true" @enderror class="admin-input mt-1">
            </x-date-picker>
            <x-input-error class="mt-1" :messages="$errors->get('effective_until')" />
        </div>
    </div>

    <div class="mt-4">
        <x-admin.notice variant="warning" title="Only one enabled seasonal rate per date" :dismissible="false">
            To save an overlapping rate as a draft, leave it disabled. Change the dates or disable the other rate before enabling it.
        </x-admin.notice>
    </div>
</x-admin.panel>

<x-admin.panel title="Pricing" description="Inactive rates stay on file and are ignored when a booking is priced.">
    <div class="flex items-start gap-3">
        <input type="hidden" name="is_active" value="0">
        <input type="checkbox" id="is_active" name="is_active" value="1" @checked(old('is_active', $rate?->is_active ?? true))
               class="mt-0.5 h-4 w-4 rounded border-border text-primary focus:ring-primary">
        <div>
            <label for="is_active" class="admin-label">Enable this rate for pricing</label>
            <p class="admin-help">Existing reservations keep the price they were booked at either way.</p>
        </div>
    </div>
</x-admin.panel>
