<?php

namespace App\Models;

use App\Enums\TrustTransactionType;
use Database\Factories\TrustHolderFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name', 'phone', 'note'])]
class TrustHolder extends Model
{
    /** @use HasFactory<TrustHolderFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'balance' => 'decimal:2',
        ];
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(TrustTransaction::class);
    }

    public function scopeSearch(Builder $query, ?string $search): void
    {
        if ($search !== null && $search !== '') {
            $query->where('name', 'like', '%'.$search.'%');
        }
    }

    public function recalculateBalance(): float
    {
        $balance = $this->transactions()
            ->selectRaw(
                'COALESCE(SUM(CASE WHEN type = ? THEN amount ELSE -amount END), 0) as balance',
                [TrustTransactionType::Deposit->value],
            )
            ->value('balance');

        return round((float) $balance, 2);
    }
}
