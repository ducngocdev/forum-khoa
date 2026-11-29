<?php

namespace App\Notifications;

use App\Models\{Comment, Question, Answer};
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Str;

class NewCommentNotification extends Notification
{
    use Queueable;

    public function __construct(
        public Comment $comment,
        public Question|Answer $target
    ) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        $question = $this->target instanceof Question ? $this->target : $this->target->question;
        $context = $this->target instanceof Question ? 'câu hỏi' : 'câu trả lời';

        return [
            'type' => 'comment',
            'title' => 'Bình luận mới về ' . $context . ' của bạn',
            'message' => $this->comment->user->name . ' đã bình luận: "' . Str::limit($this->comment->body, 45) . '"',
            'user_id' => $this->comment->user->id,
            'user_name' => $this->comment->user->name,
            'user_avatar' => $this->comment->user->avatar_path ? asset('storage/' . $this->comment->user->avatar_path) : null,
            'url' => route('questions.show', $question) . '#comment-' . $this->comment->id,
            'question_id' => $question->id,
            'comment_id' => $this->comment->id,
        ];
    }
}
