@props(['section', 'record', 'label', 'upload' => false])

@php
    $list = ['section' => $section];
    if ($record === 'new-category' || Str::startsWith($record, 'category-')) {
        $list['manage'] = 'categories';
    }
@endphp

<form aria-label="{{ $label }}" method="POST" action="{{ route('admin.resort-services.update') }}"
      @if ($upload) enctype="multipart/form-data" @endif
      class="space-y-4 bg-background/50 px-3 py-4 sm:px-4">
    @csrf
    @method('PUT')
    <input type="hidden" name="section" value="{{ $section }}">
    <input type="hidden" name="editor" value="{{ $record }}">

    @if (Str::startsWith($record, 'new-'))
        <h3 class="text-sm font-semibold text-text">{{ $label }}</h3>
    @endif

    @if ($errors->any())
        <x-admin.notice variant="danger" title="Check the highlighted fields" :dismissible="false" />
    @endif

    {{ $slot }}

    <div class="flex flex-wrap justify-end gap-2">
        <x-admin.button variant="secondary" :href="route('admin.resort-services.edit', $list).'#'.$record">Cancel</x-admin.button>
        <x-admin.button type="submit">Save</x-admin.button>
    </div>
</form>
