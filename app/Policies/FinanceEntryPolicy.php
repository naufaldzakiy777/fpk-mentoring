<?php

namespace App\Policies;

use App\Models\FinanceEntry;
use App\Models\User;

class FinanceEntryPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->canViewFinance();
    }

    public function view(User $user, FinanceEntry $entry): bool
    {
        return $user->canViewFinance();
    }

    public function create(User $user): bool
    {
        return $user->canManageFinance();
    }

    public function reverse(User $user, FinanceEntry $entry): bool
    {
        return $user->canManageFinance();
    }

    public function update(User $user, FinanceEntry $entry): bool
    {
        return false;
    }

    public function delete(User $user, FinanceEntry $entry): bool
    {
        return false;
    }
}
