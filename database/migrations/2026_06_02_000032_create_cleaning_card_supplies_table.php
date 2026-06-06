<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Supplies consumed during the procedure, linked to the inventory movement.
     */
    public function up(): void
    {
        Schema::create('cleaning_card_supplies', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->foreignId('cleaning_card_id')->constrained('cleaning_cards')->cascadeOnDelete();
            $table->foreignId('product_id')->constrained('inventory_products')->cascadeOnDelete();
            $table->foreignId('batch_id')->nullable()->constrained('inventory_batches')->nullOnDelete();
            $table->decimal('quantity_used', 14, 3)->default(1);
            $table->foreignId('inventory_movement_id')->nullable()->constrained('inventory_movements')->nullOnDelete();
            $table->string('notes')->nullable();
            $table->timestamps();

            $table->index('cleaning_card_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cleaning_card_supplies');
    }
};
