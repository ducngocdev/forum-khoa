<?php

namespace App\Notifications;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class FriendRequestNotification extends Notification
{
    use Queueable;

    public function __construct(
        public User $sender
    ) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'type' => 'friend_request',
            'title' => 'Lời mời kết bạn mới',
            'message' => $this->sender->name . ' đã gửi cho bạn một lời mời kết bạn.',
            'user_id' => $this->sender->id,
            'user_name' => $this->sender->name,
            'user_avatar' => $this->sender->avatar_path ? asset('storage/' . $this->sender->avatar_path) : null,
            'url' => route('friends.index', ['tab' => 'requests']),
        ];
    }
}
