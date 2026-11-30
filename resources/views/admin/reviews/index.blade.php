<x-admin-layout>
    <x-slot name="header">Guest feedback</x-slot>

    <x-admin.page-header title="Guest feedback" />

    <nav aria-label="Feedback status" class="mb-5 flex flex-wrap gap-2">
        @foreach ($statuses as $key => $label)
            <a href="{{ route('admin.reviews.index', $key === 'all' ? [] : ['status' => $key]) }}"
               @if ($status === $key) aria-current="page" @endif
               @class([
                   'inline-flex min-h-11 items-center rounded-lg border px-3 text-sm font-semibold',
                   'border-primary bg-primary-light text-primary' => $status === $key,
                   'border-border bg-surface text-text hover:bg-muted' => $status !== $key,
               ])>{{ $label }}</a>
        @endforeach
    </nav>

    @if ($reviews->isEmpty())
        <div class="rounded-xl border border-border bg-surface">
            <x-admin.empty
                icon="reviews"
                :title="$status === 'all' ? 'No guest reviews yet' : 'No reviews in this view'"
                :description="$status === 'all' ? 'Guest reviews will appear here after completed stays.' : null"
            />
        </div>
    @else
        <div class="space-y-4">
            @foreach ($reviews as $review)
                @php
                    $reviewStatus = match (true) {
                        $review->public_consent === false => 'Private',
                        $review->is_published => 'Published',
                        $review->moderated_at !== null => 'Unpublished',
                        default => 'Awaiting review',
                    };
                    $public = $reviewStatus === 'Published';
                    $reasonKey = 'reason.'.$review->id;
                    $reasonId = 'moderation-reason-'.$review->id;
                    $stay = $review->reservation?->facility?->name ?: $review->stay_label;
                @endphp

                <x-admin.panel
                    :title="$review->user?->name ?? 'Guest'"
                    :badge="$review->rating.' / 5'"
                    :description="implode(' · ', array_filter([$stay, $review->created_at?->format('M j, Y')]))"
                >
                    <x-slot:actions>
                        <span @class([
                            'rounded-full px-2.5 py-1 text-xs font-semibold',
                            'bg-primary-light text-primary' => $public,
                            'bg-muted text-text' => ! $public,
                        ])>{{ $reviewStatus }}</span>
                    </x-slot:actions>

                    <p class="max-w-[75ch] whitespace-pre-wrap break-words text-sm leading-relaxed text-text">{{ $review->body ?: 'Rating only. No written comment.' }}</p>

                    @if ($review->is_published)
                        <details class="mt-3 border-t border-border pt-1" @if ($errors->has($reasonKey)) open @endif>
                            <summary class="w-fit cursor-pointer py-2.5 text-sm font-semibold text-primary">Unpublish review</summary>
                            <form method="POST" action="{{ route('admin.reviews.update', $review) }}" class="max-w-xl pb-1">
                                @csrf
                                @method('PATCH')
                                <input type="hidden" name="action" value="unpublish">
                                <label for="{{ $reasonId }}" class="admin-label">Moderation note</label>
                                <textarea id="{{ $reasonId }}" name="reason" rows="2" maxlength="500" required
                                          aria-describedby="{{ $reasonId }}-help @error($reasonKey) {{ $reasonId }}-error @enderror"
                                          @error($reasonKey) aria-invalid="true" @enderror
                                          class="admin-input mt-1">{{ $errors->has($reasonKey) ? old('reason') : '' }}</textarea>
                                <p id="{{ $reasonId }}-help" class="admin-help">Staff only. Give the privacy, spam, or abuse reason for removing this review.</p>
                                @error($reasonKey)
                                    <p id="{{ $reasonId }}-error" class="mt-1 text-sm text-danger">{{ $message }}</p>
                                @enderror
                                <x-admin.button type="submit" variant="danger" size="sm" class="mt-3">Confirm unpublish</x-admin.button>
                            </form>
                        </details>
                    @elseif ($review->public_consent !== false)
                        @if ($review->moderation_reason)
                            <p class="mt-3 break-words text-sm text-text-muted"><span class="font-semibold">Previous moderation note.</span> {{ $review->moderation_reason }}</p>
                        @endif

                        <form method="POST" action="{{ route('admin.reviews.update', $review) }}" class="mt-3 border-t border-border pt-3">
                            @csrf
                            @method('PATCH')
                            <input type="hidden" name="action" value="publish">
                            <x-admin.button type="submit" size="sm">{{ $review->moderated_at ? 'Republish review' : 'Publish review' }}</x-admin.button>
                        </form>
                    @endif
                </x-admin.panel>
            @endforeach
        </div>

        @if ($reviews->hasPages())
            <div class="mt-6">
                {{ $reviews->links() }}
            </div>
        @endif
    @endif
</x-admin-layout>
