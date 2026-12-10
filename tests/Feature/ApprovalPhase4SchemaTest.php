<?php

namespace Tests\Feature;

use App\Enums\ApprovalDecision;
use App\Enums\ApprovalStatus;
use App\Enums\DocumentType;
use App\Enums\JobTitleLevel;
use App\Enums\LeadershipRole;
use App\Enums\ProjectRole;
use App\Enums\ProjectStatus;
use App\Models\Approval;
use App\Models\Memo;
use App\Models\Project;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ApprovalPhase4SchemaTest extends TestCase
{
    use RefreshDatabase;

    public function test_new_project_gets_required_memo_approval_setting(): void
    {
        $project = $this->project();

        $this->assertDatabaseHas('approval_settings', [
            'project_id' => $project->id,
            'document_type' => DocumentType::Memo->value,
            'is_required' => 1,
            'approver_role' => ProjectRole::ProjectHead->value,
        ]);

        $setting = $project->approvalSettings()->firstOrFail();

        $this->assertSame(DocumentType::Memo, $setting->document_type);
        $this->assertTrue($setting->is_required);
        $this->assertSame(ProjectRole::ProjectHead, $setting->approver_role);
    }

    public function test_memo_approver_must_be_level_three_leader(): void
    {
        $project = $this->project();

        $head = $this->member($project, LeadershipRole::ProjectHead, JobTitleLevel::ProjectLead->value);
        $deputy = $this->member($project, LeadershipRole::ProjectDeputy, JobTitleLevel::ProjectLead->value);
        $levelFour = $this->member($project, LeadershipRole::ProjectHead, JobTitleLevel::Employee->value);
        $withoutLeadershipRole = $this->member($project, null, JobTitleLevel::ProjectLead->value);
        $nonMember = User::factory()->create([
            'job_title_level' => JobTitleLevel::ProjectLead->value,
            'leadership_role' => LeadershipRole::ProjectHead,
        ]);

        $this->assertTrue($head->isEligibleMemoApprover($project));
        $this->assertTrue($deputy->isEligibleMemoApprover($project));
        $this->assertFalse($levelFour->isEligibleMemoApprover($project));
        $this->assertFalse($withoutLeadershipRole->isEligibleMemoApprover($project));
        $this->assertFalse($nonMember->isEligibleMemoApprover($project));
    }

    public function test_phase_four_models_use_expected_casts_and_relations(): void
    {
        $approval = new Approval([
            'status' => ApprovalDecision::Pending,
            'submitted_at' => '2026-11-24 10:00:00',
        ]);
        $memo = new Memo(['approval_status' => ApprovalStatus::Pending]);

        $this->assertSame(ApprovalDecision::Pending, $approval->status);
        $this->assertInstanceOf(CarbonInterface::class, $approval->submitted_at);
        $this->assertSame(ApprovalStatus::Pending, $memo->approval_status);
        $this->assertInstanceOf(MorphMany::class, $memo->approvals());
        $this->assertTrue(ProjectRole::ProjectHead->canApproveMemo());
        $this->assertFalse(ProjectRole::ProjectHead->canCreateInspection());
    }

    private function project(): Project
    {
        return Project::create([
            'code' => 'APRV01',
            'name' => 'Proyek Persetujuan',
            'status' => ProjectStatus::Setup,
            'number_format' => 'SIR/{seq}/{code}/{year}',
            'memo_number_format' => 'MEMO/{seq}/{code}/{year}',
            'settings' => [],
            'created_by' => User::factory()->create()->id,
        ]);
    }

    private function member(
        Project $project,
        ?LeadershipRole $leadershipRole,
        int $jobTitleLevel,
    ): User {
        $user = User::factory()->create([
            'job_title_level' => $jobTitleLevel,
            'leadership_role' => $leadershipRole,
        ]);

        $project->users()->attach($user, ['role' => ProjectRole::ProjectHead->value]);

        return $user;
    }
}
