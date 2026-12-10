<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class FinanceCategory extends Model
{
    use HasFactory;

    public const TYPES = ['income', 'expense'];

    public const KAS_MINGGUAN_CODE = 'INC-KAS-MINGGUAN';

    public const KAS_MINGGUAN_SLUG = 'kas-mingguan';

    public const SALDO_AWAL_CODE = 'INC-SALDO-AWAL';

    public const SALDO_AWAL_SLUG = 'saldo-awal';

    public const EXPENSE_KONSUMSI_CODE = 'EXP-KONSUMSI';

    public const EXPENSE_OPERASIONAL_CODE = 'EXP-OPERASIONAL';

    public const EXPENSE_SOSIAL_CODE = 'EXP-SOSIAL';

    public const EXPENSE_ATRIBUT_CODE = 'EXP-ATRIBUT';

    protected $fillable = [
        'code',
        'slug',
        'name',
        'type',
        'description',
        'is_system',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_system' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function entries(): HasMany
    {
        return $this->hasMany(FinanceEntry::class, 'category_id');
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeIncome($query)
    {
        return $query->where('type', 'income');
    }

    public function scopeExpense($query)
    {
        return $query->where('type', 'expense');
    }

    public function isOpeningBalance(): bool
    {
        return $this->code === self::SALDO_AWAL_CODE;
    }
}
