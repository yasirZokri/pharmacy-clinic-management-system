<?php

namespace App\Models;

use App\Enums\UnitType;
use Database\Factories\ProductFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['name', 'units_per_pack', 'units_per_strip', 'pack_price', 'strip_price', 'unit_price', 'reorder_level', 'is_active'])]
class Product extends Model
{
    /** @use HasFactory<ProductFactory> */
    use HasFactory, SoftDeletes;

    protected function casts(): array
    {
        return [
            'units_per_pack' => 'integer',
            'units_per_strip' => 'integer',
            'pack_price' => 'decimal:2',
            'strip_price' => 'decimal:2',
            'unit_price' => 'decimal:2',
            'reorder_level' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function batches(): HasMany
    {
        return $this->hasMany(Batch::class);
    }

    public function scopeSearch(Builder $query, ?string $search): void
    {
        $query->when($search, fn (Builder $query, string $search) => $query->where('name', 'like', "%{$search}%"));
    }

    public function scopeSearchByName(Builder $query, ?string $search): void
    {
        $term = trim((string) $search);

        if ($term === '') {
            return;
        }

        $escaped = addcslashes($term, '\\%_');

        $query->where('name', 'like', "%{$escaped}%")
            ->orderByRaw('case when name like ? then 0 else 1 end', ["{$escaped}%"])
            ->orderBy('name');
    }

    public function scopeWithStock(Builder $query): void
    {
        $query->withSum([
            'batches as current_stock' => fn (Builder $query) => $query->where('expiry_date', '>=', today()->toDateString()),
        ], 'quantity_remaining');
    }

    public function scopeWithNearestExpiry(Builder $query): void
    {
        $query->withMin([
            'batches as nearest_expiry' => fn (Builder $query) => $query->where('quantity_remaining', '>', 0)
                ->where('expiry_date', '>=', today()->toDateString()),
        ], 'expiry_date');
    }

    public function scopeWithExpiredStock(Builder $query): void
    {
        $query->withExists(['batches as has_expired_stock' => fn (Builder $query) => $query->expired()]);
    }

    public function scopeLowStock(Builder $query): void
    {
        $query->where('is_active', true)
            ->whereRaw(
                '(select coalesce(sum(batches.quantity_remaining), 0) from batches where batches.product_id = products.id and batches.expiry_date >= ?) <= products.reorder_level',
                [today()->toDateString()],
            );
    }

    public function scopeNearExpiry(Builder $query): void
    {
        $query->whereHas('batches', fn (Builder $query) => $query->nearExpiry());
    }

    public function scopeHasExpiredStock(Builder $query): void
    {
        $query->whereHas('batches', fn (Builder $query) => $query->expired());
    }

    public function isLowStockNow(): bool
    {
        return $this->is_active && $this->currentStock() <= $this->reorder_level;
    }

    public function currentStock(): int
    {
        return (int) ($this->current_stock ?? 0);
    }

    public function priceFor(UnitType $type): ?float
    {
        $price = match ($type) {
            UnitType::Unit => $this->unit_price,
            UnitType::Strip => $this->strip_price,
            UnitType::Pack => $this->pack_price,
        };

        if ($price === null || ($type === UnitType::Strip && $this->units_per_strip === null)) {
            return null;
        }

        return round((float) $price, 2);
    }

    public function unitsIn(UnitType $type): int
    {
        return match ($type) {
            UnitType::Unit => 1,
            UnitType::Strip => (int) $this->units_per_strip,
            UnitType::Pack => (int) $this->units_per_pack,
        };
    }

    /**
     * @return array<int, string>
     */
    public function sellableUnitTypes(): array
    {
        return collect(UnitType::cases())
            ->filter(fn (UnitType $type): bool => $this->priceFor($type) !== null && $this->unitsIn($type) > 0)
            ->map(fn (UnitType $type): string => $type->value)
            ->values()
            ->all();
    }

    public function isOutOfStock(): bool
    {
        return $this->currentStock() === 0;
    }

    public function isLowStock(): bool
    {
        return $this->currentStock() <= $this->reorder_level;
    }

    public function hasNearExpiry(): bool
    {
        return $this->nearest_expiry !== null
            && $this->nearest_expiry <= today()->addDays((int) config('pharmacy.near_expiry_days'))->toDateString();
    }

    public function hasExpiredStock(): bool
    {
        return (bool) ($this->has_expired_stock ?? false);
    }

    public function statusBadges(): array
    {
        $badges = [];

        if (! $this->is_active) {
            $badges[] = ['label' => 'Inactive', 'color' => 'gray'];
        }

        if ($this->hasExpiredStock()) {
            $badges[] = ['label' => 'Expired', 'color' => 'red'];
        }

        if ($this->hasNearExpiry()) {
            $badges[] = ['label' => 'Near expiry', 'color' => 'amber'];
        }

        if ($this->isOutOfStock()) {
            $badges[] = ['label' => 'Out of stock', 'color' => 'red'];
        } elseif ($this->isLowStock()) {
            $badges[] = ['label' => 'Low stock', 'color' => 'amber'];
        }

        if ($badges === []) {
            $badges[] = ['label' => 'OK', 'color' => 'green'];
        }

        return $badges;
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
