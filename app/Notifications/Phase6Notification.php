<?php

namespace App\Notifications;

use App\Enums\NotificationEvent;
use App\Models\Project;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

abstract class Phase6Notification extends Notification
{
    use Queueable;

    /** @param array<string, mixed> $routeParameters
     * @param  array<string, mixed>  $extra
     */
    public function __construct(
        public readonly NotificationEvent $event,
        public readonly ?Project $project,
        public readonly string $subjectType,
        public readonly int $subjectId,
        public readonly int $actorId,
        public readonly string $actorName,
        public readonly string $title,
        public readonly string $body,
        public readonly ?string $documentNumber,
        public readonly string $routeName,
        public readonly array $routeParameters,
        public readonly string $icon,
        public readonly string $tone,
        public readonly array $extra = [],
    ) {}

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /** @return array<string, mixed> */
    public function toDatabase(object $notifiable): array
    {
        return array_merge([
            'event' => $this->event->value,
            'actor_id' => $this->actorId,
            'actor_name' => $this->actorName,
            'title' => $this->title,
            'body' => $this->body,
            'document_number' => $this->documentNumber,
            'route_name' => $this->routeName,
            'route_parameters' => $this->routeParameters,
            'icon' => $this->icon,
            'tone' => $this->tone,
        ], $this->extra);
    }
}
