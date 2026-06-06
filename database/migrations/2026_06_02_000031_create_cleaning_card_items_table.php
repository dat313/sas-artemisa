<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cleaning_card_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->foreignId('cleaning_card_id')->constrained('cleaning_cards')->cascadeOnDelete();
            $table->foreignId('instrument_id')->constrained('instruments')->cascadeOnDelete();
            $table->unsignedInteger('quantity')->default(1);
            $table->string('status', 30)->default('pendiente_limpieza');
            $table->string('notes')->nullable();
            $table->timestamps();

            $table->index('cleaning_card_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cleaning_card_items');
    }
};
