@props(['voteOnly' => false, 'reportOnly' => false, 'pillLabels' => false])

@if(!$reportOnly && in_array($type, ['question', 'answer'], true))
  @php
    $userVote = auth()->check()
      ? ($model->relationLoaded('votes')
        ? optional($model->votes->firstWhere('user_id', auth()->id()))->value
        : $model->votes()->where('user_id', auth()->id())->value('value'))
      : null;
  @endphp
  <form method="POST" action="{{ route('votes.store') }}" class="{{ $pillLabels ? 'vote-pills' : ($voteOnly ? 'vote-stack' : 'vote-inline') }}" @if(auth()->check()) data-vote-form @endif>
    @csrf
    <input type="hidden" name="type" value="{{ $type }}">
    <input type="hidden" name="id" value="{{ $model->id }}">
    <button name="value" value="1"
            aria-label="{{ $type === 'answer' ? 'Hữu ích' : 'Bài viết hữu ích' }}"
            aria-pressed="{{ $userVote === 1 ? 'true' : 'false' }}"
            title="{{ $userVote === 1 ? 'Bấm lại để hủy bình chọn' : 'Hữu ích (+1)' }}"
            class="{{ $pillLabels ? 'vote-pill vote-pill--up' : 'vote-button' }} {{ $userVote === 1 ? 'is-active-up' : '' }}">
      <svg class="vote-icon vote-icon--like" aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round">
        <path stroke-width="1.8" d="M7 10v10H3V10h4Z"/>
        <path stroke-width="1.8" d="M7 19h9.2a2 2 0 0 0 1.9-1.4l1.7-6A2 2 0 0 0 17.9 9H13l.7-3.2A2.1 2.1 0 0 0 11.6 3L7 10"/>
      </svg>
      @if($pillLabels)
        <span>Hữu ích</span>
      @endif
    </button>
    <span class="{{ $pillLabels ? 'vote-pill-score' : 'vote-score' }}" data-vote-score aria-live="polite">{{ $model->score }}</span>
    <button name="value" value="-1"
            aria-label="{{ $type === 'answer' ? 'Chưa đạt' : 'Chưa hữu ích' }}"
            aria-pressed="{{ $userVote === -1 ? 'true' : 'false' }}"
            title="{{ $userVote === -1 ? 'Bấm lại để hủy bình chọn' : 'Chưa đạt (-1)' }}"
            class="{{ $pillLabels ? 'vote-pill vote-pill--down' : 'vote-button' }} {{ $userVote === -1 ? 'is-active-down' : '' }}">
      <svg class="vote-icon vote-icon--cross" aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round">
        <path stroke-width="1.8" d="M7 14V4H3v10h4Z"/>
        <path stroke-width="1.8" d="M7 5h9.2a2 2 0 0 1 1.9 1.4l1.7 6A2 2 0 0 1 17.9 15H13l.7 3.2A2.1 2.1 0 0 1 11.6 21L7 14"/>
      </svg>
      @if($pillLabels)
        <span>Chưa đạt</span>
      @endif
    </button>
    <span data-vote-feedback class="sr-only" aria-live="polite"></span>
  </form>
@endif

@if((!$voteOnly || $reportOnly) && auth()->check())
  <details class="report-action">
    <summary>
      <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M5 21V5m0 0c5-4 9 4 14 0v10c-5 4-9-4-14 0"/>
      </svg>
      <span>Báo cáo</span>
    </summary>
    <form method="POST" action="{{ route('reports.store') }}">@csrf
      <input type="hidden" name="type" value="{{ $type }}"><input type="hidden" name="id" value="{{ $model->id }}">
      <input name="reason" required minlength="5" placeholder="Lý do báo cáo">
      <button>Gửi</button>
    </form>
  </details>
@endif
