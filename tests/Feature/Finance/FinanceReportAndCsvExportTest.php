<?php

namespace Tests\Feature\Finance;

use App\Models\FinanceCategory;
use App\Models\User;
use App\Services\Finance\FinanceLedgerService;
use App\Services\Finance\FinanceReportService;
use Database\Seeders\FinanceCategorySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FinanceReportAndCsvExportTest extends TestCase
{
    use RefreshDatabase;

    public function test_financial_report_filters_by_date_range_type_and_category_with_accurate_ledger_math(): void
    {
        $this->seed(FinanceCategorySeeder::class);

        $bendahara = User::factory()->role('bendahara')->create();
        $viewer = User::factory()->role('viewer')->create();
        $ledger = app(FinanceLedgerService::class);

        $donasiCat = FinanceCategory::where('code', 'INC-DONASI')->firstOrFail();
        $sponsorCat = FinanceCategory::where('code', 'INC-SPONSOR')->firstOrFail();
        $konsumsiCat = FinanceCategory::where('code', 'EXP-KONSUMSI')->firstOrFail();

        // November entry -> contributes to opening balance for December report
        $ledger->recordEntry([
            'type' => 'income',
            'category_id' => $donasiCat->id,
            'amount' => 200000,
            'entry_date' => '2026-11-28',
            'description' => 'Saldo awal donasi November',
        ], $bendahara);

        // December entries
        $ledger->recordEntry([
            'type' => 'income',
            'category_id' => $sponsorCat->id,
            'amount' => 100000,
            'entry_date' => '2026-12-02',
            'description' => 'Sponsor seminar',
        ], $bendahara);

        $expenseToVoid = $ledger->recordEntry([
            'type' => 'expense',
            'category_id' => $konsumsiCat->id,
            'amount' => 40000,
            'entry_date' => '2026-12-04',
            'description' => 'Konsumsi keliru',
        ], $bendahara);

        $ledger->reverseEntry($expenseToVoid, $bendahara, 'Batalkan konsumsi keliru', '2026-12-05');

        $ledger->recordEntry([
            'type' => 'expense',
            'category_id' => $konsumsiCat->id,
            'amount' => 25000,
            'entry_date' => '2026-12-06',
            'description' => 'Konsumsi mentoring',
        ], $bendahara);

        // Viewer (read-only) queries December date range
        $decReport = $this->actingAs($viewer)
            ->getJson(route('finance.reports.index', [
                'date_from' => '2026-12-01',
                'date_to' => '2026-12-31',
            ]))
            ->assertOk()
            ->assertJsonPath('summary.opening_balance', 200000)
            ->assertJsonPath('summary.gross_income', 100000)
            ->assertJsonPath('summary.net_income', 100000)
            ->assertJsonPath('summary.gross_expense', 65000)
            ->assertJsonPath('summary.expense_reversal', 40000)
            ->assertJsonPath('summary.net_expense', 25000)
            ->assertJsonPath('summary.net_change', 75000)
            ->assertJsonPath('summary.closing_balance', 275000)
            ->assertJsonPath('summary.current_balance', 275000);

        $this->assertCount(4, $decReport->json('entries.data'));

        // Filter by type=reversal
        $this->actingAs($viewer)
            ->getJson(route('finance.reports.index', [
                'date_from' => '2026-12-01',
                'date_to' => '2026-12-31',
                'type' => 'reversal',
            ]))
            ->assertOk()
            ->assertJsonCount(1, 'entries.data')
            ->assertJsonPath('summary.expense_reversal', 40000);

        // Filter by category_id=sponsorCat
        $this->actingAs($viewer)
            ->getJson(route('finance.reports.index', [
                'category_id' => $sponsorCat->id,
            ]))
            ->assertOk()
            ->assertJsonCount(1, 'entries.data')
            ->assertJsonPath('summary.net_income', 100000);

        // Invalid date range rejected
        $this->actingAs($viewer)
            ->getJson(route('finance.reports.index', [
                'date_from' => '2026-12-20',
                'date_to' => '2026-12-01',
            ]))
            ->assertUnprocessable();
    }

    public function test_csv_lpj_export_includes_utf8_bom_and_neutralizes_formula_injection(): void
    {
        $this->seed(FinanceCategorySeeder::class);

        $bendahara = User::factory()->role('bendahara')->create();
        $admin = User::factory()->role('admin')->create();
        $ledger = app(FinanceLedgerService::class);

        $donasiCat = FinanceCategory::where('code', 'INC-DONASI')->firstOrFail();
        $konsumsiCat = FinanceCategory::where('code', 'EXP-KONSUMSI')->firstOrFail();

        $payloads = [
            '=CMD|\' /C calc\'!A0',
            '+SUM(1,2)',
            '-2+3+cmd|\' /C calc\'!A0',
            '@SUM(A1:A10)',
            '  =HYPERLINK("http://evil.test")',
            "\t=1+1",
        ];

        foreach ($payloads as $i => $desc) {
            $ledger->recordEntry([
                'type' => $i % 2 === 0 ? 'income' : 'expense',
                'category_id' => $i % 2 === 0 ? $donasiCat->id : $konsumsiCat->id,
                'amount' => 10000,
                'entry_date' => '2026-12-06',
                'description' => $desc,
            ], $bendahara);
        }

        $response = $this->actingAs($admin)
            ->get(route('finance.reports.export', [
                'date_from' => '2026-12-01',
                'date_to' => '2026-12-31',
            ]));

        $response->assertOk();
        $this->assertStringContainsString('text/csv', (string) $response->headers->get('Content-Type'));
        $this->assertStringContainsString('UTF-8', (string) $response->headers->get('Content-Type'));

        $csv = $response->streamedContent();

        // Exact UTF-8 BOM at byte 0..2
        $this->assertSame("\xEF\xBB\xBF", substr($csv, 0, 3));

        // Every dangerous formula prefix must be neutralized with leading single quote
        $this->assertStringContainsString("'=CMD|", $csv);
        $this->assertStringContainsString("'+SUM(1,2)", $csv);
        $this->assertStringContainsString("'-2+3+cmd|", $csv);
        $this->assertStringContainsString("'@SUM(A1:A10)", $csv);
        $this->assertStringContainsString("'=HYPERLINK(", $csv);
        $this->assertStringContainsString("'=1+1", $csv);
        $this->assertStringContainsString('LAPORAN PERTANGGUNGJAWABAN (LPJ) KEUANGAN FPK', $csv);

        // Direct sanitizer check for untrimmed leading whitespace/tab/CR formula prefixes
        $reportService = app(FinanceReportService::class);
        $this->assertSame("'  =HYPERLINK(\"http://evil.test\")", $reportService->sanitizeCsvCell('  =HYPERLINK("http://evil.test")'));
        $this->assertSame("'\t=1+1", $reportService->sanitizeCsvCell("\t=1+1"));
        $this->assertSame("'\r=1+1", $reportService->sanitizeCsvCell("\r=1+1"));
        $this->assertSame(-25000, $reportService->sanitizeCsvCell(-25000));
    }
}
