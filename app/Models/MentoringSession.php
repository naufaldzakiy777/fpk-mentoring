<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MentoringSession extends Model
{
    use HasFactory;

    protected $fillable = [
        'meeting_number', 'title', 'summary', 'documentation_photo',
        'qr_secret', 'pin_code', 'late_after_minutes', 'status',
        'opened_at', 'closed_at', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'opened_at' => 'datetime',
            'closed_at' => 'datetime',
        ];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function attendances(): HasMany
    {
        return $this->hasMany(Attendance::class, 'session_id');
    }

    public function isOpen(): bool
    {
        return $this->status === 'open';
    }

    public function rotateToken(): string
    {
        $token = hash_hmac('sha256', $this->id.'|'.now()->timestamp.'|'.random_int(1, 999999), $this->qr_secret);
        $this->update(['qr_secret' => $token]);

        return $token;
    }

    public function freshToken(): string
    {
        return hash_hmac('sha256', $this->id.'|'.floor(now()->timestamp / config('mentoring.qr_ttl')).'|'.$this->qr_secret, config('app.key'));
    }

    public function verifyToken(string $token): bool
    {
        $current = $this->freshToken();
        $prev = hash_hmac('sha256', $this->id.'|'.(floor(now()->timestamp / config('mentoring.qr_ttl')) - 1).'|'.$this->qr_secret, config('app.key'));

        return hash_equals($current, $token) || hash_equals($prev, $token);
    }

    public static function generatePin(): string
    {
        return str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
    }

    public static function generateSecret(): string
    {
        return bin2hex(random_bytes(16));
    }
}
