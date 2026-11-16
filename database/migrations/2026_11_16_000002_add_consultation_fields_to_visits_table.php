<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('visits', function (Blueprint $table) {
            $table->decimal('consultation_fee', 12, 2)->nullable()->after('prescription_text');
            $table->decimal('consultation_paid', 12, 2)->nullable()->after('consultation_fee');
        });
    }

    public function down(): void
    {
        Schema::table('visits', function (Blueprint $table) {
            $table->dropColumn(['consultation_fee', 'consultation_paid']);
        });
    }
};
