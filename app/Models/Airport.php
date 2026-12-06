<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

class Airport extends Model
{
    protected $fillable = ['code', 'name', 'city', 'country', 'image_path', 'is_featured', 'is_active'];

    protected $casts = [
        'is_featured' => 'boolean',
        'is_active' => 'boolean',
    ];

    public function departures(): HasMany
    {
        return $this->hasMany(Flight::class, 'origin_airport_id');
    }

    public function arrivals(): HasMany
    {
        return $this->hasMany(Flight::class, 'destination_airport_id');
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function imageUrl(): ?string
    {
        // asset() follows the host the page was requested on, so photos work even when APP_URL differs (e.g. artisan serve).
        return $this->image_path ? asset('storage/' . $this->image_path) : null;
    }

    public function label(): string
    {
        return "{$this->city} ({$this->code})";
    }
}
