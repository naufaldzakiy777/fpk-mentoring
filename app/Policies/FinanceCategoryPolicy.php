<?php

namespace App\Policies;

use App\Models\FinanceCategory;
use App\Models\User;

class FinanceCategoryPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->canViewFinance();
    }

    public function view(User $user, FinanceCategory $category): bool
    {
        return $user->canViewFinance();
    }

    public function create(User $user): bool
    {
        return $user->canManageFinance();
    }

    public function update(User $user, FinanceCategory $category): bool
    {
        return $user->canManageFinance();
    }

    public function delete(User $user, FinanceCategory $category): bool
    {
        return $user->canManageFinance();
    }
}
