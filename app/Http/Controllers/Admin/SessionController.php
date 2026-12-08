<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\SessionCloseRequest;
use App\Http\Requests\SessionOpenRequest;
use App\Models\Attendance;
use App\Models\MentoringSession;
use App\Models\User;
use Illuminate\Http\Request;
use SimpleSoftwareIO\QrCode\Facades\QrCode;

class SessionController extends Controller
{
    public function index(Request $request)
    {
        $sessions = MentoringSession::query()
            ->with('creator:id,name')
            ->withCount([
                'attendances',
                'attendances as hadir_count' => fn ($q) => $q->where('status', 'hadir'),
                'attendances as terlambat_count' => fn ($q) => $q->where('status', 'terlambat'),
                'attendances as izin_count' => fn ($q) => $q->where('status', 'izin'),
                'attendances as alfa_count' => fn ($q) => $q->where('status', 'alfa'),
            ])
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')->toString()))
            ->when($request->filled('search'), function ($q) use ($request) {
                $term = '%'.trim($request->string('search')->toString()).'%';
                $q->where('title', 'like', $term);
            })
            ->orderByDesc('meeting_number')
            ->paginate(20)
            ->withQueryString();

        $activeSession = MentoringSession::where('status', 'open')->latest('opened_at')->first();
        $nextMeetingNumber = ((int) MentoringSession::max('meeting_number')) + 1;

        return view('admin.sessions.index', compact('sessions', 'activeSession', 'nextMeetingNumber'));
    }

    public function open(SessionOpenRequest $request)
    {
        $data = $request->validated();

        if (MentoringSession::where('meeting_number', $data['meeting_number'])->exists()) {
            return back()->with('error', 'Pertemuan ke-'.$data['meeting_number'].' sudah pernah dibuka.');
        }

        $active = MentoringSession::where('status', 'open')->first();
        if ($active) {
            return back()->with('error', 'Masih ada sesi aktif. Tutup dulu sesi pertemuan ke-'.$active->meeting_number.'.');
        }

        $session = MentoringSession::create([
            'meeting_number' => $data['meeting_number'],
            'title' => $data['title'],
            'late_after_minutes' => $data['late_after_minutes'],
            'qr_secret' => MentoringSession::generateSecret(),
            'pin_code' => MentoringSession::generatePin(),
            'status' => 'open',
            'opened_at' => now(),
            'created_by' => $request->user()->id,
        ]);

        return redirect()->route('admin.sessions.show', $session)
            ->with('success', 'Sesi pertemuan dibuka. QR Code dan PIN aktif.');
    }

    public function show(MentoringSession $session)
    {
        $session->load(['creator:id,name', 'attendances.user.fpkMember']);

        $attended = $session->attendances->keyBy('user_id');
        $attendedIds = $attended->keys()->all();

        $participants = User::with('fpkMember')
            ->where(function ($q) use ($attendedIds) {
                $q->whereDoesntHave('fpkMember')
                    ->orWhereHas('fpkMember', fn ($fm) => $fm->where('is_active', true));

                if (! empty($attendedIds)) {
                    $q->orWhereIn('id', $attendedIds);
                }
            })
            ->orderBy('name')
            ->get();

        $scanUrl = route('attendance.scan', ['s' => $session->id]);

        return view('admin.sessions.show', compact('session', 'participants', 'attended', 'scanUrl'));
    }

    public function token(MentoringSession $session)
    {
        if (! $session->isOpen()) {
            return response()->json(['status' => 'closed'], 409);
        }

        return response()->json([
            'token' => $session->freshToken(),
            'pin' => $session->pin_code,
            'ttl' => config('mentoring.qr_ttl'),
            'attendances' => $session->attendances()->with('user')->get()->map(fn ($a) => [
                'name' => $a->user->name,
                'npm' => $a->user->npm,
                'role' => $a->user->roleLabel(),
                'status' => $a->status,
                'at' => optional($a->checked_in_at)->format('H:i:s'),
            ]),
        ]);
    }

    public function qrImage(MentoringSession $session)
    {
        $payload = json_encode([
            's' => $session->id,
            't' => $session->freshToken(),
        ]);

        return response(QrCode::format('svg')->size(320)->margin(1)->generate($payload))
            ->header('Content-Type', 'image/svg+xml')
            ->header('Cache-Control', 'no-store');
    }

    public function updateAttendance(Request $request, MentoringSession $session, Attendance $attendance)
    {
        abort_unless($attendance->session_id === $session->id, 404);

        $data = $request->validate([
            'status' => ['required', 'in:hadir,terlambat,izin,alfa'],
            'note' => ['nullable', 'string', 'max:255'],
        ]);

        $attendance->update([
            'status' => $data['status'],
            'note' => $data['note'] ?? $attendance->note,
            'checked_in_at' => in_array($data['status'], ['hadir', 'terlambat'], true)
                ? ($attendance->checked_in_at ?? now())
                : null,
        ]);

        return back()->with('success', 'Status kehadiran diperbarui.');
    }

    public function setMemberAttendance(Request $request, MentoringSession $session, User $user)
    {
        $data = $request->validate([
            'status' => ['required', 'in:hadir,terlambat,izin,alfa'],
            'note' => ['nullable', 'string', 'max:255'],
        ]);

        $existing = Attendance::where('session_id', $session->id)
            ->where('user_id', $user->id)
            ->first();

        Attendance::updateOrCreate(
            ['session_id' => $session->id, 'user_id' => $user->id],
            [
                'status' => $data['status'],
                'note' => $data['note'] ?? null,
                'checked_in_at' => in_array($data['status'], ['hadir', 'terlambat'], true)
                    ? ($existing?->checked_in_at ?? now())
                    : null,
            ]
        );

        return back()->with('success', "Kehadiran {$user->name} diperbarui menjadi {$data['status']}.");
    }

    public function decide(Request $request, MentoringSession $session, Attendance $attendance)
    {
        abort_unless($attendance->session_id === $session->id, 404);

        $data = $request->validate([
            'decision' => ['required', 'in:approve,reject'],
        ]);

        $baseNote = explode(' | ', (string) $attendance->note)[0];

        if ($data['decision'] === 'approve') {
            $attendance->update([
                'status' => 'izin',
                'note' => trim($baseNote.' | disetujui admin'),
            ]);
            $msg = 'Izin disetujui.';
        } else {
            $attendance->update([
                'status' => 'alfa',
                'note' => trim($baseNote.' | ditolak admin'),
            ]);
            $msg = 'Izin ditolak.';
        }

        return back()->with('success', $msg);
    }

    public function close(SessionCloseRequest $request, MentoringSession $session)
    {
        abort_unless($session->isOpen(), 409, 'Sesi sudah ditutup.');

        $data = $request->validated();

        $photo = null;
        if ($request->hasFile('documentation_photo')) {
            $photo = $request->file('documentation_photo')->store('documentation', 'public');
        }

        $eligibleUserIds = User::query()
            ->where(function ($q) {
                $q->whereDoesntHave('fpkMember')
                    ->orWhereHas('fpkMember', fn ($fm) => $fm->where('is_active', true));
            })
            ->pluck('id');

        foreach ($eligibleUserIds as $userId) {
            Attendance::firstOrCreate(
                ['session_id' => $session->id, 'user_id' => $userId],
                ['status' => 'alfa']
            );
        }

        $session->update([
            'summary' => $data['summary'],
            'documentation_photo' => $photo,
            'status' => 'closed',
            'closed_at' => now(),
        ]);

        return redirect()->route('admin.sessions.summary', $session)
            ->with('success', 'Sesi ditutup. Peserta aktif yang belum absen ditandai alfa.');
    }

    public function summary(MentoringSession $session)
    {
        $session->load(['creator:id,name', 'attendances.user.fpkMember']);

        $counts = $session->attendances->groupBy('status')->map->count();
        $attended = $session->attendances->keyBy('user_id');

        return view('admin.sessions.summary', compact('session', 'counts', 'attended'));
    }
}
