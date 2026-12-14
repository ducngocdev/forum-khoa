@props(['model', 'type', 'question' => null])

@php
    $isQuestion = $type === 'question';
    $isAccepted = !$isQuestion && $question?->accepted_answer_id === $model->id;
    $isTeacherAnswer = !$isQuestion && $model->user?->role === 'teacher';
@endphp

<article id="{{ $type === 'answer' ? 'answer-' . $model->id : 'question-' . $model->id }}" x-data="{ isEditing: false }" class="post-card {{ $isAccepted ? 'post-card--accepted' : '' }} {{ $isTeacherAnswer ? 'post-card--teacher-verified' : '' }}">
    <div class="post-card__vote">
        @include('forum.actions', ['type' => $type, 'model' => $model, 'voteOnly' => true])
    </div>

    <div class="post-card__main">
        <div class="post-author flex flex-wrap items-center">
            <x-user-meta :user="$model->user" :time="$model->created_at->diffForHumans()" :is-anonymous="(bool) ($isQuestion ? $model->is_anonymous : false)" :can-see-author="$isQuestion ? $model->canViewAuthor(auth()->user()) : true" />
            @if($isQuestion && $model->is_pinned)
                <span class="inline-flex items-center gap-1 rounded-full bg-amber-50 dark:bg-amber-950/40 border border-amber-300 dark:border-amber-700/60 px-2 py-0.5 text-[11px] font-semibold text-amber-700 dark:text-amber-400 ml-1.5">
                    📌 Đã ghim
                </span>
            @endif
            @if($model->updated_at && $model->updated_at->gt($model->created_at->addSeconds(30)))
                <span class="text-[11px] text-gray-400 dark:text-gray-500 italic ml-1.5" title="Chỉnh sửa lần cuối: {{ $model->updated_at->diffForHumans() }}">
                    · đã chỉnh sửa
                </span>
            @endif
        </div>

        @if($isTeacherAnswer)
            <div class="teacher-verified-badge flex items-center gap-1.5 px-3 py-1.5 my-2 rounded-lg bg-sky-50 dark:bg-sky-950/40 border border-sky-200 dark:border-sky-800 text-sky-800 dark:text-sky-300 text-xs font-semibold">
                <svg class="w-4 h-4 text-sky-600 dark:text-sky-400 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 14l9-5-9-5-9 5 9 5z" />
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 14l6.16-3.422a12.083 12.083 0 01.665 6.479A11.952 11.952 0 0012 20.055a11.952 11.952 0 00-6.824-2.998 12.078 12.078 0 01.665-6.479L12 14z" />
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 14v7" />
                </svg>
                <span>🎓 Giải đáp từ Giảng viên</span>
            </div>
        @endif

        @if($isAccepted)
            <div class="accepted-badge">
                <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="m5 12 4 4L19 6"/>
                </svg>
                Câu trả lời được người hỏi chấp nhận
            </div>
        @endif

        <div x-show="!isEditing" class="post-content">
            {!! \Illuminate\Support\Str::markdown($model->body, ['html_input' => 'escape', 'allow_unsafe_links' => false]) !!}
        </div>

        @if(!$isQuestion && (auth()->id() === $model->user_id || (auth()->check() && auth()->user()->isModerator())))
            <div x-show="isEditing" x-cloak class="my-3">
                <form method="POST" action="{{ route('answers.update', $model) }}" class="space-y-3">
                    @csrf
                    @method('PUT')
                    <textarea name="body" rows="6" required minlength="10"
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
                @foreach($model->media as $attachment)
                    @if($attachment->is_video)
                        <video class="question-media-grid__video" controls preload="metadata">
                            <source src="{{ asset('storage/' . $attachment->path) }}" type="{{ $attachment->mime_type }}">
                            Trình duyệt của bạn không hỗ trợ phát video.
                        </video>
                    @else
                        <a class="question-media-grid__image" href="{{ asset('storage/' . $attachment->path) }}" data-image-viewer data-image-download="{{ basename($attachment->path) }}" aria-label="Mở ảnh đính kèm">
                            <img src="{{ asset('storage/' . $attachment->path) }}" alt="Ảnh đính kèm của câu hỏi" loading="lazy">
                        </a>
                    @endif
                @endforeach
            </div>
        @endif

        @if($isQuestion)
            <div class="post-tags">
                @foreach($model->tags as $tag)
                    <a href="{{ route('questions.index', ['tag' => $tag->slug]) }}">#{{ $tag->name }}</a>
                @endforeach
            </div>
        @endif

        <div class="post-footer">
            <div class="post-footer__actions">
                <x-bookmark-button :model="$model" :type="$type" :is-saved="(bool) ($model->is_saved ?? false)" />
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
                @if($type === 'answer' && auth()->id() === $question?->user_id)
                    <form method="POST" action="{{ route('answers.accept', $model) }}" class="post-action-form">
                        @csrf
                        <button class="post-action post-action--accept {{ $isAccepted ? 'post-action--success' : '' }}"
                                title="{{ $isAccepted ? 'Bỏ đánh dấu câu trả lời này là đáp án đúng' : 'Chỉ bạn mới thấy nút này. Đánh dấu câu trả lời này là đáp án đúng cho câu hỏi của bạn.' }}"
                                aria-label="{{ $isAccepted ? 'Bỏ chọn đáp án đúng' : 'Chọn câu trả lời này làm đáp án đúng' }}">
                            <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="m5 12 4 4L19 6"/>
                            </svg>
                            <span>{{ $isAccepted ? 'Đã chọn đáp án' : 'Chọn đáp án đúng' }}</span>
                        </button>
                    </form>
                @endif
                @if($type === 'answer')
                    <a href="#answer-form" class="post-action">
                        <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M8 10h8m-8 4h5m-8 6 3.2-3H17a4 4 0 004-4V7a4 4 0 00-4-4H7a4 4 0 00-4 4v10a3 3 0 002 3z"/>
                        </svg>
                        <span>Trả lời</span>
                    </a>
                @endif
                @include('forum.actions', [
                    'type' => $type,
                    'model' => $model,
                    'reportOnly' => true,
                ])
            </div>
        </div>

        @include('forum.comments', ['type' => $type, 'model' => $model])
    </div>
</article>
