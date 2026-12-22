@props(['model', 'type', 'isSaved' => false, 'compact' => false])

@auth
    @php
        $routeParameters = $type === 'question' ? ['question' => $model] : ['answer' => $model];
        $storeRoute = $type === 'question' ? 'bookmarks.questions.store' : 'bookmarks.answers.store';
        $destroyRoute = $type === 'question' ? 'bookmarks.questions.destroy' : 'bookmarks.answers.destroy';
        $label = $type === 'question' ? 'bài đăng' : 'câu trả lời';
        $savedLabel = $compact ? 'Đã lưu' : ('Đã lưu ' . $label . ' · Bỏ lưu');
        $unsavedLabel = $compact ? 'Lưu' : ('Lưu ' . $label);
    @endphp
    <form method="POST"
          action="{{ route($isSaved ? $destroyRoute : $storeRoute, $routeParameters) }}"
          data-bookmark-form
          data-bookmark-store-action="{{ route($storeRoute, $routeParameters) }}"
          data-bookmark-destroy-action="{{ route($destroyRoute, $routeParameters) }}"
          data-bookmark-saved-label="{{ $savedLabel }}"
          data-bookmark-unsaved-label="{{ $unsavedLabel }}">
        @csrf
        @if($isSaved)
            @method('DELETE')
        @endif
        <button type="submit" class="post-action bookmark-button {{ $isSaved ? 'bookmark-button--saved' : '' }}" aria-pressed="{{ $isSaved ? 'true' : 'false' }}" title="{{ $isSaved ? 'Bỏ lưu ' . $label : 'Lưu ' . $label }}">
            <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 4.75A1.75 1.75 0 0 1 7.75 3h8.5A1.75 1.75 0 0 1 18 4.75V21l-6-4-6 4V4.75Z" />
            </svg>
            <span data-bookmark-label>{{ $isSaved ? $savedLabel : $unsavedLabel }}</span>
        </button>
        <span data-bookmark-feedback class="sr-only" role="status" aria-live="polite"></span>
    </form>
@endauth
