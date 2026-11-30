<?php

namespace App\Services\Admin;

use App\Enums\RateType;
use App\Enums\Role;
use App\Exceptions\Admin\UnauthorizedAdminActionException;
use App\Models\Facility;
use App\Models\Rate;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class RateManagementService
{
    /**
     * Ensure the actor is an Administrator.
     */
    private function authorizeAdmin(User $actor): void
    {
        if (!$actor->hasRole(Role::Administrator->value)) {
            throw new UnauthorizedAdminActionException('Only administrators can manage rates.');
        }
    }

    /**
     * Create a new rate.
     */
    public function createRate(User $actor, array $data): Rate
    {
        $this->authorizeAdmin($actor);

        if (isset($data['amount']) && $data['amount'] <= 0) {
            throw new InvalidArgumentException('Rate amount must be greater than zero.');
        }

        return DB::transaction(function () use ($actor, $data) {
            Facility::query()->lockForUpdate()->findOrFail($data['facility_id']);
            $rate = new Rate();
            $rate->facility_id = $data['facility_id'];
            $rate->name = $data['name'];
            $rate->type = $data['type'] ?? RateType::Base;
            $rate->amount = number_format((float) $data['amount'], 2, '.', '');
            $rate->unit = $data['unit'] ?? 'per_night';
            $rate->effective_from = $rate->type === RateType::Seasonal ? ($data['effective_from'] ?? null) : null;
            $rate->effective_until = $rate->type === RateType::Seasonal ? ($data['effective_until'] ?? null) : null;
            $rate->is_active = $data['is_active'] ?? true;

            $this->validateSeasonalRate($rate);
            $rate->save();

            activity()
                ->causedBy($actor)
                ->performedOn($rate)
                ->event('rate_created')
                ->log("Rate '{$rate->name}' was created.");

            return $rate;
        });
    }

    /**
     * Update an existing rate without destroying historical pricing snapshots.
     */
    public function updateRate(User $actor, Rate $rate, array $data): Rate
    {
        $this->authorizeAdmin($actor);

        if (isset($data['amount']) && $data['amount'] <= 0) {
            throw new InvalidArgumentException('Rate amount must be greater than zero.');
        }

        return DB::transaction(function () use ($actor, $rate, $data) {
            Facility::query()->lockForUpdate()->findOrFail($rate->facility_id);
            $rate = Rate::query()->lockForUpdate()->findOrFail($rate->id);
            if (array_key_exists('name', $data)) {
                $rate->name = $data['name'];
            }
            if (array_key_exists('type', $data) && $data['type'] instanceof RateType) {
                $rate->type = $data['type'];
            }
            if (array_key_exists('amount', $data)) {
                $rate->amount = number_format((float) $data['amount'], 2, '.', '');
            }
            if (array_key_exists('unit', $data)) {
                $rate->unit = $data['unit'];
            }
            if (array_key_exists('effective_from', $data)) {
                $rate->effective_from = $data['effective_from'];
            }
            if (array_key_exists('effective_until', $data)) {
                $rate->effective_until = $data['effective_until'];
            }
            if (array_key_exists('is_active', $data)) {
                $rate->is_active = $data['is_active'];
            }

            if ($rate->type !== RateType::Seasonal) {
                $rate->effective_from = null;
                $rate->effective_until = null;
            }

            $this->validateSeasonalRate($rate);
            $rate->save();

            activity()
                ->causedBy($actor)
                ->performedOn($rate)
                ->event('rate_updated')
                ->log("Rate '{$rate->name}' was updated.");

            return $rate;
        });
    }

    /**
     * Activate a rate explicitly.
     */
    public function activateRate(User $actor, Rate $rate): Rate
    {
        $this->authorizeAdmin($actor);

        return DB::transaction(function () use ($actor, $rate) {
            Facility::query()->lockForUpdate()->findOrFail($rate->facility_id);
            $rate = Rate::query()->lockForUpdate()->findOrFail($rate->id);
            $rate->is_active = true;
            $this->validateSeasonalRate($rate);
            $rate->save();

            activity()
                ->causedBy($actor)
                ->performedOn($rate)
                ->event('rate_activated')
                ->log("Rate '{$rate->name}' was activated.");

            return $rate;
        });
    }

    /**
     * Deactivate a rate explicitly.
     */
    public function deactivateRate(User $actor, Rate $rate): Rate
    {
        $this->authorizeAdmin($actor);

        $rate->is_active = false;
        $rate->save();

        activity()
            ->causedBy($actor)
            ->performedOn($rate)
            ->event('rate_deactivated')
            ->log("Rate '{$rate->name}' was deactivated.");

        return $rate;
    }

    private function validateSeasonalRate(Rate $rate): void
    {
        if ($rate->type !== RateType::Seasonal) {
            return;
        }

        if (! $rate->effective_from || ! $rate->effective_until || $rate->effective_until->lt($rate->effective_from)) {
            throw new InvalidArgumentException('Enter both seasonal dates. The end date must be on or after the start date.');
        }

        if (! $rate->is_active) {
            return;
        }

        // Pricing treats the end date as inclusive and legacy null dates as open-ended.
        $overlap = Rate::query()
            ->where('facility_id', $rate->facility_id)
            ->where('type', RateType::Seasonal)
            ->where('is_active', true)
            ->when($rate->exists, fn ($rates) => $rates->whereKeyNot($rate->id))
            ->where(fn ($rates) => $rates->whereNull('effective_from')->orWhereDate('effective_from', '<=', $rate->effective_until->toDateString()))
            ->where(fn ($rates) => $rates->whereNull('effective_until')->orWhereDate('effective_until', '>=', $rate->effective_from->toDateString()))
            ->lockForUpdate()
            ->first();

        if ($overlap) {
            throw new InvalidArgumentException("These dates overlap with the enabled seasonal rate “{$overlap->name}”. Choose different dates or disable one rate.");
        }
    }
}
