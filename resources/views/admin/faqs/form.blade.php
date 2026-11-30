@php
    $bag = $errors->getBag($faq ? 'faq'.$faq->id : 'default');
    $prefix = $faq ? 'faq-'.$faq->id : 'new-faq';
    $value = fn ($field, $default = null) => $bag->any() ? old($field, $default) : $default;
@endphp

<form method="POST" action="{{ $faq ? route('admin.faqs.update', $faq) : route('admin.faqs.store') }}">
    @csrf
    @if ($faq)
        @method('PUT')
    @endif

    <div class="grid gap-4 sm:grid-cols-2">
        <div class="sm:col-span-2">
            <label for="{{ $prefix }}-question" class="admin-label">Question</label>
            <input id="{{ $prefix }}-question" name="question" type="text" value="{{ $value('question', $faq?->question) }}" maxlength="1000" required
                   class="admin-input mt-1" @if ($bag->has('question')) aria-invalid="true" aria-describedby="{{ $prefix }}-question-error" @endif>
            @if ($bag->has('question'))
                <p id="{{ $prefix }}-question-error" class="mt-1 text-sm text-danger">{{ $bag->first('question') }}</p>
            @endif
        </div>

        <div class="sm:col-span-2">
            <label for="{{ $prefix }}-answer" class="admin-label">Answer</label>
            <textarea id="{{ $prefix }}-answer" name="answer" rows="4" maxlength="5000" required
                      class="admin-input mt-1" @if ($bag->has('answer')) aria-invalid="true" aria-describedby="{{ $prefix }}-answer-error" @endif>{{ $value('answer', $faq?->answer) }}</textarea>
            @if ($bag->has('answer'))
                <p id="{{ $prefix }}-answer-error" class="mt-1 text-sm text-danger">{{ $bag->first('answer') }}</p>
            @endif
        </div>

        <div>
            <label for="{{ $prefix }}-category" class="admin-label">Category</label>
            <select id="{{ $prefix }}-category" name="faq_category_id" required class="admin-input mt-1"
                    @if ($bag->has('faq_category_id')) aria-invalid="true" aria-describedby="{{ $prefix }}-category-error" @endif>
                <option value="">Select a category</option>
                @foreach ($categories as $option)
                    <option value="{{ $option->id }}" @selected((string) $value('faq_category_id', $faq?->faq_category_id) === (string) $option->id)>
                        {{ $option->name }}{{ $option->is_active ? '' : ' (inactive)' }}
                    </option>
                @endforeach
            </select>
            @if ($bag->has('faq_category_id'))
                <p id="{{ $prefix }}-category-error" class="mt-1 text-sm text-danger">{{ $bag->first('faq_category_id') }}</p>
            @endif
        </div>

        <div>
            <label for="{{ $prefix }}-order" class="admin-label">Display order</label>
            <input id="{{ $prefix }}-order" name="sort_order" type="number" value="{{ $value('sort_order', $faq?->sort_order ?? 0) }}" min="0" required
                   class="admin-input mt-1" aria-describedby="{{ $prefix }}-order-help @if ($bag->has('sort_order')) {{ $prefix }}-order-error @endif"
                   @if ($bag->has('sort_order')) aria-invalid="true" @endif>
            <p id="{{ $prefix }}-order-help" class="admin-help">Lower numbers appear first within the category.</p>
            @if ($bag->has('sort_order'))
                <p id="{{ $prefix }}-order-error" class="mt-1 text-sm text-danger">{{ $bag->first('sort_order') }}</p>
            @endif
        </div>

        @unless ($faq)
            <div>
                <label for="{{ $prefix }}-visibility" class="admin-label">Visibility</label>
                <select id="{{ $prefix }}-visibility" name="is_active" class="admin-input mt-1"
                        aria-describedby="{{ $prefix }}-visibility-help @if ($bag->has('is_active')) {{ $prefix }}-visibility-error @endif"
                        @if ($bag->has('is_active')) aria-invalid="true" @endif>
                    <option value="0" @selected((string) $value('is_active', '0') === '0')>Draft</option>
                    <option value="1" @selected((string) $value('is_active', '0') === '1')>Published</option>
                </select>
                <p id="{{ $prefix }}-visibility-help" class="admin-help">Guests see published FAQs in active categories.</p>
                @if ($bag->has('is_active'))
                    <p id="{{ $prefix }}-visibility-error" class="mt-1 text-sm text-danger">{{ $bag->first('is_active') }}</p>
                @endif
            </div>
        @endunless
    </div>

    <div class="mt-4">
        <x-admin.button type="submit" size="sm">{{ $faq ? 'Save changes' : 'Create FAQ' }}</x-admin.button>
    </div>
</form>
