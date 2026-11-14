<?php

namespace App\Http\Controllers;

use App\Actions\DispenseSale;
use App\Exceptions\InsufficientStockException;
use App\Exceptions\InvalidPaymentException;
use App\Exceptions\InvalidStockQuantityException;
use App\Exceptions\MissingProductPriceException;
use App\Http\Requests\StoreSaleRequest;
use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SaleController extends Controller
{
    public function create(): View
    {
        return view('sales.create', [
            'initialCart' => $this->initialCart(),
        ]);
    }

    public function search(Request $request): JsonResponse
    {
        $search = trim($request->string('search')->toString());

        if (mb_strlen($search) < 2) {
            return response()->json(['products' => []]);
        }

        $products = Product::query()
            ->where('is_active', true)
            ->search($search)
            ->withStock()
            ->withExpiredStock()
            ->orderBy('name')
            ->limit(20)
            ->get();

        return response()->json([
            'products' => $products->map(fn (Product $product) => $this->productData($product))->values(),
        ]);
    }

    public function store(StoreSaleRequest $request, DispenseSale $dispenseSale): RedirectResponse
    {
        $items = $request->validated('items');
        $products = Product::query()
            ->whereIn('id', collect($items)->pluck('product_id'))
            ->get()
            ->keyBy('id');

        $actionItems = [];
        $total = 0.0;

        foreach ($items as $item) {
            $product = $products->get($item['product_id']);
            $quantity = (int) $item['quantity'];
            $units = $item['mode'] === 'pack' ? $quantity * $product->units_per_pack : $quantity;
            $unitPrice = $this->unitPrice($product);

            if ($unitPrice === null) {
                return back()->withInput()->with('error', "{$product->name} has no price set and cannot be sold.");
            }

            $actionItems[] = ['product_id' => $product->id, 'quantity' => $units];
            $total = round($total + $units * $unitPrice, 2);
        }

        if ($actionItems === []) {
            return back()->withInput()->with('error', 'None of the selected products can be sold.');
        }

        try {
            $sale = $dispenseSale->execute(
                $request->user()->id,
                null,
                null,
                $actionItems,
                $total,
            );
        } catch (InsufficientStockException|InvalidPaymentException|InvalidStockQuantityException|MissingProductPriceException $exception) {
            return back()->withInput()->with('error', $exception->getMessage());
        }

        return redirect()->route('sales.create')->with(
            'status',
            'Sale completed. Total: '.config('pharmacy.currency.symbol').number_format((float) $sale->total_amount, 2).'.',
        );
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function initialCart(): array
    {
        $items = old('items');

        if (! is_array($items)) {
            return [];
        }

        $products = Product::query()
            ->where('is_active', true)
            ->whereIn('id', collect($items)->pluck('product_id')->filter()->unique()->all())
            ->withStock()
            ->withExpiredStock()
            ->get()
            ->keyBy('id');

        return collect($items)
            ->map(function (array $item) use ($products) {
                $product = $products->get($item['product_id'] ?? null);

                if ($product === null) {
                    return null;
                }

                $mode = in_array($item['mode'] ?? null, ['unit', 'pack'], true) ? $item['mode'] : 'unit';
                $data = $this->productData($product);
                $max = $mode === 'pack'
                    ? intdiv($data['stock'], $data['units_per_pack'])
                    : $data['stock'];

                if (! $data['available'] || $max < 1) {
                    return null;
                }

                return [
                    ...$data,
                    'mode' => $mode,
                    'quantity' => max(1, min((int) ($item['quantity'] ?? 1), $max)),
                ];
            })
            ->filter()
            ->values()
            ->all();
    }

    /**
     * @return array<string, mixed>
     */
    private function productData(Product $product): array
    {
        $stock = $product->currentStock();
        $unitPrice = $this->unitPrice($product);
        $packPrice = $unitPrice !== null ? round($unitPrice * $product->units_per_pack, 2) : null;

        $reason = match (true) {
            $unitPrice === null => 'No price set',
            $stock <= 0 && $product->hasExpiredStock() => 'Only expired stock',
            $stock <= 0 => 'Out of stock',
            default => null,
        };

        return [
            'id' => $product->id,
            'name' => $product->name,
            'stock' => $stock,
            'units_per_pack' => $product->units_per_pack,
            'unit_price' => $unitPrice,
            'pack_price' => $packPrice,
            'available' => $reason === null,
            'reason' => $reason,
        ];
    }

    private function unitPrice(Product $product): ?float
    {
        if ($product->unit_price !== null) {
            return round((float) $product->unit_price, 2);
        }

        if ($product->pack_price !== null && $product->units_per_pack > 0) {
            return round((float) $product->pack_price / $product->units_per_pack, 2);
        }

        return null;
    }
}
