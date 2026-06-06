<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Suggested instruments per service.
     */
    public function up(): void
    {
        Schema::create('service_instruments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->foreignId('service_id')->constrained('services')->cascadeOnDelete();
            $table->foreignId('instrument_id')->constrained('instruments')->cascadeOnDelete();
            $table->unsignedInteger('suggested_quantity')->default(1);
            $table->boolean('required')->default(false);
            $table->string('notes')->nullable();
            $table->timestamps();

            $table->unique(['service_id', 'instrument_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('service_instruments');
    }
};
