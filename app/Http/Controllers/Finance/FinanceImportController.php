<?php

namespace App\Http\Controllers\Finance;

use App\Http\Controllers\Controller;
use App\Http\Requests\Finance\ImportFinanceXlsxRequest;
use App\Models\FinanceEntry;
use App\Services\Finance\FinanceXlsxImportService;
use Illuminate\Support\Facades\Gate;

class FinanceImportController extends Controller
{
    public function __construct(private readonly FinanceXlsxImportService $importService) {}

    public function store(ImportFinanceXlsxRequest $request)
    {
        Gate::authorize('create', FinanceEntry::class);

        $result = $this->importService->importUploadedFile(
            $request->file('file'),
            $request->user()
        );

        $reconciliation = $result['reconciliation'];
        unset($result['reconciliation']);

        $message = sprintf(
            'Impor XLSX selesai: %d periode baru, %d pembayaran lunas baru, %d pengeluaran baru. Saldo Kas Akhir: Rp %s.',
            $result['periods_created'],
            $result['payments_created'],
            $result['expenses_created'],
            number_format($reconciliation['current_balance'], 0, ',', '.')
        );

        if ($request->expectsJson()) {
            return response()->json([
                'message' => $message,
                'summary' => $result,
                'reconciliation' => $reconciliation,
            ]);
        }

        return back()
            ->with('success', $message)
            ->with('import_result', [
                'message' => $message,
                'summary' => $result,
                'reconciliation' => $reconciliation,
            ]);
    }
}
