<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CashDuesPayment;
use App\Models\CashDuesPeriod;
use App\Models\FpkMember;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class FpkMemberController extends Controller
{
    public function index(Request $request)
    {
        $fpkMembers = FpkMember::with('user')
            ->when($request->filled('search'), function ($q) use ($request) {
                $term = '%'.trim($request->string('search')->toString()).'%';
                $q->where(function ($w) use ($term) {
                    $w->where('name', 'like', $term)
                        ->orWhere('position', 'like', $term)
                        ->orWhere('division', 'like', $term)
                        ->orWhereHas('user', fn ($u) => $u->where('npm', 'like', $term)->orWhere('email', 'like', $term));
                });
            })
            ->when($request->filled('generation'), fn ($q) => $q->where('generation', (int) $request->input('generation')))
            ->when($request->filled('division'), fn ($q) => $q->where('division', $request->string('division')->toString()))
            ->when($request->active !== null && $request->active !== '', fn ($q) => $q->where('is_active', (bool) $request->active))
            ->when($request->filled('role'), function ($q) use ($request) {
                $role = $request->string('role')->toString();
                if ($role === 'unlinked') {
                    $q->whereNull('user_id');
                } else {
                    $q->whereHas('user', fn ($u) => $u->where('role', $role));
                }
            })
            ->orderByDesc('generation')
            ->orderBy('id')
            ->paginate(50)
            ->withQueryString();

        $countsByGeneration = FpkMember::selectRaw('generation, count(*) as total')
            ->groupBy('generation')
            ->orderByDesc('generation')
            ->pluck('total', 'generation');

        $activeCount = FpkMember::active()->count();
        $inactiveCount = FpkMember::where('is_active', false)->count();

        $roleCounts = [
            'superadmin' => User::where('role', 'superadmin')->count(),
            'admin' => User::where('role', 'admin')->count(),
            'bendahara' => User::where('role', 'bendahara')->count(),
            'viewer' => User::where('role', 'viewer')->count(),
        ];

        $divisions = FpkMember::whereNotNull('division')->distinct()->orderBy('division')->pluck('division');
        $prodiList = config('mentoring.prodi_list');
        $unlinkedUsers = User::whereDoesntHave('fpkMember')->orderBy('name')->get();

        return view('admin.fpk-members.index', compact(
            'fpkMembers',
            'countsByGeneration',
            'activeCount',
            'inactiveCount',
            'roleCounts',
            'divisions',
            'prodiList',
            'unlinkedUsers'
        ));
    }

    public function store(Request $request)
    {
        $withAccount = $request->boolean('with_account');

        $rules = [
            'name' => [
                'required',
                'string',
                'max:120',
                Rule::unique('fpk_members', 'name')->where(fn ($q) => $q->where('generation', (int) $request->input('generation'))),
            ],
            'generation' => ['required', 'integer', 'min:1', 'max:20'],
            'position' => ['nullable', 'string', 'max:80'],
            'division' => ['nullable', 'string', 'max:80'],
            'is_active' => ['nullable', 'boolean'],
        ];

        if ($withAccount) {
            $rules = array_merge($rules, [
                'npm' => ['required', 'string', 'max:20', 'unique:users,npm'],
                'email' => ['required', 'string', 'max:100', 'unique:users,email'],
                'role' => ['required', Rule::in(User::ROLES)],
                'prodi' => ['nullable', 'string', Rule::in(config('mentoring.prodi_list'))],
                'phone' => ['nullable', 'string', 'max:25'],
                'password' => ['required', 'string', 'min:6'],
            ]);
        }

        $data = $request->validate($rules);

        $member = DB::transaction(function () use ($data, $withAccount): FpkMember {
            $userId = null;

            if ($withAccount) {
                $user = User::create([
                    'npm' => $data['npm'],
                    'name' => $data['name'],
                    'email' => $data['email'],
                    'role' => $data['role'],
                    'prodi' => $data['prodi'] ?? null,
                    'phone' => $data['phone'] ?? null,
                    'password' => Hash::make($data['password']),
                ]);
                $userId = $user->id;
            }

            $baseSlug = FpkMember::makeSlug((int) $data['generation'], $data['name']);
            $slug = $baseSlug;
            $suffix = 2;
            while (FpkMember::where('slug', $slug)->exists()) {
                $slug = $baseSlug.'-'.$suffix++;
            }

            return FpkMember::create([
                'slug' => $slug,
                'name' => $data['name'],
                'generation' => (int) $data['generation'],
                'position' => $data['position'] ?? null,
                'division' => $data['division'] ?? null,
                'is_active' => array_key_exists('is_active', $data) ? (bool) $data['is_active'] : true,
                'user_id' => $userId,
            ]);
        });

        if ($request->expectsJson()) {
            return response()->json(['data' => $member->load('user')], 201);
        }

        return back()->with('success', "Pengurus {$member->name} berhasil ditambahkan.");
    }

    public function update(Request $request, FpkMember $fpkMember)
    {
        $generation = (int) $request->input('generation', $fpkMember->generation);

        $data = $request->validate([
            'name' => [
                'sometimes',
                'required',
                'string',
                'max:120',
                Rule::unique('fpk_members', 'name')
                    ->where(fn ($q) => $q->where('generation', $generation))
                    ->ignore($fpkMember->id),
            ],
            'generation' => ['sometimes', 'required', 'integer', 'min:1', 'max:20'],
            'position' => ['nullable', 'string', 'max:80'],
            'division' => ['nullable', 'string', 'max:80'],
            'is_active' => ['sometimes', 'boolean'],
            'user_id' => ['nullable', 'exists:users,id', Rule::unique('fpk_members', 'user_id')->ignore($fpkMember->id)],
        ]);

        $payload = [
            'name' => $data['name'] ?? $fpkMember->name,
            'generation' => $data['generation'] ?? $fpkMember->generation,
            'position' => $data['position'] ?? null,
            'division' => $data['division'] ?? null,
            'is_active' => array_key_exists('is_active', $data) ? (bool) $data['is_active'] : $fpkMember->is_active,
        ];

        if (array_key_exists('user_id', $data)) {
            $payload['user_id'] = $data['user_id'];
        }

        $fpkMember->update($payload);

        if ($request->expectsJson()) {
            return response()->json(['data' => $fpkMember->fresh('user')]);
        }

        return back()->with('success', "Data pengurus {$fpkMember->name} diperbarui.");
    }

    public function toggle(Request $request, FpkMember $fpkMember)
    {
        $fpkMember->update(['is_active' => ! $fpkMember->is_active]);
        $statusLabel = $fpkMember->is_active ? 'Aktif' : 'Nonaktif';

        if ($request->expectsJson()) {
            return response()->json([
                'message' => "Status {$fpkMember->name} diubah menjadi {$statusLabel}.",
                'data' => $fpkMember->fresh(),
            ]);
        }

        return back()->with('success', "Status {$fpkMember->name} diubah menjadi {$statusLabel}.");
    }

    public function destroy(Request $request, FpkMember $fpkMember)
    {
        if ($fpkMember->cashDuesPayments()->exists()) {
            $msg = 'Pengurus memiliki riwayat pembayaran kas. Nonaktifkan statusnya untuk menjaga jejak audit keuangan.';

            return $request->expectsJson()
                ? response()->json(['message' => $msg], 422)
                : back()->with('error', $msg);
        }

        $name = $fpkMember->name;
        $fpkMember->delete();

        if ($request->expectsJson()) {
            return response()->json(['message' => "Data pengurus {$name} dihapus."]);
        }

        return back()->with('success', "Data pengurus {$name} dihapus.");
    }

    public function upsertAccount(Request $request, FpkMember $fpkMember)
    {
        if ($request->filled('link_user_id')) {
            $linked = $request->validate([
                'link_user_id' => ['required', 'exists:users,id', Rule::unique('fpk_members', 'user_id')->ignore($fpkMember->id)],
            ]);

            $fpkMember->update(['user_id' => $linked['link_user_id']]);

            return $request->expectsJson()
                ? response()->json(['data' => $fpkMember->fresh('user')])
                : back()->with('success', "Akun login ditautkan ke {$fpkMember->name}.");
        }

        $existingUser = $fpkMember->user;

        $data = $request->validate([
            'npm' => ['required', 'string', 'max:20', Rule::unique('users', 'npm')->ignore($existingUser?->id)],
            'name' => ['nullable', 'string', 'max:100'],
            'email' => ['required', 'string', 'max:100', Rule::unique('users', 'email')->ignore($existingUser?->id)],
            'role' => ['required', Rule::in(User::ROLES)],
            'prodi' => ['nullable', 'string', Rule::in(config('mentoring.prodi_list'))],
            'phone' => ['nullable', 'string', 'max:25'],
            'password' => [$existingUser ? 'nullable' : 'required', 'string', 'min:6'],
        ]);

        if ($existingUser) {
            if ($error = $this->guardSuperadminRoleChange($existingUser, $data['role'])) {
                return $request->expectsJson()
                    ? response()->json(['message' => $error], 422)
                    : back()->with('error', $error);
            }

            $payload = [
                'npm' => $data['npm'],
                'name' => ! empty($data['name']) ? $data['name'] : $existingUser->name,
                'email' => $data['email'],
                'role' => $data['role'],
                'prodi' => $data['prodi'] ?? null,
                'phone' => $data['phone'] ?? null,
            ];

            if (! empty($data['password'])) {
                $payload['password'] = Hash::make($data['password']);
            }

            $existingUser->update($payload);
            $msg = "Akun login & role {$fpkMember->name} diperbarui.";
        } else {
            $user = User::create([
                'npm' => $data['npm'],
                'name' => ! empty($data['name']) ? $data['name'] : $fpkMember->name,
                'email' => $data['email'],
                'role' => $data['role'],
                'prodi' => $data['prodi'] ?? null,
                'phone' => $data['phone'] ?? null,
                'password' => Hash::make($data['password']),
            ]);

            $fpkMember->update(['user_id' => $user->id]);
            $msg = "Akun login {$fpkMember->name} ({$user->roleLabel()}) berhasil dibuat.";
        }

        if ($request->expectsJson()) {
            return response()->json(['message' => $msg, 'data' => $fpkMember->fresh('user')]);
        }

        return back()->with('success', $msg);
    }

    public function destroyAccount(Request $request, FpkMember $fpkMember)
    {
        $user = $fpkMember->user;

        if (! $user) {
            return $request->expectsJson()
                ? response()->json(['message' => 'Pengurus ini belum memiliki akun login.'], 422)
                : back()->with('error', 'Pengurus ini belum memiliki akun login.');
        }

        if ($error = $this->guardUserDeletion($user)) {
            return $request->expectsJson()
                ? response()->json(['message' => $error], 422)
                : back()->with('error', $error);
        }

        $fpkMember->update(['user_id' => null]);

        if ($this->userHasFinanceAuditTrail($user)) {
            $msg = "Tautan akun {$user->name} diputus. Akun dipertahankan karena tercatat pada audit keuangan.";

            return $request->expectsJson()
                ? response()->json(['message' => $msg])
                : back()->with('success', $msg);
        }

        $user->attendances()->delete();
        $user->delete();

        $msg = "Akun login {$fpkMember->name} dihapus.";

        return $request->expectsJson()
            ? response()->json(['message' => $msg])
            : back()->with('success', $msg);
    }

    public function storeUser(Request $request)
    {
        $data = $request->validate([
            'npm' => ['required', 'string', 'max:20', 'unique:users,npm'],
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'string', 'max:100', 'unique:users,email'],
            'role' => ['required', Rule::in(User::ROLES)],
            'prodi' => ['nullable', 'string', Rule::in(config('mentoring.prodi_list'))],
            'phone' => ['nullable', 'string', 'max:25'],
            'password' => ['required', 'string', 'min:6'],
        ]);

        $user = User::create([
            'npm' => $data['npm'],
            'name' => $data['name'],
            'email' => $data['email'],
            'role' => $data['role'],
            'prodi' => $data['prodi'] ?? null,
            'phone' => $data['phone'] ?? null,
            'password' => Hash::make($data['password']),
        ]);

        $latestMember = FpkMember::whereNull('user_id')
            ->where('name', $user->name)
            ->orderByDesc('generation')
            ->first();

        if ($latestMember) {
            $latestMember->update(['user_id' => $user->id]);
        }

        return $request->expectsJson()
            ? response()->json(['data' => $user], 201)
            : back()->with('success', "Akun {$user->name} ({$user->roleLabel()}) berhasil dibuat.");
    }

    public function updateUser(Request $request, User $user)
    {
        $data = $request->validate([
            'npm' => ['required', 'string', 'max:20', Rule::unique('users', 'npm')->ignore($user->id)],
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'string', 'max:100', Rule::unique('users', 'email')->ignore($user->id)],
            'role' => ['required', Rule::in(User::ROLES)],
            'prodi' => ['nullable', 'string', Rule::in(config('mentoring.prodi_list'))],
            'phone' => ['nullable', 'string', 'max:25'],
            'password' => ['nullable', 'string', 'min:6'],
        ]);

        if ($error = $this->guardSuperadminRoleChange($user, $data['role'])) {
            return $request->expectsJson()
                ? response()->json(['message' => $error], 422)
                : back()->with('error', $error);
        }

        $payload = [
            'npm' => $data['npm'],
            'name' => $data['name'],
            'email' => $data['email'],
            'role' => $data['role'],
            'prodi' => $data['prodi'] ?? null,
            'phone' => $data['phone'] ?? null,
        ];

        if (! empty($data['password'])) {
            $payload['password'] = Hash::make($data['password']);
        }

        $user->update($payload);

        return $request->expectsJson()
            ? response()->json(['data' => $user->fresh()])
            : back()->with('success', "Akun & role {$user->name} diperbarui.");
    }

    public function destroyUser(Request $request, User $user)
    {
        if ($error = $this->guardUserDeletion($user)) {
            return $request->expectsJson()
                ? response()->json(['message' => $error], 422)
                : back()->with('error', $error);
        }

        if ($this->userHasFinanceAuditTrail($user)) {
            $msg = 'Akun tidak dapat dihapus karena tercatat sebagai pencatat audit keuangan.';

            return $request->expectsJson()
                ? response()->json(['message' => $msg], 422)
                : back()->with('error', $msg);
        }

        $user->attendances()->delete();
        $user->delete();

        return $request->expectsJson()
            ? response()->json(['message' => "Akun {$user->name} dihapus."])
            : back()->with('success', "Akun {$user->name} dihapus.");
    }

    private function guardSuperadminRoleChange(User $user, string $newRole): ?string
    {
        if ($user->id === Auth::id() && $newRole !== 'superadmin') {
            return 'Tidak dapat menurunkan role akun sendiri.';
        }

        if ($user->isSuperAdmin() && $newRole !== 'superadmin' && User::where('role', 'superadmin')->count() <= 1) {
            return 'Minimal harus ada satu akun Superadmin aktif.';
        }

        return null;
    }

    private function guardUserDeletion(User $user): ?string
    {
        if ($user->id === Auth::id()) {
            return 'Tidak dapat menghapus akun sendiri.';
        }

        if ($user->isSuperAdmin() && User::where('role', 'superadmin')->count() <= 1) {
            return 'Minimal harus ada satu akun Superadmin aktif.';
        }

        return null;
    }

    private function userHasFinanceAuditTrail(User $user): bool
    {
        return $user->financeEntries()->exists()
            || CashDuesPeriod::where('created_by', $user->id)->exists()
            || CashDuesPayment::where('recorded_by', $user->id)->exists();
    }
}
