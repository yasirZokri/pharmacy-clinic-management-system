<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('trust_holders', function (Blueprint $table) {
            $table->decimal('balance', 12, 2)->default(0)->after('note');
        });

        $this->backfill();
    }

    public function backfill(): void
    {
        DB::table('trust_holders')->update([
            'balance' => DB::raw(
                "COALESCE((
                    SELECT SUM(CASE WHEN trust_transactions.type = 'deposit'
                        THEN trust_transactions.amount ELSE -trust_transactions.amount END)
                    FROM trust_transactions
                    WHERE trust_transactions.trust_holder_id = trust_holders.id
                ), 0)"
            ),
        ]);
    }

    public function down(): void
    {
        Schema::table('trust_holders', function (Blueprint $table) {
            $table->dropColumn('balance');
        });
    }
};
