<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CashDuesPayment extends Model
{
    use HasFactory;

    public const STATUSES = ['paid', 'reversed'];

    protected $fillable = [
        'period_id',
        'fpk_member_id',
        'status',
        'amount',
        'finance_entry_id',
        'reversal_entry_id',
        'paid_at',
        'recorded_by',
        'reversed_at',
        'reversed_by',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'integer',
            'paid_at' => 'datetime',
            'reversed_at' => 'datetime',
        ];
    }

    public function period(): BelongsTo
    {
        return $this->belongsTo(CashDuesPeriod::class, 'period_id');
    }

    public function fpkMember(): BelongsTo
    {
        return $this->belongsTo(FpkMember::class, 'fpk_member_id');
    }

    public function financeEntry(): BelongsTo
    {
        return $this->belongsTo(FinanceEntry::class, 'finance_entry_id');
    }

    public function reversalEntry(): BelongsTo
    {
        return $this->belongsTo(FinanceEntry::class, 'reversal_entry_id');
    }

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }

    public function reverser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reversed_by');
    }

    public function isPaid(): bool
    {
        return $this->status === 'paid';
    }
}
