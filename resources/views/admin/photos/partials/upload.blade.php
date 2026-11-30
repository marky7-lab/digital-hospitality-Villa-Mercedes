<section id="upload" class="scroll-mt-24 rounded-xl border border-border bg-surface p-4 sm:p-5">
    <h2 id="upload-heading" class="text-lg font-semibold text-text">Add photos</h2>
    @if ($remaining > 0)
        @php
            $uploadErrors = $errors->getBag('photoUpload');
            $imageErrors = \Illuminate\Support\Arr::flatten($uploadErrors->get('images*'));
        @endphp
        <form method="POST" action="{{ route('admin.photos.store') }}" enctype="multipart/form-data" aria-labelledby="upload-heading" class="mt-4 max-w-xl space-y-4">
            @csrf
            <input type="hidden" name="collection" value="{{ $collection->value }}">
            <div>
                <label for="images" class="admin-label">Select photos</label>
                <input type="file" id="images" name="images[]" multiple accept="image/jpeg,image/png,image/webp" required
                       aria-describedby="upload-help{{ $imageErrors ? ' upload-errors' : '' }}"
                       @if ($imageErrors) aria-invalid="true" @endif
                       class="mt-1 block w-full text-sm text-text-muted file:mr-4 file:rounded-lg file:border-0 file:bg-primary-light file:px-4 file:py-2 file:text-sm file:font-semibold file:text-primary">
                <p id="upload-help" class="admin-help">Up to {{ min($remaining, \App\Enums\PagePhotoCollection::MAX_UPLOAD_BATCH) }} at a time. JPEG, PNG, or WebP, up to 5 MB each.</p>
                <x-input-error id="upload-errors" :messages="$imageErrors" />
            </div>

            <details class="rounded-lg border border-border px-3" @if ($uploadErrors->hasAny(['title', 'caption'])) open @endif>
                <summary class="min-h-11 cursor-pointer py-3 text-sm font-semibold text-text">Title and caption for a single photo</summary>
                <div class="space-y-3 pb-3">
                    <p class="admin-help">For a batch, add titles and captions to individual photos after uploading.</p>
                    <div>
                        <label for="upload-title" class="admin-label">Title</label>
                        <input id="upload-title" name="title" value="{{ old('title') }}" maxlength="120" class="admin-input mt-1"
                               @if ($uploadErrors->has('title')) aria-invalid="true" aria-describedby="upload-title-error" @endif>
                        <x-input-error id="upload-title-error" :messages="$uploadErrors->get('title')" />
                    </div>
                    <div>
                        <label for="upload-caption" class="admin-label">Caption</label>
                        <textarea id="upload-caption" name="caption" maxlength="255" rows="2" class="admin-input mt-1"
                                  @if ($uploadErrors->has('caption')) aria-invalid="true" aria-describedby="upload-caption-error" @endif>{{ old('caption') }}</textarea>
                        <x-input-error id="upload-caption-error" :messages="$uploadErrors->get('caption')" />
                    </div>
                </div>
            </details>

            <div>
                <input type="hidden" name="is_active" value="0">
                <label class="inline-flex min-h-11 items-center gap-2 text-sm text-text">
                    <input type="checkbox" name="is_active" value="1" @checked(old('is_active', true)) class="rounded border-border text-primary">
                    Show these photos in the public gallery
                </label>
            </div>

            <div class="flex flex-wrap gap-2">
                <x-admin.button type="submit">Upload photos</x-admin.button>
                <x-admin.button variant="secondary" :href="$galleryUrl">Cancel</x-admin.button>
            </div>
        </form>
    @else
        <p class="mt-2 text-sm text-text-muted">The gallery is full. Remove a photo before uploading another.</p>
        <x-admin.button variant="secondary" :href="$galleryUrl" class="mt-3">Back to photos</x-admin.button>
    @endif
</section>
