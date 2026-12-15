<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class Booking extends Model
{
    public $incrementing = false;

    protected $keyType = 'string';

    public const STATUS_PENDING = 'PENDING';
    public const STATUS_COMPLETED = 'COMPLETED';
    public const STATUS_CANCELLED = 'CANCELLED';

    public const STATUSES = [
        self::STATUS_PENDING,
        self::STATUS_COMPLETED,
        self::STATUS_CANCELLED,
    ];

    protected $fillable = [
        'property_id',
        'guest_name',
        'booking_code',
        'guest_email',
        'guest_phone',
        'check_in',
        'check_out',
        'price',
        'status',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $booking): void {
            if (empty($booking->id)) {
                $booking->id = 'c'.Str::lower(Str::ulid()->toBase32());
            }
        });
    }

    protected function casts(): array
    {
        return [
            'check_in' => 'datetime',
            'check_out' => 'datetime',
            'price' => 'decimal:2',
        ];
    }

    public function property(): BelongsTo
    {
        return $this->belongsTo(Property::class, 'property_id');
    }

    public function hasInvertedDates(): bool
    {
        if (! $this->check_in || ! $this->check_out) {
            return false;
        }

        return $this->check_out->lessThanOrEqualTo($this->check_in);
    }
}
