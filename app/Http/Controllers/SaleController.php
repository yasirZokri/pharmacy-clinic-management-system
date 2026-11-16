<?php

namespace App\Http\Controllers;

use App\Actions\DispenseSale;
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

            $quantity = (int) $item['quantity'];
            $units = $item['mode'] === 'pack' ? $quantity * $product->units_per_pack : $quantity;
            $unitPrice = $this->unitPrice($product);

            if ($unitPrice === null) {
                return "{$product->name} has no price set and cannot be sold.";
            }

            $actionItems[] = ['product_id' => $product->id, 'quantity' => $units];
            $total = round($total + $units * $unitPrice, 2);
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
            fn (array $line) => $line['quantity'] * ($line['mode'] === 'pack' ? $line['pack_price'] : $line['unit_price']),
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
