<?php

namespace Tests\Feature;

use App\Enums\BookingStatus;
use App\Enums\PaymentRecordStatus;
use App\Enums\PaymentStatus;
use App\Enums\TravelClass;
use App\Models\Booking;
use App\Models\Payment;
use App\Models\User;
use App\Services\BookingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\BuildsFlightData;
use Tests\TestCase;

class PaymentAndStatusTest extends TestCase
{
    use BuildsFlightData;
    use RefreshDatabase;

    private function booking(User $user, ?\App\Models\FlightSchedule $schedule = null): Booking
    {
        $schedule ??= $this->schedule($this->flight());

        return app(BookingService::class)->create($user, [
            'outbound_schedule_id' => $schedule->id,
            'travel_class' => 'economy',
            'adults' => 1, 'children' => 0, 'infants' => 0,
            'passengers' => [['type' => 'adult', 'first_name' => 'Ana', 'last_name' => 'Reyes', 'date_of_birth' => '1990-01-01']],
            'contact_email' => 'ana@example.com', 'contact_phone' => '09171234567',
        ]);
    }

    public function test_payment_submission_then_admin_verification_confirms_booking(): void
    {
        $customer = $this->customer();
        $booking = $this->booking($customer);

        $this->actingAs($customer)->post("/my-bookings/{$booking->reference}/payment", ['method' => 'gcash', 'reference' => 'GC-778899'])
            ->assertSessionHas('success');
        $booking->refresh();
        $this->assertSame(PaymentStatus::ForVerification, $booking->payment_status);
        $this->assertSame(BookingStatus::Pending, $booking->status);

        // A second submission while one is under review is refused.
        $this->post("/my-bookings/{$booking->reference}/payment", ['method' => 'gcash', 'reference' => 'GC-000'])->assertSessionHas('error');

        $payment = Payment::firstOrFail();
        $this->actingAs($this->admin())->post("/admin/payments/{$payment->id}/verify")->assertSessionHas('success');

        $booking->refresh();
        $this->assertSame(PaymentStatus::Paid, $booking->payment_status);
        $this->assertSame(BookingStatus::Confirmed, $booking->status);
        $this->assertSame(PaymentRecordStatus::Verified, $payment->fresh()->status);
        $this->assertSame(['pending', 'for_verification', 'paid', 'confirmed'], $booking->histories()->reorder('id')->pluck('to_value')->all());
    }

    public function test_rejected_payment_lets_customer_resubmit(): void
    {
        $customer = $this->customer();
        $booking = $this->booking($customer);
        app(BookingService::class)->submitPayment($booking, \App\Enums\PaymentMethod::BankTransfer, 'BT-1', $customer);

        $this->actingAs($this->admin())->post('/admin/payments/' . Payment::first()->id . '/reject', ['note' => 'Amount not received'])
            ->assertSessionHas('success');

        $booking->refresh();
        $this->assertSame(PaymentStatus::Unpaid, $booking->payment_status);
        $this->assertTrue($booking->canSubmitPayment());
        $this->actingAs($customer)->get("/my-bookings/{$booking->reference}")->assertSee('Amount not received');
    }

    public function test_admin_cannot_confirm_unpaid_booking(): void
    {
        $booking = $this->booking($this->customer());

        $this->actingAs($this->admin())->patch("/admin/bookings/{$booking->reference}/status", ['status' => 'confirmed'])
            ->assertSessionHas('error', 'Verify the payment before confirming this booking.');
        $this->assertSame(BookingStatus::Pending, $booking->fresh()->status);
    }

    public function test_cancellation_releases_seats_and_requires_reason_for_admin(): void
    {
        $schedule = $this->schedule($this->flight(['seats' => 5]));
        $booking = $this->booking($this->customer(), $schedule);
        $this->assertSame(4, $schedule->seatsAvailable(TravelClass::Economy));

        $this->actingAs($this->admin())->patch("/admin/bookings/{$booking->reference}/status", ['status' => 'cancelled'])
            ->assertSessionHasErrors('note');
        $this->patch("/admin/bookings/{$booking->reference}/status", ['status' => 'cancelled', 'note' => 'Customer request'])
            ->assertSessionHas('success');

        $this->assertSame(BookingStatus::Cancelled, $booking->fresh()->status);
        $this->assertSame(5, $schedule->seatsAvailable(TravelClass::Economy));
    }

    public function test_customer_cancellation_respects_cutoff(): void
    {
        $customer = $this->customer();
        $soon = $this->schedule($this->flight(), now()->addHours(10));
        $booking = $this->booking($customer, $soon);

        $this->actingAs($customer)->post("/my-bookings/{$booking->reference}/cancel")->assertSessionHas('error');
        $this->assertSame(BookingStatus::Pending, $booking->fresh()->status);

        $later = $this->booking($customer);
        $this->post("/my-bookings/{$later->reference}/cancel", ['reason' => 'Plans changed'])->assertSessionHas('success');
        $this->assertSame(BookingStatus::Cancelled, $later->fresh()->status);
    }

    public function test_refund_only_for_paid_cancelled_bookings(): void
    {
        $customer = $this->customer();
        $admin = $this->admin();
        $service = app(BookingService::class);
        $booking = $this->booking($customer);

        $this->actingAs($admin)->post("/admin/bookings/{$booking->reference}/refund")->assertSessionHas('error');

        $payment = $service->submitPayment($booking, \App\Enums\PaymentMethod::GCash, 'GC1', $customer);
        $service->verifyPayment($payment, $admin);
        $service->changeStatus($booking->fresh(), BookingStatus::Cancelled, $admin, 'Customer request');

        $this->post("/admin/bookings/{$booking->reference}/refund")->assertSessionHas('success');
        $this->assertSame(PaymentStatus::Refunded, $booking->fresh()->payment_status);
        $this->assertSame(PaymentRecordStatus::Refunded, $payment->fresh()->status);
    }

    public function test_cancelling_a_departure_cancels_its_bookings(): void
    {
        $schedule = $this->schedule($this->flight());
        $booking = $this->booking($this->customer(), $schedule);

        $this->actingAs($this->admin())->post("/admin/schedules/{$schedule->id}/cancel", ['reason' => 'Aircraft maintenance'])
            ->assertSessionHas('success');

        $this->assertSame('cancelled', $schedule->fresh()->status->value);
        $this->assertSame(BookingStatus::Cancelled, $booking->fresh()->status);
        $this->assertStringContainsString('Aircraft maintenance', $booking->fresh()->cancellation_reason);
    }
}
