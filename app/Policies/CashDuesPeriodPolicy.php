<?php

namespace App\Policies;

use App\Models\CashDuesPeriod;
use App\Models\User;

class CashDuesPeriodPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->canViewFinance();
    }

    public function view(User $user, CashDuesPeriod $period): bool
    {
        return $user->canViewFinance();
    }

    public function create(User $user): bool
    {
        return $user->canManageFinance();
    }

    public function update(User $user, CashDuesPeriod $period): bool
    {
        return $user->canManageFinance();
    }

    public function managePayments(User $user, CashDuesPeriod $period): bool
    {
        return $user->canManageFinance();
    }
}
