<x-admin-layout>
    <x-slot name="header">FAQs</x-slot>

    <x-admin.page-header title="FAQs">
        <x-slot:actions>
            <x-admin.button variant="secondary" :href="route('admin.faq-categories.index')">Manage categories</x-admin.button>
        </x-slot:actions>
    </x-admin.page-header>

    @if ($categories->isEmpty())
        <div class="rounded-xl border border-border bg-surface">
            <x-admin.empty icon="faqs" title="No FAQ categories yet" description="Create a category before adding your first question.">
                <x-slot:action>
                    <x-admin.button :href="route('admin.faq-categories.index')">Create a category</x-admin.button>
                </x-slot:action>
            </x-admin.empty>
        </div>
    @else
        <details id="add-faq" class="mb-5 rounded-xl border border-border bg-surface" @if ($faqs->isEmpty() || $errors->getBag('default')->any()) open @endif>
            <summary class="cursor-pointer rounded-xl px-4 py-3 font-semibold text-primary sm:px-5">Add FAQ</summary>
            <div class="border-t border-border p-4 sm:p-5">
                @include('admin.faqs.form', ['faq' => null])
            </div>
        </details>

        @if ($categories->count() > 1)
            <nav aria-label="FAQ categories" class="mb-5 flex flex-wrap gap-2">
                @foreach ($categories as $category)
                    <a href="#faq-category-{{ $category->id }}" class="inline-flex min-h-11 items-center rounded-lg border border-border bg-surface px-3 text-sm font-semibold text-text hover:bg-muted">{{ $category->name }}</a>
                @endforeach
            </nav>
        @endif

        @php($groupedFaqs = $faqs->groupBy('faq_category_id'))
        <div class="space-y-5">
            @foreach ($categories as $category)
                @php($categoryFaqs = $groupedFaqs->get($category->id, collect()))

                <x-admin.panel
                    id="faq-category-{{ $category->id }}" class="scroll-mt-24"
                    :title="$category->name"
                    :badge="$categoryFaqs->count()"
                    :padding="false"
                    :description="$category->is_active ? null : 'Guests cannot see questions in this inactive category.'"
                >
                    @if ($categoryFaqs->isEmpty())
                        <p class="px-4 py-4 text-sm text-text-muted sm:px-5">No questions in this category yet.</p>
                    @else
                        <ul class="divide-y divide-border">
                            @foreach ($categoryFaqs as $faq)
                                <li id="faq-{{ $faq->id }}" class="scroll-mt-24 px-4 py-3 sm:px-5">
                                    <div class="flex flex-wrap items-baseline gap-x-3 gap-y-1">
                                        <h3 class="min-w-0 break-words text-sm font-semibold text-text">{{ $faq->question }}</h3>
                                        <span @class(['rounded-full px-2.5 py-0.5 text-xs font-semibold', 'bg-primary-light text-primary' => $faq->is_active && $category->is_active, 'bg-muted text-text-muted' => ! $faq->is_active || ! $category->is_active])>
                                            {{ ! $faq->is_active ? 'Draft' : ($category->is_active ? 'Published' : 'Hidden by category') }}
                                        </span>
                                    </div>

                                    <p class="mt-1.5 line-clamp-2 max-w-[80ch] break-words text-sm text-text-muted">{{ $faq->answer }}</p>

                                    <details class="mt-1" @if ($errors->getBag('faq'.$faq->id)->any()) open @endif>
                                        <summary class="w-fit cursor-pointer py-2 text-sm font-semibold text-primary">View answer and edit</summary>
                                        <div class="mt-1 rounded-lg border border-border bg-muted/30 p-3 sm:p-4">
                                            @include('admin.faqs.form', ['faq' => $faq])

                                            <form method="POST" action="{{ route('admin.faqs.status', $faq) }}" class="mt-4 border-t border-border pt-3">
                                                @csrf
                                                @method('PATCH')
                                                <x-admin.button type="submit" variant="secondary" size="sm">
                                                    {{ $faq->is_active ? 'Move to draft' : ($category->is_active ? 'Publish FAQ' : 'Enable FAQ') }}
                                                </x-admin.button>
                                            </form>
                                        </div>
                                    </details>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </x-admin.panel>
            @endforeach
        </div>
    @endif
</x-admin-layout>
