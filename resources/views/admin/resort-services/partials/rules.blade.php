<x-admin.panel title="Pool rules">
    <div class="space-y-4">
        <div id="new-rule" class="scroll-mt-24">
            @if ($editor === 'new-rule')
                <x-admin.resort-service-form :section="$section" record="new-rule" label="Add a rule">
                    <div>
                    <label for="new_rule_text" class="admin-label">Rule</label>
                    <textarea id="new_rule_text" name="new_rule[text]" rows="2" placeholder="e.g. No diving in the shallow end."
                              class="admin-input mt-1 border-dashed" @error('new_rule.text') aria-invalid="true" aria-describedby="new_rule_text-error" @enderror>{{ old('new_rule.text') }}</textarea>
                    <x-input-error id="new_rule_text-error" class="mt-1" :messages="$errors->get('new_rule.text')" />
                </div>
                </x-admin.resort-service-form>
            @else
                <x-admin.button variant="secondary" size="sm" :href="route('admin.resort-services.edit', ['section' => $section, 'editor' => 'new-rule']).'#new-rule'">Add a rule</x-admin.button>
                @if (session('resort_service_saved') === 'new-rule')
                    <p role="status" class="mt-2 text-sm font-medium text-text">Added.</p>
                @endif
            @endif
        </div>

        <ul class="divide-y divide-border border-y border-border">
            @forelse ($rules as $rule)
                @php($record = 'rule-'.$rule->id)
                <x-admin.resort-service-record :section="$section" :record="$record" :title="$rule->text">
                    <p class="mt-1 break-words text-sm text-text-muted">{{ ! $rule->is_active ? 'Inactive' : ($rule->is_public ? 'Public' : 'Staff only') }}</p>
                    @if ($editor === $record)
                        <x-slot:form>
                            <x-admin.resort-service-form :section="$section" :record="$record" label="Edit record">
                                <div class="grid grid-cols-1 gap-3 sm:grid-cols-[1fr_7rem]">
                                    <div>
                                        <label for="rule-text-{{ $rule->id }}" class="admin-label">Rule <span class="text-danger" aria-hidden="true">*</span></label>
                                        <textarea id="rule-text-{{ $rule->id }}" name="rules[{{ $rule->id }}][text]" rows="2" required aria-required="true"
                                                  class="admin-input mt-1" @error("rules.{$rule->id}.text") aria-invalid="true" aria-describedby="rule-text-{{ $rule->id }}-error" @enderror>{{ old("rules.{$rule->id}.text", $rule->text) }}</textarea>
                                        <x-input-error id="rule-text-{{ $rule->id }}-error" class="mt-1" :messages='$errors->get("rules.{$rule->id}.text")' />
                                    </div>

                                    <div>
                                        <label for="rule-order-{{ $rule->id }}" class="admin-label">Order</label>
                                        <input id="rule-order-{{ $rule->id }}" name="rules[{{ $rule->id }}][sort_order]" type="number" min="0" value="{{ old("rules.{$rule->id}.sort_order", $rule->sort_order) }}" class="admin-input mt-1" @error("rules.{$rule->id}.sort_order") aria-invalid="true" aria-describedby="rule-order-{{ $rule->id }}-error" @enderror>
                                        <x-input-error id="rule-order-{{ $rule->id }}-error" class="mt-1" :messages='$errors->get("rules.{$rule->id}.sort_order")' />
                                    </div>

                                    <div class="flex flex-wrap items-center gap-5 sm:col-span-2">
                                        <div class="flex items-center gap-2">
                                            <input type="hidden" name="rules[{{ $rule->id }}][is_active]" value="0">
                                            <input type="checkbox" id="rule-active-{{ $rule->id }}" name="rules[{{ $rule->id }}][is_active]" value="1" @checked(old("rules.{$rule->id}.is_active", $rule->is_active))
                                                   class="h-4 w-4 rounded border-border text-primary focus:ring-primary" @error("rules.{$rule->id}.is_active") aria-invalid="true" aria-describedby="rule-active-{{ $rule->id }}-error" @enderror>
                                            <x-input-error id="rule-active-{{ $rule->id }}-error" class="mt-1" :messages='$errors->get("rules.{$rule->id}.is_active")' />
                                            <label for="rule-active-{{ $rule->id }}" class="text-sm text-text">Active</label>
                                        </div>

                                        <div class="flex items-center gap-2">
                                            <input type="hidden" name="rules[{{ $rule->id }}][is_public]" value="0">
                                            <input type="checkbox" id="rule-public-{{ $rule->id }}" name="rules[{{ $rule->id }}][is_public]" value="1" @checked(old("rules.{$rule->id}.is_public", $rule->is_public))
                                                   class="h-4 w-4 rounded border-border text-primary focus:ring-primary" @error("rules.{$rule->id}.is_public") aria-invalid="true" aria-describedby="rule-public-{{ $rule->id }}-error" @enderror>
                                            <x-input-error id="rule-public-{{ $rule->id }}-error" class="mt-1" :messages='$errors->get("rules.{$rule->id}.is_public")' />
                                            <label for="rule-public-{{ $rule->id }}" class="text-sm text-text">Public</label>
                                        </div>
                                    </div>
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
