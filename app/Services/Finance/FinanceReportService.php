<?php

namespace App\Services\Finance;

use App\Models\FinanceCategory;
use App\Models\FinanceEntry;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\StreamedResponse;

class FinanceReportService
{
    public function __construct(private readonly FinanceLedgerService $ledgerService) {}

    public function buildFilteredQuery(array $filters = []): Builder
    {
        return FinanceEntry::query()
            ->with([
                'category:id,code,name,type',
                'creator:id,name,role',
                'reversesEntry:id,code,type',
                'reversedByEntry:id,code,reverses_entry_id',
            ])
            ->when(! empty($filters['date_from']), fn ($q) => $q->whereDate('entry_date', '>=', $filters['date_from']))
            ->when(! empty($filters['date_to']), fn ($q) => $q->whereDate('entry_date', '<=', $filters['date_to']))
            ->when(! empty($filters['type']), fn ($q) => $q->where('type', $filters['type']))
            ->when(! empty($filters['category_id']), fn ($q) => $q->where('category_id', (int) $filters['category_id']))
            ->when(! empty($filters['search']), function ($q) use ($filters) {
                $term = '%'.trim((string) $filters['search']).'%';
                $q->where(fn ($sub) => $sub->where('code', 'like', $term)->orWhere('description', 'like', $term));
            });
    }

    public function calculateSummary(array $filters = []): array
    {
        $filtered = $this->aggregateBuckets($this->baseLedgerQuery($filters));

        $openingBalance = 0;
        if (! empty($filters['date_from'])) {
            $openingBuckets = $this->aggregateBuckets(
                DB::table('finance_entries as e')
                    ->leftJoin('finance_entries as rev', 'e.reverses_entry_id', '=', 'rev.id')
                    ->join('finance_categories as c', 'e.category_id', '=', 'c.id')
                    ->whereDate('e.entry_date', '<', $filters['date_from'])
            );
            $openingBalance = $openingBuckets['total_net_change'];
        }

        $openingBalance += $filtered['carry_over_balance'];

        $hasDimensionFilter = ! empty($filters['type']) || ! empty($filters['category_id']) || ! empty($filters['search']);
        if (! $hasDimensionFilter && ! empty($filters['date_to'])) {
            $closingBuckets = $this->aggregateBuckets(
                DB::table('finance_entries as e')
                    ->leftJoin('finance_entries as rev', 'e.reverses_entry_id', '=', 'rev.id')
                    ->join('finance_categories as c', 'e.category_id', '=', 'c.id')
                    ->whereDate('e.entry_date', '<=', $filters['date_to'])
            );
            $closingBalance = $closingBuckets['total_net_change'];
        } else {
            $closingBalance = $openingBalance + $filtered['net_change'];
        }

        $operationalBounds = $this->baseLedgerQuery($filters)
            ->where('c.code', '!=', FinanceCategory::SALDO_AWAL_CODE)
            ->selectRaw('MIN(e.entry_date) as min_date, MAX(e.entry_date) as max_date')
            ->first();

        $operationalPeriodLabel = null;
        if (! empty($operationalBounds?->min_date) && ! empty($operationalBounds?->max_date)) {
            $monthShort = [
                1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr', 5 => 'Mei', 6 => 'Jun',
                7 => 'Jul', 8 => 'Agu', 9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des',
            ];
            $minDate = CarbonImmutable::parse((string) $operationalBounds->min_date);
            $maxDate = CarbonImmutable::parse((string) $operationalBounds->max_date);
            if ($minDate->format('Y-m') === $maxDate->format('Y-m')) {
                $operationalPeriodLabel = $monthShort[$minDate->month].' '.$minDate->year;
            } elseif ($minDate->year === $maxDate->year) {
                $operationalPeriodLabel = $monthShort[$minDate->month].'–'.$monthShort[$maxDate->month].' '.$maxDate->year;
            } else {
                $operationalPeriodLabel = $monthShort[$minDate->month].' '.$minDate->year.'–'.$monthShort[$maxDate->month].' '.$maxDate->year;
            }
        }

        return [
            'current_balance' => $this->ledgerService->currentBalance(),
            'opening_balance' => $openingBalance,
            'carry_over_balance' => $filtered['carry_over_balance'],
            'operational_period_label' => $operationalPeriodLabel,
            'gross_income' => $filtered['gross_income'],
            'income_reversal' => $filtered['income_reversal'],
            'net_income' => $filtered['net_income'],
            'gross_expense' => $filtered['gross_expense'],
            'expense_reversal' => $filtered['expense_reversal'],
            'net_expense' => $filtered['net_expense'],
            'net_change' => $filtered['net_change'],
            'closing_balance' => $closingBalance,
            'entry_count' => $filtered['entry_count'],
        ];
    }

    /**
     * Aggregate actual finance_entries into weekly and monthly cashflow bar series.
     * Reversals subtract from their original entry type to match immutable ledger math.
     */
    public function cashflowChartSeries(int $weeks = 6, int $months = 6): array
    {
        $now = CarbonImmutable::now();

        $latestOperationalDateRaw = DB::table('finance_entries as e')
            ->join('finance_categories as c', 'e.category_id', '=', 'c.id')
            ->where('c.code', '!=', FinanceCategory::SALDO_AWAL_CODE)
            ->max('e.entry_date');

        $weekAnchor = $now;
        $monthAnchor = $now;
        if (! empty($latestOperationalDateRaw)) {
            $latestOpDate = CarbonImmutable::parse((string) $latestOperationalDateRaw);
            $defaultEarliestWeek = $now->startOfWeek(CarbonImmutable::MONDAY)->subWeeks($weeks - 1);
            if ($latestOpDate->lt($defaultEarliestWeek)) {
                $weekAnchor = $latestOpDate;
            }

            $defaultEarliestMonth = $now->startOfMonth()->subMonths($months - 1);
            if ($latestOpDate->lt($defaultEarliestMonth)) {
                $monthAnchor = $latestOpDate;
            }
        }

        $weekBuckets = [];
        $monthBuckets = [];

        $monthNamesShort = [
            1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr', 5 => 'Mei', 6 => 'Jun',
            7 => 'Jul', 8 => 'Agu', 9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des',
        ];
        $monthNamesFull = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April', 5 => 'Mei', 6 => 'Juni',
            7 => 'Juli', 8 => 'Agustus', 9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
        ];

        $currentWeekStart = $weekAnchor->startOfWeek(CarbonImmutable::MONDAY);
        for ($i = $weeks - 1; $i >= 0; $i--) {
            $start = $currentWeekStart->subWeeks($i);
            $end = $start->endOfWeek(CarbonImmutable::SUNDAY);
            $key = $start->format('o-\WW');
            $startLabel = $start->day.' '.$monthNamesShort[$start->month];
            $endLabel = $end->day.' '.$monthNamesShort[$end->month].' '.$end->year;

            $weekBuckets[$key] = [
                'key' => $key,
                'label' => $startLabel,
                'range' => $startLabel.' - '.$endLabel,
                'income' => 0,
                'expense' => 0,
                'net' => 0,
            ];
        }

        $currentMonthStart = $monthAnchor->startOfMonth();
        for ($i = $months - 1; $i >= 0; $i--) {
            $start = $currentMonthStart->subMonths($i);
            $key = $start->format('Y-m');

            $monthBuckets[$key] = [
                'key' => $key,
                'label' => $monthNamesShort[$start->month],
                'range' => $monthNamesFull[$start->month].' '.$start->year,
                'income' => 0,
                'expense' => 0,
                'net' => 0,
            ];
        }

        $earliestWeek = $currentWeekStart->subWeeks($weeks - 1);
        $earliestMonth = $currentMonthStart->subMonths($months - 1);
        $since = $earliestWeek->lt($earliestMonth) ? $earliestWeek : $earliestMonth;

        $rows = DB::table('finance_entries as e')
            ->leftJoin('finance_entries as rev', 'e.reverses_entry_id', '=', 'rev.id')
            ->join('finance_categories as c', 'e.category_id', '=', 'c.id')
            ->where('c.code', '!=', FinanceCategory::SALDO_AWAL_CODE)
            ->whereDate('e.entry_date', '>=', $since->toDateString())
            ->select([
                'e.entry_date',
                'e.type',
                'e.amount',
                'rev.type as reversed_type',
            ])
            ->get();

        foreach ($rows as $row) {
            if (empty($row->entry_date)) {
                continue;
            }

            $date = CarbonImmutable::parse((string) $row->entry_date);
            $weekKey = $date->startOfWeek(CarbonImmutable::MONDAY)->format('o-\WW');
            $monthKey = $date->format('Y-m');
            $amount = (int) $row->amount;

            $incomeDelta = 0;
            $expenseDelta = 0;

            if ($row->type === 'income') {
                $incomeDelta = $amount;
            } elseif ($row->type === 'expense') {
                $expenseDelta = $amount;
            } elseif ($row->type === 'reversal') {
                if ($row->reversed_type === 'income') {
                    $incomeDelta = -$amount;
                } elseif ($row->reversed_type === 'expense') {
                    $expenseDelta = -$amount;
                }
            }

            if (isset($weekBuckets[$weekKey])) {
                $weekBuckets[$weekKey]['income'] += $incomeDelta;
                $weekBuckets[$weekKey]['expense'] += $expenseDelta;
            }

            if (isset($monthBuckets[$monthKey])) {
                $monthBuckets[$monthKey]['income'] += $incomeDelta;
                $monthBuckets[$monthKey]['expense'] += $expenseDelta;
            }
        }

        return [
            'weekly' => $this->finalizeChartBuckets(array_values($weekBuckets)),
            'monthly' => $this->finalizeChartBuckets(array_values($monthBuckets)),
        ];
    }

    public function recentEntries(int $limit = 5): Collection
    {
        return FinanceEntry::query()
            ->with([
                'category:id,code,name,type',
                'reversesEntry:id,code,type',
                'reversedByEntry:id,code,reverses_entry_id',
            ])
            ->orderByDesc('entry_date')
            ->orderByDesc('id')
            ->limit($limit)
            ->get();
    }

    private function finalizeChartBuckets(array $items): array
    {
        $maxValue = 0;
        $totalIncome = 0;
        $totalExpense = 0;
        $hasData = false;

        foreach ($items as &$item) {
            $income = max(0, (int) $item['income']);
            $expense = max(0, (int) $item['expense']);
            $item['income'] = $income;
            $item['expense'] = $expense;
            $item['net'] = $income - $expense;

            if ($income > 0 || $expense > 0) {
                $hasData = true;
            }

            $maxValue = max($maxValue, $income, $expense);
            $totalIncome += $income;
            $totalExpense += $expense;
        }
        unset($item);

        return [
            'items' => $items,
            'has_data' => $hasData,
            'max_value' => max(1, $maxValue),
            'total_income' => $totalIncome,
            'total_expense' => $totalExpense,
        ];
    }

    public function categoryBreakdown(array $filters = []): Collection
    {
        $rows = $this->baseLedgerQuery($filters)
            ->selectRaw("
                c.id as category_id,
                c.code as code,
                c.name as name,
                c.type as type,
                COUNT(e.id) as entry_count,
                COALESCE(SUM(CASE WHEN e.type IN ('income', 'expense') THEN e.amount ELSE 0 END), 0) as gross_amount,
                COALESCE(SUM(CASE WHEN e.type = 'reversal' THEN e.amount ELSE 0 END), 0) as reversal_amount
            ")
            ->groupBy('c.id', 'c.code', 'c.name', 'c.type')
            ->orderBy('c.type')
            ->orderBy('c.name')
            ->get();

        return $rows->map(fn ($row): array => [
            'category_id' => (int) $row->category_id,
            'code' => (string) $row->code,
            'name' => (string) $row->name,
            'type' => (string) $row->type,
            'entry_count' => (int) $row->entry_count,
            'gross_amount' => (int) $row->gross_amount,
            'reversal_amount' => (int) $row->reversal_amount,
            'net_amount' => (int) $row->gross_amount - (int) $row->reversal_amount,
        ]);
    }

    public function sanitizeCsvCell(string|int|float|null $value): string|int|float
    {
        if ($value === null) {
            return '';
        }

        if (is_int($value) || is_float($value)) {
            return $value;
        }

        if ($value === '') {
            return '';
        }

        // Prefix formula triggers (including leading-whitespace variants) to neutralize spreadsheet injection.
        if (in_array($value[0], ['=', '+', '-', '@', "\t", "\r", "\n"], true)
            || preg_match('/^\s+[=+\-@]/', $value) === 1) {
            return "'".$value;
        }

        return $value;
    }

    public function streamLpjCsv(array $filters = []): StreamedResponse
    {
        $summary = $this->calculateSummary($filters);
        $breakdown = $this->categoryBreakdown($filters);
        $entries = $this->buildFilteredQuery($filters)
            ->orderBy('entry_date')
            ->orderBy('id')
            ->get();

        $categoryLabel = 'Semua';
        if (! empty($filters['category_id'])) {
            $category = FinanceCategory::find((int) $filters['category_id']);
            $categoryLabel = $category ? "{$category->code} - {$category->name}" : (string) $filters['category_id'];
        }

        $filename = 'lpj-keuangan-fpk-'.now()->format('Ymd-His').'.csv';

        return response()->streamDownload(function () use ($filters, $summary, $breakdown, $entries, $categoryLabel): void {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");

            $putRow = function (array $cells) use ($out): void {
                fputcsv($out, array_map([$this, 'sanitizeCsvCell'], $cells));
            };

            $putRow(['LAPORAN PERTANGGUNGJAWABAN (LPJ) KEUANGAN FPK']);
            $putRow(['Periode Dari', $filters['date_from'] ?? 'Awal']);
            $putRow(['Periode Sampai', $filters['date_to'] ?? 'Sekarang']);
            $putRow(['Filter Tipe', $filters['type'] ?? 'Semua']);
            $putRow(['Filter Kategori', $categoryLabel]);
            $putRow([]);

            $putRow(['RINGKASAN SALDO & ARUS KAS']);
            $putRow(['Saldo Awal Periode (Rp)', $summary['opening_balance']]);
            $putRow(['Total Pemasukan Kotor (Rp)', $summary['gross_income']]);
            $putRow(['Total Reversal Pemasukan (Rp)', $summary['income_reversal']]);
            $putRow(['Total Pemasukan Bersih (Rp)', $summary['net_income']]);
            $putRow(['Total Pengeluaran Kotor (Rp)', $summary['gross_expense']]);
            $putRow(['Total Reversal Pengeluaran (Rp)', $summary['expense_reversal']]);
            $putRow(['Total Pengeluaran Bersih (Rp)', $summary['net_expense']]);
            $putRow(['Arus Kas Bersih Periode (Rp)', $summary['net_change']]);
            $putRow(['Saldo Akhir Periode (Rp)', $summary['closing_balance']]);
            $putRow(['Saldo Kas Aktual Saat Ini (Rp)', $summary['current_balance']]);
            $putRow([]);

            $putRow(['RINGKASAN PER KATEGORI']);
            $putRow([
                'Kode Kategori',
                'Nama Kategori',
                'Tipe',
                'Jumlah Transaksi',
                'Nominal Kotor (Rp)',
                'Nominal Reversal (Rp)',
                'Nominal Bersih (Rp)',
            ]);

            foreach ($breakdown as $row) {
                $putRow([
                    $row['code'],
                    $row['name'],
                    $row['type'],
                    $row['entry_count'],
                    $row['gross_amount'],
                    $row['reversal_amount'],
                    $row['net_amount'],
                ]);
            }

            $putRow([]);
            $putRow(['RINCIAN MUTASI BUKU BESAR (IMMUTABLE LEDGER)']);
            $putRow([
                'Kode Transaksi',
                'Tanggal',
                'Tipe',
                'Kategori',
                'Keterangan',
                'Nominal (Rp)',
                'Dampak Saldo (Rp)',
                'Status',
                'Referensi Reversal',
                'Dicatat Oleh',
            ]);

            foreach ($entries as $entry) {
                $status = $entry->type === 'reversal'
                    ? 'Reversal'
                    : ($entry->isReversed() ? 'Voided' : 'Aktif');

                $putRow([
                    $entry->code,
                    $entry->entry_date?->format('Y-m-d') ?? '',
                    $entry->type,
                    $entry->category?->name ?? '-',
                    $entry->description,
                    (int) $entry->amount,
                    $entry->signedAmount(),
                    $status,
                    $entry->reversesEntry?->code ?? '-',
                    $entry->creator?->name ?? '-',
                ]);
            }

            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    private function baseLedgerQuery(array $filters): QueryBuilder
    {
        return DB::table('finance_entries as e')
            ->leftJoin('finance_entries as rev', 'e.reverses_entry_id', '=', 'rev.id')
            ->join('finance_categories as c', 'e.category_id', '=', 'c.id')
            ->when(! empty($filters['date_from']), fn ($q) => $q->whereDate('e.entry_date', '>=', $filters['date_from']))
            ->when(! empty($filters['date_to']), fn ($q) => $q->whereDate('e.entry_date', '<=', $filters['date_to']))
            ->when(! empty($filters['type']), fn ($q) => $q->where('e.type', $filters['type']))
            ->when(! empty($filters['category_id']), fn ($q) => $q->where('e.category_id', (int) $filters['category_id']))
            ->when(! empty($filters['search']), function ($q) use ($filters) {
                $term = '%'.trim((string) $filters['search']).'%';
                $q->where(fn ($sub) => $sub->where('e.code', 'like', $term)->orWhere('e.description', 'like', $term));
            });
    }

    private function aggregateBuckets(QueryBuilder $query): array
    {
        $carryCode = FinanceCategory::SALDO_AWAL_CODE;

        $row = $query->selectRaw("
            COUNT(e.id) as entry_count,
            COALESCE(SUM(CASE WHEN e.type = 'income' AND c.code = ? THEN e.amount ELSE 0 END), 0) as carry_over_gross,
            COALESCE(SUM(CASE WHEN e.type = 'reversal' AND rev.type = 'income' AND c.code = ? THEN e.amount ELSE 0 END), 0) as carry_over_reversal,
            COALESCE(SUM(CASE WHEN e.type = 'income' AND c.code <> ? THEN e.amount ELSE 0 END), 0) as gross_income,
            COALESCE(SUM(CASE WHEN e.type = 'reversal' AND rev.type = 'income' AND c.code <> ? THEN e.amount ELSE 0 END), 0) as income_reversal,
            COALESCE(SUM(CASE WHEN e.type = 'expense' THEN e.amount ELSE 0 END), 0) as gross_expense,
            COALESCE(SUM(CASE WHEN e.type = 'reversal' AND rev.type = 'expense' THEN e.amount ELSE 0 END), 0) as expense_reversal
        ", [$carryCode, $carryCode, $carryCode, $carryCode])->first();

        $carryOverBalance = (int) $row->carry_over_gross - (int) $row->carry_over_reversal;

        $grossIncome = (int) $row->gross_income;
        $incomeReversal = (int) $row->income_reversal;
        $netIncome = $grossIncome - $incomeReversal;

        $grossExpense = (int) $row->gross_expense;
        $expenseReversal = (int) $row->expense_reversal;
        $netExpense = $grossExpense - $expenseReversal;
        $netChange = $netIncome - $netExpense;

        return [
            'entry_count' => (int) $row->entry_count,
            'carry_over_balance' => $carryOverBalance,
            'gross_income' => $grossIncome,
            'income_reversal' => $incomeReversal,
            'net_income' => $netIncome,
            'gross_expense' => $grossExpense,
            'expense_reversal' => $expenseReversal,
            'net_expense' => $netExpense,
            'net_change' => $netChange,
            'total_net_change' => $carryOverBalance + $netChange,
        ];
    }
}
