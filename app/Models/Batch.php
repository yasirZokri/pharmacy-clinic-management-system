<?php

namespace App\Models;

use App\Enums\StockMovementType;
use Database\Factories\BatchFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['product_id', 'expiry_date', 'quantity_received', 'quantity_remaining', 'received_at'])]
class Batch extends Model
{
    /** @use HasFactory<BatchFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'expiry_date' => 'date',
            'quantity_received' => 'integer',
            'quantity_remaining' => 'integer',
            'received_at' => 'date',
        ];
    }

    public function scopeActive(Builder $query): void
    {
        $query->where('quantity_remaining', '>', 0)
            ->where('expiry_date', '>=', today()->toDateString());
    }

    public function scopeExpired(Builder $query): void
    {
        $query->where('quantity_remaining', '>', 0)
            ->where('expiry_date', '<', today()->toDateString());
    }

    public function scopeNearExpiry(Builder $query): void
    {
        $query->where('quantity_remaining', '>', 0)
            ->whereBetween('expiry_date', [
                today()->toDateString(),
                today()->addDays((int) config('pharmacy.near_expiry_days'))->toDateString(),
            ]);
    }

    public function stockStatus(): string
    {
        if ($this->quantity_remaining <= 0) {
            return 'empty';
        }

        if ($this->expiry_date->lt(today())) {
            return 'expired';
        }

        if ($this->expiry_date->lte(today()->addDays((int) config('pharmacy.near_expiry_days')))) {
            return 'near_expiry';
        }

        return 'ok';
    }

    public function isUnused(): bool
    {
        if ($this->quantity_remaining !== $this->quantity_received || $this->saleItems()->exists()) {
            return false;
        }

        $movements = $this->stockMovements();

        return $movements->count() === 1
            && $movements->where('type', StockMovementType::Received)->exists();
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function saleItems(): HasMany
    {
        return $this->hasMany(SaleItem::class);
    }

    public function stockMovements(): HasMany
    {
        return $this->hasMany(StockMovement::class);
    }
}
