@if ($payment->source === 'customer_deposit')
    @php
        $res = $payment->reservation;
        $grp = $payment->reservationGroup;
        $canRequestTopUp = $res && in_array($res->status, [\App\Enums\ReservationStatus::Pending, \App\Enums\ReservationStatus::Approved], true)
            && $res->getPendingVerificationTotal() <= 0
            && $res->getDepositAvailableAmount() > 0;
        $requiredDeposit = $res ? $res->requiredDepositAmount() : ($grp ? $grp->deposit_required : 0);
        $depositDueAt = $res ? $res->deposit_due_at : ($grp ? $grp->deposit_due_at : null);
    @endphp

    <x-admin.panel title="Deposit review">
        <dl class="grid grid-cols-1 gap-x-6 gap-y-4 sm:grid-cols-2">
            <div>
                <dt class="text-xs font-semibold uppercase tracking-wide text-text-muted">Required deposit</dt>
                <dd class="mt-1 text-sm font-semibold text-text"><x-amount :value="$requiredDeposit" /></dd>
            </div>
            <div>
                <dt class="text-xs font-semibold uppercase tracking-wide text-text-muted">Proof received</dt>
                <dd class="mt-1"><x-admin.date-time :value="$payment->created_at" format="datetime" /></dd>
            </div>
            <div>
                <dt class="text-xs font-semibold uppercase tracking-wide text-text-muted">Deposit deadline</dt>
                <dd class="mt-1 text-sm text-text">
                    @if ($depositDueAt)
                        {{ $depositDueAt->copy()->timezone(\App\Support\ResortTime::timezone())->format('M j, Y g:i A') }}
                        Philippine time
                    @else
                        Staff arranged
                    @endif
                </dd>
            </div>
            @unless ($isPending)
                <div>
                    <dt class="text-xs font-semibold uppercase tracking-wide text-text-muted">Account shown to the guest</dt>
                    <dd class="mt-1 break-words text-sm text-text">
                        {{ $payment->destination_snapshot['account_name'] ?? 'Not recorded' }}
                        @if (filled($payment->destination_snapshot['account_number'] ?? null))
                            <span class="mt-0.5 block font-mono text-xs text-text-muted">{{ $payment->destination_snapshot['account_number'] }}</span>
                        @endif
                    </dd>
                </div>
            @endunless
        </dl>

        @if ($canRequestTopUp)
            <form method="POST" action="{{ route('admin.payments.top-up', $payment->reservation) }}"
                class="mt-4 border-t border-border pt-4">
                @csrf

                <label for="top_up_reason" class="admin-label">Top-up instructions for the guest <span class="text-danger"
                        aria-hidden="true">*</span></label>
                <textarea id="top_up_reason" name="reason" rows="2" maxlength="500" required aria-required="true" {{--
                    vocabulary-guard: example wording inside a placeholder attribute, which cannot contain an element --}}
                    placeholder="e.g. The transfer covered ₱1,000 of the ₱3,000 deposit." class="admin-input mt-1"></textarea>
                <p class="admin-help">The guest sees this wording, so state the amount still owed and the deadline.</p>

                <div class="mt-3 flex justify-end">
                    <x-admin.button type="submit" variant="secondary">Request deposit top-up</x-admin.button>
                </div>
            </form>
        @endif
    </x-admin.panel>
@endif
