<?php

namespace App\Http\Controllers\Finance;

use App\Http\Controllers\Controller;
use App\Http\Requests\Finance\FinanceReportFilterRequest;
use App\Models\FinanceCategory;
use App\Models\FinanceEntry;
use App\Services\Finance\FinanceReportService;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\View;

class FinanceReportController extends Controller
{
    public function __construct(private readonly FinanceReportService $reportService) {}

    public function index(FinanceReportFilterRequest $request)
    {
        Gate::authorize('viewAny', FinanceEntry::class);

        $filters = $request->validated();
        $summary = $this->reportService->calculateSummary($filters);
        $breakdown = $this->reportService->categoryBreakdown($filters);
        $entries = $this->reportService->buildFilteredQuery($filters)
            ->orderByDesc('entry_date')
            ->orderByDesc('id')
            ->paginate(25)
            ->withQueryString();
        $categories = FinanceCategory::orderBy('type')->orderBy('name')->get();

        if ($request->expectsJson() || ! View::exists('finance.reports.index')) {
            return response()->json([
                'filters' => $filters,
                'summary' => $summary,
                'breakdown_by_category' => $breakdown,
                'entries' => $entries,
                'categories' => $categories,
            ]);
        }

        return view('finance.reports.index', compact('filters', 'summary', 'breakdown', 'entries', 'categories'));
    }

    public function export(FinanceReportFilterRequest $request)
    {
        Gate::authorize('viewAny', FinanceEntry::class);

        return $this->reportService->streamLpjCsv($request->validated());
    }
}
