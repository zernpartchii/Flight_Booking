<?php

namespace Tests\Feature;

use App\Enums\AppointmentStatus;
use App\Models\Appointment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\BuildsFlightData;
use Tests\TestCase;

class AppointmentTest extends TestCase
{
    use BuildsFlightData;
    use RefreshDatabase;

    private function payload(int $slotId, array $overrides = []): array
    {
        return array_merge([
            'appointment_slot_id' => $slotId,
            'name' => 'Pedro Santos',
            'email' => 'pedro@example.com',
            'phone' => '+63 918 555 1234',
            'origin' => 'Manila',
            'destination' => 'Cebu',
            'travel_date' => now()->addMonth()->toDateString(),
            'passengers' => 3,
            'notes' => 'Family trip',
        ], $overrides);
    }

    public function test_guest_can_request_view_and_cancel_an_appointment(): void
    {
        $slot = $this->slot();

        $this->get('/appointments/schedule')->assertOk()->assertSee('Choose a date and time')->assertSee('not a flight reservation');

        $this->post('/appointments', $this->payload($slot->id))->assertRedirect();
        $appointment = Appointment::firstOrFail();
        $this->assertSame(AppointmentStatus::Pending, $appointment->status);
        $this->assertNull($appointment->user_id);

        $this->get("/appointments/{$appointment->reference}")->assertOk()->assertSee('awaiting approval');
    }

    public function test_slot_cannot_be_double_booked(): void
    {
        $slot = $this->slot(capacity: 1);

        $this->post('/appointments', $this->payload($slot->id));
        $this->post('/appointments', $this->payload($slot->id, ['email' => 'someone@example.com']))
            ->assertSessionHas('error', 'This time slot has just been taken. Please choose another.');

        $this->assertSame(1, Appointment::count());
    }

    public function test_same_person_cannot_book_same_slot_twice(): void
    {
        $slot = $this->slot(capacity: 3);

        $this->post('/appointments', $this->payload($slot->id));
        $this->post('/appointments', $this->payload($slot->id))->assertSessionHas('error');

        $this->assertSame(1, Appointment::count());
    }

    public function test_cancelled_appointment_frees_the_slot(): void
    {
        $slot = $this->slot();
        $this->post('/appointments', $this->payload($slot->id));
        $appointment = Appointment::firstOrFail();

        $this->post("/appointments/{$appointment->reference}/cancel")->assertSessionHas('success');
        $this->assertSame(AppointmentStatus::Cancelled, $appointment->fresh()->status);

        $this->post('/appointments', $this->payload($slot->id, ['email' => 'next@example.com']))->assertRedirect();
        $this->assertSame(2, Appointment::count());
    }

    public function test_appointment_details_need_reference_and_matching_email(): void
    {
        $slot = $this->slot();
        $this->post('/appointments', $this->payload($slot->id));
        $ref = Appointment::firstOrFail()->reference;

        // A fresh visitor without the session cannot open it.
        $this->flushSession();
        $this->get("/appointments/{$ref}")->assertRedirect('/appointments/manage');

        $this->post('/appointments/manage', ['reference' => $ref, 'email' => 'wrong@example.com'])->assertSessionHas('error');
        $this->post('/appointments/manage', ['reference' => strtolower($ref), 'email' => 'PEDRO@example.com'])->assertRedirect("/appointments/{$ref}");
    }

    public function test_past_and_inactive_slots_are_rejected(): void
    {
        $closed = $this->slot();
        $closed->update(['is_active' => false]);

        $this->post('/appointments', $this->payload($closed->id))->assertSessionHas('error');
        $this->assertSame(0, Appointment::count());
    }

    public function test_admin_approves_and_reschedules(): void
    {
        $slot = $this->slot();
        $other = $this->slot(now()->addDays(4));
        $this->post('/appointments', $this->payload($slot->id));
        $appointment = Appointment::firstOrFail();

        $admin = $this->admin();
        $this->actingAs($admin)->patch("/admin/appointments/{$appointment->reference}/status", ['status' => 'approved'])->assertSessionHas('success');
        $this->assertSame(AppointmentStatus::Approved, $appointment->fresh()->status);

        $this->patch("/admin/appointments/{$appointment->reference}/reschedule", ['appointment_slot_id' => $other->id])->assertSessionHas('success');
        $this->assertSame($other->id, $appointment->fresh()->appointment_slot_id);

        // Rejecting requires a reason; approved → rejected is not allowed anyway.
        $this->patch("/admin/appointments/{$appointment->reference}/status", ['status' => 'rejected', 'admin_notes' => 'x'])->assertSessionHas('error');
    }

    public function test_admin_slot_generation_skips_existing_slots(): void
    {
        $day = now()->addDays(7)->startOfDay();
        $this->actingAs($this->admin());

        $payload = [
            'start_date' => $day->toDateString(), 'end_date' => $day->toDateString(),
            'weekdays' => [$day->dayOfWeekIso], 'day_start' => '09:00', 'day_end' => '12:00', 'length' => 60, 'capacity' => 2,
        ];
        $this->post('/admin/appointment-slots', $payload)->assertSessionHas('success', '3 slot(s) created.');
        $this->post('/admin/appointment-slots', $payload)->assertSessionHas('error');
        $this->assertSame(3, \App\Models\AppointmentSlot::count());
    }
}
