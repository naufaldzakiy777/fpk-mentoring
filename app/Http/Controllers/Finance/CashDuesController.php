<?php

namespace App\Http\Controllers\Finance;

use App\Http\Controllers\Controller;
use App\Http\Requests\Finance\CashDuesPaymentRequest;
use App\Http\Requests\Finance\CashDuesPeriodRequest;
use App\Models\CashDuesPeriod;
use App\Models\FpkMember;
use App\Services\Finance\CashDuesService;
use App\Services\Finance\FinanceLedgerService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\View;

class CashDuesController extends Controller
{
    public function __construct(
        private readonly CashDuesService $cashDuesService,
        private readonly FinanceLedgerService $ledgerService
    ) {}

    public function index(Request $request)
    {
        Gate::authorize('viewAny', CashDuesPeriod::class);

        $activeMembersCount = FpkMember::active()->count();

        $periods = CashDuesPeriod::query()
            ->with(['creator:id,name', 'closer:id,name'])
            ->withCount('paidPayments')
            ->withSum('paidPayments', 'amount')
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')->toString()))
            ->orderByDesc('period_date')
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        if ($request->expectsJson() || ! View::exists('finance.cash-dues.index')) {
            return response()->json([
                'active_members_count' => $activeMembersCount,
                'periods' => $periods,
            ]);
        }

        $matrix = $this->cashDuesService->buildMonthlyGroupedMatrix(
            $request->filled('generation') ? (int) $request->input('generation') : null,
            $request->string('dues_status')->toString() ?: null,
            $request->string('member_search')->toString() ?: null
        );

        $matrixPeriods = $matrix['periods'];
        $periodGroups = $matrix['period_groups'];
        $matrixRows = $matrix['matrix_rows'];
        $generations = $matrix['generations'];

        return view('finance.cash-dues.index', compact(
            'activeMembersCount',
            'periods',
            'matrixPeriods',
            'periodGroups',
            'matrixRows',
            'generations'
        ));
    }

    public function store(CashDuesPeriodRequest $request)
    {
        Gate::authorize('create', CashDuesPeriod::class);

        $period = $this->cashDuesService->createPeriod($request->validated(), $request->user());

        if ($request->expectsJson()) {
            return response()->json([
                'message' => "Periode kas {$period->name} berhasil dibuat.",
                'data' => $period,
            ], 201);
        }

        return back()->with('success', "Periode kas {$period->name} berhasil dibuat.");
    }

    public function show(Request $request, CashDuesPeriod $period)
    {
        Gate::authorize('view', $period);

        $payments = $period->payments()
            ->with(['financeEntry:id,code,amount,entry_date', 'reversalEntry:id,code,entry_date', 'recorder:id,name'])
            ->get()
            ->keyBy('fpk_member_id');

        $members = FpkMember::query()
            ->active()
            ->orderByDesc('generation')
            ->orderBy('id')
            ->get();

        $checklist = $members->map(function (FpkMember $member) use ($payments, $period): array {
            $payment = $payments->get($member->id);
            $isPaid = $payment !== null && $payment->isPaid();

            return [
                'fpk_member_id' => $member->id,
                'slug' => $member->slug,
                'name' => $member->name,
                'generation' => $member->generation,
                'position' => $member->position,
                'division' => $member->division,
                'is_paid' => $isPaid,
                'status' => $payment?->status ?? 'unpaid',
                'amount' => $payment?->amount ?? $period->amount,
                'paid_at' => $payment?->paid_at?->toISOString(),
                'finance_entry_code' => $payment?->financeEntry?->code,
                'reversal_entry_code' => $payment?->reversalEntry?->code,
            ];
        })->values();

        $paidCount = $checklist->where('is_paid', true)->count();
        $totalMembers = $checklist->count();

        $summary = [
            'total_members' => $totalMembers,
            'paid_count' => $paidCount,
            'unpaid_count' => $totalMembers - $paidCount,
            'expected_total' => $totalMembers * (int) $period->amount,
            'collected_total' => (int) $payments->where('status', 'paid')->sum('amount'),
        ];

        $period->loadMissing(['creator:id,name', 'closer:id,name']);

        if ($request->expectsJson() || ! View::exists('finance.cash-dues.show')) {
            return response()->json([
                'period' => $period,
                'summary' => $summary,
                'checklist' => $checklist,
            ]);
        }

        $generationFilter = $request->filled('generation') ? (int) $request->input('generation') : null;
        $paymentStatusFilter = $request->string('payment_status')->toString();
        $searchFilter = mb_strtolower(trim($request->string('search')->toString()));

        $filteredChecklist = $checklist
            ->when($generationFilter !== null, fn ($col) => $col->where('generation', $generationFilter))
            ->when($paymentStatusFilter === 'paid', fn ($col) => $col->where('is_paid', true))
            ->when($paymentStatusFilter === 'unpaid', fn ($col) => $col->where('is_paid', false))
            ->when($searchFilter !== '', fn ($col) => $col->filter(function (array $item) use ($searchFilter): bool {
                $haystack = mb_strtolower(implode(' ', array_filter([
                    $item['name'] ?? '',
                    $item['position'] ?? '',
                    $item['division'] ?? '',
                ])));

                return str_contains($haystack, $searchFilter);
            }))
            ->values();

        $generations = FpkMember::query()
            ->select('generation')
            ->distinct()
            ->orderByDesc('generation')
            ->pluck('generation')
            ->all() ?: [3, 2, 1];

        return view('finance.cash-dues.show', compact('period', 'summary', 'checklist', 'filteredChecklist', 'generations'));
    }

    public function update(CashDuesPeriodRequest $request, CashDuesPeriod $period)
    {
        Gate::authorize('update', $period);

        $updated = $this->cashDuesService->updatePeriod($period, $request->validated());

        if ($request->expectsJson()) {
            return response()->json([
                'message' => "Periode kas {$updated->name} berhasil diperbarui.",
                'data' => $updated,
            ]);
        }

        return back()->with('success', "Periode kas {$updated->name} berhasil diperbarui.");
    }

    public function close(Request $request, CashDuesPeriod $period)
    {
        Gate::authorize('update', $period);

        $closed = $this->cashDuesService->closePeriod($period, $request->user());

        if ($request->expectsJson()) {
            return response()->json([
                'message' => "Periode kas {$closed->name} berhasil ditutup.",
                'data' => $closed,
            ]);
        }

        return back()->with('success', "Periode kas {$closed->name} berhasil ditutup.");
    }

    public function reopen(Request $request, CashDuesPeriod $period)
    {
        Gate::authorize('update', $period);

        $reopened = $this->cashDuesService->reopenPeriod($period);

        if ($request->expectsJson()) {
            return response()->json([
                'message' => "Periode kas {$reopened->name} dibuka kembali.",
                'data' => $reopened,
            ]);
        }

        return back()->with('success', "Periode kas {$reopened->name} dibuka kembali.");
    }

    public function pay(CashDuesPaymentRequest $request, CashDuesPeriod $period, FpkMember $fpkMember)
    {
        Gate::authorize('managePayments', $period);

        $data = $request->validated();
        $payment = $this->cashDuesService->markPaid(
            $period,
            $fpkMember,
            $request->user(),
            $data['notes'] ?? null,
            $data['paid_date'] ?? ($data['entry_date'] ?? null)
        );

        if ($request->expectsJson()) {
            return response()->json([
                'message' => "Kas {$fpkMember->name} ditandai lunas.",
                'data' => $payment,
                'balance' => $this->ledgerService->currentBalance(),
            ], 201);
        }

        return back()->with('success', "Kas {$fpkMember->name} ditandai lunas.");
    }

    public function unpay(CashDuesPaymentRequest $request, CashDuesPeriod $period, FpkMember $fpkMember)
    {
        Gate::authorize('managePayments', $period);

        $data = $request->validated();
        $payment = $this->cashDuesService->unmarkPaid(
            $period,
            $fpkMember,
            $request->user(),
            $data['reason'] ?? ($data['notes'] ?? null),
            $data['entry_date'] ?? null
        );

        if ($request->expectsJson()) {
            return response()->json([
                'message' => "Status lunas {$fpkMember->name} dibatalkan dengan reversal ledger.",
                'data' => $payment,
                'balance' => $this->ledgerService->currentBalance(),
            ]);
        }

        return back()->with('success', "Status lunas {$fpkMember->name} dibatalkan dengan reversal ledger.");
    }

    public function toggle(CashDuesPaymentRequest $request, CashDuesPeriod $period, FpkMember $fpkMember)
    {
        Gate::authorize('managePayments', $period);

        $data = $request->validated();
        $shouldPay = array_key_exists('is_paid', $data)
            ? (bool) $data['is_paid']
            : ! $period->payments()->where('fpk_member_id', $fpkMember->id)->where('status', 'paid')->exists();

        if ($shouldPay) {
            $payment = $this->cashDuesService->markPaid(
                $period,
                $fpkMember,
                $request->user(),
                $data['notes'] ?? null,
                $data['paid_date'] ?? ($data['entry_date'] ?? null)
            );
            $message = "Kas {$fpkMember->name} ditandai lunas.";
        } else {
            $payment = $this->cashDuesService->unmarkPaid(
                $period,
                $fpkMember,
                $request->user(),
                $data['reason'] ?? ($data['notes'] ?? null),
                $data['entry_date'] ?? null
            );
            $message = "Status lunas {$fpkMember->name} dibatalkan dengan reversal ledger.";
        }

        if ($request->expectsJson()) {
            return response()->json([
                'message' => $message,
                'data' => $payment,
                'balance' => $this->ledgerService->currentBalance(),
            ]);
        }

        return back()->with('success', $message);
    }
}
