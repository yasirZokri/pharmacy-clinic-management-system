<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('visits')
            ->where('status', 'finished')
            ->where('consultation_paid', '>', 0)
            ->whereNull('consultation_paid_at')
            ->update(['consultation_paid_at' => DB::raw('visit_date')]);
    }

    public function down(): void
    {
        //
    }
};
