<?php

namespace App\Http\Controllers\Admin;

use App\Enums\PaymentStatus;
use App\Enums\ReservationSource;
use App\Enums\ReservationStatus;
use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\Reservation;
use App\Models\User;
use App\Services\Admin\CustomerManagementService;
use App\Support\LiveFilter;
use App\Support\ResortTime;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AdminCustomerController extends Controller
{
    public function __construct(
        private readonly CustomerManagementService $service
    ) {}

    public function index(Request $request): View
    {
        $now = ResortTime::databaseNow();
        $query = User::role(Role::Customer->value)
            ->withCount('reservations')
            ->withMin(['reservations as next_confirmed_check_in' => fn ($bookings) => $bookings
                ->where('status', ReservationStatus::Approved)
                ->whereNull('checked_in_at')
                ->where('check_in', '>=', $now)], 'check_in')
            ->withMax(['reservations as last_completed_check_out' => fn ($bookings) => $bookings
                ->where('status', ReservationStatus::Completed)], 'check_out');

        // Search
        if ($request->filled('search')) {
            $term = trim($request->string('search')->toString());
            $search = '%'.$term.'%';
            $phone = preg_match('/^\+?[0-9][0-9().\s-]*$/D', $term) ? preg_replace('/\D/', '', $term) : null;
            $phonePattern = $phone && preg_match('/^(?:0|63)(9[0-9]{9})$/D', $phone, $matches)
                ? '%'.$matches[1]
                : ($phone ? '%'.$phone.'%' : null);
            $query->where(function ($q) use ($search, $phonePattern) {
                $q->where('name', 'like', $search)
                    ->orWhere('email', 'like', $search)
                    ->orWhere('phone', 'like', $search);
                if ($phonePattern) {
                    $q->orWhereRaw("REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(phone, ' ', ''), '-', ''), '(', ''), ')', ''), '.', ''), '+', '') LIKE ?", [$phonePattern]);
                }
            });
        }

        // Filter: has reservations
        if ($request->filled('has_reservations')) {
            if ($request->input('has_reservations') === '1') {
                $query->has('reservations');
            } else {
                $query->doesntHave('reservations');
            }
        }

        // Filter: registration date range
        if ($request->filled('registered_from')) {
            $query->where('created_at', '>=', $request->input('registered_from'));
        }
        if ($request->filled('registered_until')) {
            $query->where('created_at', '<=', $request->input('registered_until').' 23:59:59');
        }

        $customers = $query->orderByDesc('created_at')->orderByDesc('id')->paginate(20);

        if (LiveFilter::wantsPartial($request)) {
            return view('admin.customers.partials.results', compact('customers'));
        }

        return view('admin.customers.index', compact('customers'));
    }

    public function show(Request $request, int $customerId): View
    {
        $customer = $this->service->getCustomerWithReservations($request->user(), $customerId);

        $reservations = $customer->reservations->sortByDesc('created_at');
        $allPayments = $reservations->flatMap->payments->sortByDesc('created_at');
        $nextStay = $reservations->where('status', ReservationStatus::Approved)
            ->whereNull('checked_in_at')
            ->where('check_in', '>=', ResortTime::databaseNow())
            ->sortBy('check_in')
            ->first();
        $pendingPayments = $allPayments->where('status', PaymentStatus::Pending);
        $verifiedTotal = $allPayments->where('status', PaymentStatus::Verified)->sum('amount');

        // Staff-entered contact details are lookup clues. Account ownership remains explicit.
        $possibleWalkIns = Reservation::query()
            ->with('facility')
            ->where('reservation_source', ReservationSource::WalkIn)
            ->whereRaw('LOWER(guest_email) = ?', [strtolower($customer->email)])
            ->whereDoesntHave('user.roles', fn ($roles) => $roles->where('name', Role::Customer->value))
            ->whereDoesntHave('reservationGroup', fn ($group) => $group->whereNotNull('user_id'))
            ->orderByDesc('check_in')
            ->orderByDesc('id')
            ->paginate(5, pageName: 'walk_in_page');

        return view('admin.customers.show', compact('customer', 'reservations', 'allPayments', 'nextStay', 'pendingPayments', 'verifiedTotal', 'possibleWalkIns'));
    }
}
