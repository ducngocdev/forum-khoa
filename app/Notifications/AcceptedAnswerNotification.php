<?php

namespace App\Notifications;

use App\Models\{Answer, Question, User};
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
        $viewer = $notifiable instanceof User ? $notifiable : null;
        $canSeeAuthor = $this->question->canViewAuthor($viewer);
        $displayName = $canSeeAuthor ? $this->question->user->name : 'Sinh viên ẩn danh';

        return [
            'type' => 'accepted',
            'title' => 'Câu trả lời của bạn được chấp nhận! (+15 điểm)',
            'message' => $displayName . ' đã đánh dấu câu trả lời của bạn là câu trả lời đúng cho "' . Str::limit($this->question->title, 40) . '"',
            'user_id' => $canSeeAuthor ? $this->question->user->id : null,
            'user_name' => $displayName,
            'user_avatar' => $canSeeAuthor && $this->question->user->avatar_path
                ? asset('storage/' . $this->question->user->avatar_path)
                : null,
            'url' => route('questions.show', $this->question) . '#answer-' . $this->answer->id,
            'question_id' => $this->question->id,
            'answer_id' => $this->answer->id,
        ];
    }
}
