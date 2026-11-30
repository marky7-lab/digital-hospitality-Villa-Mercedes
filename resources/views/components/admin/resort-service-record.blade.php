@props(['section', 'record', 'title'])

<li id="{{ $record }}" class="min-w-0 scroll-mt-24">
    <div class="flex flex-wrap items-center justify-between gap-x-4 gap-y-1 px-3 py-2 sm:px-4">
        <div class="min-w-0 flex-1">
            <h3 class="break-words text-sm font-semibold text-text">{{ $title }}</h3>
            {{ $slot }}
            @if (session('resort_service_saved') === $record)
                <p role="status" class="mt-1 text-sm font-medium text-text">Changes saved.</p>
            @endif
        </div>
        @unless (isset($form))
            <x-admin.button variant="ghost" size="sm"
                :href="route('admin.resort-services.edit', ['section' => $section, 'editor' => $record]).'#'.$record"
                aria-label="Edit {{ $title }}">Edit</x-admin.button>
        @endunless
    </div>
    {{ $form ?? '' }}
</li>
