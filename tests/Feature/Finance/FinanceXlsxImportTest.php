<?php

namespace Tests\Feature\Finance;

use App\Models\CashDuesPayment;
use App\Models\CashDuesPeriod;
use App\Models\FinanceEntry;
use App\Models\FpkMember;
use App\Models\User;
use App\Services\Finance\FinanceLedgerService;
use App\Services\Finance\FinanceReportService;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\FpkFinanceActual2026Seeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;
use ZipArchive;

class FinanceXlsxImportTest extends TestCase
{
    use RefreshDatabase;

    private array $tempFiles = [];

    protected function tearDown(): void
    {
        foreach ($this->tempFiles as $path) {
            if (is_string($path) && file_exists($path)) {
                @unlink($path);
            }
        }

        parent::tearDown();
    }

    public function test_only_bendahara_and_superadmin_can_access_xlsx_import_endpoint(): void
    {
        $this->seed(DatabaseSeeder::class);

        $viewer = User::where('role', 'viewer')->firstOrFail();
        $admin = User::where('role', 'admin')->firstOrFail();
        $bendahara = User::where('role', 'bendahara')->firstOrFail();
        $superadmin = User::where('role', 'superadmin')->firstOrFail();

        $xlsxPath = $this->buildActual2026Xlsx();

        // Guest rejected
        $this->post(route('finance.import-xlsx.store'), [
            'file' => $this->makeUploadedXlsx($xlsxPath),
        ])->assertRedirect(route('login'));

        // Viewer forbidden
        $this->actingAs($viewer)
            ->postJson(route('finance.import-xlsx.store'), [
                'file' => $this->makeUploadedXlsx($xlsxPath),
            ])
            ->assertForbidden();

        // Admin forbidden
        $this->actingAs($admin)
            ->postJson(route('finance.import-xlsx.store'), [
                'file' => $this->makeUploadedXlsx($xlsxPath),
            ])
            ->assertForbidden();

        // Bendahara succeeds and reconciles exact recalculated numbers (ignoring wrong Excel totals)
        $response = $this->actingAs($bendahara)
            ->postJson(route('finance.import-xlsx.store'), [
                'file' => $this->makeUploadedXlsx($xlsxPath),
            ])
            ->assertOk();

        $response
            ->assertJsonPath('reconciliation.carry_over_balance', 500000)
            ->assertJsonPath('reconciliation.net_income', 747000)
            ->assertJsonPath('reconciliation.net_expense', 428000)
            ->assertJsonPath('reconciliation.current_balance', 819000);

        // Superadmin re-imports the exact same file -> 100% idempotent, zero duplicates
        $second = $this->actingAs($superadmin)
            ->postJson(route('finance.import-xlsx.store'), [
                'file' => $this->makeUploadedXlsx($xlsxPath),
            ])
            ->assertOk();

        $second
            ->assertJsonPath('summary.periods_created', 0)
            ->assertJsonPath('summary.payments_created', 0)
            ->assertJsonPath('summary.expenses_created', 0)
            ->assertJsonPath('reconciliation.current_balance', 819000);

        $this->assertSame(46, FpkMember::count());
        $this->assertSame(19, FpkMember::active()->count());
        $this->assertSame(16, CashDuesPeriod::count());
        $this->assertSame(249, CashDuesPayment::where('status', 'paid')->count());
        $this->assertSame(21, FinanceEntry::where('type', 'expense')->count());
        $this->assertSame(271, FinanceEntry::count());
        $this->assertSame(819000, app(FinanceLedgerService::class)->currentBalance());

        // Verify typo "Muhammad Naufal Ozaki" mapped cleanly to canonical Muhammad Naufal Dzakiy
        $naufal = FpkMember::where('slug', 'fpk-g3-muhammad-naufal-dzakiy')->firstOrFail();
        $this->assertSame(12, CashDuesPayment::where('fpk_member_id', $naufal->id)->where('status', 'paid')->count());

        // Verify summary ignores carry-over in operational income
        $summary = app(FinanceReportService::class)->calculateSummary([]);
        $this->assertSame(747000, $summary['net_income']);
        $this->assertSame(500000, $summary['carry_over_balance']);
    }

    public function test_malicious_and_invalid_xlsx_uploads_are_rejected_and_rolled_back(): void
    {
        $this->seed(DatabaseSeeder::class);
        $bendahara = User::where('role', 'bendahara')->firstOrFail();

        // 1. Plain text disguised as .xlsx
        $fakePath = $this->createTempPath('fake.xlsx');
        file_put_contents($fakePath, '<?php echo "evil"; ?>');
        $this->actingAs($bendahara)
            ->postJson(route('finance.import-xlsx.store'), [
                'file' => $this->makeUploadedXlsx($fakePath),
            ])
            ->assertUnprocessable();

        // 2. XXE payload inside xl/workbook.xml
        $xxePath = $this->buildRawZipXlsx([
            '[Content_Types].xml' => '<?xml version="1.0" encoding="UTF-8"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"></Types>',
            'xl/workbook.xml' => '<?xml version="1.0"?><!DOCTYPE foo [<!ENTITY xxe SYSTEM "file:///etc/passwd">]><workbook>&xxe;</workbook>',
        ]);
        $this->actingAs($bendahara)
            ->postJson(route('finance.import-xlsx.store'), [
                'file' => $this->makeUploadedXlsx($xxePath),
            ])
            ->assertUnprocessable();

        // 3. Macro-enabled vbaProject.bin inside xlsx
        $macroPath = $this->buildRawZipXlsx([
            '[Content_Types].xml' => '<?xml version="1.0" encoding="UTF-8"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"></Types>',
            'xl/workbook.xml' => '<?xml version="1.0" encoding="UTF-8"?><workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheets><sheet name="Kas" sheetId="1" r:id="rId1" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"/></sheets></workbook>',
            'xl/vbaProject.bin' => 'FAKE_MACRO_BINARY',
        ]);
        $this->actingAs($bendahara)
            ->postJson(route('finance.import-xlsx.store'), [
                'file' => $this->makeUploadedXlsx($macroPath),
            ])
            ->assertUnprocessable();

        // 4. Zip slip entry
        $slipPath = $this->buildRawZipXlsx([
            '[Content_Types].xml' => '<?xml version="1.0" encoding="UTF-8"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"></Types>',
            'xl/workbook.xml' => '<?xml version="1.0" encoding="UTF-8"?><workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheets/></workbook>',
            '../escape.txt' => 'escape',
        ]);
        $this->actingAs($bendahara)
            ->postJson(route('finance.import-xlsx.store'), [
                'file' => $this->makeUploadedXlsx($slipPath),
            ])
            ->assertUnprocessable();

        // 5. Unknown/unmapped member name triggers full rollback (zero entries written)
        $unknownMemberXlsx = $this->buildWorkbookXlsx([
            'Kas Mingguan' => [
                ['No', 'Nama Anggota', 'Kas Juli 2026 - Pekan 1', 'Total'],
                [1, 'Audi', 3000, 999999],
                [2, 'Orang Asing Tidak Terdaftar', 3000, 999999],
            ],
        ]);
        $this->actingAs($bendahara)
            ->postJson(route('finance.import-xlsx.store'), [
                'file' => $this->makeUploadedXlsx($unknownMemberXlsx),
            ])
            ->assertUnprocessable();

        $this->assertSame(0, FinanceEntry::count());
        $this->assertSame(0, CashDuesPeriod::count());
        $this->assertSame(0, CashDuesPayment::count());
    }

    public function test_grouped_two_row_month_week_header_and_cli_file_option_import_accurately(): void
    {
        $this->seed(DatabaseSeeder::class);

        $xlsxPath = $this->buildWorkbookXlsx([
            'Matriks Kas' => [
                ['No', 'Nama', 'Juli 2026', '', '', '', 'Total'],
                ['', '', 'Pekan 1', 'Pekan 2', 'Pekan 3', 'Pekan 4', ''],
                [1, 'Muhammad Naufal Ozaki', 'Lunas', '✓', 3000, '3.000', 999999],
                [2, 'Audi', 'Lunas', 'Lunas', '', '', 999999],
                ['', 'Total', 999999, 999999, 999999, 999999, 999999],
            ],
            'Catatan Pengeluaran' => [
                ['Tanggal', 'Sesi', 'Keterangan', 'Nominal'],
                ['2026-07-01', 'Carry-Over', 'Saldo Awal Kas FPK', 'Rp 500.000'],
                ['15 Agu', 'Mentoring 1', 'Gorengan', '25.000'],
                ['10 Sep', 'Atribut', 'Stiker', '41000'],
                ['', '', 'Total', '999999'],
            ],
        ]);

        $this->artisan('finance:sync-fpk-kas', ['--file' => $xlsxPath])->assertSuccessful();
        // Run twice for CLI idempotency
        $this->artisan('finance:sync-fpk-kas', ['--file' => $xlsxPath])->assertSuccessful();

        $this->assertSame(4, CashDuesPeriod::count());
        $this->assertSame(6, CashDuesPayment::where('status', 'paid')->count()); // 4 + 2
        $this->assertSame(18000, (int) CashDuesPayment::where('status', 'paid')->sum('amount'));

        $naufal = FpkMember::where('slug', 'fpk-g3-muhammad-naufal-dzakiy')->firstOrFail();
        $this->assertSame(4, CashDuesPayment::where('fpk_member_id', $naufal->id)->where('status', 'paid')->count());

        $summary = app(FinanceReportService::class)->calculateSummary([]);
        $this->assertSame(500000, $summary['carry_over_balance']);
        $this->assertSame(18000, $summary['net_income']);
        $this->assertSame(66000, $summary['net_expense']);
        $this->assertSame(452000, $summary['current_balance']);
    }

    private function buildActual2026Xlsx(): string
    {
        $periods = FpkFinanceActual2026Seeder::periodDefinitions();
        $members = FpkFinanceActual2026Seeder::memberPaidWeekDefinitions();
        $expenses = FpkFinanceActual2026Seeder::expenseDefinitions();

        // Sheet 1: Kas Mingguan with intentionally WRONG Total column & Total row
        $kasRows = [];
        $header = ['No', 'Nama'];
        foreach ($periods as $p) {
            $header[] = $p['name'];
        }
        $header[] = 'Total';
        $kasRows[] = $header;

        foreach ($members as $idx => $m) {
            $row = [$idx + 1, $m['source_name']];
            for ($w = 0; $w < 16; $w++) {
                $row[] = $w < $m['paid_weeks'] ? 3000 : '';
            }
            // Deliberately wrong Excel total to prove recalculation ignores cached totals
            $row[] = 999999;
            $kasRows[] = $row;
        }

        // Deliberately wrong footer summary row
        $totalRow = ['', 'TOTAL'];
        for ($w = 0; $w < 16; $w++) {
            $totalRow[] = 888888;
        }
        $totalRow[] = 9999999;
        $kasRows[] = $totalRow;

        // Sheet 2: Pengeluaran & Saldo Awal with intentionally wrong Total row
        $expRows = [
            ['Tanggal', 'Sesi / Catatan', 'Keterangan', 'Nominal'],
            ['2026-07-01', 'Carry-Over', 'Saldo Awal Kas FPK (Carry-Over Periode Sebelumnya)', 500000],
        ];
        foreach ($expenses as $e) {
            $parts = explode(' - ', $e['description'], 2);
            $expRows[] = [
                $e['entry_date'],
                $parts[0] ?? 'Mentoring',
                $parts[1] ?? $e['description'],
                $e['amount'],
            ];
        }
        // Deliberately wrong total row that must be ignored
        $expRows[] = ['', '', 'TOTAL PENGELUARAN', 777777];

        return $this->buildWorkbookXlsx([
            'Uang Kas' => $kasRows,
            'Pengeluaran' => $expRows,
        ]);
    }

    /**
     * @param  array<string, list<list<int|string>>>  $sheets
     */
    private function buildWorkbookXlsx(array $sheets): string
    {
        $entries = [];
        $sheetXmlTags = [];
        $relTags = [];
        $contentTypes = [
            '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>',
            '<Default Extension="xml" ContentType="application/xml"/>',
            '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>',
        ];

        $sheetIdx = 1;
        foreach ($sheets as $sheetName => $rows) {
            $escapedName = htmlspecialchars($sheetName, ENT_XML1 | ENT_QUOTES, 'UTF-8');
            $sheetXmlTags[] = "<sheet name=\"{$escapedName}\" sheetId=\"{$sheetIdx}\" r:id=\"rId{$sheetIdx}\"/>";
            $relTags[] = "<Relationship Id=\"rId{$sheetIdx}\" Type=\"http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet\" Target=\"worksheets/sheet{$sheetIdx}.xml\"/>";
            $contentTypes[] = "<Override PartName=\"/xl/worksheets/sheet{$sheetIdx}.xml\" ContentType=\"application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml\"/>";

            $xmlRows = [];
            foreach ($rows as $rIndex => $row) {
                $rowNum = $rIndex + 1;
                $cellsXml = [];
                foreach ($row as $cIndex => $value) {
                    if ($value === '' || $value === null) {
                        continue;
                    }
                    $colLetter = $this->columnIndexToLetter($cIndex);
                    $ref = $colLetter.$rowNum;
                    if (is_int($value) || is_float($value)) {
                        $cellsXml[] = "<c r=\"{$ref}\"><v>{$value}</v></c>";
                    } else {
                        $escaped = htmlspecialchars((string) $value, ENT_XML1 | ENT_QUOTES, 'UTF-8');
                        $cellsXml[] = "<c r=\"{$ref}\" t=\"inlineStr\"><is><t>{$escaped}</t></is></c>";
                    }
                }
                $xmlRows[] = "<row r=\"{$rowNum}\">".implode('', $cellsXml).'</row>';
            }

            $entries["xl/worksheets/sheet{$sheetIdx}.xml"] = '<?xml version="1.0" encoding="UTF-8"?>'
                .'<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
                .'<sheetData>'.implode('', $xmlRows).'</sheetData>'
                .'</worksheet>';

            $sheetIdx++;
        }

        $entries['[Content_Types].xml'] = '<?xml version="1.0" encoding="UTF-8"?>'
            .'<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            .implode('', $contentTypes)
            .'</Types>';

        $entries['_rels/.rels'] = '<?xml version="1.0" encoding="UTF-8"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            .'</Relationships>';

        $entries['xl/workbook.xml'] = '<?xml version="1.0" encoding="UTF-8"?>'
            .'<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            .'<sheets>'.implode('', $sheetXmlTags).'</sheets>'
            .'</workbook>';

        $entries['xl/_rels/workbook.xml.rels'] = '<?xml version="1.0" encoding="UTF-8"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .implode('', $relTags)
            .'</Relationships>';

        return $this->buildRawZipXlsx($entries);
    }

    /**
     * @param  array<string, string>  $entries
     */
    private function buildRawZipXlsx(array $entries): string
    {
        $path = $this->createTempPath('test-'.uniqid('', true).'.xlsx');
        $zip = new ZipArchive();
        $zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE);
        foreach ($entries as $name => $content) {
            $zip->addFromString($name, $content);
        }
        $zip->close();

        return $path;
    }

    private function makeUploadedXlsx(string $path): UploadedFile
    {
        return new UploadedFile(
            $path,
            'update uang kas.xlsx',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            null,
            true
        );
    }

    private function createTempPath(string $filename): string
    {
        $path = sys_get_temp_dir().DIRECTORY_SEPARATOR.'fpk-'.$filename;
        $this->tempFiles[] = $path;

        return $path;
    }

    private function columnIndexToLetter(int $index): string
    {
        $letter = '';
        $n = $index + 1;
        while ($n > 0) {
            $rem = ($n - 1) % 26;
            $letter = chr(65 + $rem).$letter;
            $n = intdiv($n - 1, 26);
        }

        return $letter;
    }
}
