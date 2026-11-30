<x-admin.panel title="Café information">
    <div class="space-y-4">
        <ul class="divide-y divide-border border-y border-border">
            @php($record = 'cafe')
            <x-admin.resort-service-record :section="$section" :record="$record" title="Café details">
                <p class="mt-1 break-words text-sm text-text-muted">{{ $settings['cafe_hours'] ?? 'Hours not set' }} · Viber {{ $settings['cafe_viber'] ?? 'not set' }} · {{ $settings['cafe_service_charge'] ?? 3 }}% service charge</p>
                @if ($editor === $record)
                    <x-slot:form>
                        <x-admin.resort-service-form :section="$section" :record="$record" label="Edit record">
                            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                                <div>
                                    <label for="cafe_hours" class="admin-label">Opening hours <span class="text-danger" aria-hidden="true">*</span></label>
                                    <input id="cafe_hours" name="settings[cafe_hours]" value="{{ old('settings.cafe_hours', $settings['cafe_hours'] ?? '') }}" required aria-required="true"
                                           class="admin-input mt-1" @error('settings.cafe_hours') aria-invalid="true" aria-describedby="cafe_hours-error" @enderror>
                                    <x-input-error id="cafe_hours-error" class="mt-1" :messages="$errors->get('settings.cafe_hours')" />
                                </div>

                                <div>
                                    <label for="cafe_viber" class="admin-label">Viber number <span class="text-danger" aria-hidden="true">*</span></label>
                                    <input id="cafe_viber" name="settings[cafe_viber]" value="{{ old('settings.cafe_viber', $settings['cafe_viber'] ?? '') }}" required aria-required="true"
                                           type="tel" class="admin-input mt-1" @error('settings.cafe_viber') aria-invalid="true" aria-describedby="cafe_viber-error" @enderror>
                                    <x-input-error id="cafe_viber-error" class="mt-1" :messages="$errors->get('settings.cafe_viber')" />
                                </div>

                                <div>
                                    <label for="cafe_service_charge" class="admin-label">Service charge (%) <span class="text-danger" aria-hidden="true">*</span></label>
                                    <input id="cafe_service_charge" name="settings[cafe_service_charge]" type="number" step="0.01" min="0" max="100"
                                           value="{{ old('settings.cafe_service_charge', $settings['cafe_service_charge'] ?? 3) }}" required aria-required="true"
                                           class="admin-input mt-1" @error('settings.cafe_service_charge') aria-invalid="true" aria-describedby="cafe_service_charge-error" @enderror>
                                    <x-input-error id="cafe_service_charge-error" class="mt-1" :messages="$errors->get('settings.cafe_service_charge')" />
                                    <p class="admin-help">Displayed with the menu prices on the public resort page.</p>
                                </div>

                                <div class="sm:col-span-2">
                                    <label for="cafe_outside_food_notice" class="admin-label">Outside-food notice <span class="text-danger" aria-hidden="true">*</span></label>
                                    <textarea id="cafe_outside_food_notice" name="settings[cafe_outside_food_notice]" rows="2" required aria-required="true"
                                              class="admin-input mt-1" @error('settings.cafe_outside_food_notice') aria-invalid="true" aria-describedby="cafe_outside_food_notice-error" @enderror>{{ old('settings.cafe_outside_food_notice', $settings['cafe_outside_food_notice'] ?? '') }}</textarea>
                                    <x-input-error id="cafe_outside_food_notice-error" class="mt-1" :messages="$errors->get('settings.cafe_outside_food_notice')" />
                                    <p class="admin-help">Shown to guests on the public page. Keep it identical to the rule staff enforce at the door.</p>
                                </div>
                            </div>
                        </x-admin.resort-service-form>
                    </x-slot:form>
                @endif
            </x-admin.resort-service-record>
        </ul>
    </div>
</x-admin.panel>
