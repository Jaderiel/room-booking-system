<?php

namespace App\Policies;

use App\Models\Booking;
use App\Models\User;

class BookingPolicy
{
    public function viewAny(User $user): bool
    {
        // "All Bookings" (admin-wide list) is admin-only.
        // Staff use /bookings/mine instead, scoped in the controller.
        return $user->role === 'administrator';
    }

    public function view(User $user, Booking $booking): bool
    {
        return $user->role === 'administrator' || $booking->user_id === $user->id;
    }

    public function create(User $user): bool
    {
        return true; // any authenticated user (staff or admin) can create a booking
    }

    public function update(User $user, Booking $booking): bool
    {
        return $user->role === 'administrator' || $booking->user_id === $user->id;
    }

    public function delete(User $user, Booking $booking): bool
    {
        // "delete" here means cancel — same ownership rule as update.
        return $user->role === 'administrator' || $booking->user_id === $user->id;
    }
}