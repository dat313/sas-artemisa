<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reservations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->foreignId('branch_id')->constrained('sucursales')->cascadeOnDelete();
            $table->foreignId('space_id')->constrained('espacios')->cascadeOnDelete();
            // services + service_inventory_items arrive in the integration phase.
            $table->unsignedBigInteger('service_id')->nullable();
            $table->foreignId('patient_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('patient_name')->nullable();
            $table->foreignId('reserved_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('responsible_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('recurrence_id')->nullable()->constrained('reservation_recurrences')->nullOnDelete();
            $table->dateTime('start_at');
            $table->dateTime('end_at');
            $table->string('status', 20)->default('pendiente');
            $table->string('reason')->nullable();
            $table->text('notes')->nullable();
            $table->string('cancel_reason')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['space_id', 'start_at', 'end_at']);
            $table->index(['company_id', 'branch_id', 'status']);
            $table->index('responsible_user_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reservations');
    }
};
