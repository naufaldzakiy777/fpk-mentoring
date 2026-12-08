<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\CashDuesPeriod;
use App\Models\FpkMember;
use App\Models\MentoringSession;
use App\Services\Finance\FinanceReportService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AttendanceController extends Controller
{
    public function dashboard(FinanceReportService $reportService)
    {
        $user = Auth::user();

        $summary = Attendance::where('user_id', $user->id)
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $stats = [
            'hadir' => $summary->get('hadir', 0),
            'terlambat' => $summary->get('terlambat', 0),
            'izin' => $summary->get('izin', 0),
            'alfa' => $summary->get('alfa', 0),
        ];

        $openSessions = MentoringSession::where('status', 'open')
            ->latest('opened_at')
            ->get();

        $myOpenAttendances = Attendance::where('user_id', $user->id)
            ->whereIn('session_id', $openSessions->pluck('id'))
            ->get()
            ->keyBy('session_id');

        $recent = Attendance::where('user_id', $user->id)
            ->with('session')
            ->latest()
            ->limit(6)
            ->get();

        $financeSummary = $reportService->calculateSummary([]);
        $cashflowChart = $reportService->cashflowChartSeries();
        $recentEntries = $reportService->recentEntries(5);
        $recentSessions = MentoringSession::withCount('attendances')
            ->latest('opened_at')
            ->limit(5)
            ->get();
        $totalSessionsCount = MentoringSession::count();
        $openDuesPeriod = CashDuesPeriod::where('status', 'open')
            ->withCount('paidPayments')
            ->latest('period_date')
            ->first();
        $activeFpkCount = FpkMember::active()->count();

        return view('attendance.dashboard', compact(
            'stats',
            'openSessions',
            'myOpenAttendances',
            'recent',
            'recentSessions',
            'totalSessionsCount',
            'financeSummary',
            'cashflowChart',
            'recentEntries',
            'openDuesPeriod',
            'activeFpkCount'
        ));
    }

    public function scan(Request $request)
    {
        $session = $request->filled('s')
            ? MentoringSession::find($request->integer('s'))
            : MentoringSession::where('status', 'open')->latest('opened_at')->first();

        return view('attendance.scan', compact('session'));
    }

    public function checkIn(Request $request)
    {
        $data = $request->validate([
            'session_id' => ['required', 'exists:mentoring_sessions,id'],
            'token' => ['nullable', 'string'],
            'pin' => ['nullable', 'string', 'size:6'],
        ]);

        $user = Auth::user();
        $session = MentoringSession::findOrFail($data['session_id']);

        if (! $session->isOpen()) {
            return back()->with('error', 'Sesi sudah ditutup.');
        }

        if (Attendance::where('session_id', $session->id)->where('user_id', $user->id)->exists()) {
            return back()->with('error', 'Kamu sudah absen di pertemuan ini.');
        }

        $pinOk = ! empty($data['pin']) && $data['pin'] === $session->pin_code;
        $tokenOk = ! empty($data['token']) && $session->verifyToken($data['token']);

        if (! $pinOk && ! $tokenOk) {
            return back()->with('error', 'QR Code atau PIN tidak valid.');
        }

        $minutesLate = $session->opened_at ? $session->opened_at->diffInMinutes(now()) : 0;
        $status = $minutesLate > $session->late_after_minutes ? 'terlambat' : 'hadir';

        Attendance::create([
            'session_id' => $session->id,
            'user_id' => $user->id,
            'status' => $status,
            'checked_in_at' => now(),
        ]);

        $label = $status === 'hadir' ? 'Hadir' : 'Terlambat';

        return redirect()->route('attendance.dashboard')
            ->with('success', "Absen berhasil tercatat: {$label}.");
    }

    public function requestPermission(Request $request, MentoringSession $session)
    {
        $data = $request->validate([
            'note' => ['required', 'string', 'max:255'],
        ]);

        if (! $session->isOpen()) {
            return back()->with('error', 'Sesi sudah ditutup, pengajuan izin ditutup.');
        }

        $user = Auth::user();
        $att = Attendance::firstOrNew([
            'session_id' => $session->id,
            'user_id' => $user->id,
        ]);

        if ($att->exists && in_array($att->status, ['hadir', 'terlambat'], true)) {
            return back()->with('error', 'Kamu sudah tercatat hadir di sesi ini.');
        }

        $att->fill(['status' => 'izin', 'note' => $data['note'].' | menunggu konfirmasi admin']);
        $att->save();

        return back()->with('success', 'Pengajuan izin terkirim, menunggu konfirmasi admin.');
    }

    public function history()
    {
        $user = Auth::user();

        $attendances = Attendance::where('user_id', $user->id)
            ->with('session')
            ->join('mentoring_sessions', 'mentoring_sessions.id', '=', 'attendances.session_id')
            ->orderByDesc('mentoring_sessions.opened_at')
            ->select('attendances.*')
            ->paginate(15);

        return view('attendance.history', compact('attendances'));
    }

    public function recap(Request $request)
    {
        $sessions = MentoringSession::query()
            ->when($request->filled('search'), function ($q) use ($request) {
                $term = '%'.trim($request->string('search')->toString()).'%';
                $q->where('title', 'like', $term);
            })
            ->when($request->meeting, fn ($q, $m) => $q->where('meeting_number', (int) $m))
            ->when($request->date_from, fn ($q, $d) => $q->whereDate('opened_at', '>=', $d))
            ->when($request->date_to, fn ($q, $d) => $q->whereDate('opened_at', '<=', $d))
            ->with('attendances')
            ->latest('opened_at')
            ->paginate(20)
            ->withQueryString();

        return view('attendance.recap', compact('sessions'));
    }

    public function sessionSummary(MentoringSession $session)
    {
        $session->load('attendances.user');
        $counts = $session->attendances->groupBy('status')->map->count();

        return view('attendance.session-summary', compact('session', 'counts'));
    }
}
