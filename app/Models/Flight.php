<?php

namespace App\Models;

use App\Enums\TravelClass;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Flight extends Model
{
    protected $fillable = [
        'airline_id', 'flight_number', 'origin_airport_id', 'destination_airport_id',
        'departure_time', 'duration_minutes', 'stops', 'baggage_allowance', 'is_active',
    ];

    protected $casts = [
        'duration_minutes' => 'integer',
        'stops' => 'integer',
        'is_active' => 'boolean',
    ];

    public function airline(): BelongsTo
    {
        return $this->belongsTo(Airline::class, 'airline_id', 'airline_id');
    }

    public function origin(): BelongsTo
    {
        return $this->belongsTo(Airport::class, 'origin_airport_id');
    }

    public function destination(): BelongsTo
    {
        return $this->belongsTo(Airport::class, 'destination_airport_id');
    }

    public function fares(): HasMany
    {
        return $this->hasMany(FlightFare::class);
    }

    public function schedules(): HasMany
    {
        return $this->hasMany(FlightSchedule::class);
    }

    public function fareFor(TravelClass|string $class): ?FlightFare
    {
        $value = $class instanceof TravelClass ? $class->value : $class;

        return $this->fares->firstWhere(fn (FlightFare $fare) => $fare->travel_class->value === $value);
    }

    public function durationLabel(): string
    {
        return self::formatDuration($this->duration_minutes);
    }

    public static function formatDuration(int $minutes): string
    {
        $h = intdiv($minutes, 60);
        $m = $minutes % 60;

        return trim(($h ? "{$h}h " : '') . ($m ? "{$m}m" : ''));
    }

    public function stopsLabel(): string
    {
        return match ($this->stops) {
            0 => 'Non-stop',
            1 => '1 stop',
            default => "{$this->stops} stops",
        };
    }

    public function routeLabel(): string
    {
        return "{$this->origin->code} → {$this->destination->code}";
    }
}
