<?php

use App\Enums\ProjectRole;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Phase 3: peran dan jabatan bersifat per proyek.
     */
    public function up(): void
    {
        Schema::table('project_user', function (Blueprint $table): void {
            $table->string('role', 20)->default(ProjectRole::Inspector->value)->after('user_id');
            $table->string('position_title', 100)->nullable()->after('role');
            $table->foreignId('added_by')->nullable()->after('position_title')
                ->constrained('users')->nullOnDelete();
        });

        // ASSUMPTION: penugasan Phase 1 dipetakan dari peran sistem lama (admin -> Admin Proyek).
        DB::table('project_user')->orderBy('project_id')->each(function (object $assignment): void {
            $legacyUser = DB::table('users')->find($assignment->user_id);

            DB::table('project_user')
                ->where('project_id', $assignment->project_id)
                ->where('user_id', $assignment->user_id)
                ->update([
                    'role' => $legacyUser?->system_role === 'admin'
                        ? ProjectRole::ProjectAdmin->value
                        : ProjectRole::Inspector->value,
                    'position_title' => $legacyUser?->position_title,
                ]);
        });
    }

    public function down(): void
    {
        Schema::table('project_user', function (Blueprint $table): void {
            $table->dropForeign(['added_by']);
            $table->dropColumn(['role', 'position_title', 'added_by']);
        });
    }
};
