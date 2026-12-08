<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CashDuesPeriod extends Model
{
    use HasFactory;

    public const DEFAULT_AMOUNT = 3000;

    public const STATUSES = ['open', 'closed'];

    protected $fillable = [
        'name',
        'period_date',
        'due_date',
        'amount',
        'status',
        'notes',
        'created_by',
        'closed_at',
        'closed_by',
    ];

    protected function casts(): array
    {
        return [
            'period_date' => 'date:Y-m-d',
            'due_date' => 'date:Y-m-d',
            'amount' => 'integer',
            'closed_at' => 'datetime',
        ];
    }

    public function payments(): HasMany
    {
        return $this->hasMany(CashDuesPayment::class, 'period_id');
    }

    public function paidPayments(): HasMany
    {
        return $this->hasMany(CashDuesPayment::class, 'period_id')->where('status', 'paid');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function closer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'closed_by');
    }

    public function isOpen(): bool
    {
        return $this->status === 'open';
    }

    public function isClosed(): bool
    {
        return $this->status === 'closed';
    }
}
