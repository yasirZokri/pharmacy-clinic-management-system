<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table): void {
            $table->unsignedInteger('units_per_strip')->nullable()->after('units_per_pack');
            $table->decimal('strip_price', 12, 2)->nullable()->after('pack_price');
        });

        DB::table('products')
            ->whereNull('pack_price')
            ->whereNotNull('unit_price')
            ->where('units_per_pack', '>', 0)
            ->update(['pack_price' => DB::raw('round(unit_price * units_per_pack, 2)')]);

        Schema::table('sale_items', function (Blueprint $table): void {
            $table->string('unit_type', 16)->nullable()->after('batch_id');
        });

        DB::table('sale_items')->whereNull('unit_type')->update(['unit_type' => 'unit']);
    }

    public function down(): void
    {
        Schema::table('sale_items', function (Blueprint $table): void {
            $table->dropColumn('unit_type');
        });

        Schema::table('products', function (Blueprint $table): void {
            $table->dropColumn(['units_per_strip', 'strip_price']);
        });
    }
};
