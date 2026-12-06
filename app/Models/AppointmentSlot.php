<?php

namespace App\Models;

use App\Enums\AppointmentStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

class AppointmentSlot extends Model
{
    protected $fillable = ['date', 'start_time', 'end_time', 'capacity', 'is_active'];

    protected $casts = [
        'date' => 'date',
        'capacity' => 'integer',
        'is_active' => 'boolean',
    ];

    public function appointments(): HasMany
    {
        return $this->hasMany(Appointment::class);
    }

    public function activeAppointments(): HasMany
    {
        return $this->appointments()->whereIn('status', AppointmentStatus::occupyingSlot());
    }

    public function startsAt(): Carbon
    {
        return Carbon::parse($this->date->toDateString() . ' ' . $this->start_time);
    }

    public function timeLabel(): string
    {
        return Carbon::parse($this->start_time)->format('g:i A') . ' – ' . Carbon::parse($this->end_time)->format('g:i A');
    }

    /** Requires active_appointments_count from withCount(). */
    public function remaining(): int
    {
        return max(0, $this->capacity - (int) ($this->active_appointments_count ?? $this->activeAppointments()->count()));
    }

    public function scopeUpcoming($query)
    {
        return $query->where(fn ($q) => $q
            ->whereDate('date', '>', today())
            ->orWhere(fn ($q2) => $q2->whereDate('date', today())->where('start_time', '>', now()->format('H:i:s'))));
    }
}
