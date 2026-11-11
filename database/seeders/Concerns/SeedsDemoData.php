<?php

namespace Database\Seeders\Concerns;

use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

trait SeedsDemoData
{
    protected function userId(): int
    {
        return (int) User::query()->value('id');
    }

    protected function insertRows(string $table, array $rows): void
    {
        foreach (array_chunk($rows, 100) as $chunk) {
            DB::table($table)->insert($chunk);
        }
    }

    protected function clampPaymentDate(Carbon $date, Carbon $createdAt): Carbon
    {
        $latest = now()->subMinutes(30);

        if ($date->gt($latest)) {
            $date = $latest->copy();
        }

        if ($date->lt($createdAt)) {
            $date = $createdAt->copy()->addHour();
        }

        return $date;
    }
}
