<?php

namespace App\Services;

use App\Enums\AppointmentStatus;
use App\Models\Appointment;
use App\Models\AppointmentSlot;
use App\Models\User;
use DomainException;
use Illuminate\Support\Facades\DB;

class AppointmentService
{
    /**
     * Book a slot. The slot row is locked while its capacity is checked,
     * so a slot can never be booked beyond its capacity.
     */
    public function book(array $data, int $slotId, ?User $user): Appointment
    {
        return DB::transaction(function () use ($data, $slotId, $user) {
            $slot = $this->lockAvailableSlot($slotId);

            $duplicate = Appointment::where('appointment_slot_id', $slot->id)
                ->where('email', $data['email'])
                ->whereIn('status', AppointmentStatus::occupyingSlot())
                ->exists();
            if ($duplicate) {
                throw new DomainException('You already have an appointment in this time slot.');
            }

            return Appointment::create([
                ...$data,
                'reference' => ReferenceGenerator::make('AP', Appointment::class),
                'user_id' => $user?->id,
                'appointment_slot_id' => $slot->id,
                'status' => AppointmentStatus::Pending,
            ]);
        });
    }

    public function reschedule(Appointment $appointment, int $slotId, ?string $note = null): void
    {
        if (! $appointment->status->isOpen()) {
            throw new DomainException('Only pending or approved appointments can be rescheduled.');
        }
        if ($slotId === $appointment->appointment_slot_id) {
            throw new DomainException('Choose a different time slot.');
        }

        DB::transaction(function () use ($appointment, $slotId, $note) {
            $slot = $this->lockAvailableSlot($slotId);
            $appointment->appointment_slot_id = $slot->id;
            if ($note) {
                $appointment->admin_notes = $note;
            }
            $appointment->save();
        });
    }

    public function changeStatus(Appointment $appointment, AppointmentStatus $to, ?string $note = null): void
    {
        $allowed = match ($appointment->status) {
            AppointmentStatus::Pending => [AppointmentStatus::Approved, AppointmentStatus::Rejected, AppointmentStatus::Cancelled],
            AppointmentStatus::Approved => [AppointmentStatus::Completed, AppointmentStatus::Cancelled],
            default => [],
        };

        if (! in_array($to, $allowed, true)) {
            throw new DomainException("A {$appointment->status->label()} appointment cannot be changed to {$to->label()}.");
        }

        $appointment->status = $to;
        if ($note !== null && $note !== '') {
            $appointment->admin_notes = $note;
        }
        $appointment->save();
    }

    private function lockAvailableSlot(int $slotId): AppointmentSlot
    {
        $slot = AppointmentSlot::whereKey($slotId)->lockForUpdate()->first();

        if (! $slot || ! $slot->is_active || $slot->startsAt()->isPast()) {
            throw new DomainException('This time slot is no longer available. Please choose another.');
        }
        if ($slot->activeAppointments()->count() >= $slot->capacity) {
            throw new DomainException('This time slot has just been taken. Please choose another.');
        }

        return $slot;
    }
}
