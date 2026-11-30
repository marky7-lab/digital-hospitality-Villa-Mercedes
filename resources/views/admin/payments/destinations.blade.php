<x-admin-layout>
    <x-slot name="header">QR payment accounts</x-slot>

    <x-admin.page-header
        title="QR payment accounts"
    >
        <x-slot:actions>
            <x-admin.button variant="secondary" :href="route('admin.payments.index')">Payment review</x-admin.button>
        </x-slot:actions>
    </x-admin.page-header>


    @php($activeCount = $destinations->where('is_active', true)->count())

    @if ($activeCount === 0)
        <div class="mb-5">
            <x-admin.notice variant="warning" title="No active QR accounts" :dismissible="false">
                Activate a receiving account so guests have a QR code for online deposits.
            </x-admin.notice>
        </div>
    @endif

    <details class="mb-5 rounded-xl border border-border bg-surface" @if($destinations->isEmpty() || $errors->getBag('default')->any()) open @endif>
        <summary class="cursor-pointer rounded-xl px-4 py-3 font-semibold text-primary sm:px-5">Add a QR account</summary>
        <div class="border-t border-border p-4 sm:p-5">
            <p class="mb-4 max-w-[70ch] text-sm text-text-muted">Confirm the recipient in the payment app before activating. When replacing an account, activate the replacement first.</p>

            <form method="POST" action="{{ route('admin.payment-destinations.store') }}" enctype="multipart/form-data"
                  x-data="{ provider: @js(old('method', 'gcash')) }">
                @csrf

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="method" class="admin-label">Provider</label>
                        <select id="method" name="method" x-model="provider" required class="admin-input mt-1"
                                @error('method') aria-invalid="true" aria-describedby="method-error" @enderror>
                            <option value="gcash" @selected(old('method', 'gcash') === 'gcash')>GCash</option>
                            <option value="maya" @selected(old('method') === 'maya')>Maya</option>
                            <option value="bank_transfer" @selected(old('method') === 'bank_transfer')>Bank transfer</option>
                        </select>
                        @error('method') <p id="method-error" class="mt-1 text-sm text-danger">{{ $message }}</p> @enderror
                    </div>

                    <div x-show="provider === 'bank_transfer'">
                        <label for="bank" class="admin-label">Bank <span class="text-text-muted">(optional)</span></label>
                        <input type="text" id="bank" name="bank" value="{{ old('bank') }}" maxlength="100" class="admin-input mt-1"
                               :disabled="provider !== 'bank_transfer'" @error('bank') aria-invalid="true" aria-describedby="bank-error" @enderror>
                        @error('bank') <p id="bank-error" class="mt-1 text-sm text-danger">{{ $message }}</p> @enderror
                    </div>

                    <div class="grid gap-4 sm:col-span-2 sm:grid-cols-2">
                        <div>
                            <label for="account_name" class="admin-label">Account name</label>
                            <input type="text" id="account_name" name="account_name" value="{{ old('account_name') }}" required maxlength="255" class="admin-input mt-1"
                                   @error('account_name') aria-invalid="true" aria-describedby="account-name-error" @enderror>
                            @error('account_name') <p id="account-name-error" class="mt-1 text-sm text-danger">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="account_number" class="admin-label">Account number</label>
                            <input type="text" id="account_number" name="account_number" value="{{ old('account_number') }}" required maxlength="100" inputmode="numeric" class="admin-input mt-1"
                                   @error('account_number') aria-invalid="true" aria-describedby="account-number-error" @enderror>
                            @error('account_number') <p id="account-number-error" class="mt-1 text-sm text-danger">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    <div class="sm:col-span-2">
                        <label for="qr" class="admin-label">QR image</label>
                        <input type="file" id="qr" name="qr" accept="image/png,image/jpeg" required
                               aria-describedby="qr-help @error('qr') qr-error @enderror" @error('qr') aria-invalid="true" @enderror
                               class="mt-1 block w-full text-sm text-text-muted file:mr-3 file:rounded-lg file:border-0 file:bg-primary-light file:px-4 file:py-2 file:font-semibold file:text-primary">
                        <p id="qr-help" class="admin-help">Use the resort-issued PNG or JPG, up to 5 MB. Keep the white border around the QR code so guests can scan it.</p>
                        @error('qr') <p id="qr-error" class="mt-1 text-sm text-danger">{{ $message }}</p> @enderror
                    </div>

                    <div class="sm:col-span-2">
                        <label class="flex items-start gap-2 text-sm text-text">
                            <input type="checkbox" name="verified_account" value="1" required
                                   @error('verified_account') aria-invalid="true" aria-describedby="upload-verification-error" @enderror
                                   class="mt-0.5 h-4 w-4 rounded border-border text-primary focus:ring-primary">
                            <span>I checked that the QR opens the correct resort account in the payment app.</span>
                        </label>
                        @error('verified_account') <p id="upload-verification-error" class="mt-1 text-sm text-danger">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div class="mt-5">
                    <x-admin.button type="submit">Upload and activate</x-admin.button>
                </div>
            </form>
        </div>
    </details>

    @if ($destinations->isNotEmpty())
        <div class="mb-3 flex flex-wrap items-baseline justify-between gap-2">
            <h2 class="text-base font-bold text-text">Receiving accounts</h2>
            <p class="text-sm text-text-muted">{{ $activeCount }} active · {{ $destinations->count() - $activeCount }} disabled</p>
        </div>

        <div class="grid gap-4 lg:grid-cols-2">
            @foreach ($destinations as $destination)
                @php($errorBag = 'qrAccount'.$destination->id)
                <x-admin.panel :title="$destination->method->label()">
                    <x-slot:actions>
                        <span @class(['rounded-full px-2.5 py-1 text-xs font-semibold', 'bg-muted text-text-muted' => ! $destination->is_active, 'bg-primary-light text-primary' => $destination->is_active])>
                            {{ $destination->is_active ? 'Active' : 'Disabled' }}
                        </span>
                    </x-slot:actions>

                    <div class="grid grid-cols-[auto_minmax(0,1fr)] items-start gap-3 sm:gap-4">
                        <img class="h-24 w-24 rounded-lg border border-border bg-white object-contain sm:h-28 sm:w-28"
                             width="112" height="112" loading="lazy"
                             src="{{ route('payment-destinations.image', $destination) }}"
                             alt="{{ $destination->method->label() }} payment QR">
                        <dl class="space-y-2 break-words text-sm">
                            <div>
                                <dt class="text-text-muted">Account name</dt>
                                <dd class="font-semibold text-text">{{ $destination->account_name }}</dd>
                            </div>
                            <div>
                                <dt class="text-text-muted">Account number</dt>
                                <dd class="font-mono text-text">{{ $destination->account_number }}</dd>
                            </div>
                            @if ($destination->bank)
                                <div>
                                    <dt class="text-text-muted">Bank</dt>
                                    <dd class="text-text">{{ $destination->bank }}</dd>
                                </div>
                            @endif
                        </dl>
                    </div>

                    <details class="mt-4 border-t border-border pt-2" @if($errors->getBag($errorBag)->any()) open @endif>
                        <summary class="cursor-pointer py-2 text-sm font-semibold text-primary">
                            {{ $destination->is_active ? 'Disable account' : 'Reactivate account' }}
                        </summary>
                        <form method="POST" action="{{ route('admin.payment-destinations.toggle', $destination) }}" class="space-y-3 pt-1">
                            @csrf
                            @method('PATCH')
                            <input type="hidden" name="is_active" value="{{ $destination->is_active ? 0 : 1 }}">

                            @if ($destination->is_active)
                                @if ($activeCount === 1)
                                    <p class="text-sm font-semibold text-danger">This is the last active account. Guests will have no QR code for new deposits until another account is active.</p>
                                @else
                                    <p class="text-sm text-text-muted">Guests will stop seeing this QR for new deposits. Recorded payments keep their original account details.</p>
                                @endif
                            @else
                                <label class="flex items-start gap-2 text-sm text-text">
                                    <input type="checkbox" name="verified_account" value="1" required
                                           @error('verified_account', $errorBag) aria-invalid="true" aria-describedby="activation-error-{{ $destination->id }}" @enderror
                                           class="mt-0.5 h-4 w-4 rounded border-border text-primary focus:ring-primary">
                                    <span>I checked that the QR opens the correct resort account in the payment app.</span>
                                </label>
                                @error('verified_account', $errorBag)
                                    <p id="activation-error-{{ $destination->id }}" class="text-sm text-danger">{{ $message }}</p>
                                @enderror
                            @endif

                            @error('is_active', $errorBag) <p class="text-sm text-danger">{{ $message }}</p> @enderror

                            <x-admin.button type="submit" :variant="$destination->is_active ? 'danger' : 'primary'">
                                {{ $destination->is_active ? 'Confirm disable' : 'Reactivate' }}
                            </x-admin.button>
                        </form>
                    </details>
                </x-admin.panel>
            @endforeach
        </div>
    @endif
</x-admin-layout>
