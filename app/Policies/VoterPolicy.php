<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Voter;

class VoterPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin() || $user->isPanitia();
    }

    public function view(User $user, Voter $voter): bool
    {
        return $user->isAdmin() || $user->isPanitia();
    }

    public function create(User $user): bool
    {
        return $user->isAdmin();
    }

    public function update(User $user, Voter $voter): bool
    {
        return $user->isAdmin();
    }

    public function delete(User $user, Voter $voter): bool
    {
        return $user->isAdmin() && ! $voter->election->isActive();
    }

    public function import(User $user): bool
    {
        return $user->isAdmin();
    }

    public function generateTokens(User $user): bool
    {
        return $user->isAdmin();
    }

    public function bulkResetTokens(User $user): bool
    {
        return $user->isAdmin() || $user->isPanitia();
    }

    public function printCards(User $user): bool
    {
        return $user->isAdmin() || $user->isPanitia();
    }

    public function resetToken(User $user, Voter $voter): bool
    {
        return ($user->isAdmin() || $user->isPanitia()) && ! $voter->has_voted;
    }
}
