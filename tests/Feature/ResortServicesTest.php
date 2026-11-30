<?php

namespace Tests\Feature;

use App\Enums\ReservationStatus;
use App\Enums\Role;
use App\Models\Facility;
use App\Models\MenuCategory;
use App\Models\MenuItem;
use App\Models\Reservation;
use App\Models\ResortFee;
use App\Models\ResortPool;
use App\Models\ResortRule;
use App\Models\SwimmingSession;
use App\Models\User;
use Database\Seeders\CottageSeeder;
use Database\Seeders\FacilityTypeSeeder;
use Database\Seeders\FaqCategorySeeder;
use Database\Seeders\FaqSeeder;
use Database\Seeders\ResortServicesSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class ResortServicesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RoleSeeder::class, FacilityTypeSeeder::class, CottageSeeder::class, ResortServicesSeeder::class, FaqCategorySeeder::class, FaqSeeder::class]);
    }

    public function test_resort_page_publishes_verified_pool_cottage_menu_and_fee_information(): void
    {
        $response = $this->get(route('resort.show'))
            ->assertOk()
            ->assertSee('Adult Pool')
            ->assertSee('Kiddie Pool')
            ->assertSee('9:00 AM')
            ->assertSee('Children are not allowed to swim during this session.')
            ->assertSee('Ensaladang Talong')
            ->assertSee('0935 207 8289')
            ->assertSee('Catering, lights &amp; sounds', false);

        // The fee is rendered by x-amount, which puts the peso sign in its own
        // element and ends with the newline every template file ends with. Both
        // are whitespace in HTML, so the sentence a guest reads is compared as
        // text rather than as markup.
        $this->assertStringContainsString(
            'Cottage reservation: ₱500.00 per session',
            preg_replace('/\s+/', ' ', strip_tags($response->getContent())) ?? '',
        );

        $this->assertDatabaseCount('facilities', 12);
        $this->assertDatabaseHas('resort_fees', ['name' => 'Catering, lights & sounds', 'amount' => 2000]);
    }

    public function test_resort_and_cottage_seeders_are_idempotent(): void
    {
        $this->seed([CottageSeeder::class, ResortServicesSeeder::class]);

        $this->assertDatabaseCount('facilities', 12);
        $this->assertDatabaseCount('swimming_sessions', 2);
        $this->assertDatabaseCount('resort_pools', 3);
        $this->assertDatabaseCount('menu_categories', 3);
        $this->assertDatabaseCount('menu_items', 17);
    }

    public function test_cottage_availability_is_per_cottage_and_session(): void
    {
        $session = SwimmingSession::query()->where('slug', 'day')->firstOrFail();
        $first = Facility::query()->where('slug', 'cottage-01')->firstOrFail();
        $date = now()->addDays(5)->toDateString();
        [$checkIn, $checkOut] = $session->periodFor($date);

        Reservation::factory()->create([
            'facility_id' => $first->id,
            'swimming_session_id' => $session->id,
            'check_in' => $checkIn,
            'check_out' => $checkOut,
            'status' => ReservationStatus::Pending,
        ]);

        $data = $this->getJson(route('resort.cottages.availability', ['date' => $date, 'session' => 'day']))
            ->assertOk()
            ->json('data');

        $this->assertFalse(collect($data)->firstWhere('name', 'Cottage 01')['available']);
        $this->assertTrue(collect($data)->firstWhere('name', 'Cottage 02')['available']);
    }

    public function test_cottage_quote_uses_fixed_session_times_and_excludes_pool_entrance(): void
    {
        $cottage = Facility::query()->where('slug', 'cottage-01')->firstOrFail();
        $session = SwimmingSession::query()->where('slug', 'day')->firstOrFail();
        $date = now()->addDays(5)->toDateString();

        $response = $this->postJson(route('facilities.availability.calculate', $cottage), [
            'visit_date' => $date,
            'swimming_session_id' => $session->id,
            'guestCount' => 40,
            'check_in' => now()->addYear()->toDateTimeString(),
            'check_out' => now()->addYear()->addDay()->toDateTimeString(),
        ])->assertOk()->assertJsonPath('data.total_amount', 50000);

        $this->assertStringContainsString('09:00:00', $response->json('data.check_in'));
        $this->assertStringContainsString('17:00:00', $response->json('data.check_out'));
        $response->assertJsonPath('data.extra_person_charge', 0);
    }

    public function test_authenticated_cottage_reservation_persists_session_and_unlimited_party_size(): void
    {
        Notification::fake();
        Mail::fake();
        $user = User::factory()->create();
        $cottage = Facility::query()->where('slug', 'cottage-02')->firstOrFail();
        $session = SwimmingSession::query()->where('slug', 'day')->firstOrFail();

        $this->actingAs($user)->post(route('customer.reservations.store'), [
            'facility_id' => $cottage->id,
            'visit_date' => now()->addDays(6)->toDateString(),
            'swimming_session_id' => $session->id,
            'guestCount' => 40,
            'guest_name' => 'Cottage Guest',
            'guest_phone' => '09171234567',
            'guest_email' => 'cottage@example.com',
            // The booking forms always post this: StoreReservationRequest requires
            // the agreement, so a payload without it is not a booking at all.
            'policies_accepted' => true,
        ])->assertRedirect();

        $this->assertDatabaseHas('reservations', [
            'facility_id' => $cottage->id,
            'swimming_session_id' => $session->id,
            'guest_count' => 40,
            'base_price' => 500,
            'total_price' => 500,
        ]);

        $reservation = Reservation::query()->where('user_id', $user->id)->sole();
        $this->get(route('customer.reservations.show', $reservation))
            ->assertOk()
            ->assertSee($cottage->name)
            ->assertSee($session->name)
            ->assertSee('Pool entrance is paid separately at the entrance.');
    }

    /**
     * A cottage is booked with contact details and nothing else: no guest
     * signature, and no ID beyond the one the account already carries. The
     * identity on the sheet is the account's, because the booking form renders
     * those fields readonly — so the account below carries the details the
     * guest would have typed, and the account's ID is deliberately absent to
     * show a cottage does not ask for one.
     */
    public function test_cottage_reservation_succeeds_with_contact_details_only(): void
    {
        Notification::fake();
        Mail::fake();
        $user = User::factory()->create([
            'name' => 'Day Cottage Guest',
            'email' => 'day.cottage@example.com',
            'phone' => '09171234567',
            'valid_id_type' => null,
        ]);
        $cottage = Facility::query()->where('slug', 'cottage-02')->firstOrFail();
        $session = SwimmingSession::query()->where('slug', 'day')->firstOrFail();

        $this->actingAs($user)->post(route('customer.reservations.store'), [
            'facility_id' => $cottage->id,
            'visit_date' => now()->addDays(7)->toDateString(),
            'swimming_session_id' => $session->id,
            'guestCount' => 8,
            'guest_name' => 'Day Cottage Guest',
            'guest_phone' => '09171234567',
            'guest_email' => 'day.cottage@example.com',
            'policies_accepted' => true,
        ])->assertRedirect();

        $this->assertDatabaseHas('reservations', [
            'facility_id' => $cottage->id,
            'guest_name' => 'Day Cottage Guest',
            'guest_email' => 'day.cottage@example.com',
            'guest_valid_id' => null,
            'guest_signature' => null,
        ]);
    }

    public function test_cottage_reschedule_redirects_with_feedback_without_changing_the_booking(): void
    {
        $user = User::factory()->create();
        $cottage = Facility::query()->where('slug', 'cottage-01')->firstOrFail();
        $session = SwimmingSession::query()->where('slug', 'day')->firstOrFail();
        [$checkIn, $checkOut] = $session->periodFor(now()->addDays(6)->toDateString());
        $reservation = Reservation::factory()->create([
            'user_id' => $user->id,
            'facility_id' => $cottage->id,
            'swimming_session_id' => $session->id,
            'check_in' => $checkIn,
            'check_out' => $checkOut,
            'status' => ReservationStatus::Pending,
            'total_price' => 500,
        ]);

        $this->actingAs($user)->patch(route('customer.reservations.reschedule', $reservation), [
            'facility_id' => $cottage->id,
            'check_in' => $checkIn->copy()->addDay()->toDateTimeString(),
            'check_out' => $checkOut->copy()->addDay()->toDateTimeString(),
            'guestCount' => 10,
        ])->assertRedirect(route('customer.reservations.show', $reservation))
            ->assertSessionHas('error', 'Cottage reservations use fixed swimming sessions. Please contact the resort if you need to change the date, session, or cottage.');

        $this->get(route('customer.reservations.show', $reservation))->assertOk();
        $reservation->refresh();
        $this->assertTrue($reservation->check_in->equalTo($checkIn));
        $this->assertTrue($reservation->check_out->equalTo($checkOut));
        $this->assertEquals(500, $reservation->total_price);
    }

    public function test_administrator_can_edit_resort_content_and_public_visibility(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole(Role::Administrator->value);
        $pool = ResortPool::query()->firstOrFail();
        $rule = ResortRule::query()->firstOrFail();
        $item = MenuItem::query()->firstOrFail();

        $pools = ResortPool::all()->mapWithKeys(fn (ResortPool $row) => [$row->id => [
            'name' => $row->is($pool) ? 'Updated Adult Pool' : $row->name,
            'description' => $row->description,
            'audience_note' => $row->audience_note,
            'sort_order' => $row->sort_order,
            'is_active' => (int) $row->is_active,
            'is_package_only' => (int) $row->is_package_only,
        ]])->all();
        $sessions = SwimmingSession::all()->mapWithKeys(fn (SwimmingSession $row) => [$row->id => [
            'name' => $row->name,
            'starts_at' => substr($row->starts_at, 0, 5),
            'ends_at' => substr($row->ends_at, 0, 5),
            'adult_entrance_fee' => $row->adult_entrance_fee,
            'child_entrance_fee' => $row->child_entrance_fee,
            'child_qualifier' => $row->child_qualifier,
            'cottage_fee' => $row->cottage_fee,
            'children_allowed' => (int) $row->children_allowed,
            'is_active' => (int) $row->is_active,
            'sort_order' => $row->sort_order,
        ]])->all();
        $rules = ResortRule::all()->mapWithKeys(fn (ResortRule $row) => [$row->id => [
            'text' => $row->text,
            'is_active' => (int) $row->is_active,
            'is_public' => $row->is($rule) ? 0 : (int) $row->is_public,
            'sort_order' => $row->sort_order,
        ]])->all();
        $fees = ResortFee::all()->mapWithKeys(fn (ResortFee $row) => [$row->id => [
            'name' => $row->name, 'amount' => $row->amount, 'unit' => $row->unit,
            'description' => $row->description, 'is_active' => (int) $row->is_active, 'sort_order' => $row->sort_order,
        ]])->all();
        $categories = MenuCategory::all()->mapWithKeys(fn (MenuCategory $row) => [$row->id => [
            'name' => $row->name, 'subtitle' => $row->subtitle,
            'is_active' => (int) $row->is_active, 'sort_order' => $row->sort_order,
        ]])->all();
        $items = MenuItem::all()->mapWithKeys(fn (MenuItem $row) => [$row->id => [
            'menu_category_id' => $row->menu_category_id, 'name' => $row->name, 'note' => $row->note,
            'price' => $row->is($item) ? 199 : $row->price,
            'is_available' => (int) $row->is_available, 'sort_order' => $row->sort_order,
        ]])->all();

        $this->actingAs($admin)->get(route('admin.resort-services.edit'))->assertOk();
        $this->actingAs($admin)->put(route('admin.resort-services.update'), [
            'settings' => [
                'cafe_hours' => 'Daily, 7:00 AM–10:00 PM',
                'cafe_viber' => '0935 207 8289',
                'cafe_service_charge' => 3,
                'cafe_outside_food_notice' => 'Outside food is not allowed.',
            ],
            ...compact('pools', 'sessions', 'rules', 'fees', 'categories', 'items'),
        ])->assertSessionHasNoErrors()->assertRedirect();

        $this->assertDatabaseHas('resort_pools', ['id' => $pool->id, 'name' => 'Updated Adult Pool']);
        $this->assertDatabaseHas('resort_rules', ['id' => $rule->id, 'is_public' => false]);
        $this->assertDatabaseHas('menu_items', ['id' => $item->id, 'price' => 199]);
        $this->get(route('resort.show'))->assertDontSee($rule->text);
    }

    public function test_section_save_does_not_change_other_sections_or_cottage_base_rates(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole(Role::Administrator->value);
        $item = MenuItem::query()->firstOrFail();
        $rate = Facility::query()->firstOrFail()->rates()->where('type', 'base')->firstOrFail();
        $rate->update(['name' => 'Desk cottage rate', 'amount' => 875, 'is_active' => false]);

        $this->actingAs($admin)->put(route('admin.resort-services.update'), [
            'section' => 'fees',
            'new_fee' => ['name' => 'Test bottle fee', 'amount' => '75.00'],
            'items' => [$item->id => ['name' => 'Unsubmitted menu edit']],
        ])->assertSessionHasNoErrors()->assertRedirect(route('admin.resort-services.edit', ['section' => 'fees']).'#fees');

        $this->assertDatabaseHas('resort_fees', ['name' => 'Test bottle fee', 'amount' => 75]);
        $this->assertSame($item->name, $item->fresh()->name);
        $this->assertDatabaseHas('rates', ['id' => $rate->id, 'name' => 'Desk cottage rate', 'amount' => 875, 'is_active' => false]);
    }

    public function test_invalid_sessions_and_incomplete_menu_items_return_field_errors(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole(Role::Administrator->value);
        $session = SwimmingSession::query()->firstOrFail();
        $edit = route('admin.resort-services.edit');

        $this->actingAs($admin)->from($edit)->put(route('admin.resort-services.update'), [
            'section' => 'sessions',
            'editor' => 'session-'.$session->id,
            'sessions' => [$session->id => [
                'name' => 'Unsaved swim session',
                'starts_at' => '18:00',
                'ends_at' => '09:00',
                'adult_entrance_fee' => 50,
                'cottage_fee' => 500,
            ]],
            'new_session' => ['name' => 'Incomplete swim session'],
        ])->assertRedirect(route('admin.resort-services.edit', ['section' => 'sessions', 'editor' => 'session-'.$session->id]).'#session-'.$session->id)->assertSessionHasErrors([
            "sessions.{$session->id}.ends_at", 'new_session.starts_at', 'new_session.ends_at',
        ]);
        $this->get($edit)->assertOk()->assertSee('Unsaved swim session')->assertDontSee('Incomplete swim session');
        $this->assertSame($session->name, $session->fresh()->name);

        $this->from($edit)->put(route('admin.resort-services.update'), [
            'section' => 'menu',
            'new_item' => ['name' => 'Incomplete menu item'],
        ])->assertSessionHasErrors(['new_item.menu_category_id', 'new_item.price']);
        $this->assertDatabaseMissing('menu_items', ['name' => 'Incomplete menu item']);
    }

    public function test_resort_services_opens_only_the_selected_record_editor(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole(Role::Administrator->value);
        $items = MenuItem::query()->take(2)->get();
        [$item, $other] = $items->all();
        $record = 'item-'.$item->id;
        $editorUrl = route('admin.resort-services.edit', ['section' => 'menu', 'editor' => $record]);

        $this->actingAs($admin)->get(route('admin.resort-services.edit'))
            ->assertOk()->assertSee('Day Swimming')->assertDontSee('name="sessions[', false)
            ->assertDontSee('Manage categories');
        $this->get($editorUrl)->assertOk()->assertSee('Manage categories')
            ->assertSee('name="items['.$item->id.'][price]"', false)
            ->assertDontSee('name="items['.$other->id.'][price]"', false);
        $this->from($editorUrl)->put(route('admin.resort-services.update'), [
            'section' => 'menu',
            'editor' => $record,
            'items' => [$item->id => ['name' => $item->name, 'menu_category_id' => $item->menu_category_id, 'price' => 199]],
        ])->assertSessionHasNoErrors()->assertRedirect(route('admin.resort-services.edit', ['section' => 'menu']).'#'.$record);
        $this->assertEquals(199, $item->fresh()->price);
        $this->assertSame($other->price, $other->fresh()->price);
    }
}
