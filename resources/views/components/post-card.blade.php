@props(['model', 'type', 'question' => null, 'compact' => false])

@php
    $isQuestion = $type === 'question';
    $isAccepted = !$isQuestion && $question?->accepted_answer_id === $model->id;
    $isTeacherAnswer = !$isQuestion && $model->user?->role === 'teacher';
@endphp

<article id="{{ $type === 'answer' ? 'answer-' . $model->id : 'question-' . $model->id }}" x-data="{ isEditing: false }" class="post-card {{ $compact ? 'post-card--compact' : '' }} {{ $isAccepted ? 'post-card--accepted' : '' }} {{ $isTeacherAnswer ? 'post-card--teacher-verified' : '' }}">
    @if(!$compact)
        <div class="post-card__vote">
            @include('forum.actions', ['type' => $type, 'model' => $model, 'voteOnly' => true])
        </div>
    @endif

    <div class="post-card__main">
        <div class="post-author post-author--row">
            <x-user-meta :user="$model->user" :time="$model->created_at->diffForHumans()" :is-anonymous="(bool) ($isQuestion ? $model->is_anonymous : false)" :can-see-author="$isQuestion ? $model->canViewAuthor(auth()->user()) : true" class="post-author__meta" />
            @if($isQuestion && $model->is_pinned)
                <span class="inline-flex items-center gap-1 rounded-full bg-amber-50 dark:bg-amber-950/40 border border-amber-300 dark:border-amber-700/60 px-2 py-0.5 text-[11px] font-semibold text-amber-700 dark:text-amber-400">
                    📌 Đã ghim
                </span>
            @endif

            @if($type === 'answer')
                @if(auth()->id() === $question?->user_id)
                    <form method="POST" action="{{ route('answers.accept', $model) }}" class="post-action-form ml-auto shrink-0" data-accept-form data-answer-id="{{ $model->id }}">
                        @csrf
                        <button type="submit" class="post-accept-pill {{ $isAccepted ? 'is-accepted' : '' }}"
                                title="{{ $isAccepted ? 'Bỏ đánh dấu câu trả lời này là đáp án đúng' : 'Đánh dấu câu trả lời này là đáp án đúng cho câu hỏi của bạn.' }}"
                                aria-label="{{ $isAccepted ? 'Bỏ chọn đáp án đúng' : 'Chọn câu trả lời này làm đáp án đúng' }}"
                                aria-pressed="{{ $isAccepted ? 'true' : 'false' }}">
                            <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.4" d="m5 12 4 4L19 6"/>
                            </svg>
                            <span data-accept-label>{{ $isAccepted ? 'Đã chọn đáp án' : 'Chọn đáp án đúng' }}</span>
                        </button>
                    </form>
                @elseif($isAccepted)
                    <span class="post-accept-pill is-accepted is-static ml-auto shrink-0">
                        <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.4" d="m5 12 4 4L19 6"/>
                        </svg>
                        <span>Đáp án đúng</span>
                    </span>
                @endif
            @endif
        </div>

        <div x-show="!isEditing" class="post-content-wrap {{ $type === 'answer' ? 'post-content-wrap--framed' : '' }} {{ $isTeacherAnswer ? 'is-teacher' : '' }} {{ $isAccepted ? 'is-accepted' : '' }}">
            @if($isTeacherAnswer)
                <div class="teacher-verified-strip">
                    <span aria-hidden="true">🎓</span>
                    <span>Giải đáp từ Giảng viên</span>
                </div>
            @endif
            <div class="post-content">
                {!! \Illuminate\Support\Str::markdown($model->body, ['html_input' => 'escape', 'allow_unsafe_links' => false]) !!}
            </div>
        </div>

        @if(!$isQuestion && (auth()->id() === $model->user_id || (auth()->check() && auth()->user()->isModerator())))
            <div x-show="isEditing" x-cloak class="my-3">
                <form method="POST" action="{{ route('answers.update', $model) }}" class="space-y-3">
                    @csrf
                    @method('PUT')
                    <textarea name="body" rows="5" required
                              class="w-full rounded-lg border border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-800 p-3 text-sm focus:border-blue-500 focus:ring-4 focus:ring-blue-100 dark:focus:ring-blue-900/40 text-gray-900 dark:text-gray-100">{{ old('body', $model->body) }}</textarea>
                    <div class="flex items-center gap-2">
                        <button type="submit" class="rounded-lg bg-blue-600 px-4 py-1.5 text-xs font-semibold text-white hover:bg-blue-700 transition">Lưu thay đổi</button>
                        <button type="button" @click="isEditing = false" class="rounded-lg border border-gray-300 dark:border-gray-600 px-3 py-1.5 text-xs font-medium text-gray-700 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-800 transition">Hủy</button>
                    </div>
                </form>
            </div>
        @endif

        @if($isQuestion && $model->relationLoaded('media') && $model->media->isNotEmpty())
            <div class="question-media-grid" aria-label="Tệp đính kèm">
                @include('questions.partials.media-grid', ['media' => $model->media])
            </div>
        @endif

        @if($isQuestion)
            <div class="post-tags">
                @foreach($model->tags as $tag)
                    <a href="{{ route('questions.index', ['tag' => $tag->slug]) }}">#{{ $tag->name }}</a>
                @endforeach
            </div>
        @endif

        @if(auth()->check() || $type === 'answer')
        <div class="post-footer {{ $compact ? 'post-footer--compact' : '' }}">
            @if($compact)
                <div class="post-footer__vote">
                    @include('forum.actions', ['type' => $type, 'model' => $model, 'voteOnly' => true, 'pillLabels' => true])
                </div>
            @endif
            <div class="post-footer__actions">
                <x-bookmark-button :model="$model" :type="$type" :is-saved="(bool) ($model->is_saved ?? false)" :compact="$compact" />
                @if($isQuestion && auth()->check() && auth()->user()->canPinPost())
                    <form method="POST" action="{{ route('questions.pin', $model) }}">
                        @csrf
                        <button class="post-action flex items-center gap-1 {{ $model->is_pinned ? 'text-amber-600 dark:text-amber-400 font-semibold' : '' }}" title="{{ $model->is_pinned ? 'Bỏ ghim bài viết' : 'Ghim bài viết lên đầu trang' }}">
                            <span>📌</span>
                            <span>{{ $model->is_pinned ? 'Bỏ ghim' : 'Ghim bài' }}</span>
                        </button>
                    </form>
                @endif
                @if(auth()->id() === $model->user_id || (auth()->check() && auth()->user()->isModerator()))
                    @if($isQuestion)
                        <a href="{{ route('questions.edit', $model) }}" class="post-action post-action--edit flex items-center gap-1">
                            <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path>
                                <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path>
                            </svg>
                            Sửa
                        </a>
                    @else
                        <button type="button" @click="isEditing = !isEditing" class="post-action post-action--edit flex items-center gap-1">
                            <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path>
                                <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path>
                            </svg>
                            <span x-text="isEditing ? 'Hủy sửa' : 'Sửa'">Sửa</span>
                        </button>
                    @endif
                    <form method="POST" action="{{ $isQuestion ? route('questions.destroy', $model) : route('answers.destroy', $model) }}" onsubmit="return confirm('Bạn có chắc muốn thu hồi nội dung này?')">
                        @csrf
                        @method('DELETE')
                        <button class="post-action post-action--danger">
                            <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M4 7h16m-10 4v6m4-6v6M5 7l1 13h12l1-13M9 7V4h6v3"/>
                            </svg>
                            <span>Thu hồi</span>
                        </button>
                    </form>
                @endif
                @include('forum.actions', [
                    'type' => $type,
                    'model' => $model,
                    'reportOnly' => true,
                ])
            </div>
        </div>
        @endif

        @if(!$compact)
            @include('forum.comments', ['type' => $type, 'model' => $model])
        @endif
    </div>
</article>
