<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cleaning_cards', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->foreignId('branch_id')->constrained('sucursales')->cascadeOnDelete();
            $table->foreignId('reservation_id')->nullable()->constrained('reservations')->nullOnDelete();
            $table->foreignId('service_id')->nullable()->constrained('services')->nullOnDelete();
            $table->foreignId('patient_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('procedure_responsible_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('registered_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('cleaning_responsible_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('card_number', 40)->unique();
            $table->string('status', 40)->default('pendiente_limpieza');
            $table->dateTime('procedure_finished_at')->nullable();
            $table->dateTime('cleaning_started_at')->nullable();
            $table->dateTime('cleaning_finished_at')->nullable();
            $table->text('procedure_notes')->nullable();
            $table->text('cleaning_notes')->nullable();
            $table->timestamps();

            $table->index(['company_id', 'branch_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cleaning_cards');
    }
};
