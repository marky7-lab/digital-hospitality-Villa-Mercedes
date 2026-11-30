<x-admin.panel title="Public listing">
    <div class="flex items-start gap-3">
        <input type="hidden" name="is_listed" value="0">
        <input type="checkbox" id="is_listed" name="is_listed" value="1"
               @checked(old('is_listed', $facility->is_listed ?? true))
               aria-describedby="facility-listing-help" @error('is_listed') aria-invalid="true" @enderror
               class="mt-1 h-4 w-4 rounded border-border text-primary focus:ring-primary">
        <div>
            <label for="is_listed" class="admin-label">Offer this facility as a standalone listing</label>
            <p id="facility-listing-help" class="admin-help">Leave this off for spaces used only as package inventory. Existing reservations are kept.</p>
            @if (isset($facility) && ! $facility->is_active)
                <p class="admin-help">This facility is inactive and will remain hidden.</p>
            @endif
            <x-input-error class="mt-1" :messages="$errors->get('is_listed')" />
        </div>
    </div>
</x-admin.panel>
