<?php

namespace App\Policies;

use App\Models\Election;
use App\Models\User;

class ElectionPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin() || $user->isPanitia();
    }

    public function view(User $user, Election $election): bool
    {
        return $user->isAdmin() || $user->isPanitia();
    }

    public function create(User $user): bool
    {
        return $user->isAdmin();
    }

    public function update(User $user, Election $election): bool
    {
        return $user->isAdmin();
    }

    public function delete(User $user, Election $election): bool
    {
        return $user->isAdmin() && ! $election->isActive();
    }

    public function changeStatus(User $user, Election $election): bool
    {
        return $user->isAdmin();
    }

    public function exportReport(User $user, Election $election): bool
    {
        return $user->isAdmin();
    }
}
