<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('visits')
            ->where('status', 'in_progress')
            ->whereNull('doctor_id')
            ->update(['status' => 'waiting']);
    }

    public function down(): void
    {
        DB::table('visits')
            ->where('status', 'waiting')
            ->whereNull('doctor_id')
            ->update(['status' => 'in_progress']);
    }
};
