<?php

namespace App\Models;

use App\Enums\TravelClass;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FlightFare extends Model
{
    protected $fillable = ['flight_id', 'travel_class', 'price', 'seats'];

    protected $casts = [
        'travel_class' => TravelClass::class,
        'price' => 'decimal:2',
        'seats' => 'integer',
    ];

    public function flight(): BelongsTo
    {
        return $this->belongsTo(Flight::class);
    }
}
