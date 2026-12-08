<?php

namespace App\Http\Controllers\Finance;

use App\Http\Controllers\Controller;
use App\Http\Requests\Finance\ReverseFinanceEntryRequest;
use App\Http\Requests\Finance\StoreFinanceEntryRequest;
use App\Models\FinanceCategory;
use App\Models\FinanceEntry;
use App\Services\Finance\FinanceLedgerService;
use App\Services\Finance\FinanceReportService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\View;

class FinanceEntryController extends Controller
{
    public function __construct(
        private readonly FinanceLedgerService $ledgerService,
        private readonly FinanceReportService $reportService
    ) {}

    public function index(Request $request)
    {
        Gate::authorize('viewAny', FinanceEntry::class);

        $entries = FinanceEntry::query()
            ->with(['category', 'creator:id,name,role', 'reversesEntry:id,code,type', 'reversedByEntry:id,code,reverses_entry_id'])
            ->when($request->filled('type'), fn ($q) => $q->where('type', $request->string('type')->toString()))
            ->when($request->filled('category_id'), fn ($q) => $q->where('category_id', (int) $request->input('category_id')))
            ->when($request->filled('date_from'), fn ($q) => $q->whereDate('entry_date', '>=', $request->string('date_from')->toString()))
            ->when($request->filled('date_to'), fn ($q) => $q->whereDate('entry_date', '<=', $request->string('date_to')->toString()))
            ->when($request->filled('search'), function ($q) use ($request) {
                $term = '%'.$request->string('search')->toString().'%';
                $q->where(fn ($sub) => $sub->where('code', 'like', $term)->orWhere('description', 'like', $term));
            })
            ->orderByDesc('entry_date')
            ->orderByDesc('id')
            ->paginate(25)
            ->withQueryString();

        $balance = $this->ledgerService->currentBalance();
        $summary = $this->reportService->calculateSummary([]);
        $cashflowChart = $this->reportService->cashflowChartSeries();
        $categories = FinanceCategory::active()->orderBy('type')->orderBy('name')->get();

        if ($request->expectsJson() || ! View::exists('finance.entries.index')) {
            return response()->json([
                'balance' => $balance,
                'entries' => $entries,
                'categories' => $categories,
            ]);
        }

        return view('finance.entries.index', compact('balance', 'summary', 'cashflowChart', 'entries', 'categories'));
    }

    public function show(Request $request, FinanceEntry $entry)
    {
        Gate::authorize('view', $entry);

        $entry->load(['category', 'creator:id,name,role', 'reversesEntry:id,code,type', 'reversedByEntry:id,code,reverses_entry_id']);

        if ($request->expectsJson() || ! View::exists('finance.entries.show')) {
            return response()->json([
                'data' => $entry,
                'signed_amount' => $entry->signedAmount(),
                'is_reversed' => $entry->isReversed(),
                'receipt_url' => $entry->receiptUrl(),
            ]);
        }

        return view('finance.entries.show', compact('entry'));
    }

    public function store(StoreFinanceEntryRequest $request)
    {
        Gate::authorize('create', FinanceEntry::class);

        $entry = $this->ledgerService->recordEntry(
            $request->validated(),
            $request->user(),
            $request->file('receipt')
        );

        if ($request->expectsJson()) {
            return response()->json([
                'message' => "Transaksi {$entry->code} berhasil dicatat ke buku besar.",
                'data' => $entry,
                'balance' => $this->ledgerService->currentBalance(),
            ], 201);
        }

        return back()->with('success', "Transaksi {$entry->code} berhasil dicatat ke buku besar.");
    }

    public function reverse(ReverseFinanceEntryRequest $request, FinanceEntry $entry)
    {
        Gate::authorize('reverse', $entry);

        $validated = $request->validated();
        $reversal = $this->ledgerService->reverseEntry(
            $entry,
            $request->user(),
            $validated['reason'],
            $validated['entry_date'] ?? null
        );

        if ($request->expectsJson()) {
            return response()->json([
                'message' => "Entri {$entry->code} berhasil di-void dengan kode {$reversal->code}.",
                'data' => $reversal,
                'balance' => $this->ledgerService->currentBalance(),
            ], 201);
        }

        return back()->with('success', "Entri {$entry->code} berhasil di-void dengan kode {$reversal->code}.");
    }

    public function receipt(FinanceEntry $entry)
    {
        Gate::authorize('view', $entry);

        if (! $entry->receipt_path || ! Storage::disk(FinanceEntry::RECEIPT_DISK)->exists($entry->receipt_path)) {
            abort(404, 'Bukti nota tidak ditemukan.');
        }

        return Storage::disk(FinanceEntry::RECEIPT_DISK)->response(
            $entry->receipt_path,
            basename($entry->receipt_path),
            [
                'X-Content-Type-Options' => 'nosniff',
                'Content-Security-Policy' => "default-src 'none'; img-src 'self'",
            ]
        );
    }
}
