<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('espacios', function (Blueprint $table) {
            $table->foreignId('space_type_id')->nullable()->after('sucursal_id')
                ->constrained('space_types')->nullOnDelete();
            $table->text('equipment')->nullable()->after('description');
            $table->unsignedInteger('min_booking_minutes')->nullable()->after('capacity');
            $table->unsignedInteger('max_booking_minutes')->nullable()->after('min_booking_minutes');
            // 'activo' | 'inactivo' | 'mantenimiento' (complements the existing `active` flag)
            $table->string('status', 20)->default('activo')->after('active');
            $table->string('calendar_color', 20)->nullable()->after('status');
        });
    }

    public function down(): void
    {
        Schema::table('espacios', function (Blueprint $table) {
            $table->dropConstrainedForeignId('space_type_id');
            $table->dropColumn(['equipment', 'min_booking_minutes', 'max_booking_minutes', 'status', 'calendar_color']);
        });
    }
};
