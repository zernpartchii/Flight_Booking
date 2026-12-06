<?php

namespace Tests\Feature;

use App\Models\Flight;
use App\Models\FlightSchedule;
use App\Models\User;
use App\Services\BookingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\BuildsFlightData;
use Tests\TestCase;

class AdminTest extends TestCase
{
    use BuildsFlightData;
    use RefreshDatabase;

    public function test_admin_area_is_protected(): void
    {
        $this->get('/admin')->assertRedirect('/admin/login');
        $this->actingAs($this->customer())->get('/admin')->assertForbidden();
        $this->get('/admin/flights')->assertForbidden();
    }

    public function test_admin_login_rejects_customers_and_accepts_admins(): void
    {
        $customer = $this->customer(['email' => 'c@test.local']);
        $this->post('/admin/login', ['email' => 'c@test.local', 'password' => 'secret-123'])->assertSessionHasErrors('email');
        $this->assertGuest();

        $admin = $this->admin();
        $this->post('/admin/login', ['email' => $admin->email, 'password' => 'secret-123'])->assertRedirect('/admin');
        $this->assertAuthenticatedAs($admin);
    }

    public function test_registration_always_creates_a_customer(): void
    {
        $this->post('/register', [
            'name' => 'New Person', 'email' => 'new@test.local', 'password' => 'abcd1234', 'password_confirmation' => 'abcd1234',
            'terms' => '1', 'role' => 'admin',
        ])->assertRedirect('/account');

        $this->assertSame('customer', User::where('email', 'new@test.local')->value('role'));
    }

    public function test_deactivated_customer_is_signed_out_and_cannot_log_in(): void
    {
        $customer = $this->customer(['email' => 'd@test.local']);
        $this->actingAs($this->admin())->patch("/admin/customers/{$customer->id}/toggle")->assertSessionHas('success');
        $this->assertFalse($customer->fresh()->is_active);

        $this->actingAs($customer->fresh())->get('/account')->assertRedirect('/login');
        $this->post('/login', ['email' => 'd@test.local', 'password' => 'secret-123'])->assertSessionHasErrors('email');
    }

    public function test_every_admin_page_renders_with_data(): void
    {
        $admin = $this->admin();
        $customer = $this->customer();
        $flight = $this->flight();
        $schedule = $this->schedule($flight);
        $booking = app(BookingService::class)->create($customer, [
            'outbound_schedule_id' => $schedule->id, 'travel_class' => 'economy', 'adults' => 1, 'children' => 0, 'infants' => 0,
            'passengers' => [['type' => 'adult', 'first_name' => 'Ana', 'last_name' => 'Reyes', 'date_of_birth' => '1990-01-01']],
            'contact_email' => 'ana@example.com', 'contact_phone' => '09171234567',
        ]);
        app(BookingService::class)->submitPayment($booking, \App\Enums\PaymentMethod::GCash, 'GC1', $customer);
        $slot = $this->slot();
        $this->post('/appointments', [
            'appointment_slot_id' => $slot->id, 'name' => 'Guest', 'email' => 'g@example.com', 'phone' => '09170000000',
            'origin' => 'Manila', 'destination' => 'Cebu', 'passengers' => 1,
        ]);
        $this->post('/contact', ['name' => 'Ana', 'email' => 'ana@example.com', 'rating' => 5, 'message' => 'Great service, thank you!']);
        $appointment = \App\Models\Appointment::firstOrFail();

        $this->actingAs($admin);
        $pages = [
            '/admin', '/admin/flights', '/admin/flights/create', "/admin/flights/{$flight->id}", "/admin/flights/{$flight->id}/edit",
            '/admin/schedules', '/admin/schedules?when=past', '/admin/schedules/calendar', '/admin/schedules/create', "/admin/schedules/{$schedule->id}/edit",
            '/admin/bookings', '/admin/bookings?status=pending&q=' . $booking->reference, "/admin/bookings/{$booking->reference}",
            '/admin/payments', '/admin/payments?status=all',
            '/admin/appointments', '/admin/appointments/calendar', "/admin/appointments/{$appointment->reference}", '/admin/appointment-slots',
            '/admin/customers', "/admin/customers/{$customer->id}",
            '/admin/airlines', '/admin/airports', '/admin/airports/create',
            '/admin/messages', '/admin/reports', '/admin/account',
        ];
        foreach ($pages as $page) {
            $this->get($page)->assertOk();
        }

        $this->get('/admin/reports/export')->assertOk()->assertHeader('content-type', 'text/csv; charset=UTF-8');
        $this->get("/admin/customers/{$admin->id}")->assertNotFound();
    }

    public function test_admin_creates_flight_and_recurring_schedules_without_duplicates(): void
    {
        $this->actingAs($this->admin());
        $mnl = $this->airport('MNL', 'Manila');
        $dvo = $this->airport('DVO', 'Davao');
        $airline = \App\Models\Airline::create(['code' => 'ZZ', 'name' => 'Zed Air', 'seats' => 150, 'is_active' => true]);

        $this->post('/admin/flights', [
            'airline_id' => $airline->airline_id, 'flight_number' => 'zz 501', 'origin_airport_id' => $mnl->id, 'destination_airport_id' => $dvo->id,
            'departure_time' => '07:15', 'duration_hours' => 1, 'duration_mins' => 55, 'stops' => 0, 'is_active' => 1,
            'fares' => ['economy' => ['enabled' => 1, 'price' => 3100, 'seats' => 150], 'business' => ['enabled' => 0]],
        ])->assertRedirect();

        $flight = Flight::where('flight_number', 'ZZ501')->firstOrFail();
        $this->assertSame(115, $flight->duration_minutes);
        $this->assertCount(1, $flight->fares);

        $start = now()->addDays(1)->toDateString();
        $end = now()->addDays(14)->toDateString();
        $this->post('/admin/schedules', ['flight_id' => $flight->id, 'start_date' => $start, 'end_date' => $end, 'weekdays' => [1, 3, 5]])
            ->assertSessionHas('success');
        $count = FlightSchedule::count();
        $this->assertGreaterThanOrEqual(5, $count);

        $this->post('/admin/schedules', ['flight_id' => $flight->id, 'start_date' => $start, 'end_date' => $end, 'weekdays' => [1, 3, 5]])
            ->assertSessionHas('error');
        $this->assertSame($count, FlightSchedule::count());
        $this->assertSame('09:10', FlightSchedule::first()->arrives_at->format('H:i'));
    }

    public function test_flight_validation_rejects_same_airports_and_no_classes(): void
    {
        $this->actingAs($this->admin());
        $mnl = $this->airport('MNL', 'Manila');
        $airline = \App\Models\Airline::create(['code' => 'ZZ', 'name' => 'Zed Air', 'seats' => 150]);

        $this->post('/admin/flights', [
            'airline_id' => $airline->airline_id, 'flight_number' => 'ZZ1', 'origin_airport_id' => $mnl->id, 'destination_airport_id' => $mnl->id,
            'departure_time' => '07:15', 'duration_hours' => 1, 'duration_mins' => 0, 'stops' => 0,
        ])->assertSessionHasErrors(['destination_airport_id']);

        $cebu = $this->airport('CEB', 'Cebu');
        $this->post('/admin/flights', [
            'airline_id' => $airline->airline_id, 'flight_number' => 'ZZ1', 'origin_airport_id' => $mnl->id, 'destination_airport_id' => $cebu->id,
            'departure_time' => '07:15', 'duration_hours' => 1, 'duration_mins' => 0, 'stops' => 0, 'fares' => [],
        ])->assertSessionHasErrors(['fares']);
    }

    public function test_flight_with_bookings_cannot_be_deleted_or_shrunk_below_sold_seats(): void
    {
        $customer = $this->customer();
        $flight = $this->flight(['seats' => 10]);
        $schedule = $this->schedule($flight);
        app(BookingService::class)->create($customer, [
            'outbound_schedule_id' => $schedule->id, 'travel_class' => 'economy', 'adults' => 3, 'children' => 0, 'infants' => 0,
            'passengers' => array_fill(0, 3, ['type' => 'adult', 'first_name' => 'A', 'last_name' => 'B', 'date_of_birth' => '1990-01-01']),
            'contact_email' => 'a@example.com', 'contact_phone' => '09171234567',
        ]);

        $this->actingAs($this->admin())->delete("/admin/flights/{$flight->id}")->assertSessionHas('error');
        $this->assertModelExists($flight);

        $this->put("/admin/flights/{$flight->id}", [
            'airline_id' => $flight->airline_id, 'flight_number' => $flight->flight_number,
            'origin_airport_id' => $flight->origin_airport_id, 'destination_airport_id' => $flight->destination_airport_id,
            'departure_time' => '08:00', 'duration_hours' => 1, 'duration_mins' => 30, 'stops' => 0, 'is_active' => 1,
            'fares' => ['economy' => ['enabled' => 1, 'price' => 2000, 'seats' => 2]],
        ])->assertSessionHasErrors('fares.economy.seats');
    }
}
