<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ApprovalPhase4BackfillTest extends TestCase
{
    use DatabaseMigrations;

    public function test_existing_projects_and_memos_are_backfilled_without_false_approval_claims(): void
    {
        $phase4Migration = '2026_11_24_120000';
        $rollbackSteps = collect(glob(database_path('migrations/*.php')))
            ->filter(fn (string $path): bool => basename($path) >= $phase4Migration)
            ->count();

        Artisan::call('migrate:rollback', ['--step' => $rollbackSteps, '--force' => true]);

        $now = now()->toDateTimeString();
        $userId = DB::table('users')->insertGetId([
            'nrp' => 'NRPBACKFILL01',
            'name' => 'Pengguna Lama',
            'email' => 'backfill@example.test',
            'password' => bcrypt('password'),
            'system_role' => 'user',
            'position_title' => 'Inspector',
            'job_title_level' => 4,
            'is_active' => true,
            'must_change_password' => false,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $projectId = DB::table('projects')->insertGetId([
            'code' => 'LEGACY',
            'name' => 'Proyek Lama',
            'status' => 'active',
            'number_format' => 'SIR/{seq}/{code}/{year}',
            'memo_number_format' => 'MEMO/{seq}/{code}/{year}',
            'settings' => null,
            'created_by' => $userId,
            'activated_at' => $now,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        DB::table('project_user')->insert([
            'project_id' => $projectId,
            'user_id' => $userId,
            'role' => 'inspector',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $categoryId = DB::table('inspection_categories')->insertGetId([
            'project_id' => $projectId,
            'name' => 'Struktur',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $aspectId = DB::table('memo_aspects')->insertGetId([
            'project_id' => $projectId,
            'name' => 'Mutu',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $inspectionId = DB::table('inspections')->insertGetId([
            'project_id' => $projectId,
            'document_number' => 'SIR/001/LEGACY/2026',
            'category_id' => $categoryId,
            'created_by' => $userId,
            'inspector_name' => 'Pengguna Lama',
            'inspected_at' => $now,
            'work_area' => 'Area A',
            'description' => 'Temuan',
            'follow_up' => 'Perbaiki',
            'status' => 'open',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $publishedMemoId = DB::table('memos')->insertGetId([
            'project_id' => $projectId,
            'inspection_id' => $inspectionId,
            'document_number' => 'MEMO/001/LEGACY/2026',
            'aspect_id' => $aspectId,
            'created_by' => $userId,
            'issuer_name' => 'Pengguna Lama',
            'addressee' => 'PT Kontraktor',
            'work_area' => 'Area A',
            'body' => 'Isi memo',
            'instruction' => 'Instruksi',
            'deadline_days' => 3,
            'issued_at' => '2026-11-20',
            'status' => 'open',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $draftMemoId = DB::table('memos')->insertGetId([
            'project_id' => $projectId,
            'inspection_id' => $inspectionId,
            'document_number' => null,
            'aspect_id' => $aspectId,
            'created_by' => $userId,
            'issuer_name' => 'Pengguna Lama',
            'addressee' => 'PT Kontraktor',
            'work_area' => 'Area A',
            'body' => 'Isi memo',
            'instruction' => 'Instruksi',
            'deadline_days' => 3,
            'issued_at' => '2026-11-21',
            'status' => 'open',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        Artisan::call('migrate', ['--force' => true]);

        $this->assertDatabaseHas('approval_settings', [
            'project_id' => $projectId,
            'document_type' => 'memo',
            'is_required' => 0,
            'approver_role' => 'project_head',
        ]);
        $this->assertDatabaseHas('memos', [
            'id' => $publishedMemoId,
            'approval_status' => 'not_required',
            'issued_at' => '2026-11-20',
            'status' => 'open',
        ]);

        $draftMemo = DB::table('memos')->find($draftMemoId);

        $this->assertSame('draft', $draftMemo->approval_status);
        $this->assertNull($draftMemo->issued_at);
        $this->assertNull($draftMemo->status);
    }
}
