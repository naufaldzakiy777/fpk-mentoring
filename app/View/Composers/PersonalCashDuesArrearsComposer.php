<?php

namespace App\View\Composers;

use App\Services\Finance\CashDuesService;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class PersonalCashDuesArrearsComposer
{
    public function __construct(private readonly CashDuesService $cashDuesService) {}

    public function compose(View $view): void
    {
        $user = Auth::user();
        if (! $user) {
            $view->with('personalCashDuesArrears', CashDuesService::emptyPersonalArrears());

            return;
        }

        $request = request();
        $cacheKey = 'personal_cash_dues_arrears_user_'.$user->id;

        if ($request->attributes->has($cacheKey)) {
            $arrears = $request->attributes->get($cacheKey);
        } else {
            $arrears = $this->cashDuesService->getPersonalArrearsForUser($user);
            $request->attributes->set($cacheKey, $arrears);
        }

        $view->with('personalCashDuesArrears', $arrears);
    }
}
