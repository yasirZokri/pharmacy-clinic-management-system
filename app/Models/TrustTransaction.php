<?php

namespace App\Models;

use App\Enums\TrustTransactionType;
use Database\Factories\TrustTransactionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['trust_holder_id', 'type', 'amount', 'transacted_at', 'note'])]
class TrustTransaction extends Model
{
    /** @use HasFactory<TrustTransactionFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'type' => TrustTransactionType::class,
            'amount' => 'decimal:2',
            'transacted_at' => 'date',
        ];
    }

    public function holder(): BelongsTo
    {
        return $this->belongsTo(TrustHolder::class, 'trust_holder_id');
    }

    public static function totalHeld(): float
    {
        $total = static::query()
            ->selectRaw(
                'COALESCE(SUM(CASE WHEN type = ? THEN amount ELSE -amount END), 0) as balance',
                [TrustTransactionType::Deposit->value],
            )
            ->value('balance');

        return round((float) $total, 2);
    }
}
