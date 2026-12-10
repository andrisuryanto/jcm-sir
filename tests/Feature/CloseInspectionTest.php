<?php

namespace Tests\Feature;

use App\Enums\ApprovalStatus;
use App\Enums\InspectionStatus;
use App\Enums\MemoPhotoType;
use App\Enums\MemoStatus;
use App\Enums\PhotoType;
use App\Enums\ProjectRole;
use App\Enums\ProjectStatus;
use App\Models\Inspection;
use App\Models\InspectionCategory;
use App\Models\InspectionPhoto;
use App\Models\InspectionStatusLog;
use App\Models\Memo;
use App\Models\MemoAspect;
use App\Models\MemoPhoto;
use App\Models\Project;
use App\Models\User;
use App\Services\ActiveProjectService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class CloseInspectionTest extends TestCase
{
    use RefreshDatabase;

    public function test_inspector_can_close_sir_directly_after_all_memos_closed(): void
    {
        $project = $this->project('DIRCLS01');
        $inspector = $this->member($project, 'NRPDIRCLS01', ProjectRole::Inspector, 4);
        $inspection = $this->inspection($project, $inspector, 'SIR/001/DIRCLS01/2026');
        $memo = $this->memo($project, $inspection, $inspector, MemoStatus::Closed);
        $evidencePath = $this->evidence($memo);

        $this->actingAs($inspector)
            ->withSession([ActiveProjectService::SESSION_KEY => $project->id])
            ->get(route('findings.show', $inspection))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('findings/show')
                ->where('can_close_inspection', true));

        $this->actingAs($inspector)
            ->withSession([ActiveProjectService::SESSION_KEY => $project->id])
            ->post(route('inspections.close', $inspection), [
                'closing_note' => 'Semua temuan selesai ditindaklanjuti.',
            ])
            ->assertRedirect(route('findings.show', $inspection))
            ->assertSessionHas('success', 'SIR berhasil ditutup.');

        $this->assertSame(InspectionStatus::Closed, $inspection->fresh()->status);
        $this->assertSame($inspector->id, $inspection->fresh()->closed_by);
        $this->assertDatabaseHas('inspection_status_logs', [
            'inspection_id' => $inspection->id,
            'from_status' => InspectionStatus::Open->value,
            'to_status' => InspectionStatus::Closed->value,
            'note' => 'Semua temuan selesai ditindaklanjuti.',
        ]);
        $this->assertDatabaseHas('inspection_photos', [
            'inspection_id' => $inspection->id,
            'type' => PhotoType::Closing->value,
            'path' => $evidencePath,
        ]);
        $this->assertSame(1, InspectionStatusLog::query()->where('inspection_id', $inspection->id)->count());
        $this->assertSame(1, InspectionPhoto::query()->where('inspection_id', $inspection->id)->count());
    }

    public function test_sir_without_memo_can_still_be_closed_directly(): void
    {
        $project = $this->project('DIRCLS04');
        $inspector = $this->member($project, 'NRPDIRCLS04', ProjectRole::Inspector, 4);
        $inspection = $this->inspection($project, $inspector, 'SIR/001/DIRCLS04/2026');

        $this->actingAs($inspector)
            ->withSession([ActiveProjectService::SESSION_KEY => $project->id])
            ->get(route('findings.show', $inspection))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('findings/show')
                ->where('memos', [])
                ->where('can_close_inspection', true));

        $this->actingAs($inspector)
            ->withSession([ActiveProjectService::SESSION_KEY => $project->id])
            ->post(route('inspections.close', $inspection), [
                'closing_note' => 'Tanpa memo tindak lanjut.',
            ])
            ->assertRedirect(route('findings.show', $inspection))
            ->assertSessionHas('success', 'SIR berhasil ditutup.');

        $this->assertSame(InspectionStatus::Closed, $inspection->fresh()->status);
    }

    public function test_viewer_cannot_close_sir_directly(): void
    {
        $project = $this->project('DIRCLS02');
        $inspector = $this->member($project, 'NRPDIRCLS02', ProjectRole::Inspector, 4);
        $viewer = $this->member($project, 'NRPDIRCLSVIEW', ProjectRole::Viewer, 4);
        $inspection = $this->inspection($project, $inspector, 'SIR/001/DIRCLS02/2026');
        $this->memo($project, $inspection, $inspector, MemoStatus::Closed);

        $this->actingAs($viewer)
            ->withSession([ActiveProjectService::SESSION_KEY => $project->id])
            ->post(route('inspections.close', $inspection), [])
            ->assertForbidden();

        $this->assertSame(InspectionStatus::Open, $inspection->fresh()->status);
    }

    public function test_direct_sir_close_is_rejected_while_a_memo_is_still_open(): void
    {
        $project = $this->project('DIRCLS03');
        $inspector = $this->member($project, 'NRPDIRCLS03', ProjectRole::Inspector, 4);
        $inspection = $this->inspection($project, $inspector, 'SIR/001/DIRCLS03/2026');
        $this->memo($project, $inspection, $inspector, MemoStatus::Open);

        $this->actingAs($inspector)
            ->withSession([ActiveProjectService::SESSION_KEY => $project->id])
            ->post(route('inspections.close', $inspection), [])
            ->assertSessionHasErrors('close_inspection');

        $this->assertSame(InspectionStatus::Open, $inspection->fresh()->status);
    }

    private function project(string $code): Project
    {
        $project = Project::create([
            'code' => $code,
            'name' => 'Proyek '.$code,
            'status' => ProjectStatus::Active,
            'number_format' => 'SIR/{seq}/{code}/{year}',
            'memo_number_format' => 'MEMO/{seq}/{code}/{year}',
        ]);

        MemoAspect::create(['project_id' => $project->id, 'name' => 'Mutu']);

        return $project;
    }

    private function member(
        Project $project,
        string $nrp,
        ProjectRole $role,
        int $level,
    ): User {
        $user = User::factory()->create([
            'nrp' => $nrp,
            'job_title_level' => $level,
        ]);

        $project->users()->attach($user, [
            'role' => $role->value,
            'position_title' => 'Posisi '.$role->value,
        ]);

        return $user;
    }

    private function inspection(Project $project, User $creator, string $number): Inspection
    {
        $category = InspectionCategory::firstOrCreate([
            'project_id' => $project->id,
            'name' => 'Struktur',
        ]);

        return Inspection::create([
            'project_id' => $project->id,
            'document_number' => $number,
            'category_id' => $category->id,
            'group_id' => $project->inspectionGroups()->where('name', 'Umum')->firstOrFail()->id,
            'created_by' => $creator->id,
            'inspector_name' => $creator->name,
            'inspected_at' => now(),
            'work_area' => 'Area A',
            'description' => 'Temuan',
            'follow_up' => 'Perbaiki',
            'status' => InspectionStatus::Open->value,
        ]);
    }

    private function memo(
        Project $project,
        Inspection $inspection,
        User $creator,
        MemoStatus $status,
    ): Memo {
        return Memo::create([
            'project_id' => $project->id,
            'inspection_id' => $inspection->id,
            'document_number' => 'MEMO/001/'.$project->code.'/'.now()->year,
            'approval_status' => ApprovalStatus::Approved,
            'aspect_id' => MemoAspect::query()->firstOrFail()->id,
            'created_by' => $creator->id,
            'issuer_name' => $creator->name,
            'addressee' => 'PT Kontraktor',
            'work_area' => 'Area A',
            'body' => 'Isi memo',
            'instruction' => 'Instruksi',
            'cc' => [],
            'deadline_days' => 3,
            'issued_at' => now()->toDateString(),
            'received_at' => $status === MemoStatus::Closed ? now()->toDateString() : null,
            'status' => $status,
            'closed_at' => $status === MemoStatus::Closed ? now() : null,
            'closed_by' => $status === MemoStatus::Closed ? $creator->id : null,
        ]);
    }

    private function evidence(Memo $memo): string
    {
        $path = 'memos/direct-close-test/'.$memo->id.'/bukti.jpg';
        $file = UploadedFile::fake()->image('bukti.jpg');
        $file->storeAs('memos/direct-close-test/'.$memo->id, 'bukti.jpg', 'local');

        MemoPhoto::create([
            'memo_id' => $memo->id,
            'type' => MemoPhotoType::Evidence->value,
            'disk' => 'local',
            'path' => $path,
            'original_name' => 'bukti.jpg',
            'mime_type' => $file->getMimeType(),
            'size_bytes' => $file->getSize(),
            'caption' => 'Bukti penyelesaian',
            'sort_order' => 0,
            'uploaded_by' => $memo->created_by,
        ]);

        return $path;
    }
}
