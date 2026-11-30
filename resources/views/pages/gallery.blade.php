<x-customer-layout>
    @include('pages.partials.page-intro', [
        'eyebrow' => 'Gallery',
        'title' => 'Experience our world',
        'description' => $photos->isNotEmpty()
            ? 'Immerse yourself in the beauty of our lodges, pools, and event spaces.'
            : 'Glimpses of our lodges, pools, and event spaces. Photos will appear here as they are added.',
    ])

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-16"
         x-reveal
         x-data="{
            preview: null,
            openPhoto(event) {
                const dialog = this.$refs.photoPreview;
                if (event.ctrlKey || event.metaKey || event.shiftKey || event.altKey || typeof dialog.showModal !== 'function') return;

                event.preventDefault();
                const link = event.currentTarget;
                this.preview = { url: link.href, title: link.dataset.title, caption: link.dataset.caption };
                link.focus({ preventScroll: true });
                this.$nextTick(() => dialog.showModal());
            },
         }">
        @if($photos->isNotEmpty())
            <div class="grid grid-cols-2 md:grid-cols-4 gap-4 md:gap-5">
                @foreach($photos as $index => $photo)
                    <a
                        href="{{ $photo->url() }}"
                        data-title="{{ $photo->displayTitle() }}"
                        data-caption="{{ $photo->caption }}"
                        @class([
                            'group relative overflow-hidden rounded-[1.5rem] text-left focus:outline-none focus:ring-2 focus:ring-accent',
                            'col-span-2 aspect-[16/10]' => $index < 2,
                            'aspect-square' => $index >= 2,
                        ])
                        @click="openPhoto($event)"
                    >
                        <img src="{{ $photo->url() }}" alt="" loading="lazy" class="w-full h-full object-cover transition duration-700 ease-out group-hover:scale-110">
                        <span class="absolute inset-0 bg-gradient-to-t from-primary/85 via-primary/25 to-transparent transition duration-500 group-hover:from-primary-dark/90" aria-hidden="true"></span>
                        <span class="absolute inset-x-0 bottom-0 p-4">
                            <span class="block font-semibold text-white text-sm">{{ $photo->displayTitle() }}</span>
                            @if($photo->caption)
                                <span class="block text-xs text-accent-light mt-0.5 line-clamp-2">{{ $photo->caption }}</span>
                            @endif
                        </span>
                    </a>
                @endforeach
            </div>
        @else
            <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
                @foreach(config('resort.gallery') as $index => $item)
                    <article
                        @class([
                            'rounded-[1.5rem] p-4 flex flex-col justify-end text-white',
                            'col-span-2 aspect-[16/10]' => $index < 2,
                            'aspect-square' => $index >= 2,
                        ])
                        @style(['background: linear-gradient(160deg, rgba(98,63,31,0.95) '.($index * 8).'%, rgba(67,41,16,0.85) 100%)'])
                    >
                        <span class="font-semibold">{{ $item['title'] }}</span>
                        <span class="text-xs text-white/80 mt-1">{{ $item['caption'] }}</span>
                    </article>
                @endforeach
            </div>
        @endif

        @if ($photos->isNotEmpty())
            <dialog x-ref="photoPreview" aria-labelledby="gallery-preview-title" closedby="any"
                    @close="preview = null"
                    class="m-auto max-h-[90dvh] w-11/12 max-w-3xl overflow-y-auto rounded-2xl bg-surface
                           [&:not([open])]:hidden [&:modal]:overscroll-contain backdrop:overflow-hidden backdrop:overscroll-contain backdrop:bg-black/80">
                <template x-if="preview">
                    <img :src="preview.url" alt="" class="max-h-[65dvh] w-full bg-black object-contain">
                </template>
                <div class="px-4 py-3 sm:px-6">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <h1 id="gallery-preview-title" class="font-heading text-2xl font-semibold text-text" x-text="preview?.title ?? 'Photo preview'"></h1>
                        <form method="dialog">
                            <button autofocus class="min-h-11 rounded-lg px-3 text-sm font-semibold text-primary hover:bg-muted">Close</button>
                        </form>
                    </div>
                    <p x-show="preview?.caption" class="mt-1 text-sm text-text-muted" x-text="preview?.caption ?? ''"></p>
                </div>
            </dialog>
        @endif

        <p class="mt-10 text-center text-sm text-text-muted">
            Follow more photos on
            <a href="{{ config('resort.facebook_url') }}" class="text-primary hover:underline" target="_blank" rel="noopener noreferrer">Facebook</a>
            and
            <a href="{{ config('resort.instagram_url') }}" class="text-primary hover:underline" target="_blank" rel="noopener noreferrer">Instagram</a>.
        </p>
    </div>
</x-customer-layout>
