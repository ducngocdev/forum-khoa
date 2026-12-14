<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

/**
 * Unified database notification for reputation changes, reports, and moderation actions.
 */
class ForumActivityNotification extends Notification
{
    use Queueable;

    public function __construct(
        public string $activityType,
        public string $title,
        public string $message,
        public string $url,
        public array $meta = [],
    ) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return array_merge([
            'type' => $this->activityType,
            'title' => $this->title,
            'message' => $this->message,
            'url' => $this->url,
        ], $this->meta);
    }
}
