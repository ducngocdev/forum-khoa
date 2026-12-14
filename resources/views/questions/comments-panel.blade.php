{{--
    Fragment view — Bảng nhỏ Thảo luận & Bình luận inline trên trang Hỏi đáp
--}}
<div class="icp__inner">
    {{-- Header --}}
    <div class="icp__header">
        <div class="icp__tabs" role="tablist">
            @if($question->post_type !== 'share')
                <button type="button" class="icp__tab is-active" data-icp-tab="answers" role="tab" aria-selected="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                              d="M17 8h2a2 2 0 0 1 2 2v6a2 2 0 0 1-2 2h-2v4l-4-4H9a1.994 1.994 0 0 1-1.414-.586m0 0L11 14h4a2 2 0 0 0 2-2V6a2 2 0 0 0-2-2H5a2 2 0 0 0-2 2v6a2 2 0 0 0 2 2h2v4l.586-.586Z"/>
                    </svg>
                    <span>Thảo luận / Câu trả lời</span>
                    <span class="icp__tab-badge" data-icp-answers-count>{{ $question->answers->count() }}</span>
                </button>
            @endif

            <button type="button" class="icp__tab {{ $question->post_type === 'share' ? 'is-active' : '' }}"
                    data-icp-tab="comments" role="tab" aria-selected="{{ $question->post_type === 'share' ? 'true' : 'false' }}">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                          d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 0 1-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8Z"/>
                </svg>
                <span>Bình luận</span>
                <span class="icp__tab-badge" data-icp-comments-count>{{ $question->comments->count() }}</span>
            </button>
        </div>

        <div class="icp__header-actions">
            {{-- Nút "Đến bài đăng" rõ ràng theo yêu cầu của người dùng --}}
            <a href="{{ route('questions.show', $question) }}"
               class="icp__go-btn"
               title="Xem bài đăng đầy đủ trên trang riêng">
                <span>Đến bài đăng</span>
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" class="w-4 h-4">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M14 5l7 7m0 0l-7 7m7-7H3"/>
                </svg>
            </a>

            {{-- Nút đóng bảng nhỏ --}}
            <button type="button" class="icp__close-btn" data-icp-close aria-label="Đóng bảng" title="Đóng">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </button>
        </div>
    </div>

    {{-- ==================== TAB 1: THẢO LUẬN / CÂU TRẢ LỜI ==================== --}}
    @if($question->post_type !== 'share')
        <div class="icp__tab-content is-active" data-icp-panel="answers">
            <div class="icp__list icp__list--answers" data-icp-answers-list>
                @forelse($question->answers as $ans)
                    @php
                        $isAccepted = (int)$question->accepted_answer_id === (int)$ans->id;
                    @endphp
                    <div class="icp__answer-item {{ $isAccepted ? 'is-accepted' : '' }}" id="answer-{{ $ans->id }}">
                        <div class="icp__answer-side">
                            <div class="icp__comment-avatar">
                                @if($ans->user->avatar_path)
                                    <img src="{{ asset('storage/' . $ans->user->avatar_path) }}" alt="{{ $ans->user->name }}" loading="lazy">
                                @else
                                    <span>{{ mb_substr($ans->user->name, 0, 1) }}</span>
                                @endif
                            </div>
                            <span class="icp__answer-score" title="Điểm bình chọn">★ {{ $ans->score ?? 0 }}</span>
                        </div>

                        <div class="icp__answer-main">
                            <div class="icp__answer-head">
                                <a href="{{ route('users.show', $ans->user) }}" class="icp__comment-author">{{ $ans->user->name }}</a>
                                <span class="icp__comment-time">{{ $ans->created_at->diffForHumans() }}</span>
                                @if($isAccepted)
                                    <span class="icp__accepted-badge">
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="m5 12 4 4L19 6"/></svg>
                                        Đã chấp nhận
                                    </span>
                                @endif
                            </div>

                            <div class="icp__answer-body">
                                {!! \Illuminate\Support\Str::markdown($ans->body, ['html_input' => 'escape', 'allow_unsafe_links' => false]) !!}
                            </div>
                        </div>
                    </div>
                @empty
                    <div class="icp__empty" data-icp-empty-answers>
                        <p>Chưa có câu trả lời nào cho câu hỏi này. Bạn hãy là người đầu tiên giúp đỡ bạn học!</p>
                    </div>
                @endforelse
            </div>

            {{-- Form gửi câu trả lời nhanh --}}
            @auth
                <form class="icp__form icp__form--answer" data-icp-answer-form novalidate
                      action="{{ route('answers.store', $question) }}" method="POST">
                    @csrf
                    <div class="icp__answer-form-wrap">
                        <textarea class="icp__textarea" name="body" required minlength="10" rows="2"
                                  placeholder="Viết câu trả lời / chia sẻ cách giải của bạn (tối thiểu 10 ký tự)..."></textarea>
                        <div class="icp__answer-form-foot">
                            <span class="text-[11px] text-gray-400">Hỗ trợ Markdown</span>
                            <button class="icp__send-btn" type="submit" title="Gửi câu trả lời">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 12h14M12 5l7 7-7 7"/>
                                </svg>
                                <span>Trả lời</span>
                            </button>
                        </div>
                    </div>
                </form>
            @else
                <div class="icp__login-hint">
                    <span>Bạn cần <a href="{{ route('login') }}" class="font-semibold text-blue-600 hover:underline">Đăng nhập</a> để tham gia thảo luận / trả lời.</span>
                </div>
            @endauth
        </div>
    @endif

    {{-- ==================== TAB 2: BÌNH LUẬN ==================== --}}
    <div class="icp__tab-content {{ $question->post_type === 'share' ? 'is-active' : '' }}" data-icp-panel="comments">
        <div class="icp__list" data-icp-list>
            @forelse($question->comments as $c)
                <div class="icp__comment" id="comment-{{ $c->id }}">
                    <div class="icp__comment-avatar">
                        @if($c->user->avatar_path)
                            <img src="{{ asset('storage/' . $c->user->avatar_path) }}"
                                 alt="{{ $c->user->name }}" loading="lazy">
                        @else
                            <span>{{ mb_substr($c->user->name, 0, 1) }}</span>
                        @endif
                    </div>
                    <div class="icp__comment-body">
                        <div class="icp__comment-bubble">
                            <div class="icp__comment-head">
                                <a href="{{ route('users.show', $c->user) }}" class="icp__comment-author">{{ $c->user->name }}</a>
                                <span class="icp__comment-time">{{ $c->created_at->diffForHumans() }}</span>
                            </div>
                            <p class="icp__comment-text">{{ $c->body }}</p>
                        </div>
                    </div>
                </div>
            @empty
                <div class="icp__empty" data-icp-empty-comments>
                    <p>Chưa có bình luận nào. Hãy để lại ý kiến của bạn!</p>
                </div>
            @endforelse
        </div>

        {{-- Form gửi bình luận nhanh --}}
        @auth
            <form class="icp__form" data-icp-form novalidate
                  action="{{ route('comments.store') }}" method="POST">
                @csrf
                <input type="hidden" name="type" value="question">
                <input type="hidden" name="id" value="{{ $question->id }}">
                <div class="icp__form-row">
                    <div class="icp__my-avatar">
                        @if(auth()->user()->avatar_path)
                            <img src="{{ asset('storage/' . auth()->user()->avatar_path) }}" alt="{{ auth()->user()->name }}">
                        @else
                            <span>{{ mb_substr(auth()->user()->name, 0, 1) }}</span>
                        @endif
                    </div>
                    <div class="icp__input-wrap">
                        <input class="icp__input" name="body" required minlength="3" maxlength="1000"
                               placeholder="Viết bình luận nhanh..." autocomplete="off">
                        <button class="icp__send-btn" type="submit" title="Gửi bình luận">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5"
                                      d="M5 12h14M12 5l7 7-7 7"/>
                            </svg>
                            <span>Gửi</span>
                        </button>
                    </div>
                </div>
            </form>
        @else
            <div class="icp__login-hint">
                <span>Bạn cần <a href="{{ route('login') }}" class="font-semibold text-blue-600 hover:underline">Đăng nhập</a> để bình luận.</span>
            </div>
        @endauth
    </div>
</div>
