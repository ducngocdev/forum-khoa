{{-- Biến: $type (question|answer), $model --}}
<section class="comments-panel" aria-label="Bình luận" @if($type === 'question' && $model->post_type === 'share') id="post-comments" @endif>
  @if($model->comments->isNotEmpty())
    <div class="comments-toolbar">
      <button type="button" class="comments-toggle comments-toggle--collapse" data-comments-collapse>
        Thu gọn bình luận
      </button>
      @if($model->comments->count() > 3)
        <button type="button" class="comments-toggle" data-comments-toggle aria-expanded="false">
          Xem {{ $model->comments->count() - 3 }} bình luận khác
        </button>
      @endif
    </div>
  @endif
  @foreach($model->comments as $commentIndex => $c)
    <div class="comment-item {{ $commentIndex >= 3 ? 'comment-item--hidden' : '' }}" data-comment-item>
      <div class="comment-item__body">{{ $c->body }}</div>
      <div class="comment-item__meta">
        <x-user-meta :user="$c->user" :time="$c->created_at->diffForHumans()" />
        <div class="comment-item__actions">
          @include('forum.actions', ['type' => 'comment', 'model' => $c, 'voteOnly' => false])
          @if(auth()->id() === $c->user_id)
            <form method="POST" action="{{ route('comments.destroy', $c) }}" onsubmit="return confirm('Bạn có chắc muốn thu hồi bình luận này?')">
              @csrf
              @method('DELETE')
              <button type="submit" class="post-action post-action--danger">Thu hồi</button>
            </form>
          @endif
        </div>
      </div>
    </div>
  @endforeach
  @auth
    <div class="comment-composer">
      <button type="button" class="add-comment-link" data-comment-toggle aria-expanded="false" aria-controls="comment-form-{{ $type }}-{{ $model->id }}">
        <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 5v14m-7-7h14" />
        </svg>
        <span data-comment-toggle-label>Thêm bình luận</span>
      </button>
      <form id="comment-form-{{ $type }}-{{ $model->id }}" method="POST" action="{{ route('comments.store') }}" novalidate class="comment-form" data-comment-form hidden>
        @csrf
        <input type="hidden" name="type" value="{{ $type }}">
        <input type="hidden" name="id" value="{{ $model->id }}">
        <label class="sr-only" for="comment-body-{{ $type }}-{{ $model->id }}">Nội dung bình luận</label>
        <textarea id="comment-body-{{ $type }}-{{ $model->id }}" name="body" required minlength="3" maxlength="1000"
                  rows="3" placeholder="Chia sẻ suy nghĩ hoặc góp ý của bạn..." aria-describedby="comment-help-{{ $type }}-{{ $model->id }}"></textarea>
        <div class="comment-form__footer">
          <p id="comment-help-{{ $type }}-{{ $model->id }}" class="comment-form__hint">Từ 3 đến 1000 ký tự · Hãy trao đổi lịch sự.</p>
          <button type="submit">
            <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m22 2-7 20-4-9-9-4Z" />
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M22 2 11 13" />
            </svg>
            <span>Gửi bình luận</span>
          </button>
        </div>
      </form>
    </div>
  @endauth
</section>

@once
  <script>
    document.addEventListener('click', function (event) {
      const trigger = event.target.closest('[data-comment-toggle]');
      if (trigger) {
        const form = trigger.closest('.comments-panel').querySelector('[data-comment-form]');
        const isOpening = form.hidden;
        form.hidden = !isOpening;
        trigger.setAttribute('aria-expanded', String(isOpening));
        trigger.querySelector('[data-comment-toggle-label]').textContent = isOpening ? 'Đóng biểu mẫu' : 'Thêm bình luận';
        if (isOpening) form.querySelector('textarea[name="body"]').focus();
        return;
      }

      const commentsToggle = event.target.closest('[data-comments-toggle]');
      if (commentsToggle) {
        const panel = commentsToggle.closest('.comments-panel');
        panel.querySelectorAll('[data-comment-item]').forEach((item) => item.classList.remove('comment-item--hidden'));
        commentsToggle.hidden = true;
        const collapse = panel.querySelector('[data-comments-collapse]');
        if (collapse) collapse.hidden = false;
        commentsToggle.setAttribute('aria-expanded', 'true');
        return;
      }
    });

    document.addEventListener('click', function (event) {
      const collapse = event.target.closest('[data-comments-collapse]');
      if (!collapse) return;
      const panel = collapse.closest('.comments-panel');
      const items = panel.querySelectorAll('[data-comment-item]');
      const isCollapsed = panel.classList.toggle('comments-panel--collapsed');
      items.forEach((item, index) => {
        item.classList.toggle('comment-item--hidden', isCollapsed || index >= 3);
      });
      const expand = panel.querySelector('[data-comments-toggle]');
      if (expand) expand.hidden = isCollapsed;
      collapse.textContent = isCollapsed ? 'Xem bình luận' : 'Thu gọn bình luận';
      collapse.setAttribute('aria-expanded', String(!isCollapsed));
    });
  </script>
@endonce
