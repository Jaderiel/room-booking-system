<?php

namespace App\Policies;

use App\Models\User;

class UserPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->role === 'administrator';
    }

    public function view(User $user, User $target): bool
    {
        return $user->role === 'administrator';
    }

    public function create(User $user): bool
    {
        return $user->role === 'administrator';
    }

    public function update(User $user, User $target): bool
    {
        return $user->role === 'administrator';
    }

    /**
     * Can $user deactivate $target right now?
     * Blocks: deactivating yourself, and deactivating the last active administrator.
     */
    public function deactivate(User $user, User $target): bool
    {
        if ($user->role !== 'administrator') {
            return false;
        }

        if ($user->id === $target->id) {
            return false; // cannot deactivate your own account
        }

        if ($target->role === 'administrator' && $target->status === 'active' && $this->isLastActiveAdmin($target)) {
            return false;
        }

        return true;
    }

    /**
     * Can $user change $target's role away from administrator right now?
     */
    public function changeRole(User $user, User $target): bool
    {
        if ($user->role !== 'administrator') {
            return false;
        }

        if ($user->id === $target->id) {
            return false; // cannot remove your own administrator role
        }

        if ($target->role === 'administrator' && $target->status === 'active' && $this->isLastActiveAdmin($target)) {
            return false;
        }

        return true;
    }

    private function isLastActiveAdmin(User $target): bool
    {
        return User::where('role', 'administrator')
            ->where('status', 'active')
            ->where('id', '!=', $target->id)
            ->doesntExist();
    }

    public function viewReports(User $user): bool
    {
        return $user->role === 'administrator';
    }
}