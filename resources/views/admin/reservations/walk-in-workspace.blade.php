<x-admin-layout>
    <x-slot name="header">Multi-service walk-in</x-slot>

    <x-admin.page-header
        title="Multi-service walk-in"
        :breadcrumbs="[
            ['label' => 'Reservations', 'url' => route('admin.reservations.index')],
            ['label' => 'Multi-service walk-in'],
        ]"
    >
        <x-slot name="actions">
            <x-admin.button variant="secondary" :href="route('admin.reservations.create')">Use single-space form</x-admin.button>
        </x-slot>
    </x-admin.page-header>

    @php
        $walkInConfig = [
            'facilities' => $bookableFacilities->map(fn($f) => [
                'id' => $f->id,
                'name' => $f->name,
                'type' => $f->facilityType?->slug,
                'type_label' => $f->facilityType?->name ?? 'Space',
                'max_capacity' => $f->maxGuestCount(),
                'included_capacity' => $f->includedGuestCount(),
                'pax_tiers' => $f->paxTiers(),
                'is_cottage' => $f->isCottage(),
                'is_hall' => $f->isFunctionHall(),
                'is_room' => $f->isRoom(),
                'is_package' => $f->isPackage(),
                'description' => $f->description,
                'status' => $f->status,
                'is_active' => (bool) $f->is_active,
                'photos' => collect([$f->cover_image_path ? \Illuminate\Support\Facades\Storage::disk('public')->url($f->cover_image_path) : null])
                    ->merge($f->galleryImages->where('is_active', true)->map(fn ($image) => $image->url()))->filter()->unique()->values(),
                'amenities' => $f->amenities->pluck('name'),
                'rate' => ($rate = $f->rateForPaxTier(null)) ? ['amount' => $rate->amount, 'unit' => $rate->unit] : null,
                'schedule' => app(\App\Services\ReservationSchedule::class)->configuration($f),
            ]),
            'sessions' => $swimmingSessions->map(fn($s) => [
                'id' => $s->id,
                'slug' => $s->slug,
                'name' => $s->name,
                'start_time' => substr($s->starts_at, 0, 5),
                'end_time' => substr($s->ends_at, 0, 5),
            ]),
            'availabilityUrl' => route('admin.reservations.walk-in.availability'),
            'storeUrl' => route('admin.reservations.walk-in.store'),
            'lookupUrl' => route('admin.reservations.lookup-guest'),
            'csrfToken' => csrf_token(),
            'today' => \App\Support\ResortTime::today()->toDateString(),
        ];
    @endphp

    <div x-data="walkInWorkspace()" data-admin-walkin-workspace class="space-y-6 pb-24">
        {{-- Service Quick-View Drawer --}}
        <div x-show="detailFacility" x-cloak @keydown.escape.window="closeDetails()" @keydown.tab="trapDetailFocus($event)" class="fixed inset-0 z-50" role="presentation">
            <div class="absolute inset-0 bg-black/60 backdrop-blur-xs transition-opacity" @click="closeDetails()"></div>
            <section role="dialog" aria-modal="true" aria-labelledby="admin-service-detail-title" class="absolute inset-y-0 right-0 w-full sm:max-w-xl overflow-y-auto bg-surface shadow-2xl p-6 border-l border-border" x-ref="detailSheet" tabindex="-1">
                <div class="flex items-start justify-between gap-4">
                    <div>
                        <span class="text-xs font-bold uppercase tracking-wider text-primary" x-text="detailFacility?.type_label"></span>
                        <h2 id="admin-service-detail-title" class="font-heading text-2xl font-bold text-text mt-0.5" x-text="detailFacility?.name"></h2>
                    </div>
                    <button type="button" @click="closeDetails()" class="rounded-lg border border-border p-2 text-text-muted hover:text-text hover:bg-muted" aria-label="Close service details">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>

                <template x-if="detailFacility?.photos.length">
                    <div class="mt-4 flex gap-2 overflow-x-auto pb-2">
                        <template x-for="photo in detailFacility.photos" :key="photo">
                            <img :src="photo" :alt="detailFacility.name" class="h-44 w-60 shrink-0 rounded-xl object-cover border border-border">
                        </template>
                    </div>
                </template>

                <div class="mt-4 space-y-4 text-sm">
                    <div>
                        <h3 class="font-semibold text-text uppercase text-xs tracking-wider">Description</h3>
                        <p class="mt-1 text-text-muted" x-text="detailFacility?.description || 'Description not yet published.'"></p>
                    </div>

                    <div>
                        <h3 class="font-semibold text-text uppercase text-xs tracking-wider">Inclusions &amp; Amenities</h3>
                        <p class="mt-1 text-text-muted" x-text="detailFacility?.amenities.length ? detailFacility.amenities.join(' · ') : 'Standard resort amenities.'"></p>
                    </div>

                    <div class="grid grid-cols-2 gap-3 p-3 bg-muted/40 rounded-xl border border-border">
                        <div>
                            <span class="text-xs text-text-muted uppercase">Capacity</span>
                            <p class="font-semibold text-text mt-0.5" x-text="detailFacility ? detailFacility.included_capacity + ' included (up to ' + detailFacility.max_capacity + ' guests)' : ''"></p>
                        </div>
                        <div>
                            <span class="text-xs text-text-muted uppercase">Base Rate</span>
                            <p class="font-bold text-primary mt-0.5" x-text="detailFacility?.rate ? formatPesos(detailFacility.rate.amount) + ' ' + detailFacility.rate.unit : 'Rate on inquiry'"></p>
                        </div>
                        <div>
                            <span class="text-xs text-text-muted uppercase">Operational Status</span>
                            <p class="font-semibold capitalize text-text mt-0.5" x-text="detailFacility?.status || 'available'"></p>
                        </div>
                        <div>
                            <span class="text-xs text-text-muted uppercase">Schedule Type</span>
                            <p class="font-semibold capitalize text-text mt-0.5" x-text="detailFacility ? detailFacility.schedule.mode : ''"></p>
                        </div>
                    </div>

                    <p class="text-xs text-text-muted">Strict operational rules apply: date, time, and session controls must be validated before booking.</p>
                </div>

                <div class="mt-6">
                    <button type="button" @click="addLine(detailFacility.id); closeDetails()" :disabled="lines.some(line => Number(line.facility_id) === detailFacility?.id)" class="w-full py-3 rounded-xl bg-primary text-white font-semibold hover:bg-primary-hover disabled:opacity-50 transition shadow-sm">
                        <span x-text="lines.some(line => Number(line.facility_id) === detailFacility?.id) ? 'Already in booking' : 'Add to walk-in booking'"></span>
                    </button>
                </div>
            </section>
        </div>

        {{-- Error Summary --}}
        <div x-ref="errorSummary" tabindex="-1" :class="errorMessage ? 'flex' : 'hidden'" x-cloak class="rounded-xl border border-danger bg-danger-light p-4 scroll-mt-24 text-danger items-start gap-3" role="alert">
            <svg class="w-5 h-5 shrink-0 mt-0.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
            <div class="flex-1">
                <p class="font-semibold text-sm">Check this reservation</p>
                <p class="text-sm mt-0.5" x-text="errorMessage"></p>
            </div>
            <button type="button" @click="errorMessage = ''" aria-label="Dismiss message" class="text-danger hover:opacity-75">&times;</button>
        </div>

        <nav aria-label="Reservation progress" class="rounded-xl border border-border bg-surface p-2">
            <ol class="grid grid-cols-2 gap-1 sm:grid-cols-4">
                <template x-for="(label, index) in ['Services', 'Schedule', 'Guest', 'Review']" :key="label">
                    <li>
                        <button type="button" @click="goToStep(index + 1)" :disabled="submitting || index + 1 > reachedStep"
                            :aria-current="step === index + 1 ? 'step' : null"
                            class="flex min-h-12 w-full items-center gap-2 rounded-lg px-3 text-left text-sm font-semibold disabled:text-text-muted"
                            :class="step === index + 1 ? 'bg-primary-light text-primary' : 'text-text hover:enabled:bg-muted'">
                            <span class="text-xs tabular-nums" aria-hidden="true" x-text="index + 1"></span>
                            <span x-text="label"></span>
                        </button>
                    </li>
                </template>
            </ol>
        </nav>

        <div class="grid grid-cols-1 xl:grid-cols-[minmax(0,1fr)_18rem] gap-5 items-start">
            
            {{-- Left Column: Interactive Stages --}}
            <div class="min-w-0 space-y-6">

                {{-- Services --}}
                <div x-show="step === 1" class="space-y-4">
                    <div class="rounded-xl border border-border bg-surface p-4 sm:p-6 space-y-4">
                        <div class="flex flex-wrap items-center justify-between gap-4">
                            <div>
                                <h2 tabindex="-1" x-ref="servicesHeading" class="scroll-mt-24 text-xl font-semibold text-text">Choose services</h2>
                                <p class="text-xs text-text-muted">Add the rooms, cottages, halls, or packages the guest wants.</p>
                            </div>
                        </div>

                        {{-- Filters --}}
                        <div class="flex flex-wrap gap-2" aria-label="Service categories">
                            <template x-for="category in ['All', 'room', 'cottage', 'function_hall', 'resort_package', 'other']" :key="category">
                                <button type="button" @click="categoryFilter = category" :aria-pressed="categoryFilter === category" class="shrink-0 min-h-11 rounded-lg px-3 text-xs font-semibold border border-border transition" :class="categoryFilter === category ? 'bg-primary text-white border-primary' : 'bg-surface text-text hover:bg-muted'" x-text="category === 'All' ? 'All spaces' : category.replaceAll('_', ' ')"></button>
                            </template>
                        </div>

                        <div class="flex flex-wrap items-end justify-between gap-3">
                            <div class="w-full sm:max-w-xs">
                                <label for="walk-in-service-search" class="admin-label">Find a service</label>
                                <input id="walk-in-service-search" type="search" x-model="serviceSearch" class="admin-input mt-1">
                            </div>
                            <button type="button" @click="goToStep(2)" x-show="lines.length" class="min-h-12 rounded-lg bg-primary px-4 text-sm font-semibold text-white hover:bg-primary-hover">
                                Set schedule (<span x-text="lines.length"></span>)
                            </button>
                        </div>
                        <p x-show="!filteredFacilities.length" class="rounded-lg bg-muted p-4 text-sm text-text-muted">No services found. Try a different name or category.</p>
                        <ul class="divide-y divide-border border-y border-border" aria-label="Services">
                            <template x-for="fac in filteredFacilities" :key="fac.id">
                                <li class="flex flex-wrap items-center justify-between gap-3 py-3">
                                    <div class="min-w-0">
                                        <h3 class="font-semibold text-text" x-text="fac.name"></h3>
                                        <p class="text-sm text-text-muted" x-text="fac.type_label + ' · Up to ' + fac.max_capacity + ' guests'"></p>
                                        <p class="text-sm text-text" x-text="fac.rate ? formatPesos(fac.rate.amount) + ' ' + fac.rate.unit : 'Rate on inquiry'"></p>
                                    </div>
                                    <div class="flex gap-2">
                                        <button type="button" @click="openDetails(fac, $event.currentTarget)" :aria-label="'Details for ' + fac.name" class="min-h-12 rounded-lg border border-border px-3 text-sm font-semibold text-text hover:bg-muted">Details</button>
                                        <button type="button" @click="lines.some(line => Number(line.facility_id) === fac.id) ? removeLine(lines.findIndex(line => Number(line.facility_id) === fac.id)) : addLine(fac.id)"
                                            :aria-pressed="lines.some(line => Number(line.facility_id) === fac.id)" :aria-label="'Include ' + fac.name"
                                            class="min-h-12 min-w-20 rounded-lg border border-border px-3 text-sm font-semibold"
                                            :class="lines.some(line => Number(line.facility_id) === fac.id) ? 'bg-primary-light text-primary' : 'bg-surface text-primary hover:bg-muted'"
                                            x-text="lines.some(line => Number(line.facility_id) === fac.id) ? 'Added' : 'Add'"></button>
                                    </div>
                                </li>
                            </template>
                        </ul>

                        <div class="flex flex-wrap items-center justify-between gap-3 pt-3 border-t border-border">
                            <button type="button" @click="goToStep(2)" class="px-5 py-2.5 rounded-lg bg-primary text-white font-semibold hover:bg-primary-hover disabled:opacity-50 transition text-sm">
                                Set schedule (<span x-text="lines.length"></span>)
                            </button>
                        </div>
                    </div>
                </div>

                {{-- Schedule --}}
                <div x-show="step === 2" x-ref="scheduleFields" class="space-y-4">
                    <div class="rounded-xl border border-border bg-surface p-4 sm:p-6 space-y-4">
                        <div class="flex items-center justify-between">
                            <div>
                                <h2 tabindex="-1" x-ref="scheduleHeading" class="scroll-mt-24 text-xl font-semibold text-text">Set dates and check availability</h2>
                                <p class="text-xs text-text-muted">Set dates and guest counts for each service. Resolve any conflicts before continuing.</p>
                            </div>
                            <button type="button" @click="goToStep(1)" class="text-xs font-semibold text-primary hover:underline">+ Add more services</button>
                        </div>

                        <template x-if="lines.length === 0">
                            <div class="p-8 text-center border border-dashed border-border rounded-xl">
                                <p class="text-sm text-text-muted">No services added to booking yet.</p>
                                <button type="button" @click="goToStep(1)" class="mt-2 text-sm font-semibold text-primary hover:underline">Choose services</button>
                            </div>
                        </template>

                        <div class="space-y-4">
                            <template x-for="(line, index) in lines" :key="line.facility_id">
                                <div class="rounded-xl border border-border p-4 bg-muted/20 space-y-3" :class="lineCardBorderClass(index)">
                                    <div class="flex items-center justify-between">
                                        <div class="flex items-center gap-2">
                                            <span class="w-5 h-5 rounded-full bg-primary/10 text-primary font-bold text-xs flex items-center justify-center" x-text="index + 1"></span>
                                            <h3 class="font-heading text-sm font-bold text-text" x-text="facilityName(line.facility_id)"></h3>
                                        </div>
                                        <button type="button" @click="removeLine(index)" class="text-xs text-danger hover:underline">Remove</button>
                                    </div>

                                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs">
                                        {{-- Cottage: Visit Date + Active Session --}}
                                        <template x-if="isCottage(line.facility_id)">
                                            <div class="contents">
                                                <div>
                                                    <label :for="'walk-in-visit-' + line.facility_id" class="admin-label">Visit date</label>
                                                    <x-date-picker>
                                                        <input :id="'walk-in-visit-' + line.facility_id" type="date" x-model="line.date" @change="onInputChanged()" :min="today" required class="admin-input mt-1">
                                                    </x-date-picker>
                                                </div>
                                                <div>
                                                    <label :for="'walk-in-session-' + line.facility_id" class="admin-label">Swimming session</label>
                                                    <select :id="'walk-in-session-' + line.facility_id" x-model="line.swimming_session_id" @change="onInputChanged()" class="admin-input mt-1">
                                                        <template x-for="sess in config.sessions" :key="sess.id">
                                                            <option :value="sess.id" x-text="sess.name + ' (' + sess.start_time + '–' + sess.end_time + ')'"></option>
                                                        </template>
                                                    </select>
                                                </div>
                                            </div>
                                        </template>

                                        {{-- Room: Arrival Date (2PM) to Departure Date (12PM) --}}
                                        <template x-if="isRoom(line.facility_id)">
                                            <div class="contents">
                                                <div>
                                                    <label :for="'walk-in-arrival-' + line.facility_id" class="admin-label">Check in date (2:00 PM)</label>
                                                    <x-date-picker>
                                                        <input :id="'walk-in-arrival-' + line.facility_id" type="date" :value="datePart(line.check_in)" @input="setRoomDate(line, 'check_in', $event.target.value)" :min="today" required class="admin-input mt-1">
                                                    </x-date-picker>
                                                </div>
                                                <div>
                                                    <label :for="'walk-in-departure-' + line.facility_id" class="admin-label">Check out date (12:00 PM)</label>
                                                    <x-date-picker>
                                                        <input :id="'walk-in-departure-' + line.facility_id" type="date" :value="datePart(line.check_out)" @input="setRoomDate(line, 'check_out', $event.target.value)" :min="datePart(line.check_in) || today" required class="admin-input mt-1">
                                                    </x-date-picker>
                                                </div>
                                            </div>
                                        </template>

                                        {{-- Hall: Event Date + Slot --}}
                                        <template x-if="isHall(line.facility_id)">
                                            <div class="contents">
                                                <div>
                                                    <label :for="'walk-in-event-' + line.facility_id" class="admin-label">Event date</label>
                                                    <x-date-picker>
                                                        <input :id="'walk-in-event-' + line.facility_id" type="date" :value="datePart(line.check_in)" @change="setHallSlot(line, $event.target.value, line.hall_slot || '09:00|13:00'); onInputChanged()" :min="today" required class="admin-input mt-1">
                                                    </x-date-picker>
                                                </div>
                                                <div>
                                                    <label :for="'walk-in-block-' + line.facility_id" class="admin-label">Time block</label>
                                                    <select :id="'walk-in-block-' + line.facility_id" x-model="line.hall_slot" @change="setHallSlot(line, datePart(line.check_in), line.hall_slot); onInputChanged()" class="admin-input mt-1">
                                                        <template x-if="facility(line.facility_id)?.schedule.mode === 'opal'">
                                                            <optgroup label="Opal Hall">
                                                                <option value="09:00|17:00">9:00 AM – 5:00 PM</option>
                                                                <option value="17:00|22:00">5:00 PM – 10:00 PM</option>
                                                            </optgroup>
                                                        </template>
                                                        <template x-if="facility(line.facility_id)?.schedule.mode !== 'opal'">
                                                            <optgroup label="Standard blocks">
                                                                <option value="09:00|13:00">9:00 AM – 1:00 PM</option>
                                                                <option value="13:00|17:00">1:00 PM – 5:00 PM</option>
                                                                <option value="17:00|21:00">5:00 PM – 9:00 PM</option>
                                                            </optgroup>
                                                        </template>
                                                    </select>
                                                </div>
                                            </div>
                                        </template>

                                        {{-- Package --}}
                                        <template x-if="isPackage(line.facility_id)">
                                            <div class="contents">
                                                <div>
                                                    <label :for="'walk-in-package-' + line.facility_id" class="admin-label">Package check in date</label>
                                                    <x-date-picker>
                                                        <input :id="'walk-in-package-' + line.facility_id" type="date" :value="datePart(line.check_in)" @change="setPackageDate(line, $event.target.value); onInputChanged()" :min="today" required class="admin-input mt-1">
                                                    </x-date-picker>
                                                </div>
                                                <div class="flex items-center text-xs text-text-muted pt-4">
                                                    <span x-text="facility(line.facility_id)?.schedule.label || 'Standard package hours'"></span>
                                                </div>
                                            </div>
                                        </template>

                                        {{-- Other or Manual fallback --}}
                                        <template x-if="!isCottage(line.facility_id) && !isRoom(line.facility_id) && !isHall(line.facility_id) && !isPackage(line.facility_id)">
                                            <div class="contents">
                                                <div>
                                                    <label :for="'walk-in-manual-in-' + line.facility_id" class="admin-label">Check-in</label>
                                                    <input :id="'walk-in-manual-in-' + line.facility_id" type="datetime-local" x-model="line.check_in" @change="onInputChanged()" required class="admin-input mt-1">
                                                </div>
                                                <div>
                                                    <label :for="'walk-in-manual-out-' + line.facility_id" class="admin-label">Check-out</label>
                                                    <input :id="'walk-in-manual-out-' + line.facility_id" type="datetime-local" x-model="line.check_out" @change="onInputChanged()" required class="admin-input mt-1">
                                                </div>
                                            </div>
                                        </template>

                                        <div class="space-y-2">
                                            <div>
                                                <label :for="'walk-in-count-' + line.facility_id" class="admin-label">Guest count</label>
                                                <input :id="'walk-in-count-' + line.facility_id" type="number" x-model.number="line.guest_count" @change="onInputChanged()" min="1" :max="maxCapacity(line.facility_id)" class="admin-input mt-1" required>
                                            </div>
                                            <details class="rounded-lg border border-border px-2.5" :open="line.children_count > 0 || line.infants_count > 0">
                                                <summary class="min-h-11 cursor-pointer py-3 text-sm font-medium text-text">Children and infants</summary>
                                                <div class="space-y-2 pb-3">
                                                    <label class="admin-label">Older children (included in the guest count)<input type="number" min="0" :max="line.guest_count" x-model.number="line.children_count" @change="onInputChanged()" class="admin-input mt-1"></label>
                                                    <label x-show="isRoom(line.facility_id) || isPackage(line.facility_id)" class="admin-label">Infants under one (free and counted separately)<input type="number" min="0" max="500" x-model.number="line.infants_count" @change="onInputChanged()" class="admin-input mt-1"></label>
                                                </div>
                                            </details>
                                        </div>

                                        <template x-if="isRoom(line.facility_id)">
                                            <div>                                                    <div x-show="datePart(line.check_in) === datePart(line.check_out)">
                                                        <label class="admin-label">Same-day check in<input type="time" :value="line.check_in.slice(11,16)" @input="line.check_in = datePart(line.check_in) + ' ' + $event.target.value; line.early_check_in_hours = 0; onInputChanged()" class="admin-input"></label>
                                                        <label class="admin-label">Same-day check out<input type="time" :value="line.check_out.slice(11,16)" @input="line.check_out = datePart(line.check_in) + ' ' + $event.target.value; onInputChanged()" class="admin-input"></label>
                                                        <p class="text-xs">One full room base rate, no automatic early or late fee.</p>
                                                    </div>
                                                    <label :for="'walk-in-early-' + line.facility_id" class="admin-label">Staff-arranged early check in (hours)</label>
                                                <select :id="'walk-in-early-' + line.facility_id" x-model.number="line.early_check_in_hours" @change="onInputChanged()" class="admin-input mt-1">
                                                    <option value="0">Standard (None)</option>
                                                    <option value="1">1 hour</option>
                                                    <option value="2">2 hours</option>
                                                    <template x-for="hours in [3,4,5,6,7,8,9,10,11,12]" :key="hours"><option :value="hours" x-text="hours + ' hours (staff arrangement)'"></option></template>
                                                </select>
                                            </div>
                                        </template>
                                    </div>

                                    <div class="pt-2 flex justify-between items-center text-xs border-t border-border">
                                        <div class="flex items-center gap-1.5 font-medium">
                                            <template x-if="checking">
                                                <span class="text-text-muted">Checking…</span>
                                            </template>
                                            <template x-if="!checking && evaluation?.lines?.[index]">
                                                <span :class="lineIsAvailable(index) ? 'text-success font-semibold' : 'text-danger font-semibold'" x-text="lineStatusText(index)"></span>
                                            </template>
                                            <template x-if="!checking && !evaluation?.lines?.[index]">
                                                <span class="text-text-muted">Choose schedule to verify</span>
                                            </template>
                                        </div>
                                        <span class="font-bold text-sm text-text" x-text="lineEstimate(index) === null ? '—' : formatPesos(lineEstimate(index))"></span>
                                    </div>
                                </div>
                            </template>
                        </div>

                        <div class="flex flex-wrap items-center justify-between gap-3 pt-3 border-t border-border">
                            <button type="button" @click="goToStep(1)" class="text-xs font-semibold text-text-muted hover:underline">Back to services</button>
                            <button type="button" @click="goToStep(3)" :disabled="checking" class="min-h-12 px-5 py-2.5 rounded-lg bg-primary text-white font-semibold hover:bg-primary-hover transition text-sm">
                                Continue to guest
                            </button>
                        </div>
                    </div>
                </div>

                {{-- Lead guest --}}
                <div x-show="step === 3" class="rounded-xl border border-border bg-surface p-4 sm:p-6 space-y-4">
                    <div>
                        <h2 tabindex="-1" x-ref="guestHeading" class="scroll-mt-24 text-xl font-semibold text-text">Lead guest</h2>
                        <p class="text-xs text-text-muted">Look up a returning guest or enter their details below.</p>
                    </div>

                    <div class="relative">
                        <label for="walk-in-guest-search" class="admin-label">Search existing customer by email, phone, or name</label>
                        <input id="walk-in-guest-search" type="search" x-model="searchQuery" @input="searchResults = []; searchStatus = ''" @input.debounce.300ms="searchGuest()" placeholder="e.g. maria@example.com or 09171234567" class="admin-input mt-1">
                        <p role="status" class="admin-help" x-text="searchStatus"></p>

                        <template x-if="searchResults.length > 0">
                            <ul class="mt-2 max-h-48 overflow-y-auto divide-y divide-border rounded-lg border border-border">
                                <template x-for="cust in searchResults" :key="cust.id">
                                    <li><button type="button" @click="selectGuest(cust)" class="block min-h-12 w-full p-3 text-left text-sm hover:bg-muted">
                                        <p class="font-semibold text-text" x-text="cust.name"></p>
                                        <p class="text-xs text-text-muted" x-text="cust.email + ' · ' + cust.phone"></p>
                                    </button></li>
                                </template>
                            </ul>
                        </template>
                    </div>

                    <div x-ref="guestFields" class="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-2">
                        <div x-show="guest.existing_user_id" class="flex flex-wrap items-center justify-between gap-2 rounded-lg bg-muted px-3 py-2 sm:col-span-2">
                            <span class="text-sm text-text">Linked customer account</span>
                            <button type="button" @click="guest.existing_user_id = null; searchQuery = ''; searchResults = []" class="min-h-11 text-sm font-semibold text-primary hover:underline">Unlink account</button>
                        </div>
                        <div>
                            <label for="walk-in-guest-name" class="admin-label">Full name</label>
                            <input id="walk-in-guest-name" x-ref="guestName" type="text" x-model.trim="guest.guest_name" maxlength="255" pattern="(?=.*\p{L})[\p{L}\p{M} .'’\-]+" title="Use letters, spaces, apostrophes, periods, or hyphens." class="admin-input mt-1" required>
                        </div>
                        <div>
                            <label for="walk-in-guest-email" class="admin-label">Email address</label>
                            <input id="walk-in-guest-email" type="email" x-model.trim="guest.guest_email" maxlength="255" class="admin-input mt-1" required>
                        </div>
                        <div>
                            <label for="walk-in-phone" class="admin-label">Mobile number</label>
                            <input id="walk-in-phone" type="tel" inputmode="numeric" autocomplete="tel-national" pattern="09[0-9]{9}" maxlength="11" data-ph-mobile x-model="guest.guest_phone" placeholder="09171234567" aria-describedby="walk-in-phone-help" class="admin-input mt-1" required>
                            <p id="walk-in-phone-help" class="admin-help">Enter 11 digits starting with 09.</p>
                        </div>
                        <div>
                            <label for="walk-in-guest-place-of-origin" class="admin-label">Place of origin / City</label>
                            <input id="walk-in-guest-place-of-origin" type="text" x-model.trim="guest.guest_place_of_origin" maxlength="255" class="admin-input mt-1" required>
                        </div>
                        <div>
                            <label for="walk-in-guest-nationality" class="admin-label">Nationality</label>
                            <input id="walk-in-guest-nationality" type="text" x-model.trim="guest.guest_nationality" maxlength="100" class="admin-input mt-1" required>
                        </div>
                        <div>
                            <label for="walk-in-guest-company" class="admin-label">Company / Group (optional)</label>
                            <input id="walk-in-guest-company" type="text" x-model.trim="guest.guest_company" maxlength="255" class="admin-input mt-1">
                        </div>
                        <div>
                            <label for="walk-in-guest-valid-id" class="admin-label">Valid ID type</label>
                            <select id="walk-in-guest-valid-id" x-model="guest.guest_valid_id" class="admin-input mt-1" required>
                                <option value="">Select ID type…</option>
                                @foreach (\App\Enums\GuestIdType::cases() as $idType)
                                    <option value="{{ $idType->value }}">{{ $idType->label() }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label for="walk-in-guest-gender" class="admin-label">Gender</label>
                            <select id="walk-in-guest-gender" x-model="guest.guest_gender" class="admin-input mt-1" required>
                                <option value="">Select gender…</option>
                                @foreach (\App\Enums\GuestGender::cases() as $gender)
                                    <option value="{{ $gender->value }}">{{ $gender->label() }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center justify-between gap-3 pt-3">
                        <button type="button" @click="goToStep(2)" class="min-h-12 text-sm font-semibold text-primary hover:underline">Back to schedule</button>
                        <button type="button" @click="goToStep(4)" class="px-5 py-2.5 rounded-lg bg-primary text-white font-semibold hover:bg-primary-hover transition text-sm">
                            Review reservation
                        </button>
                    </div>
                </div>

                {{-- Review --}}
                <div x-show="step === 4" class="rounded-xl border border-border bg-surface p-4 sm:p-6 space-y-5">
                    <div>
                        <h2 tabindex="-1" x-ref="reviewHeading" class="scroll-mt-24 text-xl font-semibold text-text">Review and create</h2>
                        <p class="text-xs text-text-muted">Confirm the guest, services, dates, and estimated charges.</p>
                    </div>

                    {{-- Guest Summary Card --}}
                    <div class="p-4 bg-muted/30 rounded-xl border border-border space-y-1 text-xs">
                        <span class="font-bold uppercase tracking-wider text-primary">Lead guest</span>
                        <p class="text-sm font-bold text-text" x-text="guest.guest_name"></p>
                        <p class="text-text-muted" x-text="guest.guest_email + ' · ' + guest.guest_phone + ' · ' + guest.guest_place_of_origin"></p>
                    </div>

                    {{-- Service Line Summary --}}
                    <div class="divide-y divide-border">
                        <template x-for="(line, index) in lines" :key="line.facility_id">
                            <div class="py-3 flex items-center justify-between text-xs">
                                <div>
                                    <p class="font-bold text-text text-sm" x-text="facilityName(line.facility_id)"></p>
                                    <p class="text-text-muted" x-text="lineScheduleLabel(line) + ' · ' + line.guest_count + ' guests'"></p>
                                </div>
                                <div class="text-right">
                                    <p class="font-bold text-text text-sm" x-text="lineEstimate(index) === null ? '—' : formatPesos(lineEstimate(index))"></p>
                                    <span :class="lineIsAvailable(index) ? 'text-success' : 'text-danger'" x-text="lineStatusText(index)"></span>
                                </div>
                            </div>
                        </template>
                    </div>

                    {{-- Creation Mode Switch --}}
                    <fieldset class="space-y-2">
                        <legend class="admin-label font-semibold">Reservation status</legend>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs">
                            <label class="flex items-start gap-2 p-3 rounded-lg border border-border cursor-pointer hover:bg-muted" :class="creationAction === 'approve' ? 'border-primary ring-1 ring-primary bg-primary-light/10' : ''">
                                <input type="radio" value="approve" x-model="creationAction" class="mt-0.5 text-primary">
                                <div>
                                    <span class="font-bold text-text">Create and approve</span>
                                    <p class="text-text-muted mt-0.5">Creates an approved reservation.</p>
                                </div>
                            </label>
                            <label class="flex items-start gap-2 p-3 rounded-lg border border-border cursor-pointer hover:bg-muted" :class="creationAction === 'pending' ? 'border-primary ring-1 ring-primary bg-primary-light/10' : ''">
                                <input type="radio" value="pending" x-model="creationAction" class="mt-0.5 text-primary">
                                <div>
                                    <span class="font-bold text-text">Save as pending</span>
                                    <p class="text-text-muted mt-0.5">Sends the reservation to the approval queue.</p>
                                </div>
                            </label>
                        </div>
                    </fieldset>

                    {{-- Staff Notes --}}
                    <div>
                        <label class="block text-sm"><input type="checkbox" x-model="petsIncluded"> Pets included: <x-amount :value="500" /> once per booking; diapers and cage or leash required; no pool entry.</label>
                        <label for="walk-in-notes" class="admin-label mt-3">Internal front desk notes (optional)</label>
                        <textarea id="walk-in-notes" x-model="adminNotes" rows="2" maxlength="1000" class="admin-input mt-1"></textarea>
                    </div>

                    <details class="rounded-lg border border-border px-3">
                        <summary class="min-h-11 cursor-pointer py-3 text-sm font-semibold text-text">Record a scheduling exception</summary>
                        <label for="walk-in-exception" class="admin-label">Reason for the audit log</label>
                        <input id="walk-in-exception" type="text" x-model="overrideReason" maxlength="1000" class="admin-input mt-1" aria-describedby="walk-in-exception-help">
                        <p id="walk-in-exception-help" class="admin-help mb-3">Availability checks still apply.</p>
                    </details>

                    <div class="flex flex-wrap items-center justify-between gap-3 pt-3 border-t border-border">
                        <button type="button" @click="goToStep(3)" class="text-xs font-semibold text-text-muted hover:underline">Back to guest</button>
                        <button type="button" @click="submitWalkIn()" :disabled="submitting || checking" class="px-6 py-3 rounded-lg bg-primary text-white font-semibold hover:bg-primary-hover disabled:opacity-50 transition shadow-sm text-sm">
                            <span x-show="!submitting" x-text="creationAction === 'approve' ? 'Create Approved Walk-in Booking' : 'Create Pending Booking Request'"></span>
                            <span x-show="submitting">Saving grouped booking…</span>
                        </button>
                    </div>
                </div>

            </div>

            {{-- Right Column: Persistent Sticky Basket --}}
            <div class="xl:sticky xl:top-20 rounded-xl border border-border bg-surface p-4 sm:p-6 space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-border pb-3">
                    <h3 class="font-semibold text-text">Reservation summary</h3>
                    <button type="button" @click="checkAvailability()" :disabled="checking || !lines.length || submitting" class="text-xs font-semibold text-primary hover:underline flex items-center gap-1">
                        <svg class="w-3.5 h-3.5" :class="{ 'animate-spin': checking }" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                        Check again
                    </button>
                </div>

                <p x-show="!lines.length" class="text-sm text-text-muted">Services you add will appear here.</p>
                <p role="status" class="text-sm text-text-muted" x-text="availabilityError || (checking ? 'Checking availability…' : (evaluation?.all_available ? 'All services available' : ''))"></p>
                <div class="space-y-3 max-h-64 overflow-y-auto divide-y divide-border">
                    <template x-for="(line, index) in lines" :key="line.facility_id">
                        <div class="pt-2 first:pt-0 space-y-1">
                            <div class="flex items-start justify-between gap-2">
                                <span class="font-semibold text-xs text-text truncate" x-text="facilityName(line.facility_id)"></span>
                                <span class="text-xs font-bold text-text" x-text="lineEstimate(index) === null ? '—' : formatPesos(lineEstimate(index))"></span>
                            </div>
                            <div class="flex items-center justify-between text-[11px] text-text-muted">
                                <span x-text="line.guest_count + ' pax'"></span>
                                <span :class="lineIsAvailable(index) ? 'text-success' : 'text-danger'" x-text="lineStatusText(index)"></span>
                            </div>
                        </div>
                    </template>
                </div>

                <div class="space-y-2 text-sm border-t border-border pt-4">
                    <div class="flex justify-between text-text-muted">
                        <span>Services selected</span>
                        <span class="font-semibold text-text" x-text="lines.length"></span>
                    </div>
                    <div class="flex justify-between text-text-muted">
                        <span>Overall stay</span>
                        <span class="text-xs font-medium text-text text-right" x-text="overallStayLabel"></span>
                    </div>
                    <div class="flex justify-between text-text-muted pt-1 border-t border-border">
                        <span class="font-bold text-text">Estimated total</span>
                        <span class="font-bold text-lg text-primary" x-text="evaluation?.all_available ? formatPesos(totalEstimate) : '—'"></span>
                    </div>
                    <div class="flex justify-between text-xs text-text-muted">
                        <span>50% deposit</span>
                        <span class="font-semibold text-text" x-text="evaluation?.all_available ? formatPesos(Math.ceil(Math.round(totalEstimate * 100) / 2) / 100) : '—'"></span>
                    </div>
                </div>

            </div>

        </div>
    </div>

    <script type="application/json" id="walk-in-config">@json($walkInConfig)</script>

    <script>
        document.addEventListener('alpine:init', () => {
            const config = JSON.parse(document.getElementById('walk-in-config').textContent);

            Alpine.data('walkInWorkspace', () => ({
                config: config,
                step: 1,
                reachedStep: 1,
                today: config.today,
                lines: [],
                searchQuery: '',
                searchResults: [],
                searchStatus: '',
                categoryFilter: 'All',
                serviceSearch: '',
                detailFacility: null,
                detailOpener: null,
                evaluation: null,
                checking: false,
                availabilityRequest: 0,
                availabilityError: '',
                submitting: false,
                errorMessage: '',
                adminNotes: '',
                petsIncluded: false,
                overrideReason: '',
                creationAction: 'approve',
                guest: {
                    existing_user_id: null,
                    guest_name: '',
                    guest_email: '',
                    guest_phone: '',
                    guest_place_of_origin: '',
                    guest_nationality: 'Filipino',
                    guest_company: '',
                    guest_valid_id: '',
                    guest_gender: '',
                },

                get filteredFacilities() {
                    const query = this.serviceSearch.trim().toLowerCase();
                    return this.config.facilities.filter(f =>
                        (this.categoryFilter === 'All' || f.type === this.categoryFilter) && f.name.toLowerCase().includes(query)
                    );
                },

                openDetails(facility, opener) {
                    this.detailFacility = facility;
                    this.detailOpener = opener;
                    this.$nextTick(() => this.$refs.detailSheet?.focus());
                },

                closeDetails() {
                    this.detailFacility = null;
                    this.$nextTick(() => this.detailOpener?.focus());
                },

                trapDetailFocus(event) {
                    const controls = [...this.$refs.detailSheet.querySelectorAll('button:not([disabled]), a[href], input, select')];
                    if (!controls.length) return;
                    const first = controls[0], last = controls[controls.length - 1];
                    if (event.shiftKey && document.activeElement === first) { event.preventDefault(); last.focus(); }
                    else if (!event.shiftKey && document.activeElement === last) { event.preventDefault(); first.focus(); }
                },

                addLine(facilityId) {
                    if (this.lines.some(l => Number(l.facility_id) === Number(facilityId))) return;
                    const defaultFac = this.facility(facilityId);
                    this.lines.push({
                        facility_id: defaultFac ? defaultFac.id : '',
                        check_in: defaultFac && defaultFac.is_room ? (this.today + ' 14:00') : '',
                        check_out: defaultFac && defaultFac.is_room ? (this.nextDate(this.today) + ' 12:00') : '',
                        date: this.today,
                        swimming_session_id: this.config.sessions[0]?.id || '',
                        session: this.config.sessions[0]?.slug || '',
                        hall_slot: defaultFac?.schedule.mode === 'opal' ? '09:00|17:00' : '09:00|13:00',
                        guest_count: 1,
                        infants_count: 0,
                        children_count: 0,
                        early_check_in_hours: 0,
                        late_check_out_hours: 0,
                    });
                    this.onInputChanged();
                },

                removeLine(index) {
                    this.lines.splice(index, 1);
                    this.onInputChanged();
                },

                facility(id) {
                    return this.config.facilities.find(f => f.id === Number(id));
                },

                facilityName(id) {
                    return this.facility(id)?.name || 'Selected space';
                },

                isCottage(id) { return Boolean(this.facility(id)?.is_cottage); },
                isRoom(id) { return Boolean(this.facility(id)?.is_room); },
                isHall(id) { return Boolean(this.facility(id)?.is_hall); },
                isPackage(id) { return Boolean(this.facility(id)?.is_package); },
                maxCapacity(id) { return this.facility(id)?.max_capacity || 10; },

                datePart(value) { return value ? String(value).slice(0, 10) : ''; },

                nextDate(value) {
                    const date = new Date(value + 'T00:00:00Z');
                    date.setUTCDate(date.getUTCDate() + 1);
                    return date.toISOString().slice(0, 10);
                },

                setRoomDate(line, field, date) {
                    line[field] = date ? date + (field === 'check_in' ? ' 14:00' : ' 12:00') : '';
                    const arrival = this.datePart(line.check_in);
                    const departure = this.datePart(line.check_out);
                    if (arrival && departure && arrival > departure) {
                        line.check_out = this.nextDate(arrival) + ' 12:00';
                    }
                    if (arrival && arrival === departure) {
                        line.check_in = arrival + ' 09:00';
                        line.check_out = arrival + ' 17:00';
                        line.early_check_in_hours = 0;
                    } else if (line.check_in && line.check_out) {
                        line.check_in = arrival + ' 14:00';
                        line.check_out = this.datePart(line.check_out) + ' 12:00';
                    }
                    this.onInputChanged();
                },

                setHallSlot(line, date, slot) {
                    line.check_in = line.check_out = '';
                    if (!date || !slot) return;
                    const [start, end] = slot.split('|');
                    line.hall_slot = slot;
                    line.check_in = date + ' ' + start;
                    line.check_out = date + ' ' + end;
                },

                setPackageDate(line, date) {
                    const schedule = this.facility(line.facility_id)?.schedule;
                    line.check_in = line.check_out = '';
                    if (!date || !schedule?.start || !schedule?.end) return;
                    line.check_in = date + ' ' + schedule.start;
                    line.check_out = (schedule.overnight ? this.nextDate(date) : date) + ' ' + schedule.end;
                },

                onInputChanged() {
                    clearTimeout(this.timer);
                    this.availabilityRequest++;
                    this.evaluation = null;
                    this.availabilityError = '';
                    this.checking = false;
                    this.reachedStep = Math.min(this.reachedStep, this.lines.length ? 2 : 1);
                    this.errorMessage = '';
                    if (this.step === 2 && this.lines.length) {
                        this.timer = setTimeout(() => this.checkAvailability(), 400);
                    }
                },

                async checkAvailability() {
                    clearTimeout(this.timer);
                    if (this.lines.length === 0) return;
                    const request = ++this.availabilityRequest;
                    this.checking = true;
                    this.evaluation = null;
                    this.availabilityError = '';
                    try {
                        const res = await fetch(this.config.availabilityUrl, {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': this.config.csrfToken,
                            },
                            body: JSON.stringify({ lines: this.lines }),
                        });
                        const data = await res.json();
                        if (request !== this.availabilityRequest) return;
                        if (!res.ok || !data.success) {
                            this.availabilityError = Object.values(data.errors || {}).flat()[0] || 'Availability could not be checked. Try again.';
                            return;
                        }
                        this.evaluation = data.data;
                        return this.evaluation;
                    } catch (e) {
                        if (request === this.availabilityRequest) this.availabilityError = 'Could not reach the server. Check your connection and try again.';
                    } finally {
                        if (request === this.availabilityRequest) this.checking = false;
                    }
                },

                get totalEstimate() {
                    return this.evaluation ? this.evaluation.total_estimate + (this.petsIncluded ? 500 : 0) : 0;
                },

                get overallStayLabel() {
                    if (!this.evaluation || !this.evaluation.visit_window) return 'Calculated on schedule';
                    return this.evaluation.visit_window.start.slice(0, 10) + ' to ' + this.evaluation.visit_window.end.slice(0, 10);
                },

                lineEstimate(index) {
                    return this.evaluation?.lines?.[index]?.quoted_amount ?? null;
                },

                lineIsAvailable(index) {
                    return Boolean(this.evaluation?.lines?.[index]?.is_available);
                },

                lineStatusText(index) {
                    const l = this.evaluation?.lines?.[index];
                    if (!l) return this.checking ? 'Checking…' : 'Awaiting availability check';
                    return l.is_available ? 'Available' : ((l.status || 'Unavailable') + ': ' + (l.reason || 'Choose a different period.'));
                },

                lineCardBorderClass(index) {
                    if (!this.evaluation?.lines?.[index]) return '';
                    return this.lineIsAvailable(index) ? 'border-success/60' : 'border-danger/60';
                },

                lineScheduleLabel(line) {
                    if (this.isCottage(line.facility_id)) {
                        const session = this.config.sessions.find(item => Number(item.id) === Number(line.swimming_session_id));
                        return (line.date || 'Date') + ' · ' + (session?.name || 'Choose a session');
                    }
                    return (line.check_in || 'Check-in') + ' to ' + (line.check_out || 'Check-out');
                },

                formatPesos(amount) {
                    return window.pesos(amount);
                },

                async searchGuest() {
                    const query = this.searchQuery.trim();
                    if (query.length < 2) {
                        this.searchResults = [];
                        return;
                    }
                    this.searchStatus = 'Searching…';
                    try {
                        const res = await fetch(this.config.lookupUrl + '?query=' + encodeURIComponent(query));
                        if (!res.ok) throw new Error('Guest lookup failed');
                        const data = await res.json();
                        if (this.searchQuery.trim() !== query) return;
                        this.searchResults = data.guests || [];
                        this.searchStatus = this.searchResults.length ? 'Select a customer below.' : 'No matches. Enter the guest’s details to continue.';
                    } catch (e) {
                        if (this.searchQuery.trim() !== query) return;
                        this.searchResults = [];
                        this.searchStatus = 'Customer lookup is unavailable. Try again or enter the guest’s details.';
                    }
                },

                selectGuest(cust) {
                    this.guest.existing_user_id = cust.id;
                    this.guest.guest_name = cust.name;
                    this.guest.guest_email = cust.email;
                    this.guest.guest_phone = (cust.phone || '').replace(/[\s-]/g, '');
                    this.guest.guest_place_of_origin = cust.address || '';
                    this.guest.guest_nationality = cust.nationality || 'Filipino';
                    this.guest.guest_company = cust.company || '';
                    this.guest.guest_valid_id = cust.valid_id_type || '';
                    this.guest.guest_gender = cust.gender || '';
                    this.searchResults = [];
                    this.searchQuery = cust.name;
                    this.searchStatus = 'Customer details loaded.';
                    this.$nextTick(() => this.$refs.guestName.focus());
                },

                validateGuestFields() {
                    const invalid = this.$refs.guestFields.querySelector('input:invalid, select:invalid');
                    if (!invalid) return true;

                    this.showStep(3);
                    this.$nextTick(() => invalid.reportValidity());
                    return false;
                },

                showStep(step) {
                    this.step = step;
                    this.reachedStep = Math.max(this.reachedStep, step);
                    const heading = ['servicesHeading', 'scheduleHeading', 'guestHeading', 'reviewHeading'][step - 1];
                    this.$nextTick(() => this.$refs[heading]?.focus());
                },

                showError(message) {
                    this.errorMessage = message;
                    this.$nextTick(() => this.$refs.errorSummary.focus());
                },

                async goToStep(step) {
                    if (this.submitting || step === this.step) return;
                    this.errorMessage = '';
                    if (step > 1 && !this.lines.length) {
                        this.showError('Add at least one service to set a schedule.');
                        return;
                    }
                    if (step >= 3 && step > this.step && !this.evaluation?.all_available) {
                        if (this.step !== 2) {
                            this.showStep(2);
                            await this.$nextTick();
                        }
                        const invalid = [...this.$refs.scheduleFields.querySelectorAll('input:invalid, select:invalid')]
                            .find(field => field.getClientRects().length);
                        if (invalid) {
                            invalid.reportValidity();
                            return;
                        }
                        const result = await this.checkAvailability();
                        if (this.step !== 2 || !result) {
                            if (this.step === 2 && this.availabilityError) this.showError(this.availabilityError);
                            return;
                        }
                        if (!result.all_available) {
                            const index = result.lines.findIndex(line => !line.is_available);
                            this.showError(this.facilityName(this.lines[index]?.facility_id) + ': ' + this.lineStatusText(index));
                            return;
                        }
                    }
                    if (step === 4 && !this.validateGuestFields()) return;
                    this.showStep(step);
                    if (step === 2 && !this.evaluation && !this.checking) this.checkAvailability();
                },

                async submitWalkIn() {
                    if (this.submitting || this.step !== 4) return;
                    if (!this.validateGuestFields()) return;
                    if (!this.evaluation?.all_available) {
                        this.showStep(2);
                        this.showError('Check availability before creating this reservation.');
                        return;
                    }
                    this.submitting = true;
                    this.errorMessage = '';

                    try {
                        const res = await fetch(this.config.storeUrl, {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': this.config.csrfToken,
                            },
                            body: JSON.stringify({
                                lines: this.lines,
                                admin_notes: this.adminNotes,
                                pets_included: this.petsIncluded,
                                override_reason: this.overrideReason,
                                creation_action: this.creationAction,
                                ...this.guest,
                            }),
                        });

                        const data = await res.json();
                        if (res.ok && data.success) {
                            window.location.href = data.redirect_url;
                        } else {
                            const fields = Object.keys(data.errors || {});
                            if (fields.some(field => field.startsWith('guest_') || field === 'existing_user_id')) this.showStep(3);
                            if (fields.some(field => field === 'lines' || field.startsWith('lines.'))) this.showStep(2);
                            this.showError(Object.values(data.errors || {}).flat()[0] || data.message || 'Could not create the reservation. Review the details and try again.');
                        }
                    } catch (e) {
                        this.showError('Could not confirm whether the reservation was saved. Check Reservations before trying again.');
                    } finally {
                        this.submitting = false;
                    }
                }
            }));
        });
    </script>
</x-admin-layout>
