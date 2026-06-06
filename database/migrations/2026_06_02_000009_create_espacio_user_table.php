<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Pivot for staff assigned to a space, with the dedication
     * ('total' = full time, 'parcial' = part time).
     */
    public function up(): void
    {
        Schema::create('espacio_user', function (Blueprint $table) {
            $table->id();
            $table->foreignId('espacio_id')->constrained('espacios')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            // 'total' | 'parcial'
            $table->string('dedication', 20)->default('total');
            $table->timestamps();

            $table->unique(['espacio_id', 'user_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('espacio_user');
    }
};
