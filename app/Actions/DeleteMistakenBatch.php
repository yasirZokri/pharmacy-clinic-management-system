<?php

namespace App\Actions;

use App\Models\Batch;
use App\Models\StockMovement;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class DeleteMistakenBatch
{
    public function execute(Batch $batch): void
    {
        DB::transaction(function () use ($batch): void {
            $batch = Batch::query()->lockForUpdate()->findOrFail($batch->id);

            if (! $batch->isUnused()) {
                throw new InvalidArgumentException('This batch has history. Use Write-off instead.');
            }

            StockMovement::query()->where('batch_id', $batch->id)->delete();
            $batch->delete();
        });
    }
}
