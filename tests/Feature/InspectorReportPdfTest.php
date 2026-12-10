<?php

namespace Tests\Feature;

use App\Enums\InspectionStatus;
use App\Enums\ProjectRole;
use App\Enums\ProjectStatus;
use App\Models\Inspection;
use App\Models\InspectionCategory;
use App\Models\Project;
use App\Models\User;
use App\Services\ActiveProjectService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InspectorReportPdfTest extends TestCase
{
    use RefreshDatabase;

    public function test_inspector_can_export_report_pdf(): void
    {
        $project = $this->project('PDF-INS');
        $inspector = $this->member($project, ProjectRole::Inspector);
        $category = InspectionCategory::create([
            'project_id' => $project->id,
            'name' => 'Kategori PDF',
        ]);
        $this->inspection($project, $category, 'SIR/PDF/1', InspectionStatus::Closed);
        $this->inspection($project, $category, 'SIR/PDF/2', InspectionStatus::Open);

        $this->actingAs($inspector)
            ->withSession([ActiveProjectService::SESSION_KEY => $project->id])
            ->get(route('home.inspector-report.pdf', ['period' => 'all']))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');
    }

    public function test_non_inspector_cannot_export_report_pdf(): void
    {
        $project = $this->project('PDF-HEAD');
        $head = $this->member($project, ProjectRole::ProjectHead);

        $this->actingAs($head)
            ->withSession([ActiveProjectService::SESSION_KEY => $project->id])
            ->get(route('home.inspector-report.pdf'))
            ->assertForbidden();
    }

    private function project(string $code): Project
    {
        return Project::create([
            'code' => $code,
            'name' => 'Proyek '.$code,
            'status' => ProjectStatus::Active,
            'number_format' => 'SIR/{seq}/{code}/{year}',
            'memo_number_format' => 'MEMO/{seq}/{code}/{year}',
        ]);
    }

    private function member(Project $project, ProjectRole $role): User
    {
        $user = User::factory()->create();
        $project->users()->attach($user, [
            'role' => $role->value,
            'position_title' => 'Posisi '.$role->value,
        ]);

        return $user;
    }

    private function inspection(
        Project $project,
        InspectionCategory $category,
        string $documentNumber,
        InspectionStatus $status,
    ): Inspection {
        $group = $project->inspectionGroups()->where('name', 'Umum')->firstOrFail();
        $creator = $project->users()->firstOrFail();

        return Inspection::create([
            'project_id' => $project->id,
            'document_number' => $documentNumber,
            'category_id' => $category->id,
            'group_id' => $group->id,
            'created_by' => $creator->id,
            'inspector_name' => $creator->name,
            'inspected_at' => now(),
            'work_area' => 'Area A',
            'description' => 'Temuan uji.',
            'status' => $status,
            'closed_at' => $status === InspectionStatus::Closed ? now() : null,
        ]);
    }
}
