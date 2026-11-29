@props(['question'])

@php
    $canSeeAuthor = auth()->check() && (auth()->id() === $question->user_id || auth()->user()->isModerator() || auth()->user()->isTeacher());
@endphp

<article class="question-feed-card {{ $question->is_pinned ? 'question-feed-card--pinned ring-1 ring-amber-300/70 dark:ring-amber-500/40 bg-amber-50/15' : '' }}"
         data-card-id="{{ $question->id }}"
         data-comments-url="{{ route('questions.comments-panel', $question) }}"
         data-post-url="{{ route('questions.show', $question) }}">
    <header class="question-feed-card__header">
        @if($question->is_anonymous && !$canSeeAuthor)
            <span class="inline-flex items-center justify-center w-11 h-11 rounded-full bg-gray-200 dark:bg-gray-700 text-gray-500 dark:text-gray-400 font-bold text-sm shrink-0" title="Sinh viên ẩn danh">
                ?
            </span>
            <div class="min-w-0 flex-1">
                <div class="flex flex-wrap items-center gap-1.5">
                    <span class="question-feed-card__author text-gray-600 dark:text-gray-300">Sinh viên ẩn danh</span>
                    <span class="inline-flex items-center rounded-md px-1.5 py-0.5 text-[10px] font-medium bg-gray-100 dark:bg-gray-700 text-gray-600 dark:text-gray-300">Ẩn danh</span>
                    @if($question->is_pinned)
                        <span class="inline-flex items-center gap-1 rounded-full bg-amber-50 dark:bg-amber-950/40 border border-amber-300 dark:border-amber-700/60 px-2 py-0.5 text-[11px] font-semibold text-amber-700 dark:text-amber-400">
                            📌 Đã ghim
                        </span>
                    @endif
                </div>
                <div class="question-feed-card__meta">
                    <span>{{ $question->created_at->diffForHumans() }}</span>
                    @if($question->subject)
                        <span aria-hidden="true">·</span>
                        <a href="{{ route('questions.index', ['subject' => $question->subject->id]) }}">{{ $question->subject->code }}</a>
                    @endif
                </div>
            </div>
        @else
            <x-user-avatar :user="$question->user" size="w-11 h-11" text-size="text-sm" />
            <div class="min-w-0 flex-1">
                <div class="flex flex-wrap items-center gap-1.5">
                    <a href="{{ route('users.show', $question->user) }}" class="question-feed-card__author">{{ $question->user->name }}</a>
                    @if($question->is_anonymous)
                        <span class="inline-flex items-center rounded-md px-1.5 py-0.5 text-[10px] font-medium bg-amber-100 dark:bg-amber-900/50 text-amber-700 dark:text-amber-300" title="Bài viết được đăng ẩn danh với sinh viên khác">
                            Đăng ẩn danh
                        </span>
                    @endif
                    <x-user-role-badge :user="$question->user" />
                    @if($question->is_pinned)
                        <span class="inline-flex items-center gap-1 rounded-full bg-amber-50 dark:bg-amber-950/40 border border-amber-300 dark:border-amber-700/60 px-2 py-0.5 text-[11px] font-semibold text-amber-700 dark:text-amber-400">
                            📌 Đã ghim
                        </span>
                    @endif
                </div>
                <div class="question-feed-card__meta">
                    <span>{{ $question->created_at->diffForHumans() }}</span>
                    @if($question->subject)
                        <span aria-hidden="true">·</span>
                        <a href="{{ route('questions.index', ['subject' => $question->subject->id]) }}">{{ $question->subject->code }}</a>
                    @endif
                </div>
            </div>
        @endif
        <span class="question-feed-card__status {{ $question->post_type === 'share' ? 'is-share' : ($question->accepted_answer_id ? 'is-answered' : '') }}">
            @if($question->post_type === 'share')
                <span>✨ Chia sẻ</span>
            @elseif($question->accepted_answer_id)
                <span>✓ Đã giải đáp</span>
            @else
                <span>❓ Thắc mắc</span>
            @endif
        </span>
    </header>

    <div class="question-feed-card__content">
        <h3>
            <a href="{{ route('questions.show', $question) }}">{{ $question->title }}</a>
        </h3>
        <p>{{ \Illuminate\Support\Str::limit(strip_tags($question->body), 420) }}</p>
        @if($question->tags->isNotEmpty())
            <div class="post-tags">
                @foreach($question->tags as $tag)
                    <a href="{{ route('questions.index', ['tag' => $tag->slug]) }}">#{{ $tag->name }}</a>
                @endforeach
            </div>
        @endif
    </div>

    @if($question->relationLoaded('media') && $question->media->isNotEmpty())
        <div class="question-feed-card__media">
            @foreach($question->media->take(4) as $attachment)
                @if($attachment->is_video)
                    <video controls preload="metadata">
                        <source src="{{ asset('storage/' . $attachment->path) }}" type="{{ $attachment->mime_type }}">
                    </video>
                @else
                    <a href="{{ asset('storage/' . $attachment->path) }}" data-image-viewer data-image-download="{{ basename($attachment->path) }}" aria-label="Mở ảnh đính kèm">
                        <img src="{{ asset('storage/' . $attachment->path) }}" alt="Ảnh đính kèm của câu hỏi" loading="lazy">
                    </a>
                @endif
            @endforeach
            @if($question->media->count() > 4)
                <span class="question-feed-card__more-media">+{{ $question->media->count() - 4 }}</span>
            @endif
        </div>
    @endif

    <div class="question-feed-card__stats">
        @if($question->post_type === 'share')
            <span>Yes {{ $question->yes_votes_count ?? 0 }} · No {{ $question->no_votes_count ?? 0 }}</span>
            <span>{{ $question->comments_count ?? 0 }} bình luận · {{ $question->view_count }} lượt xem</span>
        @else
            <span>{{ $question->score }} phiếu</span>
            <span>{{ $question->answers_count }} câu trả lời · {{ $question->view_count }} lượt xem</span>
        @endif
    </div>

    <footer class="question-feed-card__actions">
        <x-bookmark-button :model="$question" type="question" :is-saved="(bool) ($question->is_saved ?? false)" />
        <div class="question-feed-card__vote">
            @include('forum.actions', [
                'type' => 'question',
                'model' => $question,
                'voteOnly' => true,
                'usefulnessOnly' => $question->post_type === 'share',
            ])
        </div>

        {{-- Nút Bình luận — mở bảng nhỏ và chọn tab bình luận --}}
        <button type="button" class="question-feed-card__comment-btn" data-inline-discussion-trigger="comments"
                aria-expanded="false" aria-label="Bình luận">
            <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                      d="M21 11.5a8.4 8.4 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.4 8.4 0 0 1-3.8-.9L3 21l1.9-5.7a8.4 8.4 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.4 8.4 0 0 1 3.8-.9h.5a8.5 8.5 0 0 1 8 8v.5Z"/>
            </svg>
            <span>Bình luận</span>
            @if(($question->comments_count ?? 0) > 0)
                <span class="question-feed-card__comment-count" data-trigger-comments-count>{{ $question->comments_count }}</span>
            @endif
        </button>

        {{-- Nút Xem thảo luận — cũng mở bảng nhỏ và chọn tab thảo luận / câu trả lời --}}
        <button type="button" class="question-feed-card__comment-btn" data-inline-discussion-trigger="answers"
                aria-expanded="false" aria-label="Xem thảo luận">
            <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                      d="M17 8h2a2 2 0 0 1 2 2v6a2 2 0 0 1-2 2h-2v4l-4-4H9a1.994 1.994 0 0 1-1.414-.586m0 0L11 14h4a2 2 0 0 0 2-2V6a2 2 0 0 0-2-2H5a2 2 0 0 0-2 2v6a2 2 0 0 0 2 2h2v4l.586-.586Z"/>
            </svg>
            <span>Xem thảo luận</span>
            @if(($question->answers_count ?? 0) > 0)
                <span class="question-feed-card__comment-count" data-trigger-answers-count>{{ $question->answers_count }}</span>
            @endif
        </button>
    </footer>

    {{-- Panel bình luận inline (ẩn mặc định, JS sẽ inject HTML vào đây) --}}
    <div class="inline-comment-panel" data-inline-comments-panel hidden aria-live="polite"></div>

</article>
