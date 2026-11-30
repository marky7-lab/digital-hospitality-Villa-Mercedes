@php($itemsByCategory = $items->groupBy('menu_category_id'))

<x-admin.panel title="Menu">
    <div class="space-y-4">
        <div id="new-item" class="scroll-mt-24">
            @if ($editor === 'new-item')
                <x-admin.resort-service-form :section="$section" record="new-item" label="Add a menu item">
                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                        <div>
                            <label for="new_item_category" class="admin-label">Category</label>
                            <select id="new_item_category" name="new_item[menu_category_id]" class="admin-input mt-1" @error('new_item.menu_category_id') aria-invalid="true" aria-describedby="new_item_category-error" @enderror>
                                <option value="">Select a category</option>
                                @foreach ($categories as $category)
                                    <option value="{{ $category->id }}" @selected((string) old('new_item.menu_category_id') === (string) $category->id)>{{ $category->name }}</option>
                                @endforeach
                            </select>
                            <x-input-error id="new_item_category-error" class="mt-1" :messages="$errors->get('new_item.menu_category_id')" />
                        </div>
                        <div>
                            <label for="new_item_name" class="admin-label">Item name</label>
                            <input id="new_item_name" name="new_item[name]" value="{{ old('new_item.name') }}" placeholder="Ensaladang Talong" class="admin-input mt-1" @error('new_item.name') aria-invalid="true" aria-describedby="new_item_name-error" @enderror>
                            <x-input-error id="new_item_name-error" class="mt-1" :messages="$errors->get('new_item.name')" />
                        </div>
                        <div>
                            <label for="new_item_price" class="admin-label">Price (₱)</label>
                            <input id="new_item_price" name="new_item[price]" value="{{ old('new_item.price') }}" type="number" min="0" step="0.01" class="admin-input mt-1" @error('new_item.price') aria-invalid="true" aria-describedby="new_item_price-error" @enderror>
                            <x-input-error id="new_item_price-error" class="mt-1" :messages="$errors->get('new_item.price')" />
                        </div>
                    </div>
                </x-admin.resort-service-form>
            @else
                <x-admin.button variant="secondary" size="sm" :href="route('admin.resort-services.edit', ['section' => $section, 'editor' => 'new-item']).'#new-item'">Add a menu item</x-admin.button>
                @if (session('resort_service_saved') === 'new-item')
                    <p role="status" class="mt-2 text-sm font-medium text-text">Added.</p>
                @endif
            @endif
        </div>
        <details class="rounded-lg border border-border px-3" @if (request('manage') === 'categories' || is_string($editor) && ($editor === 'new-category' || str_starts_with($editor, 'category-')) || str_starts_with((string) session('resort_service_saved'), 'category-') || session('resort_service_saved') === 'new-category') open @endif>
            <summary class="min-h-11 cursor-pointer py-3 text-sm font-semibold text-text">Manage categories</summary>
            <div class="space-y-3 pb-3">
                <div id="new-category" class="scroll-mt-24">
                    @if ($editor === 'new-category')
                        <x-admin.resort-service-form :section="$section" record="new-category" label="Add a category">
                            <div>
                                <label for="new_category_name" class="admin-label">Category name</label>
                                <input id="new_category_name" name="new_category[name]" value="{{ old('new_category.name') }}" placeholder="e.g. Rice meals" class="admin-input mt-1 border-dashed" @error('new_category.name') aria-invalid="true" aria-describedby="new_category_name-error" @enderror>
                                <x-input-error id="new_category_name-error" class="mt-1" :messages="$errors->get('new_category.name')" />
                            </div>
                        </x-admin.resort-service-form>
                    @else
                        <x-admin.button variant="secondary" size="sm" :href="route('admin.resort-services.edit', ['section' => $section, 'editor' => 'new-category']).'#new-category'">Add a category</x-admin.button>
                        @if (session('resort_service_saved') === 'new-category')
                            <p role="status" class="mt-2 text-sm font-medium text-text">Added.</p>
                        @endif
                    @endif
                </div>
                <ul class="divide-y divide-border border-y border-border">
                    @forelse ($categories as $category)
                        @php($record = 'category-'.$category->id)
                        <x-admin.resort-service-record :section="$section" :record="$record" :title="$category->name">
                            <p class="mt-1 break-words text-sm text-text-muted">{{ $category->is_active ? 'Active' : 'Inactive' }}</p>
                            @if ($editor === $record)
                                <x-slot:form>
                                    <x-admin.resort-service-form :section="$section" :record="$record" label="Edit record">
                                        <div class="grid grid-cols-1 gap-3 sm:grid-cols-[1fr_1fr_7rem]">
                                            <div>
                                                <label for="category-name-{{ $category->id }}" class="admin-label">Name <span class="text-danger" aria-hidden="true">*</span></label>
                                                <input id="category-name-{{ $category->id }}" name="categories[{{ $category->id }}][name]" value="{{ old("categories.{$category->id}.name", $category->name) }}" required aria-required="true" class="admin-input mt-1" @error("categories.{$category->id}.name") aria-invalid="true" aria-describedby="category-name-{{ $category->id }}-error" @enderror>
                                                <x-input-error id="category-name-{{ $category->id }}-error" class="mt-1" :messages='$errors->get("categories.{$category->id}.name")' />
                                            </div>
                                            <div>
                                                <label for="category-subtitle-{{ $category->id }}" class="admin-label">Subtitle</label>
                                                <input id="category-subtitle-{{ $category->id }}" name="categories[{{ $category->id }}][subtitle]" value="{{ old("categories.{$category->id}.subtitle", $category->subtitle) }}" class="admin-input mt-1" @error("categories.{$category->id}.subtitle") aria-invalid="true" aria-describedby="category-subtitle-{{ $category->id }}-error" @enderror>
                                                <x-input-error id="category-subtitle-{{ $category->id }}-error" class="mt-1" :messages='$errors->get("categories.{$category->id}.subtitle")' />
                                            </div>
                                            <div>
                                                <label for="category-order-{{ $category->id }}" class="admin-label">Order</label>
                                                <input id="category-order-{{ $category->id }}" name="categories[{{ $category->id }}][sort_order]" type="number" min="0" value="{{ old("categories.{$category->id}.sort_order", $category->sort_order) }}" class="admin-input mt-1" @error("categories.{$category->id}.sort_order") aria-invalid="true" aria-describedby="category-order-{{ $category->id }}-error" @enderror>
                                                <x-input-error id="category-order-{{ $category->id }}-error" class="mt-1" :messages='$errors->get("categories.{$category->id}.sort_order")' />
                                            </div>
                                        </div>

                                        <div class="mt-3 flex items-center gap-2">
                                            <input type="hidden" name="categories[{{ $category->id }}][is_active]" value="0">
                                            <input type="checkbox" id="category-active-{{ $category->id }}" name="categories[{{ $category->id }}][is_active]" value="1" @checked(old("categories.{$category->id}.is_active", $category->is_active))
                                                   class="h-4 w-4 rounded border-border text-primary focus:ring-primary" @error("categories.{$category->id}.is_active") aria-invalid="true" aria-describedby="category-active-{{ $category->id }}-error" @enderror>
                                            <x-input-error id="category-active-{{ $category->id }}-error" class="mt-1" :messages='$errors->get("categories.{$category->id}.is_active")' />
                                            <label for="category-active-{{ $category->id }}" class="text-sm text-text">Active</label>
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
        </details>

        @foreach ($categories as $category)
            @php($categoryItems = $itemsByCategory->get($category->id, collect()))
            <section aria-labelledby="menu-category-{{ $category->id }}">
                <h3 id="menu-category-{{ $category->id }}" class="mb-2 text-sm font-semibold text-text">{{ $category->name }}</h3>
                <ul class="divide-y divide-border border-y border-border">
                    @forelse ($categoryItems as $item)
                        @php($record = 'item-'.$item->id)
                        <x-admin.resort-service-record :section="$section" :record="$record" :title="$item->name">
                            <p class="mt-1 break-words text-sm text-text-muted"><x-amount :value="$item->price" /> · {{ $item->is_available && $category->is_active ? 'Available' : 'Hidden' }}</p>
                            @if ($editor === $record)
                                <x-slot:form>
                                    <x-admin.resort-service-form :section="$section" :record="$record" label="Edit record">
                                        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-4">
                                            <div>
                                                <label for="item-category-{{ $item->id }}" class="admin-label">Category</label>
                                                <select id="item-category-{{ $item->id }}" name="items[{{ $item->id }}][menu_category_id]" class="admin-input mt-1" @error("items.{$item->id}.menu_category_id") aria-invalid="true" aria-describedby="item-category-{{ $item->id }}-error" @enderror>
                                                    @foreach ($categories as $category)
                                                        <option value="{{ $category->id }}" @selected((string) old("items.{$item->id}.menu_category_id", $item->menu_category_id) === (string) $category->id)>{{ $category->name }}</option>
                                                    @endforeach
                                                </select>
                                                <x-input-error id="item-category-{{ $item->id }}-error" class="mt-1" :messages='$errors->get("items.{$item->id}.menu_category_id")' />
                                            </div>
                                            <div>
                                                <label for="item-name-{{ $item->id }}" class="admin-label">Item <span class="text-danger" aria-hidden="true">*</span></label>
                                                <input id="item-name-{{ $item->id }}" name="items[{{ $item->id }}][name]" value="{{ old("items.{$item->id}.name", $item->name) }}" required aria-required="true" class="admin-input mt-1" @error("items.{$item->id}.name") aria-invalid="true" aria-describedby="item-name-{{ $item->id }}-error" @enderror>
                                                <x-input-error id="item-name-{{ $item->id }}-error" class="mt-1" :messages='$errors->get("items.{$item->id}.name")' />
                                            </div>
                                            <div>
                                                <label for="item-note-{{ $item->id }}" class="admin-label">Note</label>
                                                <input id="item-note-{{ $item->id }}" name="items[{{ $item->id }}][note]" value="{{ old("items.{$item->id}.note", $item->note) }}" class="admin-input mt-1" @error("items.{$item->id}.note") aria-invalid="true" aria-describedby="item-note-{{ $item->id }}-error" @enderror>
                                                <x-input-error id="item-note-{{ $item->id }}-error" class="mt-1" :messages='$errors->get("items.{$item->id}.note")' />
                                            </div>
                                            <div>
                                                <label for="item-price-{{ $item->id }}" class="admin-label">Price (₱)</label>
                                                <input id="item-price-{{ $item->id }}" name="items[{{ $item->id }}][price]" type="number" min="0" step="0.01" value="{{ old("items.{$item->id}.price", $item->price) }}" class="admin-input mt-1" @error("items.{$item->id}.price") aria-invalid="true" aria-describedby="item-price-{{ $item->id }}-error" @enderror>
                                                <x-input-error id="item-price-{{ $item->id }}-error" class="mt-1" :messages='$errors->get("items.{$item->id}.price")' />
                                            </div>
                                        </div>

                                        <div class="mt-3 flex items-center gap-2">
                                            <input type="hidden" name="items[{{ $item->id }}][sort_order]" value="{{ $item->sort_order }}">
                                            <input type="hidden" name="items[{{ $item->id }}][is_available]" value="0">
                                            <input type="checkbox" id="item-available-{{ $item->id }}" name="items[{{ $item->id }}][is_available]" value="1" @checked(old("items.{$item->id}.is_available", $item->is_available))
                                                   class="h-4 w-4 rounded border-border text-primary focus:ring-primary" @error("items.{$item->id}.is_available") aria-invalid="true" aria-describedby="item-available-{{ $item->id }}-error" @enderror>
                                            <x-input-error id="item-available-{{ $item->id }}-error" class="mt-1" :messages='$errors->get("items.{$item->id}.is_available")' />
                                            <label for="item-available-{{ $item->id }}" class="text-sm text-text">Available — untick when the kitchen runs out</label>
                                        </div>
                                    </x-admin.resort-service-form>
                                </x-slot:form>
                            @endif
                        </x-admin.resort-service-record>
                    @empty
                        <li class="px-3 py-4 text-sm text-text-muted">No records yet.</li>
                    @endforelse
                </ul>
            </section>
        @endforeach

    </div>
</x-admin.panel>
