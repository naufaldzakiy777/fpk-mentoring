<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\CashDuesPeriod;
use App\Models\FpkMember;
use App\Models\MentoringSession;
use App\Models\User;
use App\Services\Finance\FinanceReportService;

class DashboardController extends Controller
{
    public function index(FinanceReportService $reportService)
    {
        $activeFpkCount = FpkMember::active()->count();

        $stats = [
            'fpk_active' => $activeFpkCount,
            'fpk_total' => FpkMember::count(),
            'users' => User::count(),
            'sessions' => MentoringSession::count(),
            'open_sessions' => MentoringSession::where('status', 'open')->count(),
            'attendances' => Attendance::count(),
        ];

        $recentSessions = MentoringSession::withCount('attendances')
            ->latest('opened_at')
            ->limit(6)
            ->get();

        $attendanceSummary = Attendance::selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $financeSummary = $reportService->calculateSummary([]);
        $cashflowChart = $reportService->cashflowChartSeries();
        $recentEntries = $reportService->recentEntries(5);
        $openDuesPeriod = CashDuesPeriod::where('status', 'open')
            ->withCount('paidPayments')
            ->latest('period_date')
            ->first();

        return view('admin.dashboard', compact(
            'stats',
            'recentSessions',
            'attendanceSummary',
            'financeSummary',
            'cashflowChart',
            'recentEntries',
            'openDuesPeriod',
            'activeFpkCount'
        ));
    }
}
