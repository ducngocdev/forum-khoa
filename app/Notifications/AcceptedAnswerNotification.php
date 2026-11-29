<?php

namespace App\Notifications;

use App\Models\{Answer, Question};
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Str;

class AcceptedAnswerNotification extends Notification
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
            'type' => 'accepted',
            'title' => 'Câu trả lời của bạn được chấp nhận! (+15 điểm)',
            'message' => $this->question->user->name . ' đã đánh dấu câu trả lời của bạn là câu trả lời đúng cho "' . Str::limit($this->question->title, 40) . '"',
            'user_id' => $this->question->user->id,
            'user_name' => $this->question->user->name,
            'user_avatar' => $this->question->user->avatar_path ? asset('storage/' . $this->question->user->avatar_path) : null,
            'url' => route('questions.show', $this->question) . '#answer-' . $this->answer->id,
            'question_id' => $this->question->id,
            'answer_id' => $this->answer->id,
        ];
    }
}
