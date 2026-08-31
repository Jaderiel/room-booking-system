<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Builder;

class Booking extends Model
{
    use HasFactory;

    protected $fillable = [
        'room_id',
        'user_id',
        'title',
        'purpose',
        'booking_date',
        'start_time',
        'end_time',
        'attendees',
        'status',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'booking_date' => 'date',
        ];
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Overlap rule: existing.start < new.end AND existing.end > new.start.
     * Only 'confirmed' bookings block a room — cancelled/completed never do.
     * Adjacent bookings (end == start of the other) are NOT overlaps.
     */
    public function scopeOverlapping(
        Builder $query,
        int $roomId,
        string $bookingDate,
        string $startTime,
        string $endTime,
        ?int $excludeBookingId = null
    ): Builder {
        return $query
            ->where('room_id', $roomId)
            ->whereDate('booking_date', $bookingDate)   // <-- FIX: whereDate instead of where
            ->where('status', 'confirmed')
            ->when($excludeBookingId, fn ($q) => $q->where('id', '!=', $excludeBookingId))
            ->where('start_time', '<', $endTime)
            ->where('end_time', '>', $startTime);
    }

    public static function hasConflict(
        int $roomId,
        string $bookingDate,
        string $startTime,
        string $endTime,
        ?int $excludeBookingId = null
    ): bool {
        return static::overlapping($roomId, $bookingDate, $startTime, $endTime, $excludeBookingId)->exists();
    }

    public static function conflictingBooking(
        int $roomId,
        string $bookingDate,
        string $startTime,
        string $endTime,
        ?int $excludeBookingId = null
    ): ?self {
        return static::overlapping($roomId, $bookingDate, $startTime, $endTime, $excludeBookingId)->first();
    }
}