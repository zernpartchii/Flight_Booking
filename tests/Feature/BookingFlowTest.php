<?php

namespace Tests\Feature;

use App\Enums\BookingStatus;
use App\Enums\PaymentStatus;
use App\Models\Booking;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\BuildsFlightData;
use Tests\TestCase;

class BookingFlowTest extends TestCase
{
    use BuildsFlightData;
    use RefreshDatabase;

    public function test_search_lists_bookable_flights_with_seats_and_price(): void
    {
        $flight = $this->flight(['price' => 2450]);
        $s = $this->schedule($flight);

        $this->get('/flights?' . http_build_query([
            'from' => 'MNL', 'to' => 'CEB', 'depart' => $s->departs_at->toDateString(), 'trip' => 'one_way', 'adults' => 1,
        ]))->assertOk()
            ->assertSee($flight->flight_number)
            ->assertSee('₱2,450.00')
            ->assertSee('100 seats available');
    }

    public function test_search_rejects_identical_airports_and_past_dates(): void
    {
        $this->flight();

        $this->get('/flights?from=MNL&to=MNL&depart=' . now()->addDay()->toDateString())
            ->assertOk()->assertSee('Departure and destination cannot be the same.');

        $this->get('/flights?from=MNL&to=CEB&depart=' . now()->subDay()->toDateString())
            ->assertOk()->assertSee('The departure date cannot be in the past.');
    }

    public function test_search_hides_cancelled_inactive_and_too_soon_departures(): void
    {
        $flight = $this->flight();
        $date = now()->addDays(5);
        $this->schedule($flight, $date->copy()->setTime(8, 0))->update(['status' => 'cancelled']);

        $inactive = $this->flight(['number' => 'TA555']);
        $inactive->update(['is_active' => false]);
        $this->schedule($inactive, $date->copy()->setTime(12, 0));

        $this->get('/flights?from=MNL&to=CEB&depart=' . $date->toDateString())
            ->assertOk()->assertSee('No flights on this date')->assertDontSee('TA555');
    }

    public function test_guest_must_log_in_before_entering_passengers(): void
    {
        $s = $this->schedule($this->flight());

        $this->get("/booking/passengers?outbound={$s->id}&class=economy&adults=1")->assertRedirect('/login');
    }

    public function test_customer_completes_one_way_booking(): void
    {
        $user = $this->customer();
        $s = $this->schedule($this->flight(['price' => 2000]));
        $selection = ['outbound' => $s->id, 'class' => 'economy', 'adults' => 2, 'children' => 1, 'infants' => 1];

        $this->actingAs($user)->get('/booking/passengers?' . http_build_query($selection))
            ->assertOk()->assertSee('Passenger 4');

        $this->post('/booking/passengers', [
            'selection' => $selection,
            'passengers' => $this->passengerPayload(['adult', 'adult', 'child', 'infant']),
            'contact_email' => 'juan@example.com',
            'contact_phone' => '+63 917 000 1111',
        ])->assertRedirect('/booking/review');

        $this->get('/booking/review')->assertOk()->assertSee('Review your booking');

        $response = $this->post('/booking/confirm', ['accept' => '1']);
        $booking = Booking::firstOrFail();
        $response->assertRedirect("/my-bookings/{$booking->reference}");

        // 2 adults × 2000 + child 75% (1500) + infant 10% (200) = 5700 base, 12% tax, 150 × 3 seats fee.
        $this->assertSame('5700.00', $booking->base_amount);
        $this->assertSame('684.00', $booking->taxes_amount);
        $this->assertSame('450.00', $booking->fees_amount);
        $this->assertSame('6834.00', $booking->total_amount);
        $this->assertSame(BookingStatus::Pending, $booking->status);
        $this->assertSame(PaymentStatus::Unpaid, $booking->payment_status);
        $this->assertCount(4, $booking->passengers);
        // Infants sit on a lap: 2 adults + 1 child take 3 of 100 seats.
        $this->assertSame(97, $s->seatsAvailable(\App\Enums\TravelClass::Economy));
        $this->assertDatabaseHas('booking_status_histories', ['booking_id' => $booking->id, 'to_value' => 'pending']);

        $this->get("/my-bookings/{$booking->reference}")->assertOk()->assertSee('payment needed')->assertSee('Submit payment');
    }

    public function test_round_trip_booking_holds_seats_on_both_flights(): void
    {
        $user = $this->customer();
        $out = $this->schedule($this->flight(['number' => 'TA100']));
        $back = $this->schedule($this->flight(['number' => 'TA101', 'from' => 'CEB', 'from_city' => 'Cebu', 'to' => 'MNL', 'to_city' => 'Manila']), now()->addDays(8)->setTime(9, 0));
        $selection = ['outbound' => $out->id, 'return' => $back->id, 'class' => 'economy', 'adults' => 1];

        $this->actingAs($user)->post('/booking/passengers', [
            'selection' => $selection,
            'passengers' => $this->passengerPayload(['adult']),
            'contact_email' => 'a@example.com', 'contact_phone' => '09171234567',
        ])->assertRedirect('/booking/review');
        $this->post('/booking/confirm', ['accept' => '1']);

        $booking = Booking::firstOrFail();
        $this->assertSame($back->id, $booking->return_schedule_id);
        $this->assertSame(99, $out->seatsAvailable(\App\Enums\TravelClass::Economy));
        $this->assertSame(99, $back->seatsAvailable(\App\Enums\TravelClass::Economy));
    }

    public function test_passenger_age_must_match_type(): void
    {
        $user = $this->customer();
        $s = $this->schedule($this->flight());
        $adultAsInfant = $this->passengerPayload(['adult', 'adult']);

        $this->actingAs($user)->post('/booking/passengers', [
            'selection' => ['outbound' => $s->id, 'class' => 'economy', 'adults' => 1, 'infants' => 1],
            'passengers' => $adultAsInfant,
            'contact_email' => 'a@example.com', 'contact_phone' => '09171234567',
        ])->assertSessionHasErrors('passengers.1.date_of_birth');
    }

    public function test_cannot_overbook_a_flight(): void
    {
        $s = $this->schedule($this->flight(['seats' => 2]));
        $selection = ['outbound' => $s->id, 'class' => 'economy', 'adults' => 2];

        // First customer takes the last two seats.
        $this->actingAs($this->customer())->post('/booking/passengers', [
            'selection' => $selection, 'passengers' => $this->passengerPayload(['adult', 'adult']),
            'contact_email' => 'a@example.com', 'contact_phone' => '09171234567',
        ]);
        $this->post('/booking/confirm', ['accept' => '1']);
        $this->assertSame(1, Booking::count());

        // Second customer can no longer select it.
        $this->actingAs($this->customer())->get('/booking/passengers?' . http_build_query(['outbound' => $s->id, 'class' => 'economy', 'adults' => 1]))
            ->assertRedirect('/flights')->assertSessionHas('error');
        $this->assertSame(1, Booking::count());
    }

    public function test_seats_are_rechecked_at_confirmation(): void
    {
        $s = $this->schedule($this->flight(['seats' => 1]));
        $selection = ['outbound' => $s->id, 'class' => 'economy', 'adults' => 1];
        $payload = ['selection' => $selection, 'passengers' => $this->passengerPayload(['adult']), 'contact_email' => 'a@example.com', 'contact_phone' => '09171234567'];

        $first = $this->customer();
        $second = $this->customer();

        // Both reach the review step while one seat is left.
        $this->actingAs($first)->post('/booking/passengers', $payload);
        $firstSession = session()->all();
        $this->actingAs($second)->post('/booking/passengers', $payload);
        $secondSession = session()->all();

        $this->actingAs($first)->withSession($firstSession)->post('/booking/confirm', ['accept' => '1']);
        $this->actingAs($second)->withSession($secondSession)->post('/booking/confirm', ['accept' => '1'])->assertSessionHas('error');

        $this->assertSame(1, Booking::count());
    }

    public function test_customers_cannot_see_each_others_bookings(): void
    {
        $owner = $this->customer();
        $s = $this->schedule($this->flight());
        $this->actingAs($owner)->post('/booking/passengers', [
            'selection' => ['outbound' => $s->id, 'class' => 'economy', 'adults' => 1],
            'passengers' => $this->passengerPayload(['adult']), 'contact_email' => 'a@example.com', 'contact_phone' => '09171234567',
        ]);
        $this->post('/booking/confirm', ['accept' => '1']);
        $booking = Booking::firstOrFail();

        $other = $this->customer();
        $this->actingAs($other)->get("/my-bookings/{$booking->reference}")->assertNotFound();
        $this->actingAs($other)->post("/my-bookings/{$booking->reference}/cancel")->assertNotFound();
        $this->actingAs($other)->post("/my-bookings/{$booking->reference}/payment", ['method' => 'gcash', 'reference' => '12345'])->assertNotFound();
    }
}
