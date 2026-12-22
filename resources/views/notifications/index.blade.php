<x-app-layout>
  <x-slot name="header">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 w-full">
      <div>
        <h2 class="text-xl sm:text-2xl font-black text-gray-900 dark:text-white leading-tight flex items-center gap-2">
          <span>🔔</span> Thông báo của bạn
        </h2>
        <p class="text-xs sm:text-sm text-gray-500 dark:text-gray-400 mt-1">Cập nhật câu trả lời, giải đáp được chấp nhận và bình luận mới.</p>
      </div>
      @if($notifications->count() > 0)
        <form method="POST" action="{{ route('notifications.mark-all-read') }}">
          @csrf
          <button type="submit" class="inline-flex items-center gap-1.5 rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 px-4 py-2 text-xs sm:text-sm font-semibold text-gray-700 dark:text-gray-200 shadow-xs hover:bg-gray-50 dark:hover:bg-gray-700 transition">
            <svg class="w-4 h-4 text-blue-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"></polyline></svg>
            Đánh dấu tất cả đã đọc
          </button>
        </form>
      @endif
    </div>
  </x-slot>

  <div class="max-w-4xl mx-auto py-8 px-4 sm:px-6 lg:px-8 space-y-4">
    @if(session('status'))
      <div class="rounded-xl border border-green-200 dark:border-green-800/60 bg-green-50 dark:bg-green-950/40 p-4 text-sm font-medium text-green-700 dark:text-green-300">
        {{ session('status') }}
      </div>
    @endif

    <div class="bg-white/95 dark:bg-gray-800/95 backdrop-blur-md rounded-2xl border border-gray-100 dark:border-gray-700/80 shadow-xs overflow-hidden">
      @forelse($notifications as $n)
        @php
          $isUnread = is_null($n->read_at);
          $data = $n->data;
          $type = $data['type'] ?? 'general';
        @endphp
        <div class="p-4 sm:p-5 flex items-start gap-3.5 transition-colors border-b border-gray-100 dark:border-gray-700/60 last:border-0 {{ $isUnread ? 'bg-blue-50/50 dark:bg-blue-950/20' : 'hover:bg-gray-50/60 dark:hover:bg-gray-750/50' }}">
          <div class="shrink-0 mt-0.5">
            @if($type === 'accepted')
              <div class="w-10 h-10 rounded-xl bg-emerald-100 dark:bg-emerald-900/60 text-emerald-600 dark:text-emerald-300 flex items-center justify-center font-bold text-lg shadow-xs">
                ✓
              </div>
            @elseif($type === 'reputation_up')
              <div class="w-10 h-10 rounded-xl bg-emerald-100 dark:bg-emerald-900/60 text-emerald-600 dark:text-emerald-300 flex items-center justify-center font-bold text-base shadow-xs">
                ▲
              </div>
            @elseif(in_array($type, ['reputation_deducted', 'content_removed', 'reported', 'moderation_report'], true))
              <div class="w-10 h-10 rounded-xl bg-red-100 dark:bg-red-900/60 text-red-600 dark:text-red-300 flex items-center justify-center font-bold text-base shadow-xs">
                {{ $type === 'reputation_deducted' ? '▼' : ($type === 'content_removed' ? '🚫' : ($type === 'moderation_report' ? '🛡' : '⚠')) }}
              </div>
            @elseif($type === 'answer')
              <div class="w-10 h-10 rounded-xl bg-blue-100 dark:bg-blue-900/60 text-blue-600 dark:text-blue-300 flex items-center justify-center font-bold text-base shadow-xs">
                💬
              </div>
            @elseif($type === 'friend_request')
              <div class="w-10 h-10 rounded-xl bg-indigo-100 dark:bg-indigo-900/60 text-indigo-600 dark:text-indigo-300 flex items-center justify-center font-bold text-base shadow-xs">
                👥
              </div>
            @elseif($type === 'friend_accepted')
              <div class="w-10 h-10 rounded-xl bg-emerald-100 dark:bg-emerald-900/60 text-emerald-600 dark:text-emerald-300 flex items-center justify-center font-bold text-base shadow-xs">
                🤝
              </div>
            @else
              <div class="w-10 h-10 rounded-xl bg-purple-100 dark:bg-purple-900/60 text-purple-600 dark:text-purple-300 flex items-center justify-center font-bold text-base shadow-xs">
                💭
              </div>
            @endif
          </div>

          <div class="flex-1 min-w-0">
            <div class="flex items-center justify-between gap-2">
              <h4 class="text-sm font-bold {{ $isUnread ? 'text-blue-900 dark:text-blue-200' : 'text-gray-900 dark:text-gray-100' }}">
                {{ $data['title'] ?? 'Thông báo' }}
              </h4>
              <span class="text-xs text-gray-400 whitespace-nowrap">{{ $n->created_at->diffForHumans() }}</span>
            </div>
            <p class="mt-1 text-sm text-gray-600 dark:text-gray-300 leading-relaxed">{{ $data['message'] ?? '' }}</p>
            <div class="mt-2.5 flex items-center gap-3">
              @if(!empty($data['url']))
                <form method="POST" action="{{ route('notifications.read', $n->id) }}">
                  @csrf
                  <button type="submit" class="inline-flex items-center gap-1 text-xs font-semibold text-blue-600 dark:text-blue-400 hover:underline">
                    <span>Xem chi tiết</span>
                    <span aria-hidden="true">→</span>
                  </button>
                </form>
              @endif
              @if($isUnread)
                <span class="inline-flex items-center gap-1 text-[11px] font-semibold text-blue-600 dark:text-blue-400">
                  <span class="w-2 h-2 rounded-full bg-blue-600"></span>
                  Chưa đọc
                </span>
              @endif
            </div>
          </div>
        </div>
      @empty
        <div class="p-12 text-center text-gray-500 dark:text-gray-400">
          <div class="w-14 h-14 mx-auto mb-3 rounded-full bg-gray-100 dark:bg-gray-700/60 flex items-center justify-center text-2xl">
            🔕
          </div>
          <p class="font-bold text-gray-800 dark:text-gray-200 text-base">Chưa có thông báo nào</p>
          <p class="text-xs sm:text-sm mt-1">Khi có người trả lời bài viết hoặc bình luận, thông báo sẽ xuất hiện tại đây.</p>
        </div>
      @endforelse
    </div>

    @if($notifications->hasPages())
      <div class="mt-4">
        {{ $notifications->links() }}
      </div>
    @endif
  </div>
</x-app-layout>
