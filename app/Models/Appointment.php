<?php

namespace App\Models;

use App\Enums\AppointmentStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Appointment extends Model
{
    protected $fillable = [
        'reference', 'user_id', 'appointment_slot_id', 'name', 'email', 'phone',
        'origin', 'destination', 'travel_date', 'passengers', 'notes', 'status', 'admin_notes',
    ];

    protected $casts = [
        'status' => AppointmentStatus::class,
        'travel_date' => 'date',
        'passengers' => 'integer',
    ];

    public function getRouteKeyName(): string
    {
        return 'reference';
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function slot(): BelongsTo
    {
        return $this->belongsTo(AppointmentSlot::class, 'appointment_slot_id');
    }

    public function customerCanCancel(): bool
    {
        return $this->status->isOpen() && $this->slot->startsAt()->isFuture();
    }
}
