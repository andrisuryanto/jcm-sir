<?php

namespace Tests\Feature;

use App\Enums\ApprovalDecision;
use App\Enums\ApprovalStatus;
use App\Enums\JobTitleLevel;
use App\Enums\LeadershipRole;
use App\Enums\MemoStatus;
use App\Enums\NotificationEvent;
use App\Enums\ProjectRole;
use App\Models\Approval;
use App\Models\Memo;
use App\Models\User;
use App\Services\ActiveProjectService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class HomeAttentionTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_exposes_attention_items_for_active_project(): void
    {
        $user = User::factory()->create([
            'job_title_level' => JobTitleLevel::ProjectLead->value,
            'leadership_role' => LeadershipRole::ProjectHead,
        ]);
        $overdue = Memo::factory()->create([
            'issued_at' => now()->subDays(5)->toDateString(),
            'deadline_days' => 1,
            'status' => MemoStatus::Open,
            'received_at' => null,
        ]);
        $project = $overdue->project;
        $project->users()->attach($user, ['role' => ProjectRole::ProjectHead->value]);

        Memo::factory()->create([
            'project_id' => $project->id,
            'inspection_id' => $overdue->inspection_id,
            'issued_at' => now()->subDays(2)->toDateString(),
            'deadline_days' => 10,
            'status' => MemoStatus::Open,
            'received_at' => null,
        ]);

        $dueSoon = Memo::factory()->create([
            'project_id' => $project->id,
            'inspection_id' => $overdue->inspection_id,
            'issued_at' => now()->toDateString(),
            'deadline_days' => 3,
            'status' => MemoStatus::Open,
            'received_at' => null,
        ]);

        $pendingMemo = Memo::factory()->create([
            'project_id' => $project->id,
            'inspection_id' => $overdue->inspection_id,
            'document_number' => null,
            'created_by' => $overdue->created_by,
            'approval_status' => ApprovalStatus::Pending,
            'status' => null,
            'issued_at' => null,
        ]);

        Approval::create([
            'project_id' => $project->id,
            'approvable_type' => $pendingMemo->getMorphClass(),
            'approvable_id' => $pendingMemo->id,
            'round' => 1,
            'status' => ApprovalDecision::Pending,
            'submitted_by' => $overdue->created_by,
            'submitted_at' => now(),
        ]);

        $this->notification($user, $project->id, NotificationEvent::InspectionReopened);

        $this->actingAs($user)
            ->withSession([ActiveProjectService::SESSION_KEY => $project->id])
            ->get(route('home'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('home')
                ->has('attention.overdue', 1)
                ->has('attention.due_soon', 1)
                ->has('attention.receipt', 1)
                ->has('attention.pending', 1)
                ->has('attention.reopened', 1)
                ->where('attention.overdue.0.document_number', $overdue->document_number)
                ->where('attention.due_soon.0.document_number', $dueSoon->document_number));
    }

    private function notification(
        User $user,
        int $projectId,
        NotificationEvent $event,
    ): DatabaseNotification {
        return DatabaseNotification::create([
            'id' => (string) Str::uuid(),
            'type' => 'test',
            'notifiable_type' => $user->getMorphClass(),
            'notifiable_id' => $user->getKey(),
            'data' => [
                'event' => $event->value,
                'title' => 'Notifikasi',
                'body' => 'Perlu ditindaklanjuti.',
                'document_number' => 'DOC/001',
                'route_name' => 'memos.index',
                'route_parameters' => [],
                'icon' => 'bell',
                'tone' => 'info',
            ],
            'project_id' => $projectId,
            'event' => $event->value,
            'subject_type' => 'memo',
            'subject_id' => 1,
        ]);
    }
}
