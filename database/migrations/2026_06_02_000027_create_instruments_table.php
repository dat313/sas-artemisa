<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('instruments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->foreignId('branch_id')->constrained('sucursales')->cascadeOnDelete();
            $table->foreignId('category_id')->nullable()->constrained('instrument_categories')->nullOnDelete();
            $table->string('name');
            $table->string('internal_code', 80);
            $table->string('type', 40)->default('general');
            $table->unsignedInteger('quantity_available')->default(1);
            $table->string('status', 30)->default('disponible');
            $table->boolean('requires_sterilization')->default(true);
            $table->unsignedInteger('estimated_cleaning_minutes')->nullable();
            $table->string('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['company_id', 'internal_code']);
            $table->index(['company_id', 'branch_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('instruments');
    }
};
