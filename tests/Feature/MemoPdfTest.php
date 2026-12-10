<?php

namespace Tests\Feature;

use App\Actions\CreateMemoAction;
use App\Enums\ApprovalDecision;
use App\Enums\InspectionStatus;
use App\Enums\LeadershipRole;
use App\Enums\ProjectRole;
use App\Enums\ProjectStatus;
use App\Models\Approval;
use App\Models\Inspection;
use App\Models\InspectionCategory;
use App\Models\MemoAspect;
use App\Models\Project;
use App\Models\User;
use App\Services\ActiveProjectService;
use App\Services\ApprovalService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\View;
use Tests\TestCase;

class MemoPdfTest extends TestCase
{
    use RefreshDatabase;

    public function test_member_can_download_draft_memo_pdf_but_not_final(): void
    {
        $this->assertFileExists(public_path('images/logo/logo-01.png'));

        $project = $this->project('MEMOPDF1');
        $inspector = $this->member($project, 'NRPMEMOPDF1', ProjectRole::Inspector);
        $inspection = $this->inspection($project, $inspector, 'SIR/001/MEMOPDF1/2026');
        $memo = app(CreateMemoAction::class)->execute($inspector, $inspection, $this->payload([
            'body' => '<p>Baris satu</p><p>Baris dua</p>',
        ]));

        $viewData = [];
        View::composer('memo-report', function (\Illuminate\View\View $view) use (&$viewData): void {
            $viewData = $view->getData();
        });

        $response = $this->actingAs($inspector)
            ->get(route('memos.pdf', $memo));

        $response->assertOk();
        $response->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith(
            'attachment',
            (string) $response->headers->get('Content-Disposition'),
        );
        $this->assertSame('DRAFT', $viewData['label']);
        $this->assertSame("Baris satu\nBaris dua", $viewData['memo']['body']);
        $this->assertNull($viewData['approval']);

        $this->actingAs($inspector)
            ->get(route('memos.pdf', ['memo' => $memo, 'mode' => 'final']))
            ->assertSessionHasErrors('mode');
    }

    public function test_preview_streams_pdf_inline_for_iframe(): void
    {
        $project = $this->project('MEMOPDF4');
        $inspector = $this->member($project, 'NRPMEMOPDF4', ProjectRole::Inspector);
        $inspection = $this->inspection($project, $inspector, 'SIR/001/MEMOPDF4/2026');
        $memo = app(CreateMemoAction::class)->execute($inspector, $inspection, $this->payload());

        $this->actingAs($inspector)
            ->get(route('memos.pdf', ['memo' => $memo, 'preview' => true]))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf')
            ->assertHeader('Content-Disposition', 'inline');
    }

    public function test_approved_memo_final_pdf_contains_approval_block_and_qr_verification(): void
    {
        $project = $this->project('MEMOPDF2');
        $head = $this->member(
            $project,
            'NRPMEMOPDF2H',
            ProjectRole::ProjectHead,
            3,
            LeadershipRole::ProjectHead,
        );
        $inspector = $this->member($project, 'NRPMEMOPDF2I', ProjectRole::Inspector);
        $inspection = $this->inspection($project, $inspector, 'SIR/001/MEMOPDF2/2026');
        $memo = app(CreateMemoAction::class)->execute($inspector, $inspection, $this->payload());
        $approvals = app(ApprovalService::class);

        $approvals->submit($inspector, $memo);
        $approvals->approve($head, $memo);
        $memo->refresh();

        $approval = Approval::query()
            ->where('approvable_type', $memo->getMorphClass())
            ->where('approvable_id', $memo->id)
            ->where('status', ApprovalDecision::Approved->value)
            ->firstOrFail();

        $viewData = [];
        View::composer('memo-report', function (\Illuminate\View\View $view) use (&$viewData): void {
            $viewData = $view->getData();
        });

        $this->actingAs($inspector)
            ->get(route('memos.pdf', ['memo' => $memo, 'mode' => 'final']))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');

        $this->assertSame('FINAL', $viewData['label']);
        $this->assertNotNull($viewData['approval']);
        $this->assertSame($head->name, $viewData['approval']['name']);
        $this->assertStringContainsString(
            $approval->verification_token,
            $viewData['approval']['verification_url'],
        );
        $this->assertNotNull($viewData['approval']['verification_qr']);
        $this->assertStringStartsWith(
            'data:image/png;base64,',
            $viewData['approval']['verification_qr'],
        );

        $png = base64_decode(
            substr($viewData['approval']['verification_qr'], strlen('data:image/png;base64,')),
            true,
        );

        $this->assertIsString($png);
        $this->assertStringStartsWith("\x89PNG\r\n\x1a\n", $png);
    }

    public function test_user_outside_project_cannot_download_memo_pdf(): void
    {
        $project = $this->project('MEMOPDF3');
        $inspector = $this->member($project, 'NRPMEMOPDF3', ProjectRole::Inspector);
        $inspection = $this->inspection($project, $inspector, 'SIR/001/MEMOPDF3/2026');
        $memo = app(CreateMemoAction::class)->execute($inspector, $inspection, $this->payload());
        $otherProject = $this->project('MEMOPDFX');
        $outsider = $this->member($otherProject, 'NRPMEMOPDF3X', ProjectRole::Inspector);

        $this->actingAs($outsider)
            ->withSession([ActiveProjectService::SESSION_KEY => $otherProject->id])
            ->get(route('memos.pdf', $memo))
            ->assertForbidden();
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
        int $level = 4,
        ?LeadershipRole $leadershipRole = null,
    ): User {
        $user = User::factory()->create([
            'nrp' => $nrp,
            'job_title_level' => $level,
            'leadership_role' => $leadershipRole,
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

    /** @param array<string, mixed> $overrides
     * @return array<string, mixed>
     */
    private function payload(array $overrides = []): array
    {
        return array_merge([
            'aspect_id' => MemoAspect::query()->firstOrFail()->id,
            'addressee' => 'PT Kontraktor',
            'work_area' => 'Area A',
            'body' => '<p>Isi memo</p>',
            'instruction' => '<p>Instruksi</p>',
            'cc' => [],
            'deadline_days' => 3,
            'issued_at' => now()->toDateString(),
        ], $overrides);
    }
}
