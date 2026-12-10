<?php

namespace Tests\Feature;

use App\Enums\ProjectRole;
use App\Enums\ProjectStatus;
use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class AdminUserIndexTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_filter_personnel_by_project(): void
    {
        $admin = User::factory()->systemAdmin()->create();
        $firstProject = $this->project('FLT-1');
        $secondProject = $this->project('FLT-2');
        $firstMember = $this->member($firstProject, 'NRPFLT001');
        $this->member($secondProject, 'NRPFLT002');

        $this->actingAs($admin)
            ->get(route('admin.users.index', ['project_id' => $firstProject->id]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('admin/users/index')
                ->where('filters.project_id', $firstProject->id)
                ->has('users.data', 1)
                ->where('users.data.0.id', $firstMember->id)
                ->has('projects', 2));
    }

    public function test_project_filter_is_combined_with_search(): void
    {
        $admin = User::factory()->systemAdmin()->create();
        $firstProject = $this->project('FLT-3');
        $secondProject = $this->project('FLT-4');
        $matching = $this->member($firstProject, 'NRPFLT010', 'Budi Santoso');
        $this->member($secondProject, 'NRPFLT011', 'Budi Hartono');
        $this->member($firstProject, 'NRPFLT012', 'Siti Aminah');

        $this->actingAs($admin)
            ->get(route('admin.users.index', [
                'search' => 'Budi',
                'project_id' => $firstProject->id,
            ]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('filters.search', 'Budi')
                ->where('filters.project_id', $firstProject->id)
                ->has('users.data', 1)
                ->where('users.data.0.id', $matching->id));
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
        ?string $name = null,
    ): User {
        $user = User::factory()->create([
            'nrp' => $nrp,
            'name' => $name ?? 'Personel '.$nrp,
        ]);

        $project->users()->attach($user, [
            'role' => ProjectRole::Inspector->value,
            'position_title' => 'Inspektur',
        ]);

        return $user;
    }
}
