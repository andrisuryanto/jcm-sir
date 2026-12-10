<?php

use App\Models\InspectionGroup;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::transaction(function (): void {
            DB::table('projects')->orderBy('id')->each(function (object $project): void {
                $group = InspectionGroup::query()->firstOrCreate(
                    [
                        'project_id' => $project->id,
                        'name' => 'Umum',
                    ],
                    [
                        'description' => 'Kelompok default untuk seluruh personel proyek.',
                        'is_default' => true,
                        'is_active' => true,
                    ],
                );

                $now = now();
                $userIds = DB::table('project_user')
                    ->where('project_id', $project->id)
                    ->pluck('user_id');

                foreach ($userIds as $userId) {
                    DB::table('inspection_group_user')->insertOrIgnore([
                        'group_id' => $group->id,
                        'user_id' => (int) $userId,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);
                }

                DB::table('inspections')
                    ->where('project_id', $project->id)
                    ->whereNull('group_id')
                    ->update(['group_id' => $group->id]);
            });
        });

        Schema::table('inspections', function (Blueprint $table): void {
            $table->unsignedBigInteger('group_id')->nullable(false)->change();
        });
    }

    public function down(): void
    {
        Schema::table('inspections', function (Blueprint $table): void {
            $table->unsignedBigInteger('group_id')->nullable()->change();
        });
    }
};
