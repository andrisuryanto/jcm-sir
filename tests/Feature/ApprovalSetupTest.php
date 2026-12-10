<?php

namespace Tests\Feature;

use App\Enums\DocumentType;
use App\Enums\JobTitleLevel;
use App\Enums\LeadershipRole;
use App\Enums\ProjectRole;
use App\Enums\ProjectStatus;
use App\Enums\SystemRole;
use App\Models\Project;
use App\Models\User;
use App\Services\ActiveProjectService;
use App\Services\ProjectSetupService;
use Database\Seeders\ConsupDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ApprovalSetupTest extends TestCase
{
    use RefreshDatabase;

    public function test_setup_approval_tab_exposes_setting_and_eligible_approvers(): void
    {
        $project = $this->project('APRSET01');
        $admin = $this->member($project, 'NRADMS01', ProjectRole::ProjectAdmin, 4);
        $head = $this->member($project, 'NRHEADS01', ProjectRole::ProjectHead, 3, LeadershipRole::ProjectHead);
        $deputy = $this->member($project, 'NRPDEPS01', ProjectRole::ProjectHead, 3, LeadershipRole::ProjectDeputy);
        $this->member($project, 'NRHEADS02', ProjectRole::ProjectHead, 4, LeadershipRole::ProjectHead);
        $this->member($project, 'NRHEADS03', ProjectRole::ProjectHead, 3);

        $this->actingAs($admin)
            ->withSession([ActiveProjectService::SESSION_KEY => $project->id])
            ->get(route('projects.setup.edit', ['project' => $project, 'tab' => 'approval']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('setup/settings')
                ->where('tab', 'approval')
                ->where('approval_settings.is_required', true)
                ->where('approval_settings.approver_role', ProjectRole::ProjectHead->value)
                ->where('approval_settings.approval_ready', true)
                ->has('eligible_approvers', 2)
                ->where('eligible_approvers.0.id', $head->id)
                ->where('eligible_approvers.1.id', $deputy->id));
    }

    public function test_setup_member_can_be_added_as_project_head_with_leadership_role(): void
    {
        $project = $this->project('APRSET02');
        $admin = $this->member($project, 'NRADMS02', ProjectRole::ProjectAdmin, 4);

        $this->actingAs($admin)
            ->withSession([ActiveProjectService::SESSION_KEY => $project->id])
            ->post(route('setup.members.store', $project), [
                'nrp' => 'NRHEADS04',
                'name' => 'Kepala Proyek Baru',
                'position_title' => 'Construction Manager',
                'job_title_level' => JobTitleLevel::ProjectLead->value,
                'leadership_role' => LeadershipRole::ProjectHead->value,
                'role' => ProjectRole::ProjectHead->value,
            ])
            ->assertRedirect();

        $head = User::query()->where('nrp', 'NRHEADS04')->firstOrFail();
        $this->assertSame(LeadershipRole::ProjectHead, $head->leadership_role);
        $this->assertSame(
            ProjectRole::ProjectHead->value,
            $project->users()->whereKey($head->getKey())->firstOrFail()->pivot->role->value,
        );
    }

    public function test_admin_can_set_leadership_role_only_for_level_three_accounts(): void
    {
        $admin = User::factory()->create([
            'system_role' => SystemRole::Admin,
            'job_title_level' => JobTitleLevel::ProjectLead->value,
        ]);
        $target = User::factory()->create([
            'job_title_level' => JobTitleLevel::Employee->value,
            'leadership_role' => null,
        ]);

        $this->actingAs($admin)
            ->put(route('admin.users.update', $target), [
                'name' => $target->name,
                'email' => $target->email,
                'job_title_level' => JobTitleLevel::Employee->value,
                'leadership_role' => LeadershipRole::ProjectHead->value,
            ])
            ->assertSessionHasErrors('leadership_role');

        $this->actingAs($admin)
            ->put(route('admin.users.update', $target), [
                'name' => $target->name,
                'email' => $target->email,
                'job_title_level' => JobTitleLevel::ProjectLead->value,
                'leadership_role' => LeadershipRole::ProjectHead->value,
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect();

        $this->assertSame(LeadershipRole::ProjectHead, $target->fresh()->leadership_role);
    }

    public function test_demo_seeder_creates_eligible_approver_for_azur(): void
    {
        $this->seed(ConsupDemoSeeder::class);

        $project = Project::query()->where('code', 'AZUR')->firstOrFail();
        $head = User::query()->where('nrp', 'NRPHEAD01')->firstOrFail();
        $setting = $project->approvalSettings()
            ->where('document_type', DocumentType::Memo)
            ->firstOrFail();

        $this->assertTrue($setting->is_required);
        $this->assertSame(ProjectRole::ProjectHead, $setting->approver_role);
        $this->assertSame(LeadershipRole::ProjectHead, $head->leadership_role);
        $this->assertTrue($head->isEligibleMemoApprover($project));
        $this->assertTrue(app(ProjectSetupService::class)->approvalReady($project));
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

    private function member(
        Project $project,
        string $nrp,
        ProjectRole $role,
        int $level,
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
}
