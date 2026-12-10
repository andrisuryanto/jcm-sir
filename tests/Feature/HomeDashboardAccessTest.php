<?php

namespace Tests\Feature;

use App\Enums\ProjectRole;
use App\Enums\ProjectStatus;
use App\Models\Project;
use App\Models\User;
use App\Services\ActiveProjectService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class HomeDashboardAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_shares_create_capability_for_inspector(): void
    {
        $project = $this->project('INS-1');
        $user = $this->member($project, '90000001', ProjectRole::Inspector);

        $this->actingAs($user)
            ->withSession([ActiveProjectService::SESSION_KEY => $project->id])
            ->get(route('home'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('home')
                ->where('can.create_inspection', true)
                ->where('can.create_memo', true));
    }

    public function test_home_does_not_share_create_capability_for_project_admin(): void
    {
        $project = $this->project('ADM-1');
        $user = $this->member($project, '90000002', ProjectRole::ProjectAdmin);

        $this->actingAs($user)
            ->withSession([ActiveProjectService::SESSION_KEY => $project->id])
            ->get(route('home'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('home')
                ->where('can.create_inspection', false)
                ->where('can.create_memo', false));
    }

    public function test_dashboard_redirects_permanently_to_home(): void
    {
        $project = $this->project('RED-1');
        $user = $this->member($project, '90000003', ProjectRole::Inspector);

        $this->actingAs($user)
            ->withSession([ActiveProjectService::SESSION_KEY => $project->id])
            ->get(route('dashboard'))
            ->assertStatus(301)
            ->assertRedirect(route('home'));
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

    private function member(Project $project, string $nrp, ProjectRole $role): User
    {
        $user = User::factory()->create(['nrp' => $nrp]);

        $project->users()->attach($user, [
            'role' => $role->value,
            'position_title' => 'Posisi '.$role->value,
        ]);

        return $user;
    }
}
