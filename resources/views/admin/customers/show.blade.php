<x-admin-layout>
    <x-slot name="header">{{ $customer->name }}</x-slot>

    <x-admin.page-header
        title="{{ $customer->name }}"
        :breadcrumbs="[
            ['label' => 'Customers', 'url' => route('admin.customers.index')],
            ['label' => $customer->name],
        ]"
    >
        <x-slot:actions>
            <x-admin.button variant="secondary" :href="route('admin.reservations.index', ['search' => $customer->email])">Their reservations</x-admin.button>
            <x-admin.button variant="secondary" :href="route('admin.payments.index', ['search' => $customer->email])">Their payments</x-admin.button>
        </x-slot:actions>
    </x-admin.page-header>

    <div class="space-y-6">
        <x-admin.panel title="Customer information">
            <dl class="grid grid-cols-1 gap-x-6 gap-y-4 sm:grid-cols-2">
                <div>
                    <dt class="text-xs font-semibold uppercase tracking-wide text-text-muted">Full name</dt>
                    <dd class="mt-1 text-sm font-semibold text-text">{{ $customer->name }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-semibold uppercase tracking-wide text-text-muted">Email address</dt>
                    <dd class="mt-1 text-sm">
                        <a href="mailto:{{ $customer->email }}" class="rounded font-medium text-primary hover:text-primary-dark focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary focus-visible:ring-offset-2">
                            {{ $customer->email }}
                        </a>
                    </dd>
                </div>
                <div>
                    <dt class="text-xs font-semibold uppercase tracking-wide text-text-muted">Phone</dt>
                    <dd class="mt-1 text-sm tabular-nums text-text">{{ $customer->phone ?: 'Not provided' }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-semibold uppercase tracking-wide text-text-muted">Registered</dt>
                    <dd class="mt-1"><x-admin.date-time :value="$customer->created_at" format="date" /></dd>
                </div>
            </dl>
        </x-admin.panel>

        <div class="grid gap-4 md:grid-cols-2">
            <x-admin.panel title="Reservation summary">
                <p class="text-sm font-semibold text-text">Next confirmed stay</p>
                @if ($nextStay)
                    <p class="mt-1 text-sm">{{ $nextStay->facility->name }}</p>
                    <p class="mt-1 text-sm text-text-muted"><x-admin.date-range :from="$nextStay->check_in" :to="$nextStay->check_out" /></p>
                    <a class="mt-2 inline-flex min-h-11 items-center font-semibold text-primary hover:underline" href="{{ route('admin.reservations.show', $nextStay) }}">Open next stay</a>
                @else
                    <p class="mt-1 text-sm text-text-muted">No upcoming confirmed stays.</p>
                @endif
            </x-admin.panel>

            <x-admin.panel title="Payment summary">
                @if ($pendingPayments->isNotEmpty())
                    <p class="text-sm font-semibold text-text">{{ $pendingPayments->count() }} awaiting verification</p>
                    <a class="mt-1 inline-flex min-h-11 items-center font-semibold text-primary hover:underline" href="{{ route('admin.payments.show', $pendingPayments->first()) }}">Review latest pending payment</a>
                @else
                    <p class="text-sm text-text-muted">No payments awaiting verification.</p>
                @endif
                <p class="mt-2 text-sm">Verified payments <span class="font-semibold"><x-amount :value="$verifiedTotal" /></span></p>
            </x-admin.panel>
        </div>

        @if ($possibleWalkIns->isNotEmpty())
            <x-admin.panel title="Possible walk-in matches" description="These reservations use the same email. Confirm the guest’s identity against the reservation before relying on a match.">
                <ul class="divide-y divide-border">
                    @foreach ($possibleWalkIns as $walkIn)
                        <li class="flex flex-wrap items-center justify-between gap-x-4 gap-y-1 py-2">
                            <div>
                                <p class="text-sm font-semibold text-text">{{ $walkIn->guest_name }} · {{ $walkIn->facility->name }}</p>
                                <p class="text-sm text-text-muted"><x-admin.date-range :from="$walkIn->check_in" :to="$walkIn->check_out" /></p>
                            </div>
                            <a class="inline-flex min-h-11 items-center font-semibold text-primary hover:underline" href="{{ route('admin.reservations.show', $walkIn) }}">{{ $walkIn->reservation_code }}</a>
                        </li>
                    @endforeach
                </ul>
                @if ($possibleWalkIns->hasPages())
                    <div class="mt-3">{{ $possibleWalkIns->links() }}</div>
                @endif
            </x-admin.panel>
        @endif

        <x-admin.panel
            title="Reservation history"
            :badge="$reservations->count()"
            :padding="false"
            description="Newest first. Manage a reservation to approve or decline it, review payment, reschedule, check in, or prepare its guest sheet."
        >
            @if ($reservations->isNotEmpty())
                <x-admin.table plain>
                    <x-admin.table-head>
                        <x-admin.table-cell :isHeader="true">Reservation</x-admin.table-cell>
                        <x-admin.table-cell :isHeader="true">Stay</x-admin.table-cell>
                        <x-admin.table-cell :isHeader="true" numeric>Total</x-admin.table-cell>
                        <x-admin.table-cell :isHeader="true">Status</x-admin.table-cell>
                        <x-admin.table-cell :isHeader="true" class="text-right">Action</x-admin.table-cell>
                    </x-admin.table-head>
                    <x-admin.table-body>
                        @foreach ($reservations as $reservation)
                            <x-admin.table-row>
                                <x-admin.table-cell>
                                    <a href="{{ route('admin.reservations.show', $reservation) }}" class="rounded font-mono text-xs font-semibold text-primary hover:text-primary-dark focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary focus-visible:ring-offset-2">
                                        {{ $reservation->reservation_code }}
                                    </a>
                                    <span class="mt-0.5 block text-xs text-text-muted">{{ $reservation->facility->name }} · {{ $reservation->guest_count }} pax</span>
                                </x-admin.table-cell>

                                <x-admin.table-cell>
                                    <x-admin.date-range :from="$reservation->check_in" :to="$reservation->check_out" :time="false" />
                                </x-admin.table-cell>

                                <x-admin.table-cell numeric>
                                    <x-amount :value="$reservation->total_price" />
                                </x-admin.table-cell>

                                <x-admin.table-cell nowrap>
                                    <x-badge :status="$reservation->status" />
                                </x-admin.table-cell>

                                <x-admin.table-cell class="text-right" nowrap>
                                    <x-admin.button variant="secondary" size="sm" :href="route('admin.reservations.show', $reservation)">
                                        Manage reservation
                                    </x-admin.button>
                                </x-admin.table-cell>
                            </x-admin.table-row>
                        @endforeach
                    </x-admin.table-body>
                </x-admin.table>
            @else
                <x-admin.empty
                    icon="reservations"
                    title="No reservations yet"
                    description="No reservations are linked to this account. Review any possible walk-in matches above."
                />
            @endif
        </x-admin.panel>

        <x-admin.panel
            title="Payment history"
            :badge="$allPayments->count()"
            :padding="false"
            description="Proofs, front-desk receipts, and refunds recorded against these stays."
        >
            @if ($allPayments->isNotEmpty())
                <x-admin.table plain>
                    <x-admin.table-head>
                        <x-admin.table-cell :isHeader="true">Amount</x-admin.table-cell>
                        <x-admin.table-cell :isHeader="true">Method</x-admin.table-cell>
                        <x-admin.table-cell :isHeader="true">Date</x-admin.table-cell>
                        <x-admin.table-cell :isHeader="true">Reservation</x-admin.table-cell>
                        <x-admin.table-cell :isHeader="true">Status</x-admin.table-cell>
                    </x-admin.table-head>
                    <x-admin.table-body>
                        @foreach ($allPayments as $payment)
                            <x-admin.table-row>
                                <x-admin.table-cell numeric>
                                    <a href="{{ route('admin.payments.show', $payment) }}" class="rounded font-semibold text-primary hover:text-primary-dark focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary focus-visible:ring-offset-2">
                                        <x-amount :value="$payment->amount" />
                                    </a>
                                </x-admin.table-cell>

                                <x-admin.table-cell nowrap>{{ $payment->method->label() }}</x-admin.table-cell>

                                <x-admin.table-cell nowrap>
                                    <x-admin.date-time :value="$payment->payment_date" format="date" />
                                </x-admin.table-cell>

                                <x-admin.table-cell nowrap>
                                    <span class="font-mono text-xs text-text-muted">{{ $payment->reservation->reservation_code }}</span>
                                </x-admin.table-cell>

                                <x-admin.table-cell nowrap>
                                    <x-badge :status="$payment->status" />
                                </x-admin.table-cell>
                            </x-admin.table-row>
                        @endforeach
                    </x-admin.table-body>
                </x-admin.table>
            @else
                <x-admin.empty
                    icon="payments"
                    title="No payments recorded yet"
                    description="Nothing has been paid towards this guest's stays. Proofs appear here as soon as the guest uploads them."
                />
            @endif
        </x-admin.panel>
    </div>
</x-admin-layout>
