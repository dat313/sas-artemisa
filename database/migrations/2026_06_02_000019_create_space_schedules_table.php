<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Weekly operating hours per space. day_of_week: 0 = Sunday .. 6 = Saturday.
     */
    public function up(): void
    {
        Schema::create('space_schedules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('espacio_id')->constrained('espacios')->cascadeOnDelete();
            $table->unsignedTinyInteger('day_of_week');
            $table->time('open_time');
            $table->time('close_time');
            $table->timestamps();

            $table->index(['espacio_id', 'day_of_week']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('space_schedules');
    }
};
