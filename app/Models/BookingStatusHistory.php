<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BookingStatusHistory extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['booking_id', 'user_id', 'field', 'from_value', 'to_value', 'note'];

    protected $casts = ['created_at' => 'datetime'];

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function toLabel(): string
    {
        return $this->labelFor($this->to_value);
    }

    public function fromLabel(): ?string
    {
        return $this->from_value ? $this->labelFor($this->from_value) : null;
    }

    private function labelFor(string $value): string
    {
        $enum = $this->field === 'payment_status' ? \App\Enums\PaymentStatus::class : \App\Enums\BookingStatus::class;

        return $enum::tryFrom($value)?->label() ?? $value;
    }
}
