<?php

namespace App\Notifications;

use App\Models\{Answer, Question};
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Str;

class NewAnswerNotification extends Notification
{
    use Queueable;

    public function __construct(
        public Answer $answer,
        public Question $question
    ) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'type' => 'answer',
            'title' => 'Câu trả lời mới cho bài viết của bạn',
            'message' => $this->answer->user->name . ' đã trả lời câu hỏi: "' . Str::limit($this->question->title, 45) . '"',
            'user_id' => $this->answer->user->id,
            'user_name' => $this->answer->user->name,
            'user_avatar' => $this->answer->user->avatar_path ? asset('storage/' . $this->answer->user->avatar_path) : null,
            'url' => route('questions.show', $this->question) . '#answer-' . $this->answer->id,
            'question_id' => $this->question->id,
            'answer_id' => $this->answer->id,
        ];
    }
}
