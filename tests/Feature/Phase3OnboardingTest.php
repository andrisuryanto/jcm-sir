<?php

namespace Tests\Feature;

use App\Actions\ChangeProjectMemberRoleAction;
use App\Actions\RemoveProjectMemberAction;
use App\Enums\ProjectMemberAction;
use App\Enums\ProjectRole;
use App\Enums\ProjectStatus;
use App\Enums\SystemRole;
use App\Models\InspectionCategory;
use App\Models\MemoAspect;
use App\Models\Project;
use App\Models\User;
use App\Services\ActiveProjectService;
use App\Services\ProjectSetupService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class Phase3OnboardingTest extends TestCase
{
    use RefreshDatabase;

    public function test_system_admin_can_create_project_and_assign_project_admin(): void
    {
        $admin = User::factory()->systemAdmin()->create();

        $this->actingAs($admin)
            ->post(route('admin.projects.store'), [
                'code' => 'TEST',
                'name' => 'Proyek Uji',
                'number_format' => 'SIR/{seq}/{code}/{year}',
                'memo_number_format' => 'MEMO/{seq}/{code}/{year}',
            ])
            ->assertRedirect()
            ->assertSessionHas('success', 'Proyek berhasil dibuat. Silakan tunjuk Admin Proyek di halaman detail.');

        $project = Project::query()->where('code', 'TEST')->firstOrFail();
        $this->assertSame(ProjectStatus::Setup, $project->status);

        $response = $this->post(route('admin.projects.assign-admin', $project), [
            'nrp' => 'NRPA001',
            'name' => 'Admin Proyek Uji',
        ]);
        $response->assertRedirect(route('auth.temporary-password'));
        $response->assertSessionHas('temporary_password');
        $response->assertSessionHas('temporary_password_redirect', route('admin.projects.show', $project));
        $this->get(route('auth.temporary-password'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('auth/temporary-password')
                ->where('redirect_to', route('admin.projects.show', $project)));
        $this->assertTrue($project->fresh()->users()
            ->where('nrp', 'NRPA001')
            ->wherePivot('role', ProjectRole::ProjectAdmin->value)
            ->exists());
    }

    public function test_assigning_existing_user_as_project_admin_keeps_existing_password(): void
    {
        $admin = User::factory()->systemAdmin()->create();
        $project = $this->project('EXPA', ProjectStatus::Setup);
        $existingUser = User::factory()->create([
            'nrp' => 'NRPEXA001',
            'password' => Hash::make('password-lama'),
        ]);

        $this->actingAs($admin)
            ->post(route('admin.projects.assign-admin', $project), [
                'nrp' => $existingUser->nrp,
            ])
            ->assertRedirect()
            ->assertSessionHas('success', 'Admin Proyek berhasil ditunjuk. Akun yang sudah ada tetap memakai password saat ini.');

        $this->assertTrue(Hash::check('password-lama', $existingUser->fresh()->password));
    }

    public function test_inspector_can_access_active_project_without_archived_method_error(): void
    {
        $project = $this->project('ACTV', ProjectStatus::Active);
        $inspector = $this->member($project, 'NRPACTV001', ProjectRole::Inspector);

        $this->actingAs($inspector)
            ->withSession([ActiveProjectService::SESSION_KEY => $project->id])
            ->get(route('home'))
            ->assertOk();
    }

    public function test_user_with_job_level_two_cannot_be_added_as_project_member(): void
    {
        $project = $this->project('LV2', ProjectStatus::Setup);
        $projectAdmin = $this->member($project, 'NRPLV2ADM', ProjectRole::ProjectAdmin);
        $seniorLeader = User::factory()->seniorLeader()->create(['nrp' => 'NRPLV2001']);

        $this->actingAs($projectAdmin)
            ->withSession([ActiveProjectService::SESSION_KEY => $project->id])
            ->post(route('setup.members.store', $project), [
                'nrp' => $seniorLeader->nrp,
                'role' => ProjectRole::Inspector->value,
                'confirm_existing' => true,
            ])
            ->assertSessionHasErrors('nrp');

        $this->assertFalse($project->users()->whereKey($seniorLeader->id)->exists());
    }

    public function test_job_level_above_four_is_rejected_for_project_member(): void
    {
        $project = $this->project('LV9', ProjectStatus::Setup);
        $projectAdmin = $this->member($project, 'NRPLV9ADM', ProjectRole::ProjectAdmin);

        $this->actingAs($projectAdmin)
            ->withSession([ActiveProjectService::SESSION_KEY => $project->id])
            ->post(route('setup.members.store', $project), [
                'nrp' => 'NRPLV9001',
                'name' => 'Karyawan Level Sembilan',
                'role' => ProjectRole::Inspector->value,
                'position_title' => 'Staff',
                'job_title_level' => 9,
            ])
            ->assertSessionHasErrors('job_title_level');
    }

    public function test_new_account_with_job_level_two_cannot_be_added_as_project_member(): void
    {
        $project = $this->project('LV2NEW', ProjectStatus::Setup);
        $projectAdmin = $this->member($project, 'NRPLV2ADM2', ProjectRole::ProjectAdmin);

        $this->actingAs($projectAdmin)
            ->withSession([ActiveProjectService::SESSION_KEY => $project->id])
            ->post(route('setup.members.store', $project), [
                'nrp' => 'NRPLV2002',
                'name' => 'Pimpinan Level 2',
                'role' => ProjectRole::Inspector->value,
                'job_title_level' => 2,
            ])
            ->assertSessionHasErrors('job_title_level');

        $this->assertFalse(User::query()->where('nrp', 'NRPLV2002')->exists());
    }

    public function test_job_title_level_three_derives_coordinator_role(): void
    {
        $project = $this->project('ROLE3', ProjectStatus::Setup);
        $projectAdmin = $this->member($project, 'NRPROLE3ADM', ProjectRole::ProjectAdmin);

        $this->actingAs($projectAdmin)
            ->withSession([ActiveProjectService::SESSION_KEY => $project->id])
            ->post(route('setup.members.store', $project), [
                'nrp' => 'NRPROLE3001',
                'name' => 'Kepala Bagian Satu',
                'position_title' => 'Kepala Bagian',
                'job_title_level' => 3,
            ])
            ->assertRedirect(route('setup.show', ['project' => $project, 'step' => 1]));

        $member = User::query()->where('nrp', 'NRPROLE3001')->firstOrFail();
        $this->assertTrue($project->users()
            ->whereKey($member->id)
            ->wherePivot('role', ProjectRole::Coordinator->value)
            ->exists());
    }

    public function test_job_title_level_four_derives_inspector_and_ignores_client_role(): void
    {
        $project = $this->project('ROLE4', ProjectStatus::Setup);
        $projectAdmin = $this->member($project, 'NRPROLE4ADM', ProjectRole::ProjectAdmin);

        $this->actingAs($projectAdmin)
            ->withSession([ActiveProjectService::SESSION_KEY => $project->id])
            ->post(route('setup.members.store', $project), [
                'nrp' => 'NRPROLE4001',
                'name' => 'Staff Satu',
                'role' => ProjectRole::ProjectAdmin->value,
                'position_title' => 'Staff',
                'job_title_level' => 4,
            ])
            ->assertRedirect(route('setup.show', ['project' => $project, 'step' => 1]));

        $member = User::query()->where('nrp', 'NRPROLE4001')->firstOrFail();
        $this->assertTrue($project->users()
            ->whereKey($member->id)
            ->wherePivot('role', ProjectRole::Inspector->value)
            ->exists());
        $this->assertFalse($project->users()
            ->whereKey($member->id)
            ->wherePivot('role', ProjectRole::ProjectAdmin->value)
            ->exists());
    }

    public function test_adding_new_member_keeps_temporary_password_in_pending_list(): void
    {
        $project = $this->project('PASW', ProjectStatus::Active);
        $projectAdmin = $this->member($project, 'NRPPASWADM', ProjectRole::ProjectAdmin);

        $this->actingAs($projectAdmin)
            ->withSession([ActiveProjectService::SESSION_KEY => $project->id])
            ->post(route('setup.members.store', $project), [
                'nrp' => 'NRPPASW001',
                'name' => 'Personel Baru',
                'position_title' => 'Staff',
                'job_title_level' => 4,
                'mode' => 'manage',
            ])
            ->assertRedirect(route('projects.setup.edit', [
                'project' => $project,
                'tab' => 'personnel',
            ]))
            ->assertSessionHas('pending_temporary_passwords')
            ->assertSessionMissing('temporary_password');

        $pending = session('pending_temporary_passwords');
        $this->assertCount(1, $pending);
        $this->assertSame('NRPPASW001', $pending[0]['nrp']);
        $this->assertSame(10, strlen($pending[0]['password']));

        $this->get(route('projects.setup.edit', [
            'project' => $project,
            'tab' => 'personnel',
        ]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('pending_temporary_passwords.0.nrp', 'NRPPASW001')
                ->where('pending_temporary_passwords.0.password', $pending[0]['password']));
    }

    public function test_existing_member_role_and_position_are_derived_from_user_profile(): void
    {
        $project = $this->project('ROLEEX', ProjectStatus::Setup);
        $projectAdmin = $this->member($project, 'NRPROLEEXADM', ProjectRole::ProjectAdmin);
        $existingUser = User::factory()->create([
            'nrp' => 'NRPROLEEX01',
            'position_title' => 'Deputy CM',
            'job_title_level' => 3,
        ]);

        $this->actingAs($projectAdmin)
            ->withSession([ActiveProjectService::SESSION_KEY => $project->id])
            ->post(route('setup.members.store', $project), [
                'nrp' => $existingUser->nrp,
            ])
            ->assertSessionHas('member_confirmation.role', ProjectRole::Coordinator->value)
            ->assertSessionHas('member_confirmation.job_title_level', 3);

        $this->actingAs($projectAdmin)
            ->withSession([ActiveProjectService::SESSION_KEY => $project->id])
            ->post(route('setup.members.store', $project), [
                'nrp' => $existingUser->nrp,
                'confirm_existing' => true,
            ])
            ->assertRedirect(route('setup.show', ['project' => $project, 'step' => 1]));

        $this->assertTrue($project->users()
            ->whereKey($existingUser->id)
            ->wherePivot('role', ProjectRole::Coordinator->value)
            ->wherePivot('position_title', 'Deputy CM')
            ->exists());
    }

    public function test_existing_user_can_be_readded_with_the_same_email(): void
    {
        $project = $this->project('READD', ProjectStatus::Active);
        $projectAdmin = $this->member($project, 'NRPREADDADM', ProjectRole::ProjectAdmin);
        $existingUser = User::factory()->create([
            'nrp' => 'NRPREADD01',
            'email' => 'same-email@example.test',
            'position_title' => 'Staff',
            'job_title_level' => 4,
        ]);

        $this->actingAs($projectAdmin)
            ->withSession([ActiveProjectService::SESSION_KEY => $project->id])
            ->post(route('setup.members.store', $project), [
                'nrp' => $existingUser->nrp,
                'name' => $existingUser->name,
                'email' => $existingUser->email,
                'position_title' => $existingUser->position_title,
                'job_title_level' => 4,
                'mode' => 'manage',
            ])
            ->assertSessionDoesntHaveErrors()
            ->assertSessionHas('member_confirmation.nrp', $existingUser->nrp);

        $this->actingAs($projectAdmin)
            ->withSession([ActiveProjectService::SESSION_KEY => $project->id])
            ->post(route('setup.members.store', $project), [
                'nrp' => $existingUser->nrp,
                'email' => $existingUser->email,
                'confirm_existing' => true,
                'mode' => 'manage',
            ])
            ->assertRedirect(route('projects.setup.edit', [
                'project' => $project,
                'tab' => 'personnel',
            ]));

        $this->assertTrue($project->users()->whereKey($existingUser->id)->exists());
    }

    public function test_user_with_job_level_two_cannot_be_assigned_as_project_admin(): void
    {
        $admin = User::factory()->systemAdmin()->create();
        $project = $this->project('LV2PA', ProjectStatus::Setup);
        $seniorLeader = User::factory()->seniorLeader()->create(['nrp' => 'NRPLV2PA01']);

        $this->actingAs($admin)
            ->post(route('admin.projects.assign-admin', $project), [
                'nrp' => $seniorLeader->nrp,
                'name' => $seniorLeader->name,
            ])
            ->assertSessionHasErrors('nrp');

        $this->assertFalse($project->users()->whereKey($seniorLeader->id)->exists());
    }

    public function test_project_admin_cannot_manage_members_of_another_project(): void
    {
        $project = $this->project('OWN', ProjectStatus::Active);
        $other = $this->project('OTHER', ProjectStatus::Active);
        $projectAdmin = $this->member($project, 'NRPOWN001', ProjectRole::ProjectAdmin);

        $this->actingAs($projectAdmin)
            ->withSession([ActiveProjectService::SESSION_KEY => $project->id])
            ->post(route('setup.members.store', $other), [
                'nrp' => 'NRPNEW001',
                'name' => 'Personel Baru',
                'role' => ProjectRole::Inspector->value,
            ])
            ->assertForbidden();
    }

    public function test_project_admin_can_reset_password_of_never_logged_in_member(): void
    {
        $project = $this->project('RESET', ProjectStatus::Setup);
        $projectAdmin = $this->member($project, 'NRPADM001', ProjectRole::ProjectAdmin);
        $target = $this->member($project, 'NRPNEW002', ProjectRole::Inspector, null);

        $response = $this->actingAs($projectAdmin)
            ->withSession([ActiveProjectService::SESSION_KEY => $project->id])
            ->post(route('setup.members.reset-password', [
                'project' => $project,
                'user' => $target,
            ]));
        $response->assertRedirect(route('auth.temporary-password'));
        $response->assertSessionHas('temporary_password');
        $response->assertSessionHas('temporary_password_redirect', route('projects.setup.edit', [
            'project' => $project,
            'tab' => 'personnel',
        ]));
        $this->get(route('auth.temporary-password'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('auth/temporary-password')
                ->where('redirect_to', route('projects.setup.edit', [
                    'project' => $project,
                    'tab' => 'personnel',
                ])));
        $this->assertTrue($target->fresh()->must_change_password);
    }

    public function test_project_admin_cannot_reset_password_of_logged_in_member(): void
    {
        $project = $this->project('RESET2', ProjectStatus::Setup);
        $projectAdmin = $this->member($project, 'NRPADM002', ProjectRole::ProjectAdmin);
        $target = $this->member($project, 'NRPOLD002', ProjectRole::Inspector, now());

        $this->actingAs($projectAdmin)
            ->withSession([ActiveProjectService::SESSION_KEY => $project->id])
            ->post(route('setup.members.reset-password', [
                'project' => $project,
                'user' => $target,
            ]))
            ->assertForbidden();
    }

    public function test_system_admin_password_reset_returns_to_user_management(): void
    {
        $admin = User::factory()->systemAdmin()->create();
        $target = User::factory()->create(['last_login_at' => null]);

        $this->actingAs($admin)
            ->post(route('admin.users.reset-password'), [
                'user_id' => $target->id,
            ])
            ->assertRedirect(route('auth.temporary-password'));

        $this->get(route('auth.temporary-password'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('auth/temporary-password')
                ->where('redirect_to', route('admin.users.index')));
    }

    public function test_setup_project_cannot_create_inspection(): void
    {
        $project = $this->project('SETUP', ProjectStatus::Setup);
        $projectAdmin = $this->member($project, 'NRPSETUP1', ProjectRole::ProjectAdmin);

        $this->actingAs($projectAdmin)
            ->withSession([ActiveProjectService::SESSION_KEY => $project->id])
            ->get(route('findings.create'))
            ->assertRedirect(route('projects.select'));
    }

    public function test_project_admin_selecting_setup_project_is_sent_to_setup(): void
    {
        $project = $this->project('RESUME', ProjectStatus::Setup);
        $projectAdmin = $this->member($project, 'NRPRESUME01', ProjectRole::ProjectAdmin);

        $this->actingAs($projectAdmin)
            ->post(route('projects.select.store'), ['project_id' => $project->id])
            ->assertRedirect(route('setup.show', $project))
            ->assertSessionHas(ActiveProjectService::SESSION_KEY, $project->id);
    }

    public function test_selecting_active_project_still_goes_home(): void
    {
        $project = $this->project('SELACT', ProjectStatus::Active);
        $inspector = $this->member($project, 'NRPSELACT01', ProjectRole::Inspector);

        $this->actingAs($inspector)
            ->post(route('projects.select.store'), ['project_id' => $project->id])
            ->assertRedirect(route('home'));
    }

    public function test_last_project_admin_cannot_be_removed(): void
    {
        $project = $this->project('LASTADM', ProjectStatus::Active);
        $projectAdmin = $this->member($project, 'NRPLAST01', ProjectRole::ProjectAdmin);

        try {
            app(RemoveProjectMemberAction::class)->execute($projectAdmin, $project, $projectAdmin);
            $this->fail('Admin Proyek terakhir berhasil dikeluarkan.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('member', $exception->errors());
        }
    }

    public function test_last_project_admin_cannot_be_demoted(): void
    {
        $project = $this->project('LASTDM2', ProjectStatus::Active);
        $projectAdmin = $this->member($project, 'NRPLAST02', ProjectRole::ProjectAdmin);

        try {
            app(ChangeProjectMemberRoleAction::class)->execute($projectAdmin, $project, $projectAdmin, [
                'role' => ProjectRole::Inspector->value,
            ]);
            $this->fail('Admin Proyek terakhir berhasil diturunkan.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('role', $exception->errors());
        }
    }

    public function test_adding_new_nrp_creates_account_with_temporary_password(): void
    {
        $project = $this->project('NEWMEM', ProjectStatus::Setup);
        $projectAdmin = $this->member($project, 'NRPADM3', ProjectRole::ProjectAdmin);

        $this->actingAs($projectAdmin)
            ->withSession([ActiveProjectService::SESSION_KEY => $project->id])
            ->post(route('setup.members.store', $project), [
                'nrp' => 'NRPBRAND01',
                'name' => 'Personel Baru',
                'role' => ProjectRole::Inspector->value,
                'position' => 'Inspector',
            ])
            ->assertRedirect(route('setup.show', ['project' => $project, 'step' => 1]));

        $user = User::query()->where('nrp', 'NRPBRAND01')->firstOrFail();
        $pendingPasswords = $this->app['session']->get('pending_temporary_passwords');

        $this->assertCount(1, $pendingPasswords);
        $temporaryPassword = $pendingPasswords[0]['password'];
        $this->assertNotNull($temporaryPassword);
        $this->assertTrue(Hash::check($temporaryPassword, $user->password));
        $this->assertTrue($user->must_change_password);
        $this->assertTrue($project->users()->whereKey($user->id)
            ->wherePivot('role', ProjectRole::Inspector->value)->exists());
    }

    public function test_login_uses_nrp_and_forces_password_change(): void
    {
        $user = User::factory()->create([
            'password' => Hash::make('secret123'),
            'must_change_password' => true,
        ]);

        $this->post(route('login.store'), [
            'nrp' => strtolower($user->nrp),
            'password' => 'secret123',
        ])->assertRedirect(route('home'));

        $this->assertAuthenticatedAs($user);
        $this->get(route('home'))->assertRedirect(route('password.change'));
    }

    public function test_system_admin_is_redirected_to_admin_dashboard_after_login(): void
    {
        $admin = User::factory()->systemAdmin()->create([
            'password' => Hash::make('secret123'),
        ]);

        $this->post(route('login.store'), [
            'nrp' => $admin->nrp,
            'password' => 'secret123',
        ])->assertRedirect(route('admin.dashboard'));
    }

    public function test_only_system_admin_can_view_admin_dashboard(): void
    {
        $admin = User::factory()->systemAdmin()->create();

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk();

        $this->actingAs(User::factory()->create())
            ->get(route('admin.dashboard'))
            ->assertForbidden();
    }

    public function test_system_admin_is_redirected_away_from_operational_home(): void
    {
        $admin = User::factory()->systemAdmin()->create();

        $this->actingAs($admin)
            ->get(route('home'))
            ->assertRedirect(route('admin.dashboard'));
    }

    public function test_project_detail_includes_all_project_members(): void
    {
        $systemAdmin = User::factory()->systemAdmin()->create();
        $project = $this->project('MEMB', ProjectStatus::Active);
        $projectAdmin = $this->member($project, 'NRPMEMBADM', ProjectRole::ProjectAdmin);
        $inspector = $this->member($project, 'NRPMEMBINS', ProjectRole::Inspector);

        $this->actingAs($systemAdmin)
            ->get(route('admin.projects.show', $project))
            ->assertInertia(fn (Assert $page) => $page
                ->component('admin/projects/show')
                ->has('project', fn (Assert $page) => $page
                    ->has('members', 2, fn (Assert $page) => $page
                        ->where('nrp', $projectAdmin->nrp)
                        ->where('role_label', 'Admin Proyek')
                        ->etc()
                    )
                    ->where('members.1.nrp', $inspector->nrp)
                    ->etc()
                )
            );
    }

    public function test_project_admin_cannot_be_assigned_to_active_project(): void
    {
        $systemAdmin = User::factory()->systemAdmin()->create();
        $project = $this->project('LOCK', ProjectStatus::Active);

        $this->actingAs($systemAdmin)
            ->post(route('admin.projects.assign-admin', $project), [
                'nrp' => 'NRPLCK001',
                'name' => 'Admin Proyek Baru',
            ])
            ->assertSessionHasErrors('project');
    }

    public function test_project_admin_can_open_project_settings_page(): void
    {
        $project = $this->project('SETP', ProjectStatus::Active);
        $projectAdmin = $this->member($project, 'NRPSETPADM', ProjectRole::ProjectAdmin);

        $this->actingAs($projectAdmin)
            ->withSession([ActiveProjectService::SESSION_KEY => $project->id])
            ->get(route('projects.setup.edit', $project))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('setup/settings')
                ->where('mode', 'manage')
                ->where('tab', 'personnel')
                ->where('stepRules.1.canSkip', false)
                ->where('stepRules.2.canSkip', false)
                ->where('stepRules.3.canSkip', true)
                ->where('stepRules.4.canSkip', false)
            );
    }

    public function test_project_settings_supports_tab_query(): void
    {
        $project = $this->project('SETT', ProjectStatus::Active);
        $projectAdmin = $this->member($project, 'NRPSETTADM', ProjectRole::ProjectAdmin);

        $this->actingAs($projectAdmin)
            ->withSession([ActiveProjectService::SESSION_KEY => $project->id])
            ->get(route('projects.setup.edit', ['project' => $project, 'tab' => 'format']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('setup/settings')
                ->where('tab', 'format')
                ->where('step', 3)
            );
    }

    public function test_project_settings_redirects_to_active_project_setup(): void
    {
        $project = $this->project('SETR', ProjectStatus::Active);
        $projectAdmin = $this->member($project, 'NRPSETRADM', ProjectRole::ProjectAdmin);

        $this->actingAs($projectAdmin)
            ->withSession([ActiveProjectService::SESSION_KEY => $project->id])
            ->get(route('projects.settings'))
            ->assertRedirect(route('projects.setup.edit', $project));
    }

    public function test_inspector_cannot_open_project_settings_page(): void
    {
        $project = $this->project('SETI', ProjectStatus::Active);
        $inspector = $this->member($project, 'NRPSETIINS', ProjectRole::Inspector);

        $this->actingAs($inspector)
            ->withSession([ActiveProjectService::SESSION_KEY => $project->id])
            ->get(route('projects.setup.edit', $project))
            ->assertForbidden();
    }

    public function test_step_rules_follow_checklist_completion(): void
    {
        $project = $this->project('RULE', ProjectStatus::Setup);
        $projectAdmin = $this->member($project, 'NRPRULEADM', ProjectRole::ProjectAdmin);
        $this->member($project, 'NRPRULEINS', ProjectRole::Inspector);

        $setup = app(ProjectSetupService::class);
        $setup->syncCategories($project, [
            ['name' => 'SIR', 'sort_order' => 1, 'is_active' => true],
        ]);
        $setup->syncAspects($project, [
            ['name' => 'Memo', 'sort_order' => 1, 'is_active' => true],
        ]);

        $this->actingAs($projectAdmin)
            ->withSession([ActiveProjectService::SESSION_KEY => $project->id])
            ->get(route('setup.show', $project))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('stepRules.1.canContinue', true)
                ->where('stepRules.2.canContinue', true)
                ->where('stepRules.3.canContinue', true)
                ->where('stepRules.4.canContinue', false)
            );
    }

    public function test_setup_cannot_skip_to_later_step_before_prerequisites(): void
    {
        $project = $this->project('SKIP', ProjectStatus::Setup);
        $projectAdmin = $this->member($project, 'NRPSKIPADM', ProjectRole::ProjectAdmin);

        $this->actingAs($projectAdmin)
            ->withSession([ActiveProjectService::SESSION_KEY => $project->id])
            ->get(route('setup.show', ['project' => $project, 'step' => 3]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->where('step', 1));
    }

    public function test_coordinator_satisfies_inspection_creator_checklist(): void
    {
        $project = $this->project('COOR', ProjectStatus::Setup);
        $projectAdmin = $this->member($project, 'NRPCORADM', ProjectRole::ProjectAdmin);
        $this->member($project, 'NRPCORCOO', ProjectRole::Coordinator);

        $this->actingAs($projectAdmin)
            ->withSession([ActiveProjectService::SESSION_KEY => $project->id])
            ->get(route('setup.show', $project))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('checklist.1.key', 'inspection_creator')
                ->where('checklist.1.passed', true)
                ->where('stepRules.1.canContinue', true)
            );
    }

    public function test_saving_categories_twice_does_not_duplicate_rows(): void
    {
        $project = $this->project('DUP', ProjectStatus::Active);
        $projectAdmin = $this->member($project, 'NRPDUPADM', ProjectRole::ProjectAdmin);

        $payload = [
            'categories' => [
                ['name' => 'MEP', 'sort_order' => 1, 'is_active' => true],
            ],
            'aspects' => [
                ['name' => 'Kebersihan', 'sort_order' => 1, 'is_active' => true],
            ],
            'mode' => 'manage',
        ];

        $this->actingAs($projectAdmin)
            ->withSession([ActiveProjectService::SESSION_KEY => $project->id])
            ->put(route('setup.categories.update', $project), $payload)
            ->assertRedirect(route('projects.setup.edit', ['project' => $project, 'tab' => 'categories']));

        $this->actingAs($projectAdmin)
            ->withSession([ActiveProjectService::SESSION_KEY => $project->id])
            ->put(route('setup.categories.update', $project), $payload)
            ->assertRedirect(route('projects.setup.edit', ['project' => $project, 'tab' => 'categories']));

        $this->assertSame(1, InspectionCategory::query()
            ->where('project_id', $project->id)
            ->where('name', 'MEP')
            ->count());
        $this->assertSame(1, MemoAspect::query()
            ->where('project_id', $project->id)
            ->where('name', 'Kebersihan')
            ->count());
    }

    public function test_saving_categories_in_wizard_mode_advances_to_number_format_step(): void
    {
        $project = $this->project('CATW', ProjectStatus::Setup);
        $projectAdmin = $this->member($project, 'NRPCATWADM', ProjectRole::ProjectAdmin);

        $this->actingAs($projectAdmin)
            ->withSession([ActiveProjectService::SESSION_KEY => $project->id])
            ->put(route('setup.categories.update', $project), [
                'categories' => [
                    ['name' => 'MEP', 'sort_order' => 1, 'is_active' => true],
                ],
                'aspects' => [
                    ['name' => 'Kebersihan', 'sort_order' => 1, 'is_active' => true],
                ],
                'mode' => 'wizard',
            ])
            ->assertRedirect(route('setup.show', ['project' => $project, 'step' => 3]));
    }

    public function test_saving_number_format_in_wizard_mode_advances_to_activation_step(): void
    {
        $project = $this->project('FMTW', ProjectStatus::Setup);
        $projectAdmin = $this->member($project, 'NRPFMTWADM', ProjectRole::ProjectAdmin);

        $this->actingAs($projectAdmin)
            ->withSession([ActiveProjectService::SESSION_KEY => $project->id])
            ->put(route('setup.number-format.update', $project), [
                'number_format' => 'SIR/{seq}/{code}/{year}',
                'memo_number_format' => 'MEMO/{seq}/{code}/{year}',
                'settings' => ['report_title' => 'Laporan'],
                'mode' => 'wizard',
            ])
            ->assertRedirect(route('setup.show', ['project' => $project, 'step' => 4]));
    }

    public function test_saving_number_format_in_manage_mode_returns_to_project_settings(): void
    {
        $project = $this->project('SETM', ProjectStatus::Active);
        $projectAdmin = $this->member($project, 'NRPSETMADM', ProjectRole::ProjectAdmin);

        $this->actingAs($projectAdmin)
            ->withSession([ActiveProjectService::SESSION_KEY => $project->id])
            ->put(route('setup.number-format.update', $project), [
                'number_format' => 'SIR/{seq}/{code}/{year}',
                'memo_number_format' => 'MEMO/{seq}/{code}/{year}',
                'settings' => ['report_title' => 'Laporan'],
                'mode' => 'manage',
            ])
            ->assertRedirect(route('projects.setup.edit', ['project' => $project, 'tab' => 'format']))
            ->assertSessionHas('success', 'Format nomor dan kop laporan berhasil disimpan.');
    }

    public function test_user_can_change_temporary_password(): void
    {
        $user = User::factory()->create([
            'password' => Hash::make('password-lama'),
            'must_change_password' => true,
        ]);

        $this->actingAs($user)
            ->post(route('password.change.store'), [
                'current_password' => 'password-lama',
                'password' => 'password-baru',
                'password_confirmation' => 'password-baru',
            ])
            ->assertRedirect(route('home'))
            ->assertSessionHas('success', 'Password berhasil diganti.');

        $this->assertFalse($user->fresh()->must_change_password);
        $this->assertTrue(Hash::check('password-baru', $user->fresh()->password));
    }

    public function test_project_admin_is_sent_to_setup_after_password_change(): void
    {
        $project = $this->project('SETP', ProjectStatus::Setup);
        $projectAdmin = $this->member($project, 'NRPSETP001', ProjectRole::ProjectAdmin);
        $projectAdmin->forceFill([
            'password' => Hash::make('password-lama'),
            'must_change_password' => true,
        ])->save();

        $this->actingAs($projectAdmin)
            ->post(route('password.change.store'), [
                'current_password' => 'password-lama',
                'password' => 'password-baru',
                'password_confirmation' => 'password-baru',
            ])
            ->assertRedirect(route('setup.show', ['project' => $project]))
            ->assertSessionHas('success', 'Password berhasil diganti.');
    }

    public function test_system_admin_is_sent_to_dashboard_after_password_change(): void
    {
        $admin = User::factory()->systemAdmin()->create([
            'password' => Hash::make('password-lama'),
            'must_change_password' => true,
        ]);

        $this->actingAs($admin)
            ->post(route('password.change.store'), [
                'current_password' => 'password-lama',
                'password' => 'password-baru',
                'password_confirmation' => 'password-baru',
            ])
            ->assertRedirect(route('admin.dashboard'))
            ->assertSessionHas('success', 'Password berhasil diganti.');
    }

    public function test_system_admin_can_reactivate_inactive_user(): void
    {
        $admin = User::factory()->systemAdmin()->create();
        $target = User::factory()->create(['is_active' => false]);

        $this->actingAs($admin)
            ->post(route('admin.users.activate', $target))
            ->assertRedirect()
            ->assertSessionHas('success', 'Akun diaktifkan kembali.');

        $this->assertTrue($target->fresh()->is_active);
        $this->assertDatabaseHas('project_member_logs', [
            'project_id' => null,
            'user_id' => $target->id,
            'actor_id' => $admin->id,
            'action' => ProjectMemberAction::AccountReactivated->value,
        ]);
    }

    public function test_non_admin_cannot_reactivate_user(): void
    {
        $target = User::factory()->create(['is_active' => false]);

        $this->actingAs(User::factory()->create())
            ->post(route('admin.users.activate', $target))
            ->assertForbidden();
    }

    private function project(string $code, ProjectStatus $status): Project
    {
        return Project::create([
            'code' => $code,
            'name' => 'Proyek '.$code,
            'status' => $status,
            'number_format' => 'SIR/{seq}/{code}/{year}',
            'memo_number_format' => 'MEMO/{seq}/{code}/{year}',
        ]);
    }

    private function member(
        Project $project,
        string $nrp,
        ProjectRole $role,
        mixed $lastLoginAt = null,
    ): User {
        $user = User::factory()->create([
            'nrp' => $nrp,
            'system_role' => SystemRole::User,
            'last_login_at' => func_num_args() < 4 ? now() : $lastLoginAt,
        ]);

        $project->users()->attach($user->id, [
            'role' => $role->value,
            'position_title' => 'Personel',
        ]);

        return $user;
    }
}
