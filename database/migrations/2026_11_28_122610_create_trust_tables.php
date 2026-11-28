<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('trust_holders', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('phone')->nullable();
            $table->text('note')->nullable();
            $table->timestamps();
        });

        Schema::create('trust_transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('trust_holder_id')->constrained()->restrictOnDelete();
            $table->string('type');
            $table->decimal('amount', 12, 2);
            $table->date('transacted_at');
            $table->text('note')->nullable();
            $table->timestamps();

            $table->index(['trust_holder_id', 'transacted_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('trust_transactions');
        Schema::dropIfExists('trust_holders');
    }
};
