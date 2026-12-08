<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class FpkMember extends Model
{
    use HasFactory;

    protected $fillable = [
        'slug',
        'name',
        'generation',
        'position',
        'division',
        'is_active',
        'user_id',
    ];

    protected function casts(): array
    {
        return [
            'generation' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function cashDuesPayments(): HasMany
    {
        return $this->hasMany(CashDuesPayment::class, 'fpk_member_id');
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function generationLabel(): string
    {
        return 'Generasi '.$this->generation;
    }

    public static function makeSlug(int $generation, string $name): string
    {
        return 'fpk-g'.$generation.'-'.Str::slug($name);
    }
}
