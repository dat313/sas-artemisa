<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Immutable ledger of inventory movements. Rows are never deleted; they
     * are cancelled or reverted (a reversal creates a new linked movement).
     */
    public function up(): void
    {
        Schema::create('inventory_movements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->foreignId('branch_id')->constrained('sucursales')->cascadeOnDelete();
            $table->foreignId('product_id')->constrained('inventory_products')->cascadeOnDelete();
            $table->foreignId('batch_id')->nullable()->constrained('inventory_batches')->nullOnDelete();
            $table->foreignId('espacio_id')->nullable()->constrained('espacios')->nullOnDelete();
            // Reservations module arrives in a later phase; keep a nullable link.
            $table->unsignedBigInteger('reservation_id')->nullable();
            $table->string('movement_type', 40);
            $table->decimal('quantity', 14, 3);
            $table->decimal('unit_cost', 14, 2)->nullable();
            $table->decimal('total_cost', 14, 2)->nullable();
            $table->string('reason')->nullable();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('status', 20)->default('aplicado');
            $table->foreignId('reversal_of_id')->nullable()->constrained('inventory_movements')->nullOnDelete();
            $table->uuid('transfer_group')->nullable();
            $table->timestamps();

            $table->index(['company_id', 'branch_id', 'product_id']);
            $table->index('movement_type');
            $table->index('reservation_id');
            $table->index('transfer_group');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inventory_movements');
    }
};
