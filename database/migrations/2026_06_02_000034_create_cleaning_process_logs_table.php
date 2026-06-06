<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cleaning_process_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->foreignId('cleaning_card_id')->constrained('cleaning_cards')->cascadeOnDelete();
            $table->string('action_type', 60);
            $table->string('description')->nullable();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index('cleaning_card_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cleaning_process_logs');
    }
};
