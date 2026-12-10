<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // String + PHP enum (bukan DB enum) agar peran baru tidak butuh migration.
            $table->string('role', 20)->default('inspector')->after('password');
            $table->string('position_title', 100)->nullable()->after('role');
            // Disiapkan untuk integrasi HRIS (read-only). Belum dipakai di Phase 1.
            $table->string('hris_employee_id', 50)->nullable()->unique()->after('position_title');
            $table->boolean('is_active')->default(true)->after('hris_employee_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['hris_employee_id']);
            $table->dropColumn(['role', 'position_title', 'hris_employee_id', 'is_active']);
        });
    }
};
