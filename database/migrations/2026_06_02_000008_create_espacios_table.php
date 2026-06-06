<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * A space (espacio) belongs to a branch (local/sucursal) and can be
     * rented by the hour, by the day, or both.
     */
    public function up(): void
    {
        Schema::create('espacios', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sucursal_id')->constrained('sucursales')->cascadeOnDelete();
            $table->string('name');
            $table->string('description')->nullable();
            // 'hora' | 'dia' | 'ambos'
            $table->string('rental_type', 20)->default('ambos');
            $table->decimal('price_hour', 10, 2)->nullable();
            $table->decimal('price_day', 10, 2)->nullable();
            $table->unsignedInteger('capacity')->nullable();
            $table->boolean('active')->default(true);
            $table->timestamps();
            $table->softDeletes();

            $table->index('sucursal_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('espacios');
    }
};
