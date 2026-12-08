<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\MentoringSession;
use Illuminate\Http\Request;

class ReportController extends Controller
{
    public function index(Request $request)
    {
        $data = $this->buildQuery($request)
            ->with('attendances')
            ->paginate(20)
            ->withQueryString();

        return view('admin.reports.index', compact('data'));
    }

    public function export(Request $request)
    {
        $rows = $this->buildQuery($request)
            ->with('attendances.user.fpkMember')
            ->orderBy('opened_at')
            ->get();

        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fputcsv($out, [
                'Pertemuan', 'Judul Materi', 'Tanggal', 'Status',
                'Total Kehadiran', 'Hadir', 'Terlambat', 'Izin', 'Alfa',
                'Ringkasan Materi',
            ]);

            foreach ($rows as $s) {
                $counts = $s->attendances->groupBy('status')->map->count();
                fputcsv($out, [
                    $s->meeting_number,
                    $s->title,
                    optional($s->opened_at)->format('Y-m-d H:i'),
                    $s->status,
                    $s->attendances->count(),
                    $counts->get('hadir', 0),
                    $counts->get('terlambat', 0),
                    $counts->get('izin', 0),
                    $counts->get('alfa', 0),
                    $s->summary,
                ]);
            }

            fputcsv($out, []);
            fputcsv($out, ['DETAIL KEHADIRAN PER PESERTA']);
            fputcsv($out, ['Pertemuan', 'Judul Materi', 'NPM', 'Nama', 'Role', 'Divisi FPK', 'Status', 'Catatan', 'Check-in']);

            foreach ($rows as $s) {
                foreach ($s->attendances as $a) {
                    fputcsv($out, [
                        $s->meeting_number,
                        $s->title,
                        $a->user->npm ?? '-',
                        $a->user->name ?? '-',
                        $a->user?->roleLabel() ?? '-',
                        $a->user?->fpkMember?->division ?? '-',
                        $a->status,
                        $a->note,
                        optional($a->checked_in_at)->format('Y-m-d H:i'),
                    ]);
                }
            }

            fclose($out);
        }, 'lpj-absensi-fpk-'.now()->format('Ymd-His').'.csv', ['Content-Type' => 'text/csv']);
    }

    private function buildQuery(Request $request)
    {
        return MentoringSession::query()
            ->when($request->filled('search'), function ($q) use ($request) {
                $term = '%'.trim($request->string('search')->toString()).'%';
                $q->where('title', 'like', $term);
            })
            ->when($request->meeting, fn ($q, $m) => $q->where('meeting_number', (int) $m))
            ->when($request->date_from, fn ($q, $d) => $q->whereDate('opened_at', '>=', $d))
            ->when($request->date_to, fn ($q, $d) => $q->whereDate('opened_at', '<=', $d))
            ->latest('opened_at');
    }
}
