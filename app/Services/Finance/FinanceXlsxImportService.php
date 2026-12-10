<?php

namespace App\Services\Finance;

use App\Models\CashDuesPayment;
use App\Models\CashDuesPeriod;
use App\Models\FinanceCategory;
use App\Models\FinanceEntry;
use App\Models\FpkMember;
use App\Models\User;
use Carbon\CarbonImmutable;
use Database\Seeders\FinanceCategorySeeder;
use Database\Seeders\FpkMemberSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class FinanceXlsxImportService
{
    private const MONTH_NAME_MAP = [
        'jan' => 1, 'januari' => 1, 'january' => 1,
        'feb' => 2, 'februari' => 2, 'february' => 2,
        'mar' => 3, 'maret' => 3, 'march' => 3,
        'apr' => 4, 'april' => 4,
        'mei' => 5, 'may' => 5,
        'jun' => 6, 'juni' => 6, 'june' => 6,
        'jul' => 7, 'juli' => 7, 'july' => 7,
        'agu' => 8, 'ags' => 8, 'agustus' => 8, 'aug' => 8, 'august' => 8,
        'sep' => 9, 'sept' => 9, 'september' => 9,
        'okt' => 10, 'oktober' => 10, 'oct' => 10, 'october' => 10,
        'nov' => 11, 'november' => 11,
        'des' => 12, 'desember' => 12, 'dec' => 12, 'december' => 12,
    ];

    private const MONTH_LABELS = [
        1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
        5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
        9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
    ];

    public function __construct(
        private readonly XlsxWorkbookReader $reader,
        private readonly FpkMemberNameMapper $nameMapper,
        private readonly FinanceLedgerService $ledgerService,
        private readonly CashDuesService $cashDuesService,
        private readonly FinanceReportService $reportService
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function importUploadedFile(UploadedFile $file, User $actor): array
    {
        $realPath = $file->getRealPath();
        if (! is_string($realPath) || $realPath === '') {
            throw ValidationException::withMessages([
                'file' => 'File .xlsx yang diunggah tidak dapat dibaca.',
            ]);
        }

        return $this->importFromPath($realPath, $actor);
    }

    /**
     * Parse and import an .xlsx workbook idempotently inside a DB transaction.
     * Recalculates all totals strictly from individual cells, ignoring cached Excel total rows/columns.
     *
     * @return array<string, mixed>
     */
    public function importFromPath(string $path, User $actor): array
    {
        $sheets = $this->reader->read($path);

        if (FpkMember::active()->count() === 0) {
            (new FpkMemberSeeder())->run();
        }
        (new FinanceCategorySeeder())->run();

        $activeMembers = FpkMember::query()->active()->get();
        $parsedPeriods = [];
        $parsedPayments = [];
        $parsedOpeningBalances = [];
        $parsedExpenses = [];
        $unmappedNames = [];

        foreach ($sheets as $sheetName => $rows) {
            $matrix = $this->extractCashDuesMatrix($rows, $activeMembers);
            foreach ($matrix['periods'] as $periodKey => $periodDef) {
                $parsedPeriods[$periodKey] = $periodDef;
            }
            foreach ($matrix['payments'] as $paymentItem) {
                $parsedPayments[] = $paymentItem;
            }
            foreach ($matrix['unmapped_names'] as $missing) {
                $unmappedNames[$missing] = $missing;
            }

            $ledgerItems = $this->extractOpeningBalanceAndExpenses($rows, $sheetName, $matrix['consumed_row_indices']);
            foreach ($ledgerItems['opening_balances'] as $ob) {
                $parsedOpeningBalances[] = $ob;
            }
            foreach ($ledgerItems['expenses'] as $exp) {
                $parsedExpenses[] = $exp;
            }
        }

        if ($unmappedNames !== []) {
            $sample = implode(', ', array_slice(array_values($unmappedNames), 0, 5));
            throw ValidationException::withMessages([
                'file' => "Terdapat nama anggota yang tidak cocok dengan pengurus aktif DB: {$sample}. Impor dibatalkan agar tidak membuat akun ganda.",
            ]);
        }

        if ($parsedPayments === [] && $parsedOpeningBalances === [] && $parsedExpenses === []) {
            throw ValidationException::withMessages([
                'file' => 'Tidak ditemukan data matriks kas mingguan, saldo awal, atau pengeluaran yang valid pada workbook .xlsx.',
            ]);
        }

        $stats = DB::transaction(function () use (
            $actor,
            $parsedPeriods,
            $parsedPayments,
            $parsedOpeningBalances,
            $parsedExpenses
        ): array {
            $categoriesByCode = FinanceCategory::query()->get()->keyBy('code');

            $stats = [
                'periods_created' => 0,
                'periods_existing' => 0,
                'payments_created' => 0,
                'payments_skipped' => 0,
                'opening_balance_created' => 0,
                'opening_balance_skipped' => 0,
                'expenses_created' => 0,
                'expenses_skipped' => 0,
                'recalculated_dues_total' => 0,
                'recalculated_expense_total' => 0,
                'recalculated_opening_total' => 0,
            ];

            // 1. Opening Balance Carry-Over entries
            $saldoAwalCat = $this->ledgerService->ensureOpeningBalanceCategory();
            foreach ($parsedOpeningBalances as $ob) {
                $stats['recalculated_opening_total'] += $ob['amount'];

                $exists = FinanceEntry::query()
                    ->where('type', 'income')
                    ->where('category_id', $saldoAwalCat->id)
                    ->whereDate('entry_date', $ob['entry_date'])
                    ->where('amount', $ob['amount'])
                    ->where('description', $ob['description'])
                    ->whereDoesntHave('reversedByEntry')
                    ->exists();

                if ($exists) {
                    $stats['opening_balance_skipped']++;
                    continue;
                }

                $this->ledgerService->recordEntry([
                    'type' => 'income',
                    'category_id' => $saldoAwalCat->id,
                    'amount' => $ob['amount'],
                    'entry_date' => $ob['entry_date'],
                    'description' => $ob['description'],
                ], $actor);
                $stats['opening_balance_created']++;
            }

            // 2. Weekly Cash Dues Periods
            $periodModels = [];
            foreach ($parsedPeriods as $periodKey => $def) {
                $existing = CashDuesPeriod::query()->where('name', $def['name'])->first();
                if ($existing) {
                    $periodModels[$periodKey] = $existing;
                    $stats['periods_existing']++;
                } else {
                    $periodModels[$periodKey] = $this->cashDuesService->createPeriod($def, $actor);
                    $stats['periods_created']++;
                }
            }

            // 3. Individual Paid Cash Dues (recalculated strictly from member x period cells)
            $dedupPaymentKeys = [];
            foreach ($parsedPayments as $payment) {
                $period = $periodModels[$payment['period_key']] ?? null;
                /** @var FpkMember $member */
                $member = $payment['member'];
                if (! $period) {
                    continue;
                }

                $dedupKey = $period->id.':'.$member->id;
                if (isset($dedupPaymentKeys[$dedupKey])) {
                    continue;
                }
                $dedupPaymentKeys[$dedupKey] = true;
                $stats['recalculated_dues_total'] += (int) $period->amount;

                $alreadyPaid = CashDuesPayment::query()
                    ->where('period_id', $period->id)
                    ->where('fpk_member_id', $member->id)
                    ->where('status', 'paid')
                    ->exists();

                if ($alreadyPaid) {
                    $stats['payments_skipped']++;
                    continue;
                }

                $this->cashDuesService->markPaid(
                    $period,
                    $member,
                    $actor,
                    'Impor XLSX kas mingguan FPK',
                    $period->period_date->toDateString()
                );
                $stats['payments_created']++;
            }

            // 4. Expense Entries (recalculated strictly from item rows, ignoring Total rows)
            foreach ($parsedExpenses as $exp) {
                $stats['recalculated_expense_total'] += $exp['amount'];
                $category = $categoriesByCode->get($exp['category_code'])
                    ?? $categoriesByCode->get('EXP-LAINNYA')
                    ?? FinanceCategory::expense()->active()->firstOrFail();

                $exists = FinanceEntry::query()
                    ->where('type', 'expense')
                    ->where('category_id', $category->id)
                    ->whereDate('entry_date', $exp['entry_date'])
                    ->where('amount', $exp['amount'])
                    ->where('description', $exp['description'])
                    ->whereDoesntHave('reversedByEntry')
                    ->exists();

                if ($exists) {
                    $stats['expenses_skipped']++;
                    continue;
                }

                $this->ledgerService->recordEntry([
                    'type' => 'expense',
                    'category_id' => $category->id,
                    'amount' => $exp['amount'],
                    'entry_date' => $exp['entry_date'],
                    'description' => $exp['description'],
                ], $actor);
                $stats['expenses_created']++;
            }

            return $stats;
        });

        return $stats + [
            'reconciliation' => $this->reportService->calculateSummary([]),
        ];
    }

    /**
     * @param  list<array<int, string>>  $rows
     * @param  \Illuminate\Support\Collection<int, FpkMember>  $activeMembers
     * @return array{
     *   periods: array<string, array{name: string, period_date: string, due_date: string, amount: int, notes: string}>,
     *   payments: list<array{period_key: string, member: FpkMember}>,
     *   unmapped_names: list<string>,
     *   consumed_row_indices: array<int, true>
     * }
     */
    private function extractCashDuesMatrix(array $rows, $activeMembers): array
    {
        $periods = [];
        $payments = [];
        $unmappedNames = [];
        $consumed = [];

        $headerRowIdx = null;
        $nameColIdx = null;
        $periodColumns = [];

        // Locate header row containing "Nama" and period columns (single-row or two-row month+week header)
        foreach ($rows as $rIdx => $row) {
            $foundNameCol = null;
            foreach ($row as $cIdx => $val) {
                $lower = mb_strtolower(trim($val), 'UTF-8');
                if (preg_match('/^(nama|nama anggota|nama pengurus)$/u', $lower) === 1) {
                    $foundNameCol = $cIdx;
                    break;
                }
            }

            if ($foundNameCol === null) {
                continue;
            }

            $candidatePeriodCols = $this->detectPeriodColumns($rows, $rIdx, $foundNameCol);
            if ($candidatePeriodCols !== []) {
                $headerRowIdx = $rIdx;
                $nameColIdx = $foundNameCol;
                $periodColumns = $candidatePeriodCols['columns'];
                $consumed[$rIdx] = true;
                if ($candidatePeriodCols['sub_header_row'] !== null) {
                    $consumed[$candidatePeriodCols['sub_header_row']] = true;
                }
                break;
            }
        }

        if ($headerRowIdx === null || $nameColIdx === null || $periodColumns === []) {
            return [
                'periods' => [],
                'payments' => [],
                'unmapped_names' => [],
                'consumed_row_indices' => [],
            ];
        }

        foreach ($periodColumns as $colInfo) {
            $periods[$colInfo['key']] = $colInfo['period'];
        }

        $startRow = max(array_keys($consumed)) + 1;

        for ($rIdx = $startRow; $rIdx < count($rows); $rIdx++) {
            $row = $rows[$rIdx];
            $rawName = trim((string) ($row[$nameColIdx] ?? ''));

            if ($rawName === '') {
                continue;
            }

            if ($this->isSummaryOrSectionLabel($rawName)) {
                $consumed[$rIdx] = true;
                if (preg_match('/pengeluaran|expense|catatan/i', $rawName) === 1) {
                    break;
                }
                continue;
            }

            // Skip numeric-only noise in name column
            if (preg_match('/^\d+$/', $rawName) === 1) {
                continue;
            }

            $consumed[$rIdx] = true;
            $member = $this->nameMapper->resolve($rawName, $activeMembers);

            if (! $member) {
                $unmappedNames[] = $rawName;
                continue;
            }

            foreach ($periodColumns as $cIdx => $colInfo) {
                $cellVal = $row[$cIdx] ?? '';
                if ($this->isPaidCellValue($cellVal)) {
                    $payments[] = [
                        'period_key' => $colInfo['key'],
                        'member' => $member,
                    ];
                }
            }
        }

        return [
            'periods' => $periods,
            'payments' => $payments,
            'unmapped_names' => $unmappedNames,
            'consumed_row_indices' => $consumed,
        ];
    }

    /**
     * @param  list<array<int, string>>  $rows
     * @return array{columns: array<int, array{key: string, period: array{name: string, period_date: string, due_date: string, amount: int, notes: string}}>, sub_header_row: ?int}
     */
    private function detectPeriodColumns(array $rows, int $headerRowIdx, int $nameColIdx): array
    {
        $headerRow = $rows[$headerRowIdx];
        $columns = [];

        // Pattern A: Single-row explicit period headers ("Kas Juli 2026 - Pekan 1", "Juli P1", etc.)
        foreach ($headerRow as $cIdx => $label) {
            if ($cIdx <= $nameColIdx || $this->isIgnoredMatrixColumn($label)) {
                continue;
            }

            $parsed = $this->parsePeriodHeader($label);
            if ($parsed !== null) {
                $columns[$cIdx] = [
                    'key' => $parsed['name'],
                    'period' => $parsed,
                ];
            }
        }

        if ($columns !== []) {
            return ['columns' => $columns, 'sub_header_row' => null];
        }

        // Pattern B: Two-row grouped headers (Row N has Months "Juli", "Agustus"...; Row N+1 has "Pekan 1" / "P1" / "1")
        $subRowIdx = $headerRowIdx + 1;
        if (! isset($rows[$subRowIdx])) {
            return ['columns' => [], 'sub_header_row' => null];
        }

        $subRow = $rows[$subRowIdx];
        $currentMonth = null;
        $currentYear = 2026;

        $allColIndices = array_unique(array_merge(array_keys($headerRow), array_keys($subRow)));
        sort($allColIndices);

        foreach ($allColIndices as $cIdx) {
            if ($cIdx <= $nameColIdx) {
                continue;
            }

            $topLabel = trim((string) ($headerRow[$cIdx] ?? ''));
            $subLabel = trim((string) ($subRow[$cIdx] ?? ''));

            if ($this->isIgnoredMatrixColumn($topLabel) || $this->isIgnoredMatrixColumn($subLabel)) {
                continue;
            }

            if ($topLabel !== '') {
                $monthInfo = $this->extractMonthAndYear($topLabel);
                if ($monthInfo !== null) {
                    $currentMonth = $monthInfo['month'];
                    $currentYear = $monthInfo['year'];
                }
            }

            if ($currentMonth !== null && preg_match('/^(?:pekan|minggu|p|m|w)?\s*([1-5])$/i', $subLabel, $m) === 1) {
                $week = (int) $m[1];
                $period = $this->buildCanonicalPeriod($currentYear, $currentMonth, $week);
                $columns[$cIdx] = [
                    'key' => $period['name'],
                    'period' => $period,
                ];
            }
        }

        return [
            'columns' => $columns,
            'sub_header_row' => $columns !== [] ? $subRowIdx : null,
        ];
    }

    /**
     * @param  list<array<int, string>>  $rows
     * @param  array<int, true>  $consumedRows
     * @return array{
     *   opening_balances: list<array{entry_date: string, amount: int, description: string}>,
     *   expenses: list<array{entry_date: string, category_code: string, amount: int, description: string}>
     * }
     */
    private function extractOpeningBalanceAndExpenses(array $rows, string $sheetName, array $consumedRows): array
    {
        $openingBalances = [];
        $expenses = [];

        $colTanggal = null;
        $colSesi = null;
        $colKeterangan = null;
        $colNominal = null;

        $activeMonth = null;
        $activeYear = 2026;
        $activeSession = null;

        foreach ($rows as $rIdx => $row) {
            if (isset($consumedRows[$rIdx])) {
                continue;
            }

            // Detect tabular expense header row
            $detected = $this->detectExpenseHeaderColumns($row);
            if ($detected !== null) {
                $colTanggal = $detected['tanggal'];
                $colSesi = $detected['sesi'];
                $colKeterangan = $detected['keterangan'];
                $colNominal = $detected['nominal'];
                continue;
            }

            $joinedLower = mb_strtolower(implode(' ', $row), 'UTF-8');

            // Skip total / subtotal / summary rows strictly (recalculate from real item cells only)
            if (preg_match('/\b(total|jumlah|subtotal|sub\s+total|grand\s+total|saldo\s+akhir|sisa\s+kas)\b/u', $joinedLower) === 1) {
                continue;
            }

            // Detect standalone month/session context heading (e.g., "Juli 2026" or "Mentoring 1 (15 Agu)")
            $amount = $this->extractRowAmount($row, $colNominal);
            if ($amount === null) {
                $monthInfo = $this->extractMonthAndYear($joinedLower);
                if ($monthInfo !== null) {
                    $activeMonth = $monthInfo['month'];
                    $activeYear = $monthInfo['year'];
                }
                if (preg_match('/mentoring\s*\d+[^,]*/i', implode(' ', $row), $sm) === 1) {
                    $activeSession = trim($sm[0]);
                }
                continue;
            }

            // Extract description & session text
            $rawDate = $colTanggal !== null ? trim((string) ($row[$colTanggal] ?? '')) : '';
            $rawSesi = $colSesi !== null ? trim((string) ($row[$colSesi] ?? '')) : '';
            $rawDesc = $colKeterangan !== null ? trim((string) ($row[$colKeterangan] ?? '')) : '';

            if ($rawDesc === '') {
                $textParts = [];
                foreach ($row as $cIdx => $val) {
                    if ($cIdx === $colNominal || $cIdx === $colTanggal) {
                        continue;
                    }
                    if ($this->parseRupiahInteger($val) !== null && count($row) > 1) {
                        continue;
                    }
                    $textParts[] = trim($val);
                }
                $rawDesc = trim(implode(' - ', array_filter($textParts)));
            }

            if ($rawDesc === '' || $this->isSummaryOrSectionLabel($rawDesc)) {
                continue;
            }

            $resolvedDate = $this->parseDateCell($rawDate, $rawSesi.' '.$rawDesc, $activeYear, $activeMonth);

            // Detect Saldo Awal / Carry-Over
            if (preg_match('/saldo\s+awal|carry[\s\-]?over/i', $rawDesc.' '.$rawSesi) === 1) {
                $openingBalances[] = [
                    'entry_date' => $resolvedDate ?? '2026-07-01',
                    'amount' => $amount,
                    'description' => $rawDesc,
                ];
                continue;
            }

            $sessionPrefix = $rawSesi !== '' ? $rawSesi : ($activeSession ?? '');
            $fullDescription = ($sessionPrefix !== '' && ! str_contains(mb_strtolower($rawDesc, 'UTF-8'), mb_strtolower($sessionPrefix, 'UTF-8')))
                ? "{$sessionPrefix} - {$rawDesc}"
                : $rawDesc;

            $expenses[] = [
                'entry_date' => $resolvedDate ?? sprintf('%04d-%02d-01', $activeYear, $activeMonth ?? 7),
                'category_code' => $this->classifyExpenseCategory($fullDescription),
                'amount' => $amount,
                'description' => $fullDescription,
            ];
        }

        return [
            'opening_balances' => $openingBalances,
            'expenses' => $expenses,
        ];
    }

    /**
     * @param  array<int, string>  $row
     * @return array{tanggal: ?int, sesi: ?int, keterangan: ?int, nominal: int}|null
     */
    private function detectExpenseHeaderColumns(array $row): ?array
    {
        $tanggal = null;
        $sesi = null;
        $keterangan = null;
        $nominal = null;

        foreach ($row as $cIdx => $val) {
            $lower = mb_strtolower(trim($val), 'UTF-8');
            if (preg_match('/^(tanggal|tgl|date)$/u', $lower) === 1) {
                $tanggal = $cIdx;
            } elseif (preg_match('/^(sesi|sesi\s*\/\s*catatan|catatan|kegiatan|mentoring)$/u', $lower) === 1) {
                $sesi = $cIdx;
            } elseif (preg_match('/^(keterangan|uraian|item|keperluan|pengeluaran|deskripsi)$/u', $lower) === 1) {
                $keterangan = $cIdx;
            } elseif (preg_match('/^(nominal|harga|biaya|jumlah|amount|rp|keluar)$/u', $lower) === 1) {
                $nominal = $cIdx;
            }
        }

        if ($nominal !== null && ($keterangan !== null || $tanggal !== null || $sesi !== null)) {
            return [
                'tanggal' => $tanggal,
                'sesi' => $sesi,
                'keterangan' => $keterangan,
                'nominal' => $nominal,
            ];
        }

        return null;
    }

    /**
     * @param  array<int, string>  $row
     */
    private function extractRowAmount(array $row, ?int $nominalCol): ?int
    {
        if ($nominalCol !== null) {
            $parsed = $this->parseRupiahInteger((string) ($row[$nominalCol] ?? ''));

            return ($parsed !== null && $parsed >= 1) ? $parsed : null;
        }

        $reversed = array_reverse($row, true);
        foreach ($reversed as $val) {
            $parsed = $this->parseRupiahInteger($val);
            if ($parsed !== null && $parsed >= 1000) {
                return $parsed;
            }
        }

        return null;
    }

    private function parseRupiahInteger(string $raw): ?int
    {
        $trimmed = trim($raw);
        if ($trimmed === '') {
            return null;
        }

        // Ignore dates like 2026-07-01 or 15/08/2026
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $trimmed) === 1 || preg_match('/^\d{1,2}[\/\-]\d{1,2}[\/\-]\d{2,4}$/', $trimmed) === 1) {
            return null;
        }

        $clean = preg_replace('/^rp\.?\s*/i', '', $trimmed) ?? $trimmed;
        $clean = str_replace([' ', "\u{00A0}"], '', $clean);

        // Indonesian/international thousands separator first (e.g. "3.000", "500.000", "30,000", "30.000,00")
        if (preg_match('/^\d{1,3}(?:[.,]\d{3})+(?:[.,]00)?$/', $clean) === 1) {
            $digits = preg_replace('/[.,]00$/', '', $clean) ?? $clean;
            $digits = str_replace(['.', ','], '', $digits);

            return (int) $digits;
        }

        // Plain integer or Excel numeric float (e.g. "30000" or "30000.0" or "30000.00")
        if (preg_match('/^\d+(?:\.0{1,2})?$/', $clean) === 1) {
            return (int) round((float) $clean);
        }

        return null;
    }

    private function isPaidCellValue(string $raw): bool
    {
        $trimmed = trim($raw);
        if ($trimmed === '' || $trimmed === '-' || $trimmed === '0') {
            return false;
        }

        $amount = $this->parseRupiahInteger($trimmed);
        if ($amount !== null) {
            return $amount >= 1000 || $amount === 1;
        }

        $lower = mb_strtolower($trimmed, 'UTF-8');

        return in_array($lower, ['lunas', 'paid', 'v', 'x', '✓', '✔', 'ya', 'yes', 'true', 'sudah', 'ok'], true);
    }

    private function isIgnoredMatrixColumn(string $label): bool
    {
        $lower = mb_strtolower(trim($label), 'UTF-8');

        return $lower !== '' && preg_match('/^(no|total|jumlah|subtotal|sisa|tunggakan|status|keterangan|catatan|nim|npm|divisi|jabatan)$/u', $lower) === 1;
    }

    private function isSummaryOrSectionLabel(string $label): bool
    {
        $lower = mb_strtolower(trim($label), 'UTF-8');

        return preg_match('/^(total|jumlah|grand\s+total|subtotal|sub\s+total|rekap|saldo\s+akhir|sisa\s+kas|pengeluaran|pemasukan)/u', $lower) === 1;
    }

    /**
     * @return array{name: string, period_date: string, due_date: string, amount: int, notes: string}|null
     */
    private function parsePeriodHeader(string $label): ?array
    {
        $monthInfo = $this->extractMonthAndYear($label);
        if ($monthInfo === null) {
            return null;
        }

        if (preg_match('/(?:pekan|minggu|p|m|w)\s*[\-\.#]?\s*([1-5])\b/i', $label, $m) === 1) {
            return $this->buildCanonicalPeriod($monthInfo['year'], $monthInfo['month'], (int) $m[1]);
        }

        return null;
    }

    /**
     * @return array{month: int, year: int}|null
     */
    private function extractMonthAndYear(string $text): ?array
    {
        $lower = mb_strtolower($text, 'UTF-8');
        $year = 2026;
        if (preg_match('/\b(20\d{2})\b/', $lower, $ym) === 1) {
            $year = (int) $ym[1];
        }

        foreach (self::MONTH_NAME_MAP as $token => $monthNum) {
            if (preg_match('/\b'.preg_quote($token, '/').'\b/u', $lower) === 1) {
                return ['month' => $monthNum, 'year' => $year];
            }
        }

        return null;
    }

    /**
     * @return array{name: string, period_date: string, due_date: string, amount: int, notes: string}
     */
    private function buildCanonicalPeriod(int $year, int $month, int $week): array
    {
        $monthName = self::MONTH_LABELS[$month] ?? 'Bulan';
        $canonicalDates = [
            '2026-7-1' => '2026-07-04', '2026-7-2' => '2026-07-11', '2026-7-3' => '2026-07-18', '2026-7-4' => '2026-07-25',
            '2026-8-1' => '2026-08-01', '2026-8-2' => '2026-08-08', '2026-8-3' => '2026-08-15', '2026-8-4' => '2026-08-22',
            '2026-9-1' => '2026-09-05', '2026-9-2' => '2026-09-12', '2026-9-3' => '2026-09-19', '2026-9-4' => '2026-09-26',
            '2026-10-1' => '2026-10-03', '2026-10-2' => '2026-10-10', '2026-10-3' => '2026-10-17', '2026-10-4' => '2026-10-24',
        ];

        $lookupKey = "{$year}-{$month}-{$week}";
        if (isset($canonicalDates[$lookupKey])) {
            $periodDate = CarbonImmutable::parse($canonicalDates[$lookupKey]);
        } else {
            $day = min(28, max(1, ($week - 1) * 7 + 1));
            $periodDate = CarbonImmutable::create($year, $month, $day);
        }

        return [
            'name' => "Kas {$monthName} {$year} - Pekan {$week}",
            'period_date' => $periodDate->toDateString(),
            'due_date' => $periodDate->addDays(3)->toDateString(),
            'amount' => CashDuesPeriod::DEFAULT_AMOUNT,
            'notes' => "Iuran kas mingguan FPK {$monthName} {$year} Pekan {$week}",
        ];
    }

    private function parseDateCell(string $rawDate, string $contextText, int $fallbackYear, ?int $fallbackMonth): ?string
    {
        if ($rawDate !== '') {
            if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $rawDate) === 1) {
                return $rawDate;
            }
            if (preg_match('/^(\d{1,2})[\/\-](\d{1,2})[\/\-](\d{2,4})$/', $rawDate, $m) === 1) {
                $y = strlen($m[3]) === 2 ? (2000 + (int) $m[3]) : (int) $m[3];

                return sprintf('%04d-%02d-%02d', $y, (int) $m[2], (int) $m[1]);
            }
            if (is_numeric($rawDate)) {
                $excelDate = XlsxWorkbookReader::excelSerialToDate((float) $rawDate);
                if ($excelDate !== null) {
                    return $excelDate;
                }
            }
        }

        // Parse Indonesian day+month inside date cell or context text (e.g., "15 Agu", "10 Sep 2026")
        $combined = mb_strtolower(trim($rawDate.' '.$contextText), 'UTF-8');
        if (preg_match('/\b(\d{1,2})\s+([a-z]+)(?:\s+(20\d{2}))?\b/u', $combined, $m) === 1) {
            $month = self::MONTH_NAME_MAP[$m[2]] ?? null;
            if ($month !== null) {
                $day = min(31, max(1, (int) $m[1]));
                $year = ! empty($m[3]) ? (int) $m[3] : $fallbackYear;

                return sprintf('%04d-%02d-%02d', $year, $month, $day);
            }
        }

        $monthInfo = $this->extractMonthAndYear($combined);
        if ($monthInfo !== null) {
            return sprintf('%04d-%02d-01', $monthInfo['year'], $monthInfo['month']);
        }

        if ($fallbackMonth !== null) {
            return sprintf('%04d-%02d-01', $fallbackYear, $fallbackMonth);
        }

        return null;
    }

    private function classifyExpenseCategory(string $description): string
    {
        $lower = mb_strtolower($description, 'UTF-8');

        if (preg_match('/\b(link|zoom|meet|operasional|kuota|wifi|internet)\b/u', $lower) === 1) {
            return FinanceCategory::EXPENSE_OPERASIONAL_CODE;
        }

        if (preg_match('/\b(jenguk|menjenguk|sosial|sakit|duka|santunan|takziah)\b/u', $lower) === 1) {
            return FinanceCategory::EXPENSE_SOSIAL_CODE;
        }

        if (preg_match('/\b(stiker|sticker|atribut|lanyard|id\s*card|pin|badge|spanduk)\b/u', $lower) === 1) {
            return FinanceCategory::EXPENSE_ATRIBUT_CODE;
        }

        if (preg_match('/\b(gorengan|minum|makan|snack|konsumsi|air|kopi|teh|mentor)\b/u', $lower) === 1) {
            return FinanceCategory::EXPENSE_KONSUMSI_CODE;
        }

        return 'EXP-LAINNYA';
    }
}
