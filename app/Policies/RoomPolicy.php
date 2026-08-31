<?php

namespace App\Policies;

use App\Models\Room;
use App\Models\User;

class RoomPolicy
{
    public function viewAny(User $user): bool
    {
        return true; // any authenticated user can view rooms
    }

    public function view(User $user, Room $room): bool
    {
        return true;
    }

    public function create(User $user): bool
    {
        return $user->role === 'administrator';
    }

    public function update(User $user, Room $room): bool
    {
        return $user->role === 'administrator';
    }

    public function delete(User $user, Room $room): bool
    {
        return $user->role === 'administrator';
    }
}