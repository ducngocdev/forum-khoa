@php
  $isShare = $question->post_type === 'share';
  $isResolved = !$isShare && (bool) $question->accepted_answer_id;
  $canSeeAuthor = $question->canViewAuthor(auth()->user());
  $isAnonymousMasked = (bool) $question->is_anonymous && !$canSeeAuthor;
  $answerCount = $answers->total();
  $commentCount = $question->comments->count();
  $author = $question->user;
  $studentMeta = $author
    ? collect([
        $author->class_name ? 'Lớp ' . $author->class_name : null,
        $author->study_year,
        $author->academic_year ? 'Khóa ' . $author->academic_year : null,
      ])->filter()->values()
    : collect();
@endphp

<x-app-layout>
  <x-slot name="header">
    <div class="question-detail-nav flex w-full flex-wrap items-center justify-between gap-3">
      <div class="flex min-w-0 flex-wrap items-center gap-3">
        <a href="{{ route('questions.index') }}" data-history-back class="question-detail-nav__link">
          <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 12H5m7 7-7-7 7-7" />
          </svg>
          <span>Quay lại danh sách</span>
        </a>

        <nav class="question-detail-breadcrumb hidden md:flex items-center gap-2 text-xs font-medium" aria-label="Đường dẫn">
          <a href="{{ route('questions.index') }}" class="question-detail-breadcrumb__link">Hỏi đáp</a>
          <span aria-hidden="true" class="question-detail-breadcrumb__sep">/</span>
          @if($question->subject)
            <a href="{{ route('questions.index', ['subject' => $question->subject->id]) }}" class="question-detail-breadcrumb__link">
              {{ $question->subject->code }}
            </a>
            <span aria-hidden="true" class="question-detail-breadcrumb__sep">/</span>
          @endif
          <span class="question-detail-breadcrumb__current">#{{ $question->id }}</span>
        </nav>
      </div>

      <div class="flex items-center gap-2">
        <span class="question-detail-nav__views hidden sm:inline-flex">
          <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M2.5 12s3.4-6.5 9.5-6.5 9.5 6.5 9.5 6.5-3.4 6.5-9.5 6.5S2.5 12 2.5 12Z" />
            <circle cx="12" cy="12" r="2.5" stroke-width="1.8" />
          </svg>
          {{ number_format($question->view_count) }} lượt xem
        </span>

        <button
          type="button"
          x-data="{ copied: false }"
          @click="navigator.clipboard?.writeText(window.location.href).then(() => { copied = true; setTimeout(() => copied = false, 2000); })"
          class="question-detail-nav__link"
          title="Sao chép liên kết bài đăng"
        >
          <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.9" d="M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71"/>
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.9" d="M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71"/>
          </svg>
          <span x-text="copied ? 'Đã sao chép!' : 'Chia sẻ'">Chia sẻ</span>
        </button>

        @if(!$isShare)
          <a href="#answer-form" class="question-detail-nav__cta">
            <span aria-hidden="true">＋</span>
            <span>Viết câu trả lời</span>
          </a>
        @elseif(auth()->check())
          <a href="{{ route('questions.create') }}" class="question-detail-nav__cta">
            <span aria-hidden="true">＋</span>
            <span>Đăng bài mới</span>
          </a>
        @endif
      </div>
    </div>
  </x-slot>

  <div class="question-detail-shell mx-auto w-full max-w-[1440px] px-4 py-6 sm:px-6 lg:px-8 lg:py-7">
    @if($errors->any())
      <div class="question-detail__notice question-detail__notice--error mb-5" role="alert">
        <span aria-hidden="true">!</span>
        <p>{{ $errors->first() }}</p>
      </div>
    @endif
    @if(session('status'))
      <div class="question-detail__notice question-detail__notice--success mb-5" role="status">
        <span aria-hidden="true">✓</span>
        <p>{{ session('status') }}</p>
      </div>
    @endif

    {{-- Bố cục 6 - 4: 6 phần bài viết bên trái, 4 phần câu trả lời bên phải --}}
    <div class="qd-split-grid">

      {{-- ==================== CỘT TRÁI (6/10) : BÀI VIẾT ==================== --}}
      <article id="question-{{ $question->id }}" class="qd-post-sheet">

        {{-- 1. XANH LÁ: Thông tin SV + Loại bài (Thắc mắc / Chia sẻ) nằm trên Môn học (nếu có) --}}
        <header class="qd-zone qd-zone--meta">
          <div class="qd-student">
            @if($isAnonymousMasked)
              <span class="qd-student__anon-avatar" aria-hidden="true">?</span>
              <div class="qd-student__info">
                <span class="qd-student__name">Sinh viên ẩn danh</span>
                <span class="qd-student__sub">
                  Đăng {{ $question->created_at->diffForHumans() }} · Danh tính được bảo mật
                </span>
              </div>
            @elseif($author)
              <x-user-avatar :user="$author" size="w-11 h-11" text-size="text-sm" />
              <div class="qd-student__info">
                <div class="qd-student__name-row">
                  <a href="{{ route('users.show', $author) }}" class="qd-student__name">
                    {{ $author->name }}
                  </a>
                  <x-user-role-badge :user="$author" />
                  @if($question->is_anonymous)
                    <span class="qd-mini-badge qd-mini-badge--amber">Đăng ẩn danh</span>
                  @endif
                  @if($question->is_pinned)
                    <span class="qd-mini-badge qd-mini-badge--amber">📌 Đã ghim</span>
                  @endif
                </div>
                <div class="qd-student__sub">
                  <span>{{ number_format($author->display_reputation) }} điểm uy tín</span>
                  @if($studentMeta->isNotEmpty())
                    <span>· {{ $studentMeta->join(' · ') }}</span>
                  @endif
                  <span>· {{ $question->created_at->diffForHumans() }}</span>
                  @if($question->updated_at && $question->updated_at->gt($question->created_at->addSeconds(30)))
                    <span>· đã sửa</span>
                  @endif
                </div>
              </div>
            @endif
          </div>

          {{-- Thắc mắc / Chia sẻ nằm TRÊN Môn học --}}
          <div class="qd-classification">
            <span class="qd-type-badge {{ $isShare ? 'qd-type-badge--share' : 'qd-type-badge--question' }}">
              <span aria-hidden="true">{{ $isShare ? '◈' : '✦' }}</span>
              {{ $isShare ? 'Bài chia sẻ' : 'Thắc mắc' }}
            </span>

            @if($question->subject)
              <a href="{{ route('questions.index', ['subject' => $question->subject->id]) }}" class="qd-subject-pill" title="{{ $question->subject->name }}">
                <span class="qd-subject-pill__code">{{ $question->subject->code }}</span>
                <span class="qd-subject-pill__name">{{ $question->subject->name }}</span>
              </a>
            @endif
          </div>
        </header>

        {{-- 2. ĐEN: Tên chủ đề của bài --}}
        <div class="qd-zone qd-zone--title">
          <h1 class="qd-title">{{ $question->title }}</h1>
        </div>

        {{-- 3. HỒNG: Nội dung bài viết --}}
        <div class="qd-zone qd-zone--body">
          <div class="post-content qd-content post-content--framed">
            {!! \Illuminate\Support\Str::markdown($question->body, ['html_input' => 'escape', 'allow_unsafe_links' => false]) !!}
          </div>

          @if($question->tags->isNotEmpty())
            <div class="post-tags qd-tags">
              @foreach($question->tags as $tag)
                <a href="{{ route('questions.index', ['tag' => $tag->slug]) }}">#{{ $tag->name }}</a>
              @endforeach
            </div>
          @endif
        </div>

        {{-- 4. TRẮNG: Ảnh, video, tệp (nếu có) --}}
        @if($question->relationLoaded('media') && $question->media->isNotEmpty())
          <div class="qd-zone qd-zone--media" aria-label="Tệp đính kèm">
            <div class="question-media-grid qd-media-grid">
              @include('questions.partials.media-grid', ['media' => $question->media])
            </div>
          </div>
        @endif

        {{-- 5. VÀNG: Hữu ích / không, Lưu, Ghim, Sửa, Thu hồi / Xóa, Báo cáo / Tố cáo --}}
        <div class="qd-zone qd-zone--actions">
          <div class="qd-action-bar">
            <div class="qd-action-bar__vote">
              @include('forum.actions', ['type' => 'question', 'model' => $question, 'voteOnly' => true, 'pillLabels' => true])
            </div>

            @if(auth()->check())
              <div class="qd-action-bar__tools">
                <x-bookmark-button :model="$question" type="question" :is-saved="(bool) ($question->is_saved ?? false)" />

                @if(auth()->user()->canPinPost())
                  <form method="POST" action="{{ route('questions.pin', $question) }}">
                    @csrf
                    <button class="post-action flex items-center gap-1 {{ $question->is_pinned ? 'text-amber-600 dark:text-amber-400 font-semibold' : '' }}" title="{{ $question->is_pinned ? 'Bỏ ghim bài viết' : 'Ghim bài viết lên đầu trang' }}">
                      <span>📌</span>
                      <span>{{ $question->is_pinned ? 'Bỏ ghim' : 'Ghim' }}</span>
                    </button>
                  </form>
                @endif

                @if(auth()->id() === $question->user_id || auth()->user()->isModerator())
                  <a href="{{ route('questions.edit', $question) }}" class="post-action post-action--edit flex items-center gap-1">
                    <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                      <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path>
                      <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path>
                    </svg>
                    <span>Sửa</span>
                  </a>

                  <form method="POST" action="{{ route('questions.destroy', $question) }}" onsubmit="return confirm('Bạn có chắc muốn thu hồi/xóa bài viết này?')">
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
                  'type' => 'question',
                  'model' => $question,
                  'reportOnly' => true,
                ])
              </div>
            @endif
          </div>
        </div>

        {{-- 6. XANH DƯƠNG: Bình luận bài viết --}}
        <div class="qd-zone qd-zone--comments">
          <div class="qd-comments-heading">
            <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M21 11.5a8.4 8.4 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.4 8.4 0 0 1-3.8-.9L3 21l1.9-5.7a8.4 8.4 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.4 8.4 0 0 1 3.8-.9h.5a8.5 8.5 0 0 1 8 8v.5Z"/>
            </svg>
            <span>Bình luận</span>
            <span class="qd-comments-count">{{ $commentCount }}</span>
          </div>
          @include('forum.comments', ['type' => 'question', 'model' => $question])
        </div>
      </article>

      {{-- ==================== CỘT PHẢI (4/10) : CÂU TRẢ LỜI & BÀI LIÊN QUAN ==================== --}}
      <aside class="qd-answers-pane" aria-labelledby="answers-heading" @if(!$isShare) x-data="{ tab: 'answers' }" @endif>
        @if(!$isShare)
          <div class="qd-answers-header">
            <div class="qd-answers-header__left">
              <span class="qd-answers-count" x-text="tab === 'answers' ? '{{ $answerCount }}' : '{{ ($relatedQuestions ?? collect())->count() }}'">{{ $answerCount }}</span>
              <div>
                <h2 id="answers-heading" x-text="tab === 'answers' ? 'Câu trả lời' : 'Bài viết liên quan'">Câu trả lời</h2>
                <p data-answers-subtitle x-text="tab === 'answers' ? '{{ $isResolved ? 'Đã có câu trả lời được chấp nhận' : 'Cùng trao đổi và chia sẻ lời giải' }}' : 'Các chủ đề tương tự trong cộng đồng'">{{ $isResolved ? 'Đã có câu trả lời được chấp nhận' : 'Cùng trao đổi và chia sẻ lời giải' }}</p>
              </div>
            </div>
            <span class="qd-mini-badge qd-mini-badge--resolved" data-answers-resolved-badge x-show="tab === 'answers'" @if(!$isResolved) hidden @endif>✓ Đã xong</span>
          </div>

          <div class="qd-pane-tabs" role="tablist" aria-label="Chuyển nội dung cột phải">
            <button type="button"
                    role="tab"
                    class="qd-pane-tab"
                    :class="{ 'is-active': tab === 'answers' }"
                    :aria-selected="tab === 'answers'"
                    @click="tab = 'answers'">
              <span>Câu trả lời</span>
              <span class="qd-pane-tab__badge">{{ $answerCount }}</span>
            </button>
            <button type="button"
                    role="tab"
                    class="qd-pane-tab"
                    :class="{ 'is-active': tab === 'related' }"
                    :aria-selected="tab === 'related'"
                    @click="tab = 'related'">
              <span>Bài liên quan</span>
              <span class="qd-pane-tab__badge">{{ ($relatedQuestions ?? collect())->count() }}</span>
            </button>
          </div>

          <div class="qd-answers-list" x-show="tab === 'answers'">
            @forelse($answers as $a)
              <x-post-card :model="$a" type="answer" :question="$question" :compact="true" />
            @empty
              <div class="qd-answers-empty">
                <span class="qd-answers-empty__icon" aria-hidden="true">?</span>
                <h3>Chưa có câu trả lời</h3>
                <p>Hãy là người đầu tiên chia sẻ lời giải cho thắc mắc này.</p>
              </div>
            @endforelse

            @if($answers->hasPages())
              <div class="question-answer-pagination pt-1">{{ $answers->links() }}</div>
            @endif
          </div>

          <section id="answer-form" class="qd-answer-composer" aria-labelledby="answer-form-heading" x-show="tab === 'answers'">
            <h3 id="answer-form-heading" class="qd-answer-composer__title">
              <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 20h9M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4Z"/>
              </svg>
              <span>Viết câu trả lời của bạn</span>
            </h3>

            @auth
              <form method="POST" action="{{ route('answers.store', $question) }}" novalidate class="qd-answer-composer__form">
                @csrf
                <label class="sr-only" for="answer-body">Nội dung câu trả lời</label>
                <textarea id="answer-body" name="body" rows="3" required
                          placeholder="Nhập câu trả lời của bạn (hỗ trợ Markdown)...">{{ old('body') }}</textarea>
                <x-input-error :messages="$errors->get('body')" class="answer-composer__error" />
                <div class="qd-answer-composer__footer">
                  <span class="qd-answer-composer__hint">Hỗ trợ Markdown</span>
                  <button type="submit" class="qd-answer-composer__submit">
                    <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor">
                      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 19V5m-7 7 7-7 7 7" />
                    </svg>
                    <span>Gửi trả lời</span>
                  </button>
                </div>
              </form>
            @else
              <div class="qd-answer-composer__login">
                <p>Đăng nhập để viết câu trả lời cho bài đăng này.</p>
                <div class="flex items-center gap-2">
                  <a href="{{ route('login') }}" class="qd-answer-composer__submit">Đăng nhập</a>
                  @if(Route::has('register'))
                    <a href="{{ route('register') }}" class="answer-composer__register">Đăng ký</a>
                  @endif
                </div>
              </div>
            @endauth
          </section>

          <div class="qd-answers-list" x-show="tab === 'related'" x-cloak>
            @forelse($relatedQuestions ?? collect() as $related)
              <a href="{{ route('questions.show', $related) }}" class="detail-related-item">
                <span class="detail-related-item__title">{{ $related->title }}</span>
                <span class="detail-related-item__meta">
                  @if($related->subject)
                    <span class="detail-related-item__code">{{ $related->subject->code }}</span>
                  @endif
                  <span>{{ $related->score }} điểm</span>
                  <span>·</span>
                  <span>{{ $related->answers_count }} trả lời</span>
                </span>
              </a>
            @empty
              <div class="qd-answers-empty">
                <p>Chưa có bài viết liên quan.</p>
              </div>
            @endforelse
          </div>
        @else
          {{-- Bài chia sẻ: hiển thị thông tin & bài viết liên quan ở cột phải --}}
          <div class="qd-answers-header">
            <div class="qd-answers-header__left">
              <span class="qd-answers-count">🔗</span>
              <div>
                <h2 id="answers-heading">Bài viết liên quan</h2>
                <p>Các chủ đề tương tự trong cộng đồng</p>
              </div>
            </div>
          </div>

          <div class="qd-answers-list">
            @forelse($relatedQuestions ?? collect() as $related)
              <a href="{{ route('questions.show', $related) }}" class="detail-related-item">
                <span class="detail-related-item__title">{{ $related->title }}</span>
                <span class="detail-related-item__meta">
                  @if($related->subject)
                    <span class="detail-related-item__code">{{ $related->subject->code }}</span>
                  @endif
                  <span>{{ $related->score }} điểm</span>
                  <span>·</span>
                  <span>{{ $related->answers_count }} trả lời</span>
                </span>
              </a>
            @empty
              <div class="qd-answers-empty">
                <p>Chưa có bài viết liên quan.</p>
              </div>
            @endforelse
          </div>
        @endif
      </aside>
    </div>
  </div>
</x-app-layout>
