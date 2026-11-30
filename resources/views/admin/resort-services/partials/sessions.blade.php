<x-admin.panel title="Swimming sessions">
    <div class="space-y-4">
        <div id="new-session" class="scroll-mt-24">
            @if ($editor === 'new-session')
                <x-admin.resort-service-form :section="$section" record="new-session" label="Add a session">
                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-3">
                        <div>
                            <label for="new_session_name" class="admin-label">Session name</label>
                            <input id="new_session_name" name="new_session[name]" value="{{ old('new_session.name') }}" placeholder="Evening Swim" class="admin-input mt-1" @error('new_session.name') aria-invalid="true" aria-describedby="new_session_name-error" @enderror>
                            <x-input-error id="new_session_name-error" class="mt-1" :messages="$errors->get('new_session.name')" />
                        </div>
                        <div>
                            <label for="new_session_starts" class="admin-label">Starts</label>
                            <input id="new_session_starts" name="new_session[starts_at]" value="{{ old('new_session.starts_at') }}" type="time" class="admin-input mt-1" @error('new_session.starts_at') aria-invalid="true" aria-describedby="new_session_starts-error" @enderror>
                            <x-input-error id="new_session_starts-error" class="mt-1" :messages="$errors->get('new_session.starts_at')" />
                        </div>
                        <div>
                            <label for="new_session_ends" class="admin-label">Ends</label>
                            <input id="new_session_ends" name="new_session[ends_at]" value="{{ old('new_session.ends_at') }}" type="time" class="admin-input mt-1" @error('new_session.ends_at') aria-invalid="true" aria-describedby="new_session_ends-error" @enderror>
                            <x-input-error id="new_session_ends-error" class="mt-1" :messages="$errors->get('new_session.ends_at')" />
                        </div>
                        <div>
                            <label for="new_session_adult" class="admin-label">Adult entrance (₱)</label>
                            <input id="new_session_adult" name="new_session[adult_entrance_fee]" value="{{ old('new_session.adult_entrance_fee') }}" type="number" min="0" step="0.01" class="admin-input mt-1" @error('new_session.adult_entrance_fee') aria-invalid="true" aria-describedby="new_session_adult-error" @enderror>
                            <x-input-error id="new_session_adult-error" class="mt-1" :messages="$errors->get('new_session.adult_entrance_fee')" />
                        </div>
                        <div>
                            <label for="new_session_child" class="admin-label">Child entrance (₱)</label>
                            <input id="new_session_child" name="new_session[child_entrance_fee]" value="{{ old('new_session.child_entrance_fee') }}" type="number" min="0" step="0.01" class="admin-input mt-1" @error('new_session.child_entrance_fee') aria-invalid="true" aria-describedby="new_session_child-error" @enderror>
                            <x-input-error id="new_session_child-error" class="mt-1" :messages="$errors->get('new_session.child_entrance_fee')" />
                        </div>
                        <div>
                            <label for="new_session_cottage" class="admin-label">Cottage fee (₱)</label>
                            <input id="new_session_cottage" name="new_session[cottage_fee]" type="number" min="0" step="0.01" value="{{ old('new_session.cottage_fee') }}" placeholder="500" class="admin-input mt-1" @error('new_session.cottage_fee') aria-invalid="true" aria-describedby="new_session_cottage-error" @enderror>
                            <x-input-error id="new_session_cottage-error" class="mt-1" :messages="$errors->get('new_session.cottage_fee')" />
                        </div>
                    </div>
                    <p class="admin-help">Leave the section blank to skip adding a session. A blank adult fee defaults to ₱0 and a blank cottage fee defaults to ₱500.</p>
                </x-admin.resort-service-form>
            @else
                <x-admin.button variant="secondary" size="sm" :href="route('admin.resort-services.edit', ['section' => $section, 'editor' => 'new-session']).'#new-session'">Add a session</x-admin.button>
                @if (session('resort_service_saved') === 'new-session')
                    <p role="status" class="mt-2 text-sm font-medium text-text">Added.</p>
                @endif
            @endif
        </div>

        <ul class="divide-y divide-border border-y border-border">
            @forelse ($sessions as $session)
                @php($record = 'session-'.$session->id)
                <x-admin.resort-service-record :section="$section" :record="$record" :title="$session->name">
                    <p class="mt-1 text-sm tabular-nums text-text-muted">
                        {{ \Carbon\Carbon::parse($session->starts_at)->format('g:i A') }}–{{ \Carbon\Carbon::parse($session->ends_at)->format('g:i A') }} · {{ $session->is_active ? 'Active' : 'Inactive' }}
                    </p>
                    <p class="mt-1 flex flex-wrap gap-x-4 gap-y-1 text-sm text-text-muted">
                        <span>Adult <x-amount :value="$session->adult_entrance_fee" /></span>
                        @if ($session->children_allowed && $session->child_entrance_fee !== null)
                            <span>Child <x-amount :value="$session->child_entrance_fee" /></span>
                        @elseif (! $session->children_allowed)
                            <span>Adults only</span>
                        @endif
                        <span>Cottage <x-amount :value="$session->cottage_fee" /></span>
                    </p>
                    @if ($editor === $record)
                        <x-slot:form>
                            <x-admin.resort-service-form :section="$section" :record="$record" label="Edit record">
                                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-4">
                                    <div>
                                        <label for="session-name-{{ $session->id }}" class="admin-label">Name <span class="text-danger" aria-hidden="true">*</span></label>
                                        <input id="session-name-{{ $session->id }}" name="sessions[{{ $session->id }}][name]" value="{{ old("sessions.{$session->id}.name", $session->name) }}" required aria-required="true" class="admin-input mt-1" @error("sessions.{$session->id}.name") aria-invalid="true" aria-describedby="session-name-{{ $session->id }}-error" @enderror>
                                        <x-input-error id="session-name-{{ $session->id }}-error" class="mt-1" :messages='$errors->get("sessions.{$session->id}.name")' />
                                    </div>

                                    <div>
                                        <label for="session-starts-{{ $session->id }}" class="admin-label">Starts <span class="text-danger" aria-hidden="true">*</span></label>
                                        <input id="session-starts-{{ $session->id }}" name="sessions[{{ $session->id }}][starts_at]" type="time" value="{{ old("sessions.{$session->id}.starts_at", substr($session->starts_at, 0, 5)) }}" required aria-required="true" class="admin-input mt-1" @error("sessions.{$session->id}.starts_at") aria-invalid="true" aria-describedby="session-starts-{{ $session->id }}-error" @enderror>
                                        <x-input-error id="session-starts-{{ $session->id }}-error" class="mt-1" :messages='$errors->get("sessions.{$session->id}.starts_at")' />
                                    </div>

                                    <div>
                                        <label for="session-ends-{{ $session->id }}" class="admin-label">Ends <span class="text-danger" aria-hidden="true">*</span></label>
                                        <input id="session-ends-{{ $session->id }}" name="sessions[{{ $session->id }}][ends_at]" type="time" value="{{ old("sessions.{$session->id}.ends_at", substr($session->ends_at, 0, 5)) }}" required aria-required="true" class="admin-input mt-1" @error("sessions.{$session->id}.ends_at") aria-invalid="true" aria-describedby="session-ends-{{ $session->id }}-error" @enderror>
                                        <x-input-error id="session-ends-{{ $session->id }}-error" class="mt-1" :messages='$errors->get("sessions.{$session->id}.ends_at")' />
                                    </div>

                                    <div>
                                        <label for="session-adult-{{ $session->id }}" class="admin-label">Adult entrance (₱) <span class="text-danger" aria-hidden="true">*</span></label>
                                        <input id="session-adult-{{ $session->id }}" name="sessions[{{ $session->id }}][adult_entrance_fee]" type="number" min="0" step="0.01" value="{{ old("sessions.{$session->id}.adult_entrance_fee", $session->adult_entrance_fee) }}" required aria-required="true" class="admin-input mt-1" @error("sessions.{$session->id}.adult_entrance_fee") aria-invalid="true" aria-describedby="session-adult-{{ $session->id }}-error" @enderror>
                                        <x-input-error id="session-adult-{{ $session->id }}-error" class="mt-1" :messages='$errors->get("sessions.{$session->id}.adult_entrance_fee")' />
                                    </div>

                                    <div>
                                        <label for="session-cottage-{{ $session->id }}" class="admin-label">Cottage fee (₱) <span class="text-danger" aria-hidden="true">*</span></label>
                                        <input id="session-cottage-{{ $session->id }}" name="sessions[{{ $session->id }}][cottage_fee]" type="number" min="0" step="0.01" value="{{ old("sessions.{$session->id}.cottage_fee", $session->cottage_fee) }}" required aria-required="true" class="admin-input mt-1" @error("sessions.{$session->id}.cottage_fee") aria-invalid="true" aria-describedby="session-cottage-{{ $session->id }}-error" @enderror>
                                        <x-input-error id="session-cottage-{{ $session->id }}-error" class="mt-1" :messages='$errors->get("sessions.{$session->id}.cottage_fee")' />
                                        <p class="admin-help">This is what a guest pays to book a cottage for the session.</p>
                                    </div>

                                    <div class="flex flex-wrap items-center gap-5 sm:col-span-2 lg:col-span-4">

                                        <div class="flex items-center gap-2">
                                            <input type="hidden" name="sessions[{{ $session->id }}][is_active]" value="0">
                                            <input type="checkbox" id="session-active-{{ $session->id }}" name="sessions[{{ $session->id }}][is_active]" value="1" @checked(old("sessions.{$session->id}.is_active", $session->is_active))
                                                   class="h-4 w-4 rounded border-border text-primary focus:ring-primary" @error("sessions.{$session->id}.is_active") aria-invalid="true" aria-describedby="session-active-{{ $session->id }}-error" @enderror>
                                            <x-input-error id="session-active-{{ $session->id }}-error" class="mt-1" :messages='$errors->get("sessions.{$session->id}.is_active")' />
                                            <label for="session-active-{{ $session->id }}" class="text-sm text-text">Active</label>
                                        </div>
                                    </div>
                                </div>

                                <details class="rounded-lg border border-border px-3" @invalid.capture="$el.open = true"
                                         @if ($errors->hasAny(["sessions.{$session->id}.sort_order", "sessions.{$session->id}.child_entrance_fee", "sessions.{$session->id}.child_qualifier", "sessions.{$session->id}.children_allowed"])) open @endif>
                                    <summary class="min-h-11 cursor-pointer py-3 text-sm font-semibold text-text">More settings</summary>
                                    <div class="grid gap-3 pb-3 sm:grid-cols-2">
                                        <div>
                                            <label for="session-order-{{ $session->id }}" class="admin-label">Order <span class="text-danger" aria-hidden="true">*</span></label>
                                            <input id="session-order-{{ $session->id }}" name="sessions[{{ $session->id }}][sort_order]" type="number" min="0" value="{{ old("sessions.{$session->id}.sort_order", $session->sort_order) }}" required aria-required="true" class="admin-input mt-1" @error("sessions.{$session->id}.sort_order") aria-invalid="true" aria-describedby="session-order-{{ $session->id }}-error" @enderror>
                                            <x-input-error id="session-order-{{ $session->id }}-error" class="mt-1" :messages='$errors->get("sessions.{$session->id}.sort_order")' />
                                        </div>

                                        <div>
                                            <label for="session-child-{{ $session->id }}" class="admin-label">Child entrance (₱)</label>
                                            <input id="session-child-{{ $session->id }}" name="sessions[{{ $session->id }}][child_entrance_fee]" type="number" min="0" step="0.01" value="{{ old("sessions.{$session->id}.child_entrance_fee", $session->child_entrance_fee) }}" class="admin-input mt-1" @error("sessions.{$session->id}.child_entrance_fee") aria-invalid="true" aria-describedby="session-child-{{ $session->id }}-error" @enderror>
                                            <x-input-error id="session-child-{{ $session->id }}-error" class="mt-1" :messages='$errors->get("sessions.{$session->id}.child_entrance_fee")' />
                                        </div>

                                        <div>
                                            <label for="session-qualifier-{{ $session->id }}" class="admin-label">Child qualifier</label>
                                            <input id="session-qualifier-{{ $session->id }}" name="sessions[{{ $session->id }}][child_qualifier]" value="{{ old("sessions.{$session->id}.child_qualifier", $session->child_qualifier) }}" class="admin-input mt-1" @error("sessions.{$session->id}.child_qualifier") aria-invalid="true" aria-describedby="session-qualifier-{{ $session->id }}-error" @enderror>
                                            <x-input-error id="session-qualifier-{{ $session->id }}-error" class="mt-1" :messages='$errors->get("sessions.{$session->id}.child_qualifier")' />
                                            <p class="admin-help">Who counts as a child, e.g. “4 feet and below”.</p>
                                        </div>

                                        <div class="flex items-center gap-2">
                                            <input type="hidden" name="sessions[{{ $session->id }}][children_allowed]" value="0">
                                            <input type="checkbox" id="session-children-{{ $session->id }}" name="sessions[{{ $session->id }}][children_allowed]" value="1" @checked(old("sessions.{$session->id}.children_allowed", $session->children_allowed))
                                                   class="h-4 w-4 rounded border-border text-primary focus:ring-primary" @error("sessions.{$session->id}.children_allowed") aria-invalid="true" aria-describedby="session-children-{{ $session->id }}-error" @enderror>
                                            <x-input-error id="session-children-{{ $session->id }}-error" class="mt-1" :messages='$errors->get("sessions.{$session->id}.children_allowed")' />
                                            <label for="session-children-{{ $session->id }}" class="text-sm text-text">Children may swim</label>
                                        </div>
                                    </div>
                                </details>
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
