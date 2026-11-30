<x-admin-layout>
    <x-slot name="header">Resort services</x-slot>
    <x-admin.page-header title="Resort services" />

    @php
        $groups = [
            'Swimming' => ['sessions' => 'Swimming sessions'],
            'Pools & rules' => ['pools' => 'Pools', 'rules' => 'Pool rules'],
            'Café & fees' => ['cafe' => 'Café information', 'menu' => 'Menu', 'fees' => 'Corkage and fees'],
        ];
        $subsections = collect($groups)->first(fn ($sections) => isset($sections[$section]));
    @endphp

    <div class="max-w-5xl space-y-4">
        <nav aria-label="Resort service areas" class="flex flex-wrap gap-2">
            @foreach ($groups as $label => $sections)
                @php($current = isset($sections[$section]))
                <a href="{{ route('admin.resort-services.edit', ['section' => array_key_first($sections)]) }}"
                   @if ($current) aria-current="true" @endif
                   @class([
                       'inline-flex min-h-11 items-center rounded-lg border px-4 text-sm font-semibold focus-visible:ring-2 focus-visible:ring-primary',
                       'border-primary bg-primary text-white' => $current,
                       'border-border bg-surface text-text hover:bg-muted' => ! $current,
                   ])>{{ $label }}</a>
            @endforeach
        </nav>

        @if (count($subsections) > 1)
            <nav aria-label="Sections in this area" class="flex flex-wrap gap-x-4 border-b border-border">
                @foreach ($subsections as $key => $label)
                    <a href="{{ route('admin.resort-services.edit', ['section' => $key]) }}"
                       @if ($section === $key) aria-current="page" @endif
                       @class([
                           'inline-flex min-h-11 items-center border-b-2 px-1 text-sm font-semibold hover:text-primary focus-visible:ring-2 focus-visible:ring-primary',
                           'border-primary text-primary' => $section === $key,
                           'border-transparent text-text-muted' => $section !== $key,
                       ])>{{ $label }}</a>
                @endforeach
            </nav>
        @endif

        <div id="{{ $section === 'cafe' ? 'service-section' : $section }}" class="scroll-mt-24">
            @include('admin.resort-services.partials.'.$section)
        </div>
    </div>
</x-admin-layout>
