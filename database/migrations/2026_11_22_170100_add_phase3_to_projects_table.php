<?php

use App\Enums\ProjectStatus;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Phase 3: proyek diawali dalam status setup, lalu diaktifkan Admin Proyek.
     */
    public function up(): void
    {
        Schema::table('projects', function (Blueprint $table): void {
            $table->timestamp('activated_at')->nullable()->after('status');
            $table->foreignId('created_by')->nullable()->after('hris_project_id')
                ->constrained('users')->nullOnDelete();
            $table->string('memo_number_format', 100)
                ->default('{seq}/{code}/JC/{month_roman}/{year}')
                ->after('number_format');
        });

        // ASSUMPTION: proyek yang sudah dipakai Phase 1 tetap aktif dan dianggap sudah diaktifkan.
        DB::table('projects')->where('status', 'active')
            ->update(['activated_at' => now()]);

        Schema::table('projects', function (Blueprint $table): void {
            $table->string('status', 20)->default(ProjectStatus::Setup->value)->change();
        });
    }

    public function down(): void
    {
        Schema::table('projects', function (Blueprint $table): void {
            $table->string('status', 20)->default(ProjectStatus::Active->value)->change();
        });

        DB::table('projects')->update(['status' => ProjectStatus::Active->value]);

        Schema::table('projects', function (Blueprint $table): void {
            $table->dropForeign(['created_by']);
            $table->dropColumn(['activated_at', 'created_by', 'memo_number_format']);
        });
    }
};
