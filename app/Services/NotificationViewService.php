<?php

namespace App\Services;

use App\Enums\NotificationEvent;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Pagination\LengthAwarePaginator;

class NotificationViewService
{
    private const PER_PAGE = 10;

    private const RECENT_LIMIT = 5;

    public function unreadCount(User $user): int
    {
        return $this->scope($user)->whereNull('read_at')->count();
    }

    public function findForUser(User $user, string $id): DatabaseNotification
    {
        return $this->scope($user)->whereKey($id)->firstOrFail();
    }

    public function markRead(DatabaseNotification $notification): void
    {
        $notification->markAsRead();
    }

    public function markAllRead(User $user): int
    {
        return $this->scope($user)
            ->whereNull('read_at')
            ->update(['read_at' => now(), 'updated_at' => now()]);
    }

    public function pruneOlderThan(int $days): int
    {
        return DatabaseNotification::query()
            ->where('created_at', '<', now()->subDays($days))
            ->delete();
    }

    /** @return array<int, array<string, mixed>> */
    public function unreadForEvent(User $user, int $projectId, NotificationEvent $event): array
    {
        return $this->scope($user)
            ->where('project_id', $projectId)
            ->where('event', $event->value)
            ->whereNull('read_at')
            ->latest()
            ->limit(self::RECENT_LIMIT)
            ->get()
            ->map(fn (DatabaseNotification $notification): array => $this->present($notification))
            ->all();
    }

    /** @return array<int, array<string, mixed>> */
    public function recent(User $user): array
    {
        return $this->scope($user)
            ->latest()
            ->limit(self::RECENT_LIMIT)
            ->get()
            ->map(fn (DatabaseNotification $notification): array => $this->present($notification))
            ->all();
    }

    /** @return LengthAwarePaginator<array<string, mixed>> */
    public function paginate(User $user, bool $unreadOnly = false): LengthAwarePaginator
    {
        return $this->scope($user)
            ->when($unreadOnly, fn (Builder $query) => $query->whereNull('read_at'))
            ->latest()
            ->paginate(self::PER_PAGE)
            ->withQueryString()
            ->through(fn (DatabaseNotification $notification): array => $this->present($notification));
    }

    /** @return array<string, mixed> */
    public function present(DatabaseNotification $notification): array
    {
        /** @var array<string, mixed> $data */
        $data = is_array($notification->data) ? $notification->data : [];
        /** @var array<string, mixed> $parameters */
        $parameters = is_array($data['route_parameters'] ?? null) ? $data['route_parameters'] : [];

        return [
            'id' => (string) $notification->getKey(),
            'event' => (string) ($data['event'] ?? ''),
            'title' => (string) ($data['title'] ?? 'Notifikasi'),
            'body' => (string) ($data['body'] ?? ''),
            'document_number' => isset($data['document_number']) ? (string) $data['document_number'] : null,
            'actor_name' => isset($data['actor_name']) ? (string) $data['actor_name'] : null,
            'icon' => (string) ($data['icon'] ?? 'bell'),
            'tone' => (string) ($data['tone'] ?? 'info'),
            'project_id' => $notification->project_id,
            'route' => [
                'name' => (string) ($data['route_name'] ?? ''),
                'parameters' => $parameters,
            ],
            'read_at' => $notification->read_at?->toISOString(),
            'created_at' => $notification->created_at?->toISOString() ?? $notification->updated_at?->toISOString() ?? '',
        ];
    }

    private function scope(User $user): Builder
    {
        return DatabaseNotification::query()
            ->where('notifiable_type', $user->getMorphClass())
            ->where('notifiable_id', $user->getKey());
    }
}
