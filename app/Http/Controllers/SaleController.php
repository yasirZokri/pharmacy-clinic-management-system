<?php

namespace App\Http\Controllers;

use App\Actions\DispenseSale;
use App\Enums\UnitType;
use App\Exceptions\InsufficientStockException;
use App\Exceptions\InvalidPaymentException;
use App\Exceptions\InvalidStockQuantityException;
use App\Exceptions\MissingProductPriceException;
use App\Exceptions\PatientRequiredException;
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
        $initialCart = $this->initialCart();

        return view('sales.create', [
            'initialCart' => $initialCart,
            'initialTotal' => $this->totalForCart($initialCart),
        ]);
    }

    public function search(Request $request): JsonResponse
    {
        $search = trim($request->string('search')->toString());

        if ($search === '') {
            return response()->json(['suggestions' => []]);
        }

        $products = Product::query()
            ->where('is_active', true)
            ->searchByName($search)
            ->withStock()
            ->withExpiredStock()
            ->limit(8)
            ->get();

        return response()->json([
            'suggestions' => $products->map(fn (Product $product) => $this->productData($product))->values(),
        ]);
    }

    public function quote(StoreSaleRequest $request): JsonResponse
    {
        $result = $this->recalculate($request->validated('items'));

        if (is_string($result)) {
            return response()->json(['message' => $result], 422);
        }

        return response()->json(['total' => $result['total']]);
    }

    public function store(StoreSaleRequest $request, DispenseSale $dispenseSale): RedirectResponse
    {
        $result = $this->recalculate($request->validated('items'));

        if (is_string($result)) {
            return back()->withInput()->with('error', $result);
        }

        $paymentStatus = $request->validated('payment_status') ?? 'paid';
        $paidNow = round((float) ($request->validated('paid_now') ?? 0), 2);
        $patientId = null;

        if ($paymentStatus === 'credit') {
            $patientId = (int) $request->validated('patient_id');

            if ($paidNow >= $result['total']) {
                return back()->withInput()->withErrors([
                    'paid_now' => 'Paid now must be less than the sale total when paying on credit.',
                ]);
            }
        }

        $paidAmount = $paymentStatus === 'credit' ? $paidNow : $result['total'];

        try {
            $sale = $dispenseSale->execute(
                $request->user()->id,
                $patientId,
                null,
                $result['items'],
                $paidAmount,
            );
        } catch (InsufficientStockException|InvalidPaymentException|InvalidStockQuantityException|MissingProductPriceException|PatientRequiredException $exception) {
            return back()->withInput()->with('error', $exception->getMessage());
        }

        $remaining = round((float) $sale->total_amount - (float) $sale->paid_amount, 2);
        $symbol = config('pharmacy.currency.symbol');

        $message = $remaining > 0
            ? 'Sale completed on credit. Paid now: '.$symbol.number_format((float) $sale->paid_amount, 2)
                .'. Remaining debt: '.$symbol.number_format($remaining, 2).'.'
            : 'Sale completed. Total: '.$symbol.number_format((float) $sale->total_amount, 2).'.';

        return redirect()->route('sales.create')->with('status', $message);
    }

    /**
     * @param  array<int, array<string, mixed>>  $items
     * @return array{items: array<int, array<string, mixed>>, total: float}|string
     */
    private function recalculate(array $items): array|string
    {
        $products = Product::query()
            ->whereIn('id', collect($items)->pluck('product_id'))
            ->get()
            ->keyBy('id');

        $actionItems = [];
        $total = 0.0;

        foreach ($items as $item) {
            $product = $products->get($item['product_id']);

            if ($product === null) {
                return 'One of the selected products is no longer available.';
            }

            $type = UnitType::tryFrom($item['mode'] ?? 'unit');

            if ($type === null) {
                return 'Invalid sale unit type.';
            }

            $price = $product->priceFor($type);

            if ($price === null || $product->unitsIn($type) < 1) {
                return "{$product->name} has no price set for {$type->value} sales.";
            }

            $quantity = (int) $item['quantity'];

            $actionItems[] = [
                'product_id' => $product->id,
                'unit_type' => $type->value,
                'quantity' => $quantity,
            ];
            $total = round($total + $quantity * $price, 2);
        }

        if ($actionItems === []) {
            return 'None of the selected products can be sold.';
        }

        return ['items' => $actionItems, 'total' => $total];
    }

    /**
     * @param  array<int, array<string, mixed>>  $cart
     */
    private function totalForCart(array $cart): float
    {
        return round((float) collect($cart)->sum(
            fn (array $line) => $line['quantity'] * ($line[($line['mode'] ?? 'unit').'_price'] ?? 0),
        ), 2);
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

                $type = UnitType::tryFrom($item['mode'] ?? null) ?? UnitType::Unit;
                $data = $this->productData($product);
                $max = intdiv($data['stock'], $product->unitsIn($type));

                if (! $data['available'] || $max < 1) {
                    return null;
                }

                return [
                    ...$data,
                    'mode' => $type->value,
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
        $sellableTypes = $product->sellableUnitTypes();

        $reason = match (true) {
            $sellableTypes === [] => 'No price set',
            $stock <= 0 && $product->hasExpiredStock() => 'Only expired stock',
            $stock <= 0 => 'Out of stock',
            default => null,
        };

        return [
            'id' => $product->id,
            'name' => $product->name,
            'stock' => $stock,
            'units_per_pack' => $product->units_per_pack,
            'units_per_strip' => $product->units_per_strip,
            'unit_price' => $product->priceFor(UnitType::Unit),
            'strip_price' => $product->priceFor(UnitType::Strip),
            'pack_price' => $product->priceFor(UnitType::Pack),
            'sellable_types' => $sellableTypes,
            'available' => $reason === null,
            'reason' => $reason,
        ];
    }
}
