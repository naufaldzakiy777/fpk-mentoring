<?php

namespace App\Http\Controllers\Finance;

use App\Http\Controllers\Controller;
use App\Models\CashDuesPeriod;
use App\Models\FinanceCategory;
use App\Models\FinanceEntry;
use App\Services\Finance\CashDuesService;
use App\Services\Finance\FinanceReportService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class FinanceTransparencyController extends Controller
{
    public function __construct(
        private readonly FinanceReportService $reportService,
        private readonly CashDuesService $cashDuesService
    ) {}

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

        $matrix = $this->cashDuesService->buildMonthlyGroupedMatrix(
            $request->filled('generation') ? (int) $request->input('generation') : null,
            $request->string('dues_status')->toString() ?: null,
            $request->string('member_search')->toString() ?: null
        );

        $periods = $matrix['periods'];
        $periodGroups = $matrix['period_groups'];
        $matrixRows = $matrix['matrix_rows'];
        $generations = $matrix['generations'];
        $defaultDuesAmount = CashDuesPeriod::DEFAULT_AMOUNT;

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
            'periodGroups',
            'matrixRows',
            'defaultDuesAmount',
            'generations'
        ));
    }
}
