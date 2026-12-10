<?php

namespace Tests\Feature;

use App\Enums\NotificationEvent;
use App\Models\User;
use App\Notifications\MemoSubmittedNotification;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class NotificationControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_index_lists_only_own_notifications_and_shares_unread_count(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();
        $unread = $this->notification($user);
        $read = $this->notification($user, ['read_at' => now()]);
        $this->notification($other);

        $this->actingAs($user)
            ->get(route('notifications.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('notifications/index')
                ->where('filter', 'unread')
                ->where('notification_page.total', 1)
                ->where('notification_page.data.0.id', $unread->id)
                ->where('notifications.unread_count', 1)
                ->has('notifications.recent', 2));

        $this->actingAs($user)
            ->get(route('notifications.index', ['filter' => 'all']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('filter', 'all')
                ->where('notification_page.total', 2)
                ->has('notification_page.data', 2));
    }

    public function test_read_marks_only_owned_notification_as_read(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();
        $notification = $this->notification($user);
        $otherNotification = $this->notification($other);

        $this->actingAs($user)
            ->from(route('notifications.index'))
            ->post(route('notifications.read', $notification->id))
            ->assertRedirect(route('notifications.index'));

        $this->assertNotNull($notification->fresh()->read_at);
        $this->assertNull($otherNotification->fresh()->read_at);

        $this->actingAs($user)
            ->post(route('notifications.read', $otherNotification->id))
            ->assertNotFound();
    }

    public function test_read_all_marks_every_owned_notification_as_read(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();
        $first = $this->notification($user);
        $second = $this->notification($user);
        $otherNotification = $this->notification($other);

        $this->actingAs($user)
            ->from(route('notifications.index'))
            ->post(route('notifications.read-all'))
            ->assertRedirect(route('notifications.index'));

        $this->assertNotNull($first->fresh()->read_at);
        $this->assertNotNull($second->fresh()->read_at);
        $this->assertNull($otherNotification->fresh()->read_at);
    }

    public function test_prune_command_removes_notifications_older_than_retention(): void
    {
        $user = User::factory()->create();
        $old = $this->notification($user, [
            'created_at' => now()->subDays(91),
            'updated_at' => now()->subDays(91),
        ]);
        $recent = $this->notification($user);

        $this->artisan('notifications:prune')->assertSuccessful();

        $this->assertNull($old->fresh());
        $this->assertNotNull($recent->fresh());
    }

    public function test_prune_command_is_scheduled_daily(): void
    {
        $event = collect(app(Schedule::class)->events())
            ->first(fn ($event): bool => str_contains((string) $event->command, 'notifications:prune'));

        $this->assertNotNull($event);
        $this->assertSame('0 2 * * *', $event->expression);
        $this->assertSame('Hapus notifikasi lebih dari 90 hari', $event->description);
    }

    /** @param array<string, mixed> $overrides
     * @return array<string, mixed>
     */
    private function payload(array $overrides = []): array
    {
        return array_merge([
            'event' => NotificationEvent::MemoSubmitted->value,
            'actor_id' => 1,
            'actor_name' => 'Pengirim',
            'title' => 'Memo menunggu persetujuan',
            'body' => 'Pengirim mengajukan memo untuk persetujuan.',
            'document_number' => 'MEMO/001/PROJ/2026',
            'route_name' => 'approvals.show',
            'route_parameters' => ['approval' => 1],
            'icon' => 'clipboard-list',
            'tone' => 'action',
        ], $overrides);
    }

    /** @param array<string, mixed> $overrides */
    private function notification(User $user, array $overrides = []): DatabaseNotification
    {
        return DatabaseNotification::create(array_merge([
            'id' => (string) Str::uuid(),
            'type' => MemoSubmittedNotification::class,
            'notifiable_type' => $user->getMorphClass(),
            'notifiable_id' => $user->getKey(),
            'data' => $this->payload(),
            'event' => NotificationEvent::MemoSubmitted->value,
            'subject_type' => 'memo',
            'subject_id' => 1,
        ], $overrides));
    }
}
