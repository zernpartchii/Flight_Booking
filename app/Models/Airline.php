<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Airline extends Model
{
    use HasFactory;

    protected $table = 'airline';
    protected $primaryKey = 'airline_id';
    protected $fillable = ['code', 'name', 'seats', 'is_active'];

    protected $casts = [
        'seats' => 'integer',
        'is_active' => 'boolean',
    ];

    public function flights(): HasMany
    {
        return $this->hasMany(Flight::class, 'airline_id', 'airline_id');
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /** Short label used as the airline's logo mark. */
    public function mark(): string
    {
        return $this->code ?: strtoupper(mb_substr($this->name, 0, 2));
    }

    /** A stable hue per airline so its logo mark is recognisable across pages. */
    public function hue(): int
    {
        return crc32($this->name) % 360;
    }
}
