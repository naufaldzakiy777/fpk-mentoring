<?php

namespace App\Providers;

use App\Models\CashDuesPeriod;
use App\Models\FinanceCategory;
use App\Models\FinanceEntry;
use App\Models\User;
use App\Policies\CashDuesPeriodPolicy;
use App\Policies\FinanceCategoryPolicy;
use App\Policies\FinanceEntryPolicy;
use App\View\Composers\PersonalCashDuesArrearsComposer;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Gate::policy(FinanceCategory::class, FinanceCategoryPolicy::class);
        Gate::policy(FinanceEntry::class, FinanceEntryPolicy::class);
        Gate::policy(CashDuesPeriod::class, CashDuesPeriodPolicy::class);

        Gate::define('finance.view', fn (User $user): bool => $user->canViewFinance());
        Gate::define('finance.manage', fn (User $user): bool => $user->canManageFinance());

        View::composer(
            ['layouts.app', 'layouts.partials.*', 'finance.*', 'admin.*', 'attendance.*'],
            PersonalCashDuesArrearsComposer::class
        );
    }
}
