<x-admin.panel title="Pools">
    <div class="space-y-4">
        <div id="new-pool" class="scroll-mt-24">
            @if ($editor === 'new-pool')
                <x-admin.resort-service-form :section="$section" record="new-pool" label="Add a pool">
                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                        <div>
                            <label for="new_pool_name" class="admin-label">Pool name</label>
                            <input id="new_pool_name" name="new_pool[name]" value="{{ old('new_pool.name') }}" placeholder="Kiddie Pool" class="admin-input mt-1" @error('new_pool.name') aria-invalid="true" aria-describedby="new_pool_name-error" @enderror>
                            <x-input-error id="new_pool_name-error" class="mt-1" :messages="$errors->get('new_pool.name')" />
                        </div>
                        <div>
                            <label for="new_pool_description" class="admin-label">Description</label>
                            <input id="new_pool_description" name="new_pool[description]" value="{{ old('new_pool.description') }}" placeholder="Shallow pool for young children" class="admin-input mt-1" @error('new_pool.description') aria-invalid="true" aria-describedby="new_pool_description-error" @enderror>
                            <x-input-error id="new_pool_description-error" class="mt-1" :messages="$errors->get('new_pool.description')" />
                        </div>
                    </div>
                    <p class="admin-help">Leave blank to add nothing. A new pool starts active.</p>
                </x-admin.resort-service-form>
            @else
                <x-admin.button variant="secondary" size="sm" :href="route('admin.resort-services.edit', ['section' => $section, 'editor' => 'new-pool']).'#new-pool'">Add a pool</x-admin.button>
                @if (session('resort_service_saved') === 'new-pool')
                    <p role="status" class="mt-2 text-sm font-medium text-text">Added.</p>
                @endif
            @endif
        </div>

        <ul class="divide-y divide-border border-y border-border">
            @forelse ($pools as $pool)
                @php($record = 'pool-'.$pool->id)
                <x-admin.resort-service-record :section="$section" :record="$record" :title="$pool->name">
                    <p class="mt-1 break-words text-sm text-text-muted">{{ ! $pool->is_active ? 'Inactive' : ($pool->is_package_only ? 'Package only' : 'Public pool') }}</p>
                    @if ($editor === $record)
                        <x-slot:form>
                            <x-admin.resort-service-form :section="$section" :record="$record" label="Edit record" :upload="true">
                                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                                    <div>
                                        <label for="pool-name-{{ $pool->id }}" class="admin-label">Name <span class="text-danger" aria-hidden="true">*</span></label>
                                        <input id="pool-name-{{ $pool->id }}" name="pools[{{ $pool->id }}][name]" value="{{ old("pools.{$pool->id}.name", $pool->name) }}" required aria-required="true"
                                               class="admin-input mt-1" @error("pools.{$pool->id}.name") aria-invalid="true" aria-describedby="pool-name-{{ $pool->id }}-error" @enderror>
                                        <x-input-error id="pool-name-{{ $pool->id }}-error" class="mt-1" :messages='$errors->get("pools.{$pool->id}.name")' />
                                    </div>

                                    <div>
                                        <label for="pool-order-{{ $pool->id }}" class="admin-label">Display order <span class="text-danger" aria-hidden="true">*</span></label>
                                        <input id="pool-order-{{ $pool->id }}" name="pools[{{ $pool->id }}][sort_order]" type="number" min="0" value="{{ old("pools.{$pool->id}.sort_order", $pool->sort_order) }}" required aria-required="true"
                                               class="admin-input mt-1" @error("pools.{$pool->id}.sort_order") aria-invalid="true" aria-describedby="pool-order-{{ $pool->id }}-error" @enderror>
                                        <x-input-error id="pool-order-{{ $pool->id }}-error" class="mt-1" :messages='$errors->get("pools.{$pool->id}.sort_order")' />
                                    </div>

                                    <div class="sm:col-span-2">
                                        <label for="pool-description-{{ $pool->id }}" class="admin-label">Description</label>
                                        <textarea id="pool-description-{{ $pool->id }}" name="pools[{{ $pool->id }}][description]" rows="2"
                                                  class="admin-input mt-1" @error("pools.{$pool->id}.description") aria-invalid="true" aria-describedby="pool-description-{{ $pool->id }}-error" @enderror>{{ old("pools.{$pool->id}.description", $pool->description) }}</textarea>
                                        <x-input-error id="pool-description-{{ $pool->id }}-error" class="mt-1" :messages='$errors->get("pools.{$pool->id}.description")' />
                                    </div>

                                    <div class="sm:col-span-2">
                                        <label for="pool-audience-{{ $pool->id }}" class="admin-label">Audience note</label>
                                        <input id="pool-audience-{{ $pool->id }}" name="pools[{{ $pool->id }}][audience_note]" value="{{ old("pools.{$pool->id}.audience_note", $pool->audience_note) }}"
                                               class="admin-input mt-1" @error("pools.{$pool->id}.audience_note") aria-invalid="true" aria-describedby="pool-audience-{{ $pool->id }}-error" @enderror>
                                        <x-input-error id="pool-audience-{{ $pool->id }}-error" class="mt-1" :messages='$errors->get("pools.{$pool->id}.audience_note")' />
                                        <p class="admin-help">For example which guests a pool suits, or a shallow-depth note.</p>
                                    </div>

                                    <div>
                                        <label for="pool-photo-{{ $pool->id }}" class="admin-label">Replace photo</label>
                                        <input id="pool-photo-{{ $pool->id }}" name="pool_images[{{ $pool->id }}]" type="file" accept="image/jpeg,image/png,image/webp"
                                               class="mt-1 block w-full text-sm text-text-muted file:mr-4 file:rounded-lg file:border-0 file:bg-primary-light file:px-4 file:py-2 file:text-sm file:font-semibold file:text-primary hover:file:bg-primary-light/80" @error("pool_images.{$pool->id}") aria-invalid="true" aria-describedby="pool-photo-{{ $pool->id }}-error" @enderror>
                                        <x-input-error id="pool-photo-{{ $pool->id }}-error" class="mt-1" :messages='$errors->get("pool_images.{$pool->id}")' />
                                    </div>

                                    <div class="flex flex-wrap items-center gap-5 sm:items-end">
                                        <div class="flex items-center gap-2">
                                            <input type="hidden" name="pools[{{ $pool->id }}][is_active]" value="0">
                                            <input type="checkbox" id="pool-active-{{ $pool->id }}" name="pools[{{ $pool->id }}][is_active]" value="1" @checked(old("pools.{$pool->id}.is_active", $pool->is_active))
                                                   class="h-4 w-4 rounded border-border text-primary focus:ring-primary" @error("pools.{$pool->id}.is_active") aria-invalid="true" aria-describedby="pool-active-{{ $pool->id }}-error" @enderror>
                                            <x-input-error id="pool-active-{{ $pool->id }}-error" class="mt-1" :messages='$errors->get("pools.{$pool->id}.is_active")' />
                                            <label for="pool-active-{{ $pool->id }}" class="text-sm text-text">Active</label>
                                        </div>

                                        <div class="flex items-center gap-2">
                                            <input type="hidden" name="pools[{{ $pool->id }}][is_package_only]" value="0">
                                            <input type="checkbox" id="pool-package-{{ $pool->id }}" name="pools[{{ $pool->id }}][is_package_only]" value="1" @checked(old("pools.{$pool->id}.is_package_only", $pool->is_package_only))
                                                   class="h-4 w-4 rounded border-border text-primary focus:ring-primary" @error("pools.{$pool->id}.is_package_only") aria-invalid="true" aria-describedby="pool-package-{{ $pool->id }}-error" @enderror>
                                            <x-input-error id="pool-package-{{ $pool->id }}-error" class="mt-1" :messages='$errors->get("pools.{$pool->id}.is_package_only")' />
                                            <label for="pool-package-{{ $pool->id }}" class="text-sm text-text">Package only</label>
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
