<div data-live-panel-body
     data-panel-count="{{ $unread['count'] }}"
     data-panel-signature="{{ hash('sha256', $unread['count'].'|'.$unread['items']->pluck('id')->implode('|')) }}">
    <div class="flex items-center justify-between gap-3 border-b border-border px-4 py-2.5">
        <span class="text-sm font-semibold text-text">Notifications</span>
        @if ($unread['count'] > 0)
            <form action="{{ route('admin.notifications.mark-all-as-read') }}" method="POST">
                @csrf
                <button type="submit" class="rounded text-xs font-medium text-primary hover:text-primary-dark focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary focus-visible:ring-offset-2">
                    Mark all read
                </button>
            </form>
        @endif
    </div>

    <div class="max-h-80 divide-y divide-border overflow-y-auto">
        @forelse ($unread['items'] as $notification)
            <a href="{{ route('admin.notifications.open', $notification->id) }}" class="block px-4 py-3 hover:bg-muted focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-primary">
                <span class="block text-sm font-medium text-text">{{ $notification->data['message'] ?? 'New notification' }}</span>
                <span class="mt-1 block text-xs text-text-muted">{{ $notification->created_at->diffForHumans() }}</span>
            </a>
        @empty
            <p class="px-4 py-6 text-center text-sm text-text-muted">Nothing needs your attention right now.</p>
        @endforelse
    </div>
</div>
