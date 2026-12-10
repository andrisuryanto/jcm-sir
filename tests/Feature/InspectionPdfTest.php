<?php

namespace Tests\Feature;

use App\Enums\InspectionStatus;
use App\Enums\PhotoType;
use App\Enums\ProjectRole;
use App\Enums\ProjectStatus;
use App\Models\Inspection;
use App\Models\InspectionCategory;
use App\Models\InspectionPhoto;
use App\Models\InspectionReport;
use App\Models\MemoAspect;
use App\Models\Project;
use App\Models\User;
use App\Services\ActiveProjectService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\View;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class InspectionPdfTest extends TestCase
{
    use RefreshDatabase;

    public function test_member_can_download_sir_pdf_and_archive_versions(): void
    {
        Storage::fake('local');
        $this->assertFileExists(public_path('images/logo/logo-01.png'));

        $project = $this->project('PDFSIR01', ['report_title' => 'Laporan Mutu']);
        $inspector = $this->member($project, 'NRPPDFSIR01', ProjectRole::Inspector);
        $inspection = $this->inspection($project, $inspector, 'SIR/001/PDFSIR01/2026');

        $photoPath = UploadedFile::fake()->image('bukti.jpg')->store('inspections/'.$inspection->id, 'local');
        InspectionPhoto::create([
            'inspection_id' => $inspection->id,
            'type' => PhotoType::Finding->value,
            'disk' => 'local',
            'path' => $photoPath,
            'original_name' => 'bukti.jpg',
            'mime_type' => 'image/jpeg',
            'size_bytes' => 1,
            'caption' => 'Bukti temuan',
            'sort_order' => 0,
            'uploaded_by' => $inspector->id,
        ]);

        $viewData = [];
        View::composer('inspection-report', function (\Illuminate\View\View $view) use (&$viewData): void {
            $viewData = $view->getData();
        });

        $this->actingAs($inspector)
            ->withSession([ActiveProjectService::SESSION_KEY => $project->id])
            ->get(route('findings.show', $inspection))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('findings/show')
                ->where('pdf_url', route('findings.pdf', $inspection)));

        $response = $this->actingAs($inspector)
            ->withSession([ActiveProjectService::SESSION_KEY => $project->id])
            ->get(route('findings.pdf', $inspection));

        $response->assertOk();
        $response->assertHeader('Content-Type', 'application/pdf');
        $this->assertSame(
            "Temuan mutu\n• Area A\n• Area B",
            $viewData['inspection']['description'],
        );
        $this->assertSame('Perbaiki dan laporkan kembali.', $viewData['inspection']['follow_up']);
        $this->assertStringContainsString(
            'attachment;',
            $response->headers->get('Content-Disposition') ?? '',
        );

        $this->assertDatabaseHas('inspection_reports', [
            'inspection_id' => $inspection->id,
            'version' => 1,
            'generated_by' => $inspector->id,
        ]);

        $report = InspectionReport::query()->firstOrFail();
        $this->assertTrue(Storage::disk('local')->exists($report->file_path));
        $this->assertStringStartsWith('%PDF', (string) Storage::disk('local')->get($report->file_path));

        $this->actingAs($inspector)
            ->withSession([ActiveProjectService::SESSION_KEY => $project->id])
            ->get(route('findings.pdf', $inspection))
            ->assertOk();

        $this->assertDatabaseHas('inspection_reports', [
            'inspection_id' => $inspection->id,
            'version' => 2,
            'generated_by' => $inspector->id,
        ]);
        $this->assertSame(2, InspectionReport::query()->count());
    }

    public function test_user_outside_project_cannot_download_sir_pdf(): void
    {
        Storage::fake('local');

        $project = $this->project('PDFSIR02');
        $inspector = $this->member($project, 'NRPPDFSIR02', ProjectRole::Inspector);
        $inspection = $this->inspection($project, $inspector, 'SIR/001/PDFSIR02/2026');

        $otherProject = $this->project('PDFSIR03');
        $outsider = $this->member($otherProject, 'NRPPDFSIR03', ProjectRole::Inspector);

        $this->actingAs($outsider)
            ->withSession([ActiveProjectService::SESSION_KEY => $otherProject->id])
            ->get(route('findings.pdf', $inspection))
            ->assertForbidden();

        $this->assertDatabaseCount('inspection_reports', 0);
    }

    /** @param array<string, mixed> $settings */
    private function project(string $code, array $settings = []): Project
    {
        $project = Project::create([
            'code' => $code,
            'name' => 'Proyek '.$code,
            'status' => ProjectStatus::Active,
            'number_format' => 'SIR/{seq}/{code}/{year}',
            'memo_number_format' => 'MEMO/{seq}/{code}/{year}',
            'settings' => $settings,
        ]);

        MemoAspect::create(['project_id' => $project->id, 'name' => 'Mutu']);

        return $project;
    }

    private function member(Project $project, string $nrp, ProjectRole $role): User
    {
        $user = User::factory()->create(['nrp' => $nrp]);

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
            'work_name' => 'Pekerjaan Struktur',
            'work_area' => 'Area A',
            'description' => '<p>Temuan <strong>mutu</strong></p><ul><li>Area A</li><li>Area B</li></ul>',
            'follow_up' => '<p>Perbaiki dan laporkan kembali.</p>',
            'status' => InspectionStatus::Open->value,
        ]);
    }
}
