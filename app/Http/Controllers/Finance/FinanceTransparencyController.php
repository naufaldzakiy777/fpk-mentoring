<?php

namespace App\Http\Controllers\Finance;

use App\Http\Controllers\Controller;
use App\Models\CashDuesPayment;
use App\Models\CashDuesPeriod;
use App\Models\FinanceCategory;
use App\Models\FinanceEntry;
use App\Models\FpkMember;
use App\Services\Finance\FinanceReportService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class FinanceTransparencyController extends Controller
{
    public function __construct(private readonly FinanceReportService $reportService) {}

    public function index(Request $request)
    {
        Gate::authorize('viewAny', FinanceEntry::class);

        $summary = $this->reportService->calculateSummary([]);
        $cashflowChart = $this->reportService->cashflowChartSeries();

        $entries = FinanceEntry::query()
            ->with([
                'category:id,code,name,type',
                'creator:id,name,role',
                'reversesEntry:id,code,type',
                'reversedByEntry:id,code,reverses_entry_id',
            ])
            ->when($request->filled('type'), fn ($q) => $q->where('type', $request->string('type')->toString()))
            ->when($request->filled('category_id'), fn ($q) => $q->where('category_id', (int) $request->input('category_id')))
            ->when($request->filled('date_from'), fn ($q) => $q->whereDate('entry_date', '>=', $request->string('date_from')->toString()))
            ->when($request->filled('date_to'), fn ($q) => $q->whereDate('entry_date', '<=', $request->string('date_to')->toString()))
            ->when($request->filled('search'), function ($q) use ($request) {
                $term = '%'.trim($request->string('search')->toString()).'%';
                $q->where(fn ($sub) => $sub->where('code', 'like', $term)->orWhere('description', 'like', $term));
            })
            ->orderByDesc('entry_date')
            ->orderByDesc('id')
            ->paginate(15, ['*'], 'ledger_page')
            ->withQueryString();

        $categories = FinanceCategory::active()->orderBy('type')->orderBy('name')->get();

        $periods = CashDuesPeriod::query()
            ->orderBy('period_date')
            ->orderBy('id')
            ->get();

        $members = FpkMember::query()
            ->active()
            ->when($request->filled('generation'), fn ($q) => $q->where('generation', (int) $request->input('generation')))
            ->when($request->filled('member_search'), function ($q) use ($request) {
                $term = '%'.trim($request->string('member_search')->toString()).'%';
                $q->where(fn ($sub) => $sub
                    ->where('name', 'like', $term)
                    ->orWhere('position', 'like', $term)
                    ->orWhere('division', 'like', $term));
            })
            ->orderByDesc('generation')
            ->orderBy('name')
            ->get();

        $paidPayments = $periods->isNotEmpty() && $members->isNotEmpty()
            ? CashDuesPayment::query()
                ->whereIn('period_id', $periods->pluck('id'))
                ->whereIn('fpk_member_id', $members->pluck('id'))
                ->where('status', 'paid')
                ->get(['period_id', 'fpk_member_id', 'amount'])
            : collect();

        $paidLookup = [];
        foreach ($paidPayments as $payment) {
            $paidLookup[$payment->fpk_member_id][$payment->period_id] = (int) $payment->amount;
        }

        $totalPeriods = $periods->count();
        $duesStatus = $request->string('dues_status')->toString();

        $matrixRows = $members->map(function (FpkMember $member) use ($paidLookup, $totalPeriods): array {
            $memberPaid = $paidLookup[$member->id] ?? [];
            $paidCount = count($memberPaid);

            return [
                'member' => $member,
                'paid_periods' => $memberPaid,
                'paid_count' => $paidCount,
                'unpaid_count' => max(0, $totalPeriods - $paidCount),
                'paid_total' => array_sum($memberPaid),
            ];
        })->when($duesStatus === 'complete', fn ($col) => $col->filter(fn (array $row) => $totalPeriods > 0 && $row['unpaid_count'] === 0))
            ->when($duesStatus === 'arrears', fn ($col) => $col->filter(fn (array $row) => $row['unpaid_count'] > 0))
            ->values();

        $defaultDuesAmount = CashDuesPeriod::DEFAULT_AMOUNT;
        $generations = FpkMember::query()
            ->select('generation')
            ->distinct()
            ->orderByDesc('generation')
            ->pluck('generation')
            ->all() ?: [3, 2, 1];

        if ($request->expectsJson()) {
            return response()->json([
                'summary' => $summary,
                'entries' => $entries,
                'periods' => $periods,
                'matrix_count' => $matrixRows->count(),
            ]);
        }

        return view('finance.transparency', compact(
            'summary',
            'cashflowChart',
            'entries',
            'categories',
            'periods',
            'matrixRows',
            'defaultDuesAmount',
            'generations'
        ));
    }
}
