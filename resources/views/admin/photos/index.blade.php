@php
    $publicCount = $photos->where('is_active', true)->count();
    $remaining = max(0, $collection->maxCount() - $photos->count());
    $galleryUrl = route('admin.photos.index', ['collection' => $collection->value]);
@endphp

<x-admin-layout>
    <x-slot name="header">Photos — {{ $collection->label() }}</x-slot>

    <x-admin.page-header title="Photos — {{ $collection->label() }}">
        <x-slot:actions>
            @if ($remaining > 0 && ! $showUpload)
                <x-admin.button :href="route('admin.photos.index', ['collection' => $collection->value, 'upload' => 1]).'#upload'">Add photos</x-admin.button>
            @endif
        </x-slot:actions>
    </x-admin.page-header>

    <div class="space-y-5">
        <p class="text-sm text-text-muted">{{ $publicCount }} public · {{ $photos->count() - $publicCount }} hidden · {{ $remaining }} upload slots left</p>

        @if ($showUpload)
            @include('admin.photos.partials.upload')
        @elseif ($remaining === 0)
            <x-admin.notice variant="warning" title="The gallery is full" :dismissible="false">
                The limit is {{ $collection->maxCount() }} stored photos, including hidden photos.
            </x-admin.notice>
        @endif

        @if ($photos->isEmpty())
            <div class="rounded-xl border border-border bg-surface">
                <x-admin.empty icon="photos" title="No photos yet" description="Add photos of the resort to build the public gallery." />
            </div>
        @else
            <ul class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-3" aria-label="Gallery photos">
                @foreach ($photos as $photo)
                    @php($anchor = 'photo-'.$photo->id)
                    @php($position = $loop->iteration)
                    <li id="{{ $anchor }}" @class([
                        'min-w-0 scroll-mt-24 overflow-hidden rounded-xl border border-border bg-surface',
                        'sm:col-span-2 xl:col-span-3' => $selectedPhoto?->is($photo),
                    ])>
                        @if ($selectedPhoto?->is($photo))
                            @include('admin.photos.partials.edit')
                        @else
                            <div class="grid gap-3 p-3">
                                <img src="{{ $photo->url() }}" alt="" loading="lazy" class="aspect-[4/3] w-full rounded-lg bg-muted object-cover">
                                <div class="min-w-0">
                                    <div class="flex items-start justify-between gap-2">
                                        <h2 class="break-words text-sm font-semibold text-text">{{ $photo->title ?: 'Untitled photo' }}</h2>
                                        <span @class([
                                            'shrink-0 rounded-full px-2.5 py-1 text-xs font-semibold',
                                            'bg-primary-light text-primary' => $photo->is_active,
                                            'bg-muted text-text-muted' => ! $photo->is_active,
                                        ])>{{ $photo->is_active ? 'Public' : 'Hidden' }}</span>
                                    </div>
                                    @if ($photo->caption)
                                        <p class="mt-1 line-clamp-2 break-words text-sm text-text-muted">{{ $photo->caption }}</p>
                                    @endif
                                    <p class="mt-2 text-xs text-text-muted">Position {{ $position }}</p>

                                    @if (session('saved_photo') === $photo->id)
                                        <p role="status" class="mt-2 text-sm font-medium text-text">Changes saved.</p>
                                    @endif

                                    <x-admin.button variant="ghost" size="sm"
                                        :href="route('admin.photos.index', ['collection' => $collection->value, 'photo' => $photo->id]).'#'.$anchor"
                                        aria-label="Edit {{ $photo->title ?: 'untitled photo' }}, item {{ $position }}">Edit</x-admin.button>
                                </div>
                            </div>
                        @endif
                    </li>
                @endforeach
            </ul>
        @endif
    </div>
</x-admin-layout>
