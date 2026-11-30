@php
    $editErrors = $errors->getBag('photoEdit');
    $requestedPosition = filter_var(old('sort_order', $position), FILTER_VALIDATE_INT);
    $formPosition = $requestedPosition >= 1 && $requestedPosition <= $photos->count() ? $requestedPosition : $position;
@endphp

<div class="grid gap-4 p-4 md:grid-cols-[minmax(0,2fr)_minmax(0,3fr)] md:gap-6 md:p-5">
    <figure class="min-w-0">
        <img src="{{ $photo->url() }}" alt="" class="aspect-[4/3] max-h-80 w-full rounded-lg bg-muted object-contain">
        <figcaption class="mt-2 flex flex-wrap items-center justify-between gap-2 text-sm text-text-muted">
            <span>Current position {{ $position }}</span>
            <span>{{ $photo->is_active ? 'Public' : 'Hidden' }}</span>
        </figcaption>
    </figure>

    <div class="min-w-0">
        <h2 id="{{ $anchor }}-edit-heading" class="text-base font-semibold text-text">Edit photo details</h2>
        <form method="POST" action="{{ route('admin.photos.update', $photo) }}" aria-labelledby="{{ $anchor }}-edit-heading"
              class="mt-3 grid gap-3 sm:grid-cols-[minmax(0,3fr)_minmax(0,2fr)]">
            @csrf
            @method('PATCH')
            <div class="min-w-0">
                <label for="title-{{ $photo->id }}" class="admin-label">Title</label>
                <input id="title-{{ $photo->id }}" name="title" value="{{ old('title', $photo->title) }}" maxlength="120" class="admin-input mt-1"
                       @if ($editErrors->has('title')) aria-invalid="true" aria-describedby="photo-title-error" @endif>
                <x-input-error id="photo-title-error" :messages="$editErrors->get('title')" />
            </div>
            <div class="min-w-0">
                <label for="sort-order-{{ $photo->id }}" class="admin-label">Position</label>
                <select id="sort-order-{{ $photo->id }}" name="sort_order" class="admin-input mt-1"
                        aria-describedby="photo-position-help{{ $editErrors->has('sort_order') ? ' photo-position-error' : '' }}"
                        @if ($editErrors->has('sort_order')) aria-invalid="true" @endif>
                    @foreach ($photos as $candidate)
                        <option value="{{ $loop->iteration }}" @selected($formPosition === $loop->iteration)>
                            {{ $loop->iteration }} — {{ Str::limit($candidate->title ?: 'Untitled photo', 45) }}
                        </option>
                    @endforeach
                </select>
                <p id="photo-position-help" class="admin-help">Choose a position to swap with that photo.</p>
                <x-input-error id="photo-position-error" :messages="$editErrors->get('sort_order')" />
            </div>
            <div class="sm:col-span-2">
                <label for="caption-{{ $photo->id }}" class="admin-label">Caption</label>
                <textarea id="caption-{{ $photo->id }}" name="caption" maxlength="255" rows="2" class="admin-input mt-1"
                          @if ($editErrors->has('caption')) aria-invalid="true" aria-describedby="photo-caption-error" @endif>{{ old('caption', $photo->caption) }}</textarea>
                <x-input-error id="photo-caption-error" :messages="$editErrors->get('caption')" />
            </div>
            <div class="sm:col-span-2">
                <input type="hidden" name="is_active" value="0">
                <label class="inline-flex min-h-11 items-center gap-2 text-sm text-text">
                    <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $photo->is_active)) class="rounded border-border text-primary">
                    Show in the public gallery
                </label>
            </div>
            <div class="flex flex-wrap gap-2 sm:col-span-2">
                <x-admin.button type="submit">Save photo</x-admin.button>
                <x-admin.button variant="secondary" :href="$galleryUrl.'#'.$anchor">Cancel</x-admin.button>
            </div>
        </form>

        <div class="mt-4 flex border-t border-border pt-3">
            <x-admin.confirm-action
                :action="route('admin.photos.destroy', $photo)"
                method="DELETE"
                label="Delete photo"
                title="Delete this photo?"
                consequence="This permanently removes the photo from Photos and the public gallery."
                confirm="Delete photo"
                size="sm"
            />
        </div>
    </div>
</div>
