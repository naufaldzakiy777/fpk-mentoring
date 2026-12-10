<?php

namespace App\Services\Finance;

use App\Models\CashDuesPayment;
use App\Models\CashDuesPeriod;
use App\Models\FinanceCategory;
use App\Models\FpkMember;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CashDuesService
{
    public function __construct(private readonly FinanceLedgerService $ledgerService) {}

    public function ensureKasMingguanCategory(): FinanceCategory
    {
        $category = FinanceCategory::firstOrCreate(
            ['code' => FinanceCategory::KAS_MINGGUAN_CODE],
            [
                'slug' => FinanceCategory::KAS_MINGGUAN_SLUG,
                'name' => 'Kas Mingguan Wajib',
                'type' => 'income',
                'description' => 'Iuran kas wajib mingguan anggota FPK Rp 3.000.',
                'is_system' => true,
                'is_active' => true,
            ]
        );

        if (! $category->is_active) {
            $category->update(['is_active' => true]);
        }

        return $category;
    }

    public function createPeriod(array $data, User $actor): CashDuesPeriod
    {
        return CashDuesPeriod::create([
            'name' => trim((string) $data['name']),
            'period_date' => $data['period_date'],
            'due_date' => $data['due_date'] ?? null,
            'amount' => (int) ($data['amount'] ?? CashDuesPeriod::DEFAULT_AMOUNT),
            'status' => 'open',
            'notes' => isset($data['notes']) ? trim((string) $data['notes']) : null,
            'created_by' => $actor->id,
        ]);
    }

    public function updatePeriod(CashDuesPeriod $period, array $data): CashDuesPeriod
    {
        return DB::transaction(function () use ($period, $data): CashDuesPeriod {
            $locked = CashDuesPeriod::whereKey($period->id)->lockForUpdate()->firstOrFail();

            if ($locked->isClosed()) {
                throw ValidationException::withMessages([
                    'period' => 'Periode kas yang sudah ditutup tidak dapat diubah.',
                ]);
            }

            $newAmount = array_key_exists('amount', $data) ? (int) $data['amount'] : (int) $locked->amount;
            if ($newAmount !== (int) $locked->amount && $locked->paidPayments()->exists()) {
                throw ValidationException::withMessages([
                    'amount' => 'Nominal tidak dapat diubah karena sudah ada pembayaran lunas pada periode ini.',
                ]);
            }

            $locked->update([
                'name' => trim((string) $data['name']),
                'period_date' => $data['period_date'],
                'due_date' => $data['due_date'] ?? null,
                'amount' => $newAmount,
                'notes' => isset($data['notes']) ? trim((string) $data['notes']) : null,
            ]);

            return $locked->fresh();
        });
    }

    public function closePeriod(CashDuesPeriod $period, User $actor): CashDuesPeriod
    {
        return DB::transaction(function () use ($period, $actor): CashDuesPeriod {
            $locked = CashDuesPeriod::whereKey($period->id)->lockForUpdate()->firstOrFail();

            if ($locked->isClosed()) {
                throw ValidationException::withMessages([
                    'period' => 'Periode kas ini sudah ditutup.',
                ]);
            }

            $locked->update([
                'status' => 'closed',
                'closed_at' => now(),
                'closed_by' => $actor->id,
            ]);

            return $locked->fresh();
        });
    }

    public function reopenPeriod(CashDuesPeriod $period): CashDuesPeriod
    {
        return DB::transaction(function () use ($period): CashDuesPeriod {
            $locked = CashDuesPeriod::whereKey($period->id)->lockForUpdate()->firstOrFail();

            if ($locked->isOpen()) {
                throw ValidationException::withMessages([
                    'period' => 'Periode kas ini sudah dalam status open.',
                ]);
            }

            $locked->update([
                'status' => 'open',
                'closed_at' => null,
                'closed_by' => null,
            ]);

            return $locked->fresh();
        });
    }

    public function markPaid(
        CashDuesPeriod $period,
        FpkMember $member,
        User $actor,
        ?string $notes = null,
        ?string $paidDate = null
    ): CashDuesPayment {
        return DB::transaction(function () use ($period, $member, $actor, $notes, $paidDate): CashDuesPayment {
            $lockedPeriod = CashDuesPeriod::whereKey($period->id)->lockForUpdate()->firstOrFail();

            if ($lockedPeriod->isClosed()) {
                throw ValidationException::withMessages([
                    'period' => 'Periode kas sudah ditutup; tidak dapat menandai pembayaran lunas.',
                ]);
            }

            $lockedMember = FpkMember::whereKey($member->id)->lockForUpdate()->firstOrFail();

            if (! $lockedMember->is_active) {
                throw ValidationException::withMessages([
                    'fpk_member_id' => 'Anggota berstatus nonaktif tidak ditagih pada kas mingguan.',
                ]);
            }

            $existing = CashDuesPayment::where('period_id', $lockedPeriod->id)
                ->where('fpk_member_id', $lockedMember->id)
                ->lockForUpdate()
                ->first();

            if ($existing && $existing->isPaid()) {
                throw ValidationException::withMessages([
                    'fpk_member_id' => 'Anggota ini sudah berstatus lunas pada periode kas tersebut.',
                ]);
            }

            $category = $this->ensureKasMingguanCategory();

            $entry = $this->ledgerService->recordEntry([
                'type' => 'income',
                'category_id' => $category->id,
                'amount' => $lockedPeriod->amount,
                'entry_date' => $paidDate ?? now()->toDateString(),
                'description' => "Kas mingguan ({$lockedPeriod->name}) - {$member->name}",
            ], $actor);

            if ($existing) {
                $existing->update([
                    'status' => 'paid',
                    'amount' => $lockedPeriod->amount,
                    'finance_entry_id' => $entry->id,
                    'reversal_entry_id' => null,
                    'paid_at' => now(),
                    'recorded_by' => $actor->id,
                    'reversed_at' => null,
                    'reversed_by' => null,
                    'notes' => $notes !== null ? trim($notes) : null,
                ]);

                $payment = $existing;
            } else {
                $payment = CashDuesPayment::create([
                    'period_id' => $lockedPeriod->id,
                    'fpk_member_id' => $member->id,
                    'status' => 'paid',
                    'amount' => $lockedPeriod->amount,
                    'finance_entry_id' => $entry->id,
                    'reversal_entry_id' => null,
                    'paid_at' => now(),
                    'recorded_by' => $actor->id,
                    'reversed_at' => null,
                    'reversed_by' => null,
                    'notes' => $notes !== null ? trim($notes) : null,
                ]);
            }

            return $payment->fresh(['fpkMember', 'financeEntry', 'recorder:id,name']);
        });
    }

    public function unmarkPaid(
        CashDuesPeriod $period,
        FpkMember $member,
        User $actor,
        ?string $reason = null,
        ?string $reversalDate = null
    ): CashDuesPayment {
        return DB::transaction(function () use ($period, $member, $actor, $reason, $reversalDate): CashDuesPayment {
            $lockedPeriod = CashDuesPeriod::whereKey($period->id)->lockForUpdate()->firstOrFail();

            if ($lockedPeriod->isClosed()) {
                throw ValidationException::withMessages([
                    'period' => 'Periode kas sudah ditutup; tidak dapat membatalkan pembayaran.',
                ]);
            }

            $payment = CashDuesPayment::with('financeEntry')
                ->where('period_id', $lockedPeriod->id)
                ->where('fpk_member_id', $member->id)
                ->lockForUpdate()
                ->first();

            if (! $payment || ! $payment->isPaid()) {
                throw ValidationException::withMessages([
                    'fpk_member_id' => 'Anggota belum berstatus lunas pada periode kas ini.',
                ]);
            }

            $reversalReason = $reason && trim($reason) !== ''
                ? trim($reason)
                : "Batal centang kas mingguan ({$lockedPeriod->name}) - {$member->name}";

            $this->ledgerService->reverseEntry(
                $payment->financeEntry,
                $actor,
                $reversalReason,
                $reversalDate
            );

            return $payment->fresh(['fpkMember', 'financeEntry', 'reversalEntry', 'reverser:id,name']);
        });
    }

    /**
     * Compute personal weekly cash dues arrears strictly for the authenticated user's linked active FpkMember.
     * Never exposes data belonging to any other member.
     *
     * @return array{
     *   has_arrears: bool,
     *   member_id: ?int,
     *   member_name: ?string,
     *   unpaid_weeks_count: int,
     *   total_arrears_amount: int,
     *   formatted_total_arrears: string,
     *   unpaid_periods: list<array{
     *     id: int,
     *     name: string,
     *     period_date: ?string,
     *     due_date: ?string,
     *     amount: int,
     *     formatted_amount: string,
     *     status: string
     *   }>
     * }
     */
    public function getPersonalArrearsForUser(?User $user): array
    {
        if (! $user) {
            return self::emptyPersonalArrears();
        }

        $member = FpkMember::query()
            ->active()
            ->where('user_id', $user->id)
            ->first(['id', 'name', 'user_id', 'is_active']);

        if (! $member) {
            return self::emptyPersonalArrears();
        }

        $unpaidPeriods = CashDuesPeriod::query()
            ->whereDoesntHave('payments', function ($query) use ($member): void {
                $query->where('fpk_member_id', $member->id)
                    ->where('status', 'paid');
            })
            ->orderBy('period_date')
            ->orderBy('id')
            ->get(['id', 'name', 'period_date', 'due_date', 'amount', 'status']);

        $unpaidWeeksCount = $unpaidPeriods->count();
        $totalArrearsAmount = (int) $unpaidPeriods->sum('amount');

        if ($unpaidWeeksCount === 0) {
            return [
                'has_arrears' => false,
                'member_id' => $member->id,
                'member_name' => $member->name,
                'unpaid_weeks_count' => 0,
                'total_arrears_amount' => 0,
                'formatted_total_arrears' => 'Rp 0',
                'unpaid_periods' => [],
            ];
        }

        return [
            'has_arrears' => true,
            'member_id' => $member->id,
            'member_name' => $member->name,
            'unpaid_weeks_count' => $unpaidWeeksCount,
            'total_arrears_amount' => $totalArrearsAmount,
            'formatted_total_arrears' => 'Rp '.number_format($totalArrearsAmount, 0, ',', '.'),
            'unpaid_periods' => $unpaidPeriods->map(fn (CashDuesPeriod $period): array => [
                'id' => $period->id,
                'name' => $period->name,
                'period_date' => $period->period_date?->format('Y-m-d'),
                'due_date' => $period->due_date?->format('Y-m-d'),
                'amount' => (int) $period->amount,
                'formatted_amount' => 'Rp '.number_format((int) $period->amount, 0, ',', '.'),
                'status' => $period->status,
            ])->values()->all(),
        ];
    }

    /**
     * @return array{
     *   has_arrears: bool,
     *   member_id: ?int,
     *   member_name: ?string,
     *   unpaid_weeks_count: int,
     *   total_arrears_amount: int,
     *   formatted_total_arrears: string,
     *   unpaid_periods: list<never>
     * }
     */
    public static function emptyPersonalArrears(): array
    {
        return [
            'has_arrears' => false,
            'member_id' => null,
            'member_name' => null,
            'unpaid_weeks_count' => 0,
            'total_arrears_amount' => 0,
            'formatted_total_arrears' => 'Rp 0',
            'unpaid_periods' => [],
        ];
    }

    /**
     * Build monthly-grouped weekly cash dues matrix (Juli, Agustus, September, Oktober, ...)
     * with automatic paid weeks count, paid nominal total, and arrears nominal total per member.
     *
     * @return array{
     *   periods: \Illuminate\Support\Collection<int, CashDuesPeriod>,
     *   period_groups: list<array{
     *     key: string,
     *     month_name: string,
     *     short_month: string,
     *     year: int,
     *     label: string,
     *     periods: list<array{period: CashDuesPeriod, week_label: string, week_number: int}>
     *   }>,
     *   matrix_rows: \Illuminate\Support\Collection<int, array{
     *     member: FpkMember,
     *     paid_periods: array<int, int>,
     *     paid_count: int,
     *     unpaid_count: int,
     *     paid_total: int,
     *     arrears_total: int
     *   }>,
     *   generations: list<int>
     * }
     */
    public function buildMonthlyGroupedMatrix(?int $generation = null, ?string $duesStatus = null, ?string $memberSearch = null): array
    {
        $monthNamesFull = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April', 5 => 'Mei', 6 => 'Juni',
            7 => 'Juli', 8 => 'Agustus', 9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
        ];
        $monthNamesShort = [
            1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr', 5 => 'Mei', 6 => 'Jun',
            7 => 'Jul', 8 => 'Agu', 9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des',
        ];

        $periods = CashDuesPeriod::query()
            ->orderBy('period_date')
            ->orderBy('id')
            ->get();

        $members = FpkMember::query()
            ->active()
            ->when($generation !== null, fn ($q) => $q->where('generation', $generation))
            ->when($memberSearch !== null && trim($memberSearch) !== '', function ($q) use ($memberSearch) {
                $term = '%'.trim($memberSearch).'%';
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

        $periodGroupsMap = [];
        foreach ($periods as $period) {
            $date = $period->period_date;
            $monthNum = $date ? (int) $date->month : 0;
            $yearNum = $date ? (int) $date->year : 0;
            $groupKey = $date ? $date->format('Y-m') : 'other';

            if (! isset($periodGroupsMap[$groupKey])) {
                $monthFull = $monthNamesFull[$monthNum] ?? 'Lainnya';
                $monthShort = $monthNamesShort[$monthNum] ?? 'Lain';
                $periodGroupsMap[$groupKey] = [
                    'key' => $groupKey,
                    'month_name' => $monthFull,
                    'short_month' => $monthShort,
                    'year' => $yearNum,
                    'label' => $yearNum > 0 ? "{$monthFull} {$yearNum}" : $monthFull,
                    'periods' => [],
                ];
            }

            $fallbackIndex = count($periodGroupsMap[$groupKey]['periods']) + 1;
            $weekNumber = $fallbackIndex;
            if (preg_match('/pekan\s*(?:ke-?)?\s*(\d+)/i', $period->name, $m)) {
                $weekNumber = (int) $m[1];
            } elseif (preg_match('/minggu\s*(?:ke-?)?\s*(\d+)/i', $period->name, $m)) {
                $weekNumber = (int) $m[1];
            }

            $periodGroupsMap[$groupKey]['periods'][] = [
                'period' => $period,
                'week_label' => 'P'.$weekNumber,
                'week_number' => $weekNumber,
            ];
        }

        $totalPeriods = $periods->count();

        $matrixRows = $members->map(function (FpkMember $member) use ($paidLookup, $periods, $totalPeriods): array {
            $memberPaid = $paidLookup[$member->id] ?? [];
            $paidCount = count($memberPaid);
            $arrearsTotal = 0;

            foreach ($periods as $period) {
                if (! array_key_exists($period->id, $memberPaid)) {
                    $arrearsTotal += (int) $period->amount;
                }
            }

            return [
                'member' => $member,
                'paid_periods' => $memberPaid,
                'paid_count' => $paidCount,
                'unpaid_count' => max(0, $totalPeriods - $paidCount),
                'paid_total' => array_sum($memberPaid),
                'arrears_total' => $arrearsTotal,
            ];
        })->when($duesStatus === 'complete', fn ($col) => $col->filter(fn (array $row) => $totalPeriods > 0 && $row['unpaid_count'] === 0))
            ->when($duesStatus === 'arrears', fn ($col) => $col->filter(fn (array $row) => $row['unpaid_count'] > 0))
            ->values();

        $generations = FpkMember::query()
            ->select('generation')
            ->distinct()
            ->orderByDesc('generation')
            ->pluck('generation')
            ->all() ?: [3, 2, 1];

        return [
            'periods' => $periods,
            'period_groups' => array_values($periodGroupsMap),
            'matrix_rows' => $matrixRows,
            'generations' => $generations,
        ];
    }
}
