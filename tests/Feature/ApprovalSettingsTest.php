<?php

namespace Tests\Feature;

use App\Actions\AddProjectMemberAction;
use App\Actions\ChangeProjectMemberRoleAction;
use App\Actions\RemoveProjectMemberAction;
use App\Enums\LeadershipRole;
use App\Enums\ProjectRole;
use App\Enums\ProjectStatus;
use App\Models\ApprovalSetting;
use App\Models\Project;
use App\Models\User;
use App\Services\ProjectSetupService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class ApprovalSettingsTest extends TestCase
{
    use RefreshDatabase;

    public function test_new_project_requires_approval_and_checklist_needs_eligible_head(): void
    {
        $project = $this->project('APRSET01');
        $admin = $this->member($project, 'NRADM01', ProjectRole::ProjectAdmin, 4);
        $setup = app(ProjectSetupService::class);

        $this->assertTrue(ApprovalSetting::isMemoRequired($project));
        $this->assertFalse($setup->approvalReady($project));
        $this->assertFalse(collect($setup->checklist($project))->firstWhere('key', 'memo_approver')['passed']);

        $this->member($project, 'NRHEAD11', ProjectRole::ProjectHead, 3, LeadershipRole::ProjectHead);

        $this->assertTrue($setup->approvalReady($project));
        $this->assertTrue(collect($setup->checklist($project))->firstWhere('key', 'memo_approver')['passed']);
        $this->assertCount(1, $setup->eligibleApprovers($project));
        $this->assertTrue($admin->hasProjectRole($project, ProjectRole::ProjectAdmin));
    }

    public function test_last_eligible_head_cannot_be_removed_or_demoted_while_approval_is_required(): void
    {
        $project = $this->project('APRSET02');
        $admin = $this->member($project, 'NRADM02', ProjectRole::ProjectAdmin, 4);
        $head = $this->member($project, 'NRHEAD12', ProjectRole::ProjectHead, 3, LeadershipRole::ProjectHead);

        $this->assertValidationFails(
            fn () => app(RemoveProjectMemberAction::class)->execute($admin, $project, $head),
            'project_head terakhir',
        );
        $this->assertValidationFails(
            fn () => app(ChangeProjectMemberRoleAction::class)->execute($admin, $project, $head, [
                'role' => ProjectRole::Coordinator->value,
            ]),
            'project_head terakhir',
        );

        ApprovalSetting::where('project_id', $project->id)
            ->where('document_type', 'memo')
            ->update(['is_required' => false]);

        app(RemoveProjectMemberAction::class)->execute($admin, $project, $head);
        $this->assertFalse($project->users()->whereKey($head->id)->exists());
    }

    public function test_project_head_assignment_requires_level_three_and_leadership_role(): void
    {
        $project = $this->project('APRSET03');
        $admin = $this->member($project, 'NRADM03', ProjectRole::ProjectAdmin, 4);
        $levelFour = User::factory()->create([
            'nrp' => 'NRHEAD13',
            'job_title_level' => 4,
            'leadership_role' => LeadershipRole::ProjectHead,
        ]);
        $noLeadership = User::factory()->create([
            'nrp' => 'NRHEAD14',
            'job_title_level' => 3,
            'leadership_role' => null,
        ]);
        $deputy = User::factory()->create([
            'nrp' => 'NRHEAD15',
            'job_title_level' => 3,
            'leadership_role' => LeadershipRole::ProjectDeputy,
        ]);

        foreach ([$levelFour, $noLeadership] as $candidate) {
            $this->assertValidationFails(fn () => app(AddProjectMemberAction::class)->execute(
                $admin,
                $project,
                [
                    'nrp' => $candidate->nrp,
                    'role' => ProjectRole::ProjectHead->value,
                    'confirm_existing' => true,
                ],
            ));
        }

        app(AddProjectMemberAction::class)->execute($admin, $project, [
            'nrp' => $deputy->nrp,
            'role' => ProjectRole::ProjectHead->value,
            'confirm_existing' => true,
        ]);

        $this->assertTrue($deputy->refresh()->hasProjectRole($project, ProjectRole::ProjectHead));
        $this->assertTrue(app(ProjectSetupService::class)->approvalReady($project));
    }

    public function test_approval_backfill_uses_not_required_without_false_approval_claim(): void
    {
        $project = $this->project('APRSET04');

        $this->assertTrue(ApprovalSetting::isMemoRequired($project));

        ApprovalSetting::where('project_id', $project->id)
            ->where('document_type', 'memo')
            ->update(['is_required' => false]);

        $this->assertFalse(ApprovalSetting::isMemoRequired($project));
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

        $project->users()->attach($user, ['role' => $role->value]);

        return $user;
    }

    /** @param callable(): mixed $callback */
    private function assertValidationFails(callable $callback, ?string $message = null): void
    {
        try {
            $callback();
            $this->fail('ValidationExceptionExpected');
        } catch (ValidationException $exception) {
            if ($message !== null) {
                $this->assertStringContainsString($message, json_encode($exception->errors(), JSON_UNESCAPED_UNICODE));
            }
        }
    }
}
