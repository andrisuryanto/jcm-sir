<?php

namespace App\Services;

use App\Models\Project;
use App\Models\User;
use Illuminate\Contracts\Session\Session;
use Illuminate\Support\Carbon;

class PendingTemporaryPasswordService
{
    private const SESSION_KEY = 'pending_temporary_passwords';

    private const MAX_ITEMS = 20;

    private const TTL_MINUTES = 30;

    public function __construct(private readonly Session $session) {}

    public function add(Project $project, User $user, string $password): void
    {
        $items = $this->prune($project->getKey());
        $now = Carbon::now();

        $items[] = [
            'project_id' => $project->getKey(),
            'user_id' => $user->getKey(),
            'nrp' => $user->nrp,
            'name' => $user->name,
            'password' => $password,
            'created_at' => $now->toIso8601String(),
            'expires_at' => $now->copy()->addMinutes(self::TTL_MINUTES)->getTimestamp(),
        ];

        $this->put(array_slice($items, -self::MAX_ITEMS));
    }

    public function all(?int $projectId = null): array
    {
        return array_map(static fn (array $item): array => [
            'user_id' => $item['user_id'],
            'nrp' => $item['nrp'],
            'name' => $item['name'],
            'password' => $item['password'],
            'created_at' => $item['created_at'],
        ], $this->prune($projectId));
    }

    public function clear(Project $project): void
    {
        $this->put(array_values(array_filter(
            $this->raw(),
            static fn (array $item): bool => ($item['project_id'] ?? null) !== $project->getKey(),
        )));
    }

    private function prune(?int $projectId): array
    {
        $now = Carbon::now()->getTimestamp();

        $items = array_values(array_filter(
            $this->raw(),
            static function (array $item) use ($now, $projectId): bool {
                return is_int($item['project_id'] ?? null)
                    && is_int($item['user_id'] ?? null)
                    && is_string($item['nrp'] ?? null)
                    && is_string($item['name'] ?? null)
                    && is_string($item['password'] ?? null)
                    && is_string($item['created_at'] ?? null)
                    && is_int($item['expires_at'] ?? null)
                    && $item['expires_at'] > $now
                    && ($projectId === null || $item['project_id'] === $projectId);
            },
        ));

        $pendingUserIds = User::query()
            ->whereIn('id', array_column($items, 'user_id'))
            ->where('is_active', true)
            ->where('must_change_password', true)
            ->pluck('id')
            ->all();

        $pendingUserIds = array_map('intval', $pendingUserIds);

        $items = array_values(array_filter(
            $items,
            static fn (array $item): bool => in_array($item['user_id'], $pendingUserIds, true),
        ));

        $this->put($items);

        return $items;
    }

    private function raw(): array
    {
        $items = $this->session->get(self::SESSION_KEY, []);

        if (! is_array($items)) {
            return [];
        }

        return array_values(array_filter($items, static fn (mixed $item): bool => is_array($item)));
    }

    private function put(array $items): void
    {
        if ($items === []) {
            $this->session->forget(self::SESSION_KEY);

            return;
        }

        $this->session->put(self::SESSION_KEY, $items);
    }
}
