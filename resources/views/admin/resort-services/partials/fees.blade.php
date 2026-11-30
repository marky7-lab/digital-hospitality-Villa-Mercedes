<x-admin.panel title="Corkage and fees">
    <div class="space-y-4">
        <div id="new-fee" class="scroll-mt-24">
            @if ($editor === 'new-fee')
                <x-admin.resort-service-form :section="$section" record="new-fee" label="Add a fee">
                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                        <div>
                            <label for="new_fee_name" class="admin-label">Fee name</label>
                            <input id="new_fee_name" name="new_fee[name]" value="{{ old('new_fee.name') }}" placeholder="Corkage per bottle" class="admin-input mt-1" @error('new_fee.name') aria-invalid="true" aria-describedby="new_fee_name-error" @enderror>
                            <x-input-error id="new_fee_name-error" class="mt-1" :messages="$errors->get('new_fee.name')" />
                        </div>
                        <div>
                            <label for="new_fee_amount" class="admin-label">Amount (₱)</label>
                            <input id="new_fee_amount" name="new_fee[amount]" value="{{ old('new_fee.amount') }}" type="number" min="0" step="0.01" class="admin-input mt-1" @error('new_fee.amount') aria-invalid="true" aria-describedby="new_fee_amount-error" @enderror>
                            <x-input-error id="new_fee_amount-error" class="mt-1" :messages="$errors->get('new_fee.amount')" />
                        </div>
                    </div>
                </x-admin.resort-service-form>
            @else
                <x-admin.button variant="secondary" size="sm" :href="route('admin.resort-services.edit', ['section' => $section, 'editor' => 'new-fee']).'#new-fee'">Add a fee</x-admin.button>
                @if (session('resort_service_saved') === 'new-fee')
                    <p role="status" class="mt-2 text-sm font-medium text-text">Added.</p>
                @endif
            @endif
        </div>

        <ul class="divide-y divide-border border-y border-border">
            @forelse ($fees as $fee)
                @php($record = 'fee-'.$fee->id)
                <x-admin.resort-service-record :section="$section" :record="$record" :title="$fee->name">
                    <p class="mt-1 break-words text-sm text-text-muted"><x-amount :value="$fee->amount" /> {{ $fee->unit }} · {{ $fee->is_active ? 'Active' : 'Inactive' }}</p>
                    @if ($editor === $record)
                        <x-slot:form>
                            <x-admin.resort-service-form :section="$section" :record="$record" label="Edit record">
                                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-4">
                                    <div>
                                        <label for="fee-name-{{ $fee->id }}" class="admin-label">Name <span class="text-danger" aria-hidden="true">*</span></label>
                                        <input id="fee-name-{{ $fee->id }}" name="fees[{{ $fee->id }}][name]" value="{{ old("fees.{$fee->id}.name", $fee->name) }}" required aria-required="true" class="admin-input mt-1" @error("fees.{$fee->id}.name") aria-invalid="true" aria-describedby="fee-name-{{ $fee->id }}-error" @enderror>
                                        <x-input-error id="fee-name-{{ $fee->id }}-error" class="mt-1" :messages='$errors->get("fees.{$fee->id}.name")' />
                                    </div>
                                    <div>
                                        <label for="fee-amount-{{ $fee->id }}" class="admin-label">Amount (₱) <span class="text-danger" aria-hidden="true">*</span></label>
                                        <input id="fee-amount-{{ $fee->id }}" name="fees[{{ $fee->id }}][amount]" type="number" min="0" step="0.01" value="{{ old("fees.{$fee->id}.amount", $fee->amount) }}" required aria-required="true" class="admin-input mt-1" @error("fees.{$fee->id}.amount") aria-invalid="true" aria-describedby="fee-amount-{{ $fee->id }}-error" @enderror>
                                        <x-input-error id="fee-amount-{{ $fee->id }}-error" class="mt-1" :messages='$errors->get("fees.{$fee->id}.amount")' />
                                    </div>
                                    <div>
                                        <label for="fee-unit-{{ $fee->id }}" class="admin-label">Unit</label>
                                        <input id="fee-unit-{{ $fee->id }}" name="fees[{{ $fee->id }}][unit]" value="{{ old("fees.{$fee->id}.unit", $fee->unit) }}" class="admin-input mt-1" @error("fees.{$fee->id}.unit") aria-invalid="true" aria-describedby="fee-unit-{{ $fee->id }}-error" @enderror>
                                        <x-input-error id="fee-unit-{{ $fee->id }}-error" class="mt-1" :messages='$errors->get("fees.{$fee->id}.unit")' />
                                    </div>
                                    <div>
                                        <label for="fee-description-{{ $fee->id }}" class="admin-label">Description</label>
                                        <input id="fee-description-{{ $fee->id }}" name="fees[{{ $fee->id }}][description]" value="{{ old("fees.{$fee->id}.description", $fee->description) }}" class="admin-input mt-1" @error("fees.{$fee->id}.description") aria-invalid="true" aria-describedby="fee-description-{{ $fee->id }}-error" @enderror>
                                        <x-input-error id="fee-description-{{ $fee->id }}-error" class="mt-1" :messages='$errors->get("fees.{$fee->id}.description")' />
                                    </div>
                                </div>

                                <div class="mt-3 flex items-center gap-2">
                                    <input type="hidden" name="fees[{{ $fee->id }}][sort_order]" value="{{ $fee->sort_order }}">
                                    <input type="hidden" name="fees[{{ $fee->id }}][is_active]" value="0">
                                    <input type="checkbox" id="fee-active-{{ $fee->id }}" name="fees[{{ $fee->id }}][is_active]" value="1" @checked(old("fees.{$fee->id}.is_active", $fee->is_active))
                                           class="h-4 w-4 rounded border-border text-primary focus:ring-primary" @error("fees.{$fee->id}.is_active") aria-invalid="true" aria-describedby="fee-active-{{ $fee->id }}-error" @enderror>
                                    <x-input-error id="fee-active-{{ $fee->id }}-error" class="mt-1" :messages='$errors->get("fees.{$fee->id}.is_active")' />
                                    <label for="fee-active-{{ $fee->id }}" class="text-sm text-text">Active</label>
                                </div>
                            </x-admin.resort-service-form>
                        </x-slot:form>
                    @endif
                </x-admin.resort-service-record>
            @empty
                <li class="px-3 py-4 text-sm text-text-muted">No records yet.</li>
            @endforelse
        </ul>
    </div>
</x-admin.panel>
