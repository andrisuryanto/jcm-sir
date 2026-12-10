<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('inspections', function (Blueprint $table): void {
            $table->string('work_name', 150)->nullable()->after('work_area');
            $table->foreignId('work_package_id')->nullable()->after('work_name')
                ->constrained('work_packages')->nullOnDelete();
            $table->foreignId('work_area_id')->nullable()->after('work_package_id')
                ->constrained('work_areas')->nullOnDelete();
            $table->index(['project_id', 'work_package_id']);
            $table->index(['project_id', 'work_area_id']);
        });

        $this->backfill();
    }

    public function down(): void
    {
        Schema::table('inspections', function (Blueprint $table): void {
            $table->dropForeign(['work_package_id']);
            $table->dropForeign(['work_area_id']);
            $table->dropIndex(['project_id', 'work_package_id']);
            $table->dropIndex(['project_id', 'work_area_id']);
            $table->dropColumn(['work_name', 'work_package_id', 'work_area_id']);
        });
    }

    private function backfill(): void
    {
        $inspections = DB::table('inspections')
            ->select('id', 'project_id', 'category_id', 'work_area')
            ->whereNotNull('work_area')
            ->get();

        foreach ($inspections as $inspection) {
            $workAreaId = $this->findOrCreateMaster('work_areas', $inspection->project_id, $inspection->work_area);
            $categoryName = DB::table('inspection_categories')
                ->where('id', $inspection->category_id)
                ->value('name');
            $workName = $categoryName ?: $inspection->work_area;
            $workPackageId = $this->findOrCreateMaster('work_packages', $inspection->project_id, $workName);

            DB::table('inspections')
                ->where('id', $inspection->id)
                ->update([
                    'work_name' => $workName,
                    'work_package_id' => $workPackageId,
                    'work_area_id' => $workAreaId,
                ]);
        }
    }

    private function findOrCreateMaster(string $table, int $projectId, string $name): int
    {
        $existingId = DB::table($table)
            ->where('project_id', $projectId)
            ->where('name', $name)
            ->value('id');

        if ($existingId !== null) {
            return (int) $existingId;
        }

        return (int) DB::table($table)->insertGetId([
            'project_id' => $projectId,
            'name' => $name,
            'sort_order' => 0,
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
};
