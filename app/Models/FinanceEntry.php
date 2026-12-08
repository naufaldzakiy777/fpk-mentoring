<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use LogicException;

class FinanceEntry extends Model
{
    use HasFactory;

    public const TYPES = ['income', 'expense', 'reversal'];

    public const RECEIPT_DISK = 'local';

    protected $fillable = [
        'code',
        'type',
        'category_id',
        'amount',
        'entry_date',
        'description',
        'receipt_path',
        'reverses_entry_id',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'integer',
            'entry_date' => 'date:Y-m-d',
        ];
    }

    protected static function booted(): void
    {
        static::updating(function (): void {
            throw new LogicException('Finance ledger entries are append-only and immutable.');
        });

        static::deleting(function (): void {
            throw new LogicException('Finance ledger entries cannot be deleted; use atomic reversal.');
        });
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(FinanceCategory::class, 'category_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function reversesEntry(): BelongsTo
    {
        return $this->belongsTo(self::class, 'reverses_entry_id');
    }

    public function reversedByEntry(): HasOne
    {
        return $this->hasOne(self::class, 'reverses_entry_id');
    }

    public function cashDuesPayment(): HasOne
    {
        return $this->hasOne(CashDuesPayment::class, 'finance_entry_id');
    }

    public function isReversed(): bool
    {
        if ($this->relationLoaded('reversedByEntry')) {
            return $this->reversedByEntry !== null;
        }

        return $this->reversedByEntry()->exists();
    }

    public function signedAmount(): int
    {
        if ($this->type === 'income') {
            return (int) $this->amount;
        }

        if ($this->type === 'expense') {
            return -(int) $this->amount;
        }

        $originalType = $this->relationLoaded('reversesEntry')
            ? $this->reversesEntry?->type
            : $this->reversesEntry()->value('type');

        return $originalType === 'expense' ? (int) $this->amount : -(int) $this->amount;
    }

    public function receiptUrl(): ?string
    {
        return $this->receipt_path ? route('finance.entries.receipt', $this) : null;
    }
}
