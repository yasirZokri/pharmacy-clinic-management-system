<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('debts', function (Blueprint $table) {
            $table->foreignId('visit_id')->nullable()->after('sale_id')->constrained()->restrictOnDelete();
            $table->string('source')->default('sale')->after('visit_id');
        });
    }

    public function down(): void
    {
        Schema::table('debts', function (Blueprint $table) {
            $table->dropConstrainedForeignId('visit_id');
            $table->dropColumn('source');
        });
    }
};
