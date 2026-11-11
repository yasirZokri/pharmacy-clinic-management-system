<?php

namespace App\Http\Controllers;

use App\Actions\ReceiveStock;
use App\Actions\WriteOffStock;
use App\Enums\StockMovementType;
use App\Exceptions\InvalidStockQuantityException;
use App\Http\Requests\ReceiveBatchRequest;
use App\Http\Requests\WriteOffRequest;
use App\Models\Batch;
use App\Models\Product;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class BatchController extends Controller
{
    public function index(Product $product): View
    {
        $product->loadSum([
            'batches as current_stock' => fn ($query) => $query->where('expiry_date', '>=', today()->toDateString()),
        ], 'quantity_remaining');

        $batches = $product->batches()->orderBy('expiry_date')->orderBy('id')->get();

        return view('products.batches.index', [
            'product' => $product,
            'batches' => $batches,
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

    public function writeOff(WriteOffRequest $request, Batch $batch): RedirectResponse
    {
        try {
            (new WriteOffStock)->execute(
                $batch->id,
                $request->integer('quantity'),
                StockMovementType::from($request->string('type')->toString()),
                $request->user()->id,
                $request->input('note'),
            );
        } catch (InvalidStockQuantityException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return back()->with('status', 'Stock written off.');
    }
}
