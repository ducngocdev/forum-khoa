<?php

namespace App\Notifications;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class FriendAcceptedNotification extends Notification
{
    use Queueable;

    public function __construct(
        public User $friend
    ) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'type' => 'friend_accepted',
            'title' => 'Đã chấp nhận lời mời kết bạn',
            'message' => $this->friend->name . ' đã đồng ý lời mời kết bạn. Giờ đây hai bạn đã là bạn bè!',
            'user_id' => $this->friend->id,
            'user_name' => $this->friend->name,
            'user_avatar' => $this->friend->avatar_path ? asset('storage/' . $this->friend->avatar_path) : null,
            'url' => route('users.show', $this->friend),
        ];
    }
}
