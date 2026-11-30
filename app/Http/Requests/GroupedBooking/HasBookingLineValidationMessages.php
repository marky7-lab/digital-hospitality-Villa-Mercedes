<?php

namespace App\Http\Requests\GroupedBooking;

use App\Models\Facility;
use App\Support\GuestInformation;
use Illuminate\Support\Str;
use Illuminate\Validation\NestedRules;
use Illuminate\Validation\Rule;

trait HasBookingLineValidationMessages
{
    protected function bookingChildrenRules(): NestedRules
    {
        $facilityIds = collect($this->input('lines'))->filter(
            fn ($line) => is_array($line) && isset($line['children_count']),
        )->pluck('facility_id')->filter(
            fn ($id) => filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) !== false,
        )->unique();

        $facilities = $facilityIds->isEmpty()
            ? collect()
            : Facility::with('facilityType')->whereKey($facilityIds->values()->all())->get()->keyBy('id');

        return Rule::forEach(function (mixed $value, string $attribute, array $data) use ($facilities): array {
            $line = Str::beforeLast($attribute, '.');
            $facilityId = filter_var($data[$line.'.facility_id'] ?? null, FILTER_VALIDATE_INT);
            $facility = $facilityId === false ? null : $facilities->get($facilityId);

            return GuestInformation::childCountRules(
                $facility,
                $data[$line.'.guest_count'] ?? $data[$line.'.guestCount'] ?? 1,
            );
        });
    }

    public function attributes(): array
    {
        return [
            'lines' => 'selected services',
            'lines.*.facility_id' => 'selected service',
            'lines.*.check_in' => 'check-in',
            'lines.*.check_out' => 'check-out',
            'lines.*.date' => 'visit date',
            'lines.*.swimming_session_id' => 'swimming session',
            'lines.*.session' => 'swimming session',
            'lines.*.guest_count' => 'number of guests',
            'lines.*.guestCount' => 'number of guests',
            'lines.*.children_count' => 'number of children',
            'lines.*.infants_count' => 'number of infants',
            'lines.*.pax_tier' => 'package size',
            'lines.*.early_check_in_hours' => 'early check-in hours',
            'lines.*.late_check_out_hours' => 'late check-out hours',
            'lines.*.special_requests' => 'special requests',
            'existing_user_id' => 'selected customer account',
            'payment_destination_id' => 'receiving account',
            'proof' => 'proof of payment',
            'policies_accepted' => 'booking policies',
        ];
    }

    public function messages(): array
    {
        return [
            'lines.required' => 'Select at least one service.',
            'lines.array' => 'Select at least one service.',
            'lines.min' => 'Select at least one service.',
            'lines.*.facility_id.required' => 'Select a service for each entry.',
            'lines.*.facility_id.integer' => 'Choose a service from the list.',
            'lines.*.facility_id.exists' => 'Choose a service from the list.',
            'lines.*.date.date_format' => 'Choose a valid visit date.',
            'lines.*.swimming_session_id.integer' => 'Choose a swimming session from the list.',
            'lines.*.swimming_session_id.exists' => 'Choose a swimming session from the list.',
            'lines.*.guest_count.integer' => 'Enter the number of guests as a whole number.',
            'lines.*.guestCount.integer' => 'Enter the number of guests as a whole number.',
            'lines.*.guest_count.min' => 'Enter at least one guest.',
            'lines.*.guestCount.min' => 'Enter at least one guest.',
            'lines.*.children_count.integer' => 'Enter the number of children as a whole number.',
            'lines.*.children_count.min' => 'Enter zero or more children.',
            'lines.*.children_count.max' => GuestInformation::CHILD_COUNT_EXCEEDS_GUESTS,
            'policies_accepted.accepted' => 'Accept the booking policies to continue.',
        ];
    }
}
