<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Services\Finance\FinanceReportService;
use App\Services\Finance\FinanceXlsxImportService;
use Database\Seeders\FpkFinanceActual2026Seeder;
use Illuminate\Console\Command;

class SyncFpkFinanceCommand extends Command
{
    protected $signature = 'finance:sync-fpk-kas
                            {--file= : Path file .xlsx kas FPK opsional untuk diimpor secara idempotent}
                            {--actor= : Email user pencatat (default: bendahara/superadmin)}';

    protected $description = 'Sinkronisasi idempotent kas mingguan Rp 3.000, saldo awal carry-over, dan pengeluaran riil FPK.';

    public function handle(FinanceReportService $reportService): int
    {
        $actorEmail = $this->option('actor');
        $actor = null;

        if (is_string($actorEmail) && trim($actorEmail) !== '') {
            $actor = User::where('email', trim($actorEmail))->first();
            if (! $actor) {
                $this->error("User pencatat dengan email [{$actorEmail}] tidak ditemukan.");

                return self::FAILURE;
            }
        }

        $fileOption = $this->option('file');

        if (is_string($fileOption) && trim($fileOption) !== '') {
            $resolvedActor = $actor
                ?? User::where('role', 'bendahara')->orderBy('id')->first()
                ?? User::where('role', 'superadmin')->orderBy('id')->first();

            if (! $resolvedActor) {
                $this->error('User Bendahara atau Superadmin tidak ditemukan untuk mencatat impor.');

                return self::FAILURE;
            }

            /** @var FinanceXlsxImportService $importer */
            $importer = app(FinanceXlsxImportService::class);
            $result = $importer->importFromPath(trim($fileOption), $resolvedActor);

            $this->info('Impor XLSX keuangan FPK selesai secara idempotent.');
            $this->line('Periode dibuat/ada: '.$result['periods_created'].'/'.$result['periods_existing']);
            $this->line('Pembayaran baru/skip: '.$result['payments_created'].'/'.$result['payments_skipped']);
            $this->line('Pengeluaran baru/skip: '.$result['expenses_created'].'/'.$result['expenses_skipped']);
        } else {
            $stats = (new FpkFinanceActual2026Seeder())->sync($actor);

            $this->info('Sinkronisasi data aktual kas FPK Jul-Okt 2026 selesai secara idempotent.');
            $this->line("Anggota dipetakan: {$stats['members_mapped']}");
            $this->line("Periode baru/ada: {$stats['periods_created']}/{$stats['periods_existing']}");
            $this->line("Status Lunas baru/skip: {$stats['payments_created']}/{$stats['payments_skipped']}");
            $this->line("Saldo Awal baru/skip: {$stats['opening_balance_created']}/{$stats['opening_balance_skipped']}");
            $this->line("Pengeluaran baru/skip: {$stats['expenses_created']}/{$stats['expenses_skipped']}");
        }

        $summary = $reportService->calculateSummary([]);
        $this->table(
            ['Metrik Rekonsiliasi', 'Nominal (Rp)'],
            [
                ['Saldo Awal Carry-Over', number_format($summary['carry_over_balance'], 0, ',', '.')],
                ['Pemasukan Operasional Bersih', number_format($summary['net_income'], 0, ',', '.')],
                ['Pengeluaran Bersih', number_format($summary['net_expense'], 0, ',', '.')],
                ['Saldo Kas Akhir Aktual', number_format($summary['current_balance'], 0, ',', '.')],
            ]
        );

        return self::SUCCESS;
    }
}
