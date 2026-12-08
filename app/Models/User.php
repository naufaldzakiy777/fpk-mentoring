<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    public const ROLES = ['superadmin', 'admin', 'bendahara', 'viewer'];

    protected $fillable = [
        'npm', 'name', 'email', 'password', 'role', 'prodi', 'phone', 'photo',
    ];

    protected $hidden = [
        'password', 'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
        ];
    }

    public function isSuperAdmin(): bool
    {
        return $this->role === 'superadmin';
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function isBendahara(): bool
    {
        return $this->role === 'bendahara';
    }

    public function isViewer(): bool
    {
        return $this->role === 'viewer';
    }

    public function canManageUsers(): bool
    {
        return $this->isSuperAdmin();
    }

    public function canManageAttendance(): bool
    {
        return in_array($this->role, ['superadmin', 'admin'], true);
    }

    public function canManageFinance(): bool
    {
        return in_array($this->role, ['superadmin', 'bendahara'], true);
    }

    public function canViewFinance(): bool
    {
        return in_array($this->role, self::ROLES, true);
    }

    public function roleLabel(): string
    {
        return config("mentoring.roles.{$this->role}.label", ucfirst($this->role));
    }

    public function fpkMember(): HasOne
    {
        return $this->hasOne(FpkMember::class, 'user_id');
    }

    public function attendances(): HasMany
    {
        return $this->hasMany(Attendance::class, 'user_id');
    }

    public function financeEntries(): HasMany
    {
        return $this->hasMany(FinanceEntry::class, 'created_by');
    }

    public function dashboardRoute(): string
    {
        return $this->canManageAttendance()
            ? route('admin.dashboard')
            : route('attendance.dashboard');
    }

    public function initials(): string
    {
        $parts = preg_split('/\s+/', trim($this->name));

        return strtoupper(substr($parts[0] ?? '', 0, 1).substr(end($parts) ?: '', 0, 1));
    }

    public function photoUrl(): ?string
    {
        return $this->photo ? asset('storage/'.$this->photo) : null;
    }

    public function avatarUrl(): string
    {
        return $this->photoUrl() ?? asset('images/user-default.png');
    }

    public static function generateEmailFromNpm(string $npm): string
    {
        $base = Str::slug($npm);
        $email = "{$base}@anggota.fpk.id";
        $i = 1;

        while (static::where('email', $email)->exists()) {
            $email = "{$base}{$i}@anggota.fpk.id";
            $i++;
        }

        return $email;
    }
}
