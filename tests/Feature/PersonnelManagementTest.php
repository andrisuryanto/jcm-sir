<?php

namespace Tests\Feature;

use App\Enums\LeadershipRole;
use App\Enums\ProjectMemberAction;
use App\Enums\ProjectRole;
use App\Enums\ProjectStatus;
use App\Enums\SystemRole;
use App\Models\Project;
use App\Models\User;
use App\Services\ActiveProjectService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class PersonnelManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_project_admin_can_view_member_detail_page(): void
    {
        $project = $this->project('PERS01');
        $admin = $this->member($project, 'NRPPERS001', ProjectRole::ProjectAdmin);
        $target = $this->member($project, 'NRPPERS002', ProjectRole::Inspector, [
            'name' => 'Personel Tampil',
            'email' => 'tampil@example.test',
        ]);

        $this->actingAs($admin)
            ->withSession([ActiveProjectService::SESSION_KEY => $project->id])
            ->get(route('setup.members.show', ['project' => $project, 'user' => $target]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('setup/members/show')
                ->where('project.id', $project->id)
                ->where('member.id', $target->id)
                ->where('member.nrp', 'NRPPERS002')
                ->where('member.name', 'Personel Tampil')
                ->where('member.email', 'tampil@example.test')
                ->where('member.project_role', ProjectRole::Inspector->value));
    }

    public function test_non_admin_cannot_view_member_detail_page(): void
    {
        $project = $this->project('PERS02');
        $this->member($project, 'NRPPERS003', ProjectRole::ProjectAdmin);
        $viewer = $this->member($project, 'NRPPERS004', ProjectRole::Viewer);
        $target = $this->member($project, 'NRPPERS005', ProjectRole::Inspector);

        $this->actingAs($viewer)
            ->withSession([ActiveProjectService::SESSION_KEY => $project->id])
            ->get(route('setup.members.show', ['project' => $project, 'user' => $target]))
            ->assertForbidden();
    }

    public function test_admin_of_another_project_cannot_view_member_detail_page(): void
    {
        $project = $this->project('PERS03');
        $target = $this->member($project, 'NRPPERS006', ProjectRole::Inspector);

        $otherProject = $this->project('PERS04');
        $otherAdmin = $this->member($otherProject, 'NRPPERS007', ProjectRole::ProjectAdmin);

        $this->actingAs($otherAdmin)
            ->withSession([ActiveProjectService::SESSION_KEY => $otherProject->id])
            ->get(route('setup.members.show', ['project' => $project, 'user' => $target]))
            ->assertForbidden();
    }

    public function test_project_admin_can_update_member_account_data(): void
    {
        $project = $this->project('PERS05');
        $admin = $this->member($project, 'NRPPERS008', ProjectRole::ProjectAdmin);
        $target = $this->member($project, 'NRPPERS009', ProjectRole::Inspector, [
            'job_title_level' => 4,
        ]);
        $originalPositionTitle = $target->position_title;

        $this->actingAs($admin)
            ->withSession([ActiveProjectService::SESSION_KEY => $project->id])
            ->put(route('setup.members.update', ['project' => $project, 'user' => $target]), [
                'nrp' => ' nrpbaru001 ',
                'name' => 'Nama Baru',
                'email' => 'baru@example.test',
                'job_title_level' => 3,
                'leadership_role' => LeadershipRole::ProjectHead->value,
                'role' => ProjectRole::ProjectHead->value,
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors()
            ->assertSessionHas('success', 'Data personel berhasil diperbarui.');

        $target->refresh();
        $membership = $project->users()->whereKey($target->id)->firstOrFail();

        $this->assertSame('NRPBARU001', $target->nrp);
        $this->assertSame('Nama Baru', $target->name);
        $this->assertSame('baru@example.test', $target->email);
        $this->assertSame(3, $target->job_title_level);
        $this->assertSame(LeadershipRole::ProjectHead, $target->leadership_role);
        $this->assertSame($originalPositionTitle, $target->position_title);
        $this->assertSame(ProjectRole::ProjectHead->value, $membership->pivot->role->value);
        $this->assertSame('Personel', $membership->pivot->position_title);
        $this->assertDatabaseHas('project_member_logs', [
            'project_id' => $project->id,
            'user_id' => $target->id,
            'action' => ProjectMemberAction::MemberUpdated->value,
        ]);
    }

    public function test_leadership_role_requires_level_three_when_updating_member(): void
    {
        $project = $this->project('PERS06');
        $admin = $this->member($project, 'NRPPERS010', ProjectRole::ProjectAdmin);
        $target = $this->member($project, 'NRPPERS011', ProjectRole::Inspector, [
            'job_title_level' => 4,
        ]);

        $this->actingAs($admin)
            ->withSession([ActiveProjectService::SESSION_KEY => $project->id])
            ->put(route('setup.members.update', ['project' => $project, 'user' => $target]), [
                'nrp' => $target->nrp,
                'name' => $target->name,
                'email' => $target->email,
                'job_title_level' => 4,
                'leadership_role' => LeadershipRole::ProjectHead->value,
                'role' => ProjectRole::Inspector->value,
            ])
            ->assertSessionHasErrors('leadership_role');

        $this->assertNull($target->fresh()->leadership_role);
    }

    public function test_duplicate_nrp_is_rejected_when_updating_member(): void
    {
        $project = $this->project('PERS07');
        $admin = $this->member($project, 'NRPPERS012', ProjectRole::ProjectAdmin);
        $target = $this->member($project, 'NRPPERS013', ProjectRole::Inspector);
        $other = $this->member($project, 'NRPPERS014', ProjectRole::Inspector);

        $this->actingAs($admin)
            ->withSession([ActiveProjectService::SESSION_KEY => $project->id])
            ->put(route('setup.members.update', ['project' => $project, 'user' => $target]), [
                'nrp' => $other->nrp,
                'name' => $target->name,
                'email' => $target->email,
                'job_title_level' => 4,
                'leadership_role' => null,
                'role' => ProjectRole::Inspector->value,
            ])
            ->assertSessionHasErrors('nrp');

        $this->assertSame('NRPPERS013', $target->fresh()->nrp);
    }

    public function test_position_title_is_not_changed_from_member_edit(): void
    {
        $project = $this->project('PERS08');
        $admin = $this->member($project, 'NRPPERS015', ProjectRole::ProjectAdmin);
        $target = $this->member($project, 'NRPPERS016', ProjectRole::Inspector, [
            'pivot_position_title' => 'Inspector',
        ]);
        $originalPositionTitle = $target->position_title;

        $this->actingAs($admin)
            ->withSession([ActiveProjectService::SESSION_KEY => $project->id])
            ->put(route('setup.members.update', ['project' => $project, 'user' => $target]), [
                'nrp' => $target->nrp,
                'name' => $target->name,
                'email' => $target->email,
                'position_title' => 'Jabatan Baru',
                'job_title_level' => 4,
                'leadership_role' => null,
                'role' => ProjectRole::Inspector->value,
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $membership = $project->users()->whereKey($target->id)->firstOrFail();

        $this->assertSame($originalPositionTitle, $target->fresh()->position_title);
        $this->assertSame('Inspector', $membership->pivot->position_title);
    }

    public function test_last_project_head_cannot_be_demoted_while_editing_member_data(): void
    {
        $project = $this->project('PERS09');
        $admin = $this->member($project, 'NRPPERS017', ProjectRole::ProjectAdmin);
        $head = $this->member($project, 'NRPPERS018', ProjectRole::ProjectHead, [
            'job_title_level' => 3,
            'leadership_role' => LeadershipRole::ProjectHead,
        ]);

        $this->actingAs($admin)
            ->withSession([ActiveProjectService::SESSION_KEY => $project->id])
            ->put(route('setup.members.update', ['project' => $project, 'user' => $head]), [
                'nrp' => $head->nrp,
                'name' => $head->name,
                'email' => $head->email,
                'job_title_level' => 3,
                'leadership_role' => null,
                'role' => ProjectRole::Inspector->value,
            ])
            ->assertSessionHasErrors('role');

        $this->assertSame(
            ProjectRole::ProjectHead->value,
            $project->users()->whereKey($head->id)->firstOrFail()->pivot->role->value,
        );
    }

    public function test_project_admin_can_remove_member_from_detail_flow(): void
    {
        $project = $this->project('PERS10');
        $admin = $this->member($project, 'NRPPERS019', ProjectRole::ProjectAdmin);
        $target = $this->member($project, 'NRPPERS020', ProjectRole::Inspector);

        $this->actingAs($admin)
            ->withSession([ActiveProjectService::SESSION_KEY => $project->id])
            ->delete(route('setup.members.destroy', ['project' => $project, 'user' => $target]))
            ->assertRedirect()
            ->assertSessionHas('success', 'Personel dikeluarkan dari proyek.');

        $this->assertFalse($project->users()->whereKey($target->id)->exists());
    }

    public function test_temporary_password_panel_collects_members_until_cleared(): void
    {
        $project = $this->project('PEND01');
        $admin = $this->member($project, 'NRPPENDADM', ProjectRole::ProjectAdmin);

        $this->actingAs($admin)
            ->withSession([ActiveProjectService::SESSION_KEY => $project->id])
            ->post(route('setup.members.store', $project), [
                'nrp' => 'NRPPEND001',
                'name' => 'Personel Satu',
                'position_title' => 'Staff',
                'job_title_level' => 4,
                'mode' => 'manage',
            ])
            ->assertRedirect();

        $this->post(route('setup.members.store', $project), [
            'nrp' => 'NRPPEND002',
            'name' => 'Personel Dua',
            'position_title' => 'Staff',
            'job_title_level' => 4,
            'mode' => 'manage',
        ])->assertRedirect();

        $this->assertCount(2, session('pending_temporary_passwords'));

        $this->get(route('projects.setup.edit', [
            'project' => $project,
            'tab' => 'personnel',
        ]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('pending_temporary_passwords', 2));

        $this->post(route('setup.members.temporary-passwords.clear', $project))
            ->assertRedirect()
            ->assertSessionHas('success', 'Password sementara disembunyikan.');

        $this->get(route('projects.setup.edit', [
            'project' => $project,
            'tab' => 'personnel',
        ]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('pending_temporary_passwords', []));
    }

    public function test_temporary_password_disappears_after_member_changes_password(): void
    {
        $project = $this->project('PEND02');
        $admin = $this->member($project, 'NRPPENDADM2', ProjectRole::ProjectAdmin);

        $this->actingAs($admin)
            ->withSession([ActiveProjectService::SESSION_KEY => $project->id])
            ->post(route('setup.members.store', $project), [
                'nrp' => 'NRPPEND003',
                'name' => 'Personel Tiga',
                'position_title' => 'Staff',
                'job_title_level' => 4,
                'mode' => 'manage',
            ])
            ->assertRedirect();

        $target = User::query()->where('nrp', 'NRPPEND003')->firstOrFail();
        $target->update([
            'last_login_at' => now(),
            'must_change_password' => false,
        ]);

        $this->get(route('projects.setup.edit', [
            'project' => $project,
            'tab' => 'personnel',
        ]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('pending_temporary_passwords', []));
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

    /** @param array<string, mixed> $attributes */
    private function member(
        Project $project,
        string $nrp,
        ProjectRole $role,
        array $attributes = [],
    ): User {
        $pivotPositionTitle = $attributes['pivot_position_title'] ?? 'Personel';
        unset($attributes['pivot_position_title']);

        $user = User::factory()->create(array_merge([
            'nrp' => $nrp,
            'system_role' => SystemRole::User,
            'last_login_at' => now(),
            'job_title_level' => 4,
        ], $attributes));

        $project->users()->attach($user->id, [
            'role' => $role->value,
            'position_title' => $pivotPositionTitle,
        ]);

        return $user;
    }
}
