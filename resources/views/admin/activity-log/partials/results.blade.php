@php
    $hasFilters = request()->anyFilled(['search', 'staff_id', 'action_type', 'date_from', 'date_until']);
@endphp

@if ($activities->isEmpty())
    <div class="rounded-xl border border-border bg-surface">
        <x-admin.empty
            icon="activity-log"
            title="{{ $hasFilters ? 'No activity matches these filters' : 'No staff activity recorded yet' }}"
            description="{{ $hasFilters ? 'Try a shorter search term, a wider date range, or clear the filters.' : 'Sign-ins, approvals, payments, and record changes are logged here as staff make them.' }}"
        />
    </div>
@else
    <p class="mb-3 text-sm text-text-muted">
        Showing {{ $activities->firstItem() }}–{{ $activities->lastItem() }} of {{ $activities->total() }} events · Newest first
    </p>

    <div class="staff-activity-results">
        <div class="staff-activity-table">
            <x-admin.table role="region" aria-label="Staff activity events" tabindex="0">
                <x-admin.table-head>
                    <x-admin.table-cell :isHeader="true">When</x-admin.table-cell>
                    <x-admin.table-cell :isHeader="true">Staff</x-admin.table-cell>
                    <x-admin.table-cell :isHeader="true" class="w-3/5">What happened</x-admin.table-cell>
                </x-admin.table-head>
                <x-admin.table-body>
                    @foreach ($activities as $activity)
                        <x-admin.table-row>
                            <x-admin.table-cell nowrap>
                                <x-admin.date-time :value="$activity->created_at" />
                            </x-admin.table-cell>

                            <x-admin.table-cell>
                                <span class="font-medium">{{ $activity->actorName() }}</span>
                                @if ($activity->causer_id)
                                    <span class="mt-0.5 block text-xs text-text-muted">Staff #{{ $activity->causer_id }}</span>
                                @endif
                            </x-admin.table-cell>

                            <x-admin.table-cell>
                                <x-badge :status="$activity->actionLabel()" />
                                <p class="mt-1 break-words">{{ $activity->description }}</p>
                                @if ($activity->subjectLabel())
                                    <div class="mt-1 break-words text-xs text-text-muted">
                                        @if ($activity->subjectUrl())
                                            <a href="{{ $activity->subjectUrl() }}" class="rounded font-semibold text-primary hover:text-primary-dark focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary focus-visible:ring-offset-2">
                                                {{ $activity->subjectLabel() }}
                                            </a>
                                        @else
                                            <span>{{ $activity->subjectLabel() }}</span>
                                        @endif
                                    </div>
                                @endif
                            </x-admin.table-cell>
                        </x-admin.table-row>
                    @endforeach
                </x-admin.table-body>
            </x-admin.table>
        </div>

        <ul class="staff-activity-cards space-y-3">
            @foreach ($activities as $activity)
                <li class="rounded-xl border border-border bg-surface p-4">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <p class="break-words font-medium text-text">{{ $activity->actorName() }}</p>
                            @if ($activity->causer_id)
                                <p class="text-xs text-text-muted">Staff #{{ $activity->causer_id }}</p>
                            @endif
                        </div>
                        <x-badge :status="$activity->actionLabel()" />
                    </div>

                    <p class="mt-2 break-words text-sm text-text">{{ $activity->description }}</p>
                    <p class="mt-2 text-xs text-text-muted"><x-admin.date-time :value="$activity->created_at" /></p>

                    @if ($activity->subjectLabel())
                        <div class="mt-3 break-words border-t border-border pt-3">
                            @if ($activity->subjectUrl())
                                <a href="{{ $activity->subjectUrl() }}" class="rounded font-semibold text-primary hover:text-primary-dark focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary focus-visible:ring-offset-2">
                                    {{ $activity->subjectLabel() }}
                                </a>
                            @else
                                <span class="text-sm text-text">{{ $activity->subjectLabel() }}</span>
                            @endif
                        </div>
                    @endif
                </li>
            @endforeach
        </ul>
    </div>

    @if ($activities->hasPages())
        <div class="mt-6">
            {{ $activities->links() }}
        </div>
    @endif
@endif
