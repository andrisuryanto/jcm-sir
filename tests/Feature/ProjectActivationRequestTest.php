<?php

namespace Tests\Feature;

use App\Enums\ProjectActivationRequestStatus;
use App\Enums\ProjectStatus;
use App\Models\Project;
use App\Models\ProjectActivationRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ProjectActivationRequestTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_can_view_project_activation_request_form(): void
    {
        $this->get(route('project-activation-request.create'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('project-activation-requests/create'));
    }

    public function test_guest_can_submit_project_activation_request(): void
    {
        $this->post(route('project-activation-request.store'), [
            'project_code' => ' 001 ',
            'requester_nrp' => ' nrp00123 ',
            'requester_name' => ' Budi Santoso ',
        ])
            ->assertRedirect(route('project-activation-request.create'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('project_activation_requests', [
            'project_code' => '001',
            'requester_nrp' => 'NRP00123',
            'requester_name' => 'Budi Santoso',
            'status' => ProjectActivationRequestStatus::Pending->value,
            'processed_at' => null,
            'processed_by' => null,
        ]);
    }

    /** @return array<string, array{string}> */
    public static function invalidProjectCodes(): array
    {
        return [
            'two digits' => ['01'],
            'four digits' => ['1234'],
            'letters' => ['ABC'],
            'mixed' => ['0A1'],
        ];
    }

    #[DataProvider('invalidProjectCodes')]
    public function test_project_code_must_be_exactly_three_digits(string $code): void
    {
        $this->post(route('project-activation-request.store'), [
            'project_code' => $code,
            'requester_nrp' => 'NRP00123',
            'requester_name' => 'Budi Santoso',
        ])->assertSessionHasErrors('project_code');

        $this->assertDatabaseCount('project_activation_requests', 0);
    }

    public function test_request_is_rejected_when_project_code_is_already_registered(): void
    {
        $this->project('002');

        $this->post(route('project-activation-request.store'), [
            'project_code' => '002',
            'requester_nrp' => 'NRP00123',
            'requester_name' => 'Budi Santoso',
        ])->assertSessionHasErrors('project_code');

        $this->assertDatabaseCount('project_activation_requests', 0);
    }

    public function test_request_is_rejected_when_another_pending_request_exists_for_same_code(): void
    {
        ProjectActivationRequest::factory()->create([
            'project_code' => '003',
            'status' => ProjectActivationRequestStatus::Pending,
        ]);

        $this->post(route('project-activation-request.store'), [
            'project_code' => '003',
            'requester_nrp' => 'NRP00456',
            'requester_name' => 'Siti Aminah',
        ])->assertSessionHasErrors('project_code');

        $this->assertDatabaseCount('project_activation_requests', 1);
    }

    public function test_system_admin_can_view_and_filter_activation_requests(): void
    {
        $admin = User::factory()->systemAdmin()->create();
        $pending = ProjectActivationRequest::factory()->create([
            'project_code' => '004',
            'requester_nrp' => 'NRP00456',
            'requester_name' => 'Siti Aminah',
        ]);
        ProjectActivationRequest::factory()->processed()->create([
            'project_code' => '005',
            'requester_nrp' => 'NRP00789',
            'requester_name' => 'Budi Hartono',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.project-activation-requests.index', [
                'search' => 'Siti',
                'status' => 'pending',
            ]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('admin/project-activation-requests/index')
                ->where('filters.search', 'Siti')
                ->where('filters.status', 'pending')
                ->has('requests.data', 1)
                ->where('requests.data.0.id', $pending->id)
                ->where('requests.data.0.project_code', '004'));
    }

    public function test_system_admin_can_mark_request_processed_and_pending_again(): void
    {
        $admin = User::factory()->systemAdmin()->create();
        $activationRequest = ProjectActivationRequest::factory()->create();

        $this->actingAs($admin)
            ->post(route('admin.project-activation-requests.processed', $activationRequest))
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseHas('project_activation_requests', [
            'id' => $activationRequest->id,
            'status' => ProjectActivationRequestStatus::Processed->value,
            'processed_by' => $admin->id,
        ]);
        $this->assertNotNull($activationRequest->fresh()->processed_at);

        $this->actingAs($admin)
            ->post(route('admin.project-activation-requests.pending', $activationRequest))
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseHas('project_activation_requests', [
            'id' => $activationRequest->id,
            'status' => ProjectActivationRequestStatus::Pending->value,
            'processed_at' => null,
            'processed_by' => null,
        ]);
    }

    public function test_pending_activation_request_count_badge_is_only_shared_with_system_admin(): void
    {
        ProjectActivationRequest::factory()->count(2)->create();
        ProjectActivationRequest::factory()->processed()->create();

        $this->actingAs(User::factory()->systemAdmin()->create())
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('pending_project_activation_requests_count', 2));

        $this->actingAs(User::factory()->create())
            ->get(route('profile.edit'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('pending_project_activation_requests_count', 0));
    }

    public function test_only_system_admin_can_manage_activation_requests(): void
    {
        $activationRequest = ProjectActivationRequest::factory()->create();

        $this->actingAs(User::factory()->create())
            ->get(route('admin.project-activation-requests.index'))
            ->assertForbidden();

        $this->actingAs(User::factory()->create())
            ->post(route('admin.project-activation-requests.processed', $activationRequest))
            ->assertForbidden();

        $this->assertDatabaseHas('project_activation_requests', [
            'id' => $activationRequest->id,
            'status' => ProjectActivationRequestStatus::Pending->value,
        ]);
    }

    private function project(string $code): Project
    {
        return Project::create([
            'code' => $code,
            'name' => 'Proyek '.$code,
            'status' => ProjectStatus::Setup,
            'number_format' => 'SIR/{seq}/{code}/{year}',
            'memo_number_format' => 'MEMO/{seq}/{code}/{year}',
        ]);
    }
}
