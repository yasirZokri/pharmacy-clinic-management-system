<?php

namespace App\Http\Controllers;

use App\Actions\DeleteMistakenBatch;
use App\Actions\DiscardStock;
use App\Actions\ReceiveStock;
use App\Actions\WriteOffStock;
use App\Exceptions\InvalidStockQuantityException;
use App\Http\Requests\DiscardStockRequest;
use App\Http\Requests\ReceiveBatchRequest;
use App\Http\Requests\WriteOffRequest;
use App\Models\Batch;
use App\Models\Product;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use InvalidArgumentException;

class BatchController extends Controller
{
    public function index(Request $request, Product $product): View
    {
        $product->loadSum([
            'batches as current_stock' => fn ($query) => $query->where('expiry_date', '>=', today()->toDateString()),
        ], 'quantity_remaining');

        $showEmpty = $request->boolean('show_empty');

        $batches = $product->batches()
            ->when(! $showEmpty, fn ($query) => $query->where('quantity_remaining', '>', 0))
            ->orderBy('expiry_date')
            ->orderBy('id')
            ->get();

        return view('products.batches.index', [
            'product' => $product,
            'batches' => $batches,
            'showEmpty' => $showEmpty,
        ]);
    }

    public function store(ReceiveBatchRequest $request, Product $product): RedirectResponse
    {
        try {
            (new ReceiveStock)->execute(
                $product->id,
                $request->integer('packs'),
                $request->string('expiry_month').'-01',
                $request->string('received_at')->toString(),
                $request->user()->id,
            );
        } catch (InvalidStockQuantityException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return back()->with('status', 'Stock received.');
    }

    public function discardStock(
        DiscardStockRequest $request,
        Product $product,
        DiscardStock $discardStock,
    ): RedirectResponse {
        $quantity = $discardStock->forProduct(
            $product,
            $request->movementType(),
            $request->user()->id,
            $request->movementNote(),
        );

        if ($quantity === 0) {
            return back()->with('info', 'There is no stock to discard for this product.');
        }

        return back()->with('status', "Discarded {$quantity} units from {$product->name}.");
    }

    public function destroy(Batch $batch, DeleteMistakenBatch $deleteMistakenBatch): RedirectResponse
    {
        try {
            $deleteMistakenBatch->execute($batch);
        } catch (InvalidArgumentException) {
            return back()->with('error', 'This batch has history. Use Write-off instead.');
        }

        return back()->with('status', 'Mistaken batch deleted.');
    }

    public function writeOff(WriteOffRequest $request, Batch $batch): RedirectResponse
    {
        $quantity = $request->integer('quantity');
        $empty = false;

        try {
            if ($request->boolean('all')) {
                DB::transaction(function () use ($batch, &$quantity, &$empty, $request): void {
                    $quantity = Batch::query()->lockForUpdate()->findOrFail($batch->id)->quantity_remaining;
                    $empty = $quantity <= 0;

                    if ($empty) {
                        return;
                    }

                    $this->writeOffBatch($request, $batch, $quantity);
                });

                if ($empty) {
                    return back()->with('info', 'This batch is already empty.');
                }
            } else {
                $this->writeOffBatch($request, $batch, $quantity);
            }
        } catch (InvalidStockQuantityException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return back()->with('status', 'Stock written off.');
    }

    private function writeOffBatch(WriteOffRequest $request, Batch $batch, int $quantity): void
    {
        (new WriteOffStock)->execute(
            $batch->id,
            $quantity,
            $request->movementType(),
            $request->user()->id,
            $request->movementNote(),
        );
    }
}
