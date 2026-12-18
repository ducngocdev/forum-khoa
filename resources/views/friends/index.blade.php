<x-app-layout>
  <x-slot name="header">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 w-full">
      <div>
        <h2 class="text-xl sm:text-2xl font-black text-gray-900 dark:text-white leading-tight flex items-center gap-2.5">
          <span class="p-2 rounded-xl bg-blue-100 dark:bg-blue-900/60 text-blue-600 dark:text-blue-300 text-lg sm:text-xl">👥</span>
          <span>Kết nối & Bạn bè</span>
        </h2>
        <p class="text-xs sm:text-sm text-gray-500 dark:text-gray-400 mt-1">
          Mở rộng mạng lưới học tập, kết nối cùng bạn bè trong khoa và trao đổi kinh nghiệm.
        </p>
      </div>

      <!-- Quick search -->
      <form method="GET" action="{{ route('friends.index') }}" class="relative w-full sm:w-72">
        <input type="hidden" name="tab" value="{{ $tab }}">
        <input type="text"
               name="q"
               value="{{ $q }}"
               placeholder="Tìm kiếm theo tên..."
               class="w-full pl-9 pr-4 py-2 text-xs sm:text-sm rounded-xl border border-gray-200 dark:border-gray-700 bg-white/90 dark:bg-gray-800 text-gray-800 dark:text-gray-100 placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-blue-500/50 shadow-2xs transition">
        <svg class="w-4 h-4 text-gray-400 absolute left-3 top-2.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
        </svg>
        @if($q)
          <a href="{{ route('friends.index', ['tab' => $tab]) }}" class="absolute right-3 top-2.5 text-xs text-gray-400 hover:text-gray-600 dark:hover:text-gray-200">✕</a>
        @endif
      </form>
    </div>
  </x-slot>

  <div class="max-w-7xl mx-auto py-8 px-4 sm:px-6 lg:px-8 space-y-6">
    <!-- Thông báo Alerts -->
    @if(session('status'))
      <div class="rounded-xl border border-emerald-200 dark:border-emerald-800/60 bg-emerald-50 dark:bg-emerald-950/40 p-4 text-sm font-semibold text-emerald-800 dark:text-emerald-200 flex items-center gap-2 shadow-xs">
        <svg class="w-5 h-5 text-emerald-600 dark:text-emerald-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
        <span>{{ session('status') }}</span>
      </div>
    @endif
    @if(session('info'))
      <div class="rounded-xl border border-blue-200 dark:border-blue-800/60 bg-blue-50 dark:bg-blue-950/40 p-4 text-sm font-semibold text-blue-800 dark:text-blue-200 flex items-center gap-2 shadow-xs">
        <svg class="w-5 h-5 text-blue-600 dark:text-blue-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
        <span>{{ session('info') }}</span>
      </div>
    @endif
    @if(session('error'))
      <div class="rounded-xl border border-red-200 dark:border-red-800/60 bg-red-50 dark:bg-red-950/40 p-4 text-sm font-semibold text-red-800 dark:text-red-200 flex items-center gap-2 shadow-xs">
        <svg class="w-5 h-5 text-red-600 dark:text-red-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
        <span>{{ session('error') }}</span>
      </div>
    @endif

    <!-- Tabs Header -->
    <div class="border-b border-gray-200/80 dark:border-gray-800 flex items-center gap-2 sm:gap-4 overflow-x-auto no-scrollbar pb-1">
      <a href="{{ route('friends.index', ['tab' => 'friends']) }}"
         class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl font-bold text-xs sm:text-sm whitespace-nowrap transition-all {{ $tab === 'friends' ? 'bg-blue-600 text-white shadow-sm' : 'text-gray-600 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-800' }}">
        <span>👥 Bạn bè</span>
        <span class="px-2 py-0.5 rounded-full text-[11px] font-extrabold {{ $tab === 'friends' ? 'bg-white/20 text-white' : 'bg-gray-200 dark:bg-gray-700 text-gray-700 dark:text-gray-300' }}">
          <span data-friend-count>{{ $friendsCount }}</span>
        </span>
      </a>

      <a href="{{ route('friends.index', ['tab' => 'requests']) }}"
         class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl font-bold text-xs sm:text-sm whitespace-nowrap transition-all {{ $tab === 'requests' ? 'bg-blue-600 text-white shadow-sm' : 'text-gray-600 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-800' }}">
        <span>📥 Lời mời kết bạn</span>
        @if($requestsCount > 0)
          <span class="px-2 py-0.5 rounded-full text-[11px] font-extrabold {{ $tab === 'requests' ? 'bg-red-500 text-white' : 'bg-red-600 text-white animate-pulse' }}">
            <span data-friend-request-count>{{ $requestsCount }}</span>
          </span>
        @else
          <span class="px-2 py-0.5 rounded-full text-[11px] font-extrabold {{ $tab === 'requests' ? 'bg-white/20 text-white' : 'bg-gray-200 dark:bg-gray-700 text-gray-700 dark:text-gray-300' }}">
            <span data-friend-request-count>0</span>
          </span>
        @endif
      </a>

      <a href="{{ route('friends.index', ['tab' => 'sent']) }}"
         class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl font-bold text-xs sm:text-sm whitespace-nowrap transition-all {{ $tab === 'sent' ? 'bg-blue-600 text-white shadow-sm' : 'text-gray-600 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-800' }}">
        <span>📤 Đã gửi</span>
        <span class="px-2 py-0.5 rounded-full text-[11px] font-extrabold {{ $tab === 'sent' ? 'bg-white/20 text-white' : 'bg-gray-200 dark:bg-gray-700 text-gray-700 dark:text-gray-300' }}">
          {{ $sentCount }}
        </span>
      </a>

      <a href="{{ route('friends.index', ['tab' => 'suggestions']) }}"
         class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl font-bold text-xs sm:text-sm whitespace-nowrap transition-all {{ $tab === 'suggestions' ? 'bg-blue-600 text-white shadow-sm' : 'text-gray-600 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-800' }}">
        <span>✨ Gợi ý kết bạn</span>
      </a>
    </div>

    <!-- TAB 1: DANH SÁCH BẠN BÈ -->
    @if($tab === 'friends')
      @if($friends && $friends->count() > 0)
        <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-4">
          @foreach($friends as $friend)
            <div class="bg-white/95 dark:bg-gray-800/95 backdrop-blur-md rounded-2xl border border-gray-100 dark:border-gray-700/80 p-5 shadow-2xs hover:shadow-md transition-all flex flex-col justify-between">
              <div>
                <div class="flex items-start gap-3.5">
                  <a href="{{ route('users.show', $friend) }}" class="shrink-0 hover:opacity-90 transition">
                    <x-user-avatar :user="$friend" size="w-12 h-12" text-size="text-base" class="shadow-2xs" />
                  </a>
                  <div class="min-w-0 flex-1">
                    <a href="{{ route('users.show', $friend) }}" class="font-bold text-sm text-gray-900 dark:text-gray-100 hover:text-blue-600 dark:hover:text-blue-400 truncate block">
                      {{ $friend->name }}
                    </a>
                    <div class="text-[11px] text-gray-500 dark:text-gray-400 truncate mt-0.5">
                      {{ $friend->class_name ?? ($friend->academic_title ?? 'Thành viên') }}
                    </div>
                    <div class="mt-1 flex items-center gap-1.5 text-[11px] text-amber-600 dark:text-amber-400 font-semibold">
                      <span>★</span>
                      <span>{{ number_format($friend->display_reputation) }} điểm</span>
                    </div>
                  </div>
                </div>
              </div>

              <div class="mt-4 pt-3 border-t border-gray-100 dark:border-gray-700/60 flex items-center justify-between gap-2">
                <button type="button"
                        onclick="window.dispatchEvent(new CustomEvent('open-chat', { detail: { userId: {{ $friend->id }}, userName: '{{ addslashes($friend->name) }}' } }))"
                        class="flex-1 inline-flex items-center justify-center gap-1.5 px-3 py-1.5 rounded-xl bg-blue-50 dark:bg-blue-950/60 text-blue-600 dark:text-blue-300 hover:bg-blue-100 dark:hover:bg-blue-900/80 font-bold text-xs transition active:scale-95">
                  <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"/></svg>
                  <span>Nhắn tin</span>
                </button>

                <form method="POST" action="{{ route('friends.unfriend', $friend) }}" onsubmit="return confirm('Bạn có chắc chắn muốn hủy kết bạn với {{ addslashes($friend->name) }} không?')">
                  @csrf
                  @method('DELETE')
                  <button type="submit"
                          title="Hủy kết bạn"
                          class="p-2 rounded-xl text-gray-400 hover:text-red-600 hover:bg-red-50 dark:hover:bg-red-950/40 transition">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                  </button>
                </form>
              </div>
            </div>
          @endforeach
        </div>

        <div class="mt-6">
          {{ $friends->links() }}
        </div>
      @else
        <div class="bg-white/95 dark:bg-gray-800/95 backdrop-blur-md rounded-2xl border border-gray-100 dark:border-gray-700/80 p-12 text-center max-w-lg mx-auto shadow-2xs">
          <div class="w-16 h-16 rounded-2xl bg-blue-50 dark:bg-blue-950/60 text-blue-600 dark:text-blue-400 flex items-center justify-center text-3xl mx-auto mb-4">
            👥
          </div>
          <h3 class="text-base font-bold text-gray-900 dark:text-gray-100 mb-1">
            {{ $q ? 'Không tìm thấy bạn bè phù hợp' : 'Chưa có người bạn nào' }}
          </h3>
          <p class="text-xs sm:text-sm text-gray-500 dark:text-gray-400 mb-6">
            {{ $q ? 'Hãy thử tìm kiếm với từ khóa khác hoặc khám phá mục gợi ý kết bạn.' : 'Hãy kết nối với các bạn học cùng lớp hoặc các sinh viên khác trong khoa nhé!' }}
          </p>
          <a href="{{ route('friends.index', ['tab' => 'suggestions']) }}" class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs sm:text-sm shadow-sm transition active:scale-95">
            <span>✨ Khám phá gợi ý kết bạn</span>
          </a>
        </div>
      @endif

    <!-- TAB 2: LỜI MỜI NHẬN ĐƯỢC -->
    @elseif($tab === 'requests')
      <p data-friend-request-feedback role="status" aria-live="polite" class="sr-only"></p>
      @if($receivedRequests && $receivedRequests->count() > 0)
        <div data-friend-request-list class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-5">
          @foreach($receivedRequests as $requestItem)
            @php $sender = $requestItem->user; @endphp
            <article data-friend-request-card class="group relative overflow-hidden rounded-2xl border border-blue-100/80 bg-white shadow-sm transition duration-200 hover:-translate-y-1 hover:border-blue-200 hover:shadow-lg dark:border-gray-700 dark:bg-gray-800">
              <div class="absolute inset-x-0 top-0 h-1 bg-gradient-to-r from-blue-500 via-indigo-500 to-violet-500"></div>
              <div class="p-5">
                <div class="flex items-start gap-3.5">
                  <a href="{{ route('users.show', $sender) }}" class="shrink-0 rounded-2xl ring-4 ring-blue-50 transition group-hover:ring-blue-100 dark:ring-gray-700 dark:group-hover:ring-gray-600" aria-label="Xem hồ sơ {{ $sender->name }}">
                    <x-user-avatar :user="$sender" size="w-14 h-14" text-size="text-lg" class="shadow-sm" />
                  </a>
                  <div class="min-w-0 flex-1">
                    <a href="{{ route('users.show', $sender) }}" class="block truncate text-base font-extrabold text-gray-900 transition hover:text-blue-600 dark:text-gray-100 dark:hover:text-blue-400">
                      {{ $sender->name }}
                    </a>
                    <div class="mt-1 truncate text-xs text-gray-500 dark:text-gray-400">
                      {{ $sender->class_name ?? ($sender->academic_title ?? 'Thành viên') }}
                    </div>
                    <div class="mt-2 inline-flex items-center gap-1.5 rounded-full bg-blue-50 px-2.5 py-1 text-[11px] font-semibold text-blue-700 dark:bg-blue-950/60 dark:text-blue-300">
                      <span class="h-1.5 w-1.5 rounded-full bg-blue-500"></span>
                      Lời mời {{ $requestItem->created_at->diffForHumans() }}
                    </div>
                  </div>
                </div>

                <a href="{{ route('users.show', $sender) }}" class="mt-5 inline-flex w-full items-center justify-center gap-2 rounded-xl border border-gray-200 px-3 py-2 text-xs font-bold text-gray-600 transition hover:border-blue-200 hover:bg-blue-50 hover:text-blue-700 dark:border-gray-700 dark:text-gray-300 dark:hover:border-blue-800 dark:hover:bg-blue-950/50 dark:hover:text-blue-300">
                  <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M15 10l4.553-2.276A1 1 0 0121 8.618v6.764a1 1 0 01-1.447.894L15 14M5 18h8a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v8a2 2 0 002 2z"/></svg>
                  Xem hồ sơ
                </a>
              </div>

              <div class="flex items-center gap-2 border-t border-gray-100 bg-gray-50/80 p-4 dark:border-gray-700 dark:bg-gray-800/80">
                <form method="POST" action="{{ route('friends.accept', $sender) }}" class="flex-1" data-friend-request-action="accept">
                  @csrf
                  <button type="submit"
                          class="inline-flex w-full items-center justify-center gap-1.5 rounded-xl bg-blue-600 px-3 py-2.5 text-xs font-extrabold text-white shadow-sm transition hover:bg-blue-700 hover:shadow-md active:scale-[.98] disabled:cursor-wait disabled:opacity-70">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                    <span>Chấp nhận</span>
                  </button>
                </form>

                <form method="POST" action="{{ route('friends.decline', $sender) }}" class="flex-1" data-friend-request-action="decline">
                  @csrf
                  <button type="submit"
                          class="inline-flex w-full items-center justify-center gap-1.5 rounded-xl border border-gray-200 bg-white px-3 py-2.5 text-xs font-bold text-gray-600 transition hover:border-rose-200 hover:bg-rose-50 hover:text-rose-700 active:scale-[.98] disabled:cursor-wait disabled:opacity-70 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-200 dark:hover:border-rose-900 dark:hover:bg-rose-950/40 dark:hover:text-rose-300">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                    <span>Từ chối</span>
                  </button>
                </form>
              </div>
            </article>
          @endforeach
        </div>

        <div class="mt-6" data-friend-request-pagination>
          {{ $receivedRequests->links() }}
        </div>
      @else
        <div class="bg-white/95 dark:bg-gray-800/95 backdrop-blur-md rounded-2xl border border-gray-100 dark:border-gray-700/80 p-12 text-center max-w-lg mx-auto shadow-2xs">
          <div class="w-16 h-16 rounded-2xl bg-emerald-50 dark:bg-emerald-950/60 text-emerald-600 dark:text-emerald-400 flex items-center justify-center text-3xl mx-auto mb-4">
            📥
          </div>
          <h3 class="text-base font-bold text-gray-900 dark:text-gray-100 mb-1">
            Không có lời mời kết bạn nào
          </h3>
          <p class="text-xs sm:text-sm text-gray-500 dark:text-gray-400">
            Hiện tại bạn đã phản hồi hết các lời mời kết bạn.
          </p>
        </div>
      @endif

    <!-- TAB 3: LỜI MỜI ĐÃ GỬI -->
    @elseif($tab === 'sent')
      @if($sentRequests && $sentRequests->count() > 0)
        <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-4">
          @foreach($sentRequests as $requestItem)
            @php $target = $requestItem->friend; @endphp
            <div class="bg-white/95 dark:bg-gray-800/95 backdrop-blur-md rounded-2xl border border-gray-100 dark:border-gray-700/80 p-5 shadow-2xs hover:shadow-md transition-all flex flex-col justify-between">
              <div>
                <div class="flex items-start gap-3.5">
                  <a href="{{ route('users.show', $target) }}" class="shrink-0 hover:opacity-90 transition">
                    <x-user-avatar :user="$target" size="w-12 h-12" text-size="text-base" class="shadow-2xs" />
                  </a>
                  <div class="min-w-0 flex-1">
                    <a href="{{ route('users.show', $target) }}" class="font-bold text-sm text-gray-900 dark:text-gray-100 hover:text-blue-600 dark:hover:text-blue-400 truncate block">
                      {{ $target->name }}
                    </a>
                    <div class="text-[11px] text-gray-500 dark:text-gray-400 truncate mt-0.5">
                      {{ $target->class_name ?? ($target->academic_title ?? 'Thành viên') }}
                    </div>
                    <div class="mt-1 text-[10px] text-gray-400">
                      Đã gửi {{ $requestItem->created_at->diffForHumans() }}
                    </div>
                  </div>
                </div>
              </div>

              <div class="mt-4 pt-3 border-t border-gray-100 dark:border-gray-700/60">
                <form method="POST" action="{{ route('friends.cancel', $target) }}">
                  @csrf
                  @method('DELETE')
                  <button type="submit"
                          class="w-full inline-flex items-center justify-center gap-1.5 px-3 py-1.5 rounded-xl border border-gray-200 dark:border-gray-700 text-gray-600 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-700 font-bold text-xs transition active:scale-95">
                    <span>Hủy lời mời</span>
                  </button>
                </form>
              </div>
            </div>
          @endforeach
        </div>

        <div class="mt-6">
          {{ $sentRequests->links() }}
        </div>
      @else
        <div class="bg-white/95 dark:bg-gray-800/95 backdrop-blur-md rounded-2xl border border-gray-100 dark:border-gray-700/80 p-12 text-center max-w-lg mx-auto shadow-2xs">
          <div class="w-16 h-16 rounded-2xl bg-gray-50 dark:bg-gray-800 text-gray-400 flex items-center justify-center text-3xl mx-auto mb-4">
            📤
          </div>
          <h3 class="text-base font-bold text-gray-900 dark:text-gray-100 mb-1">
            Chưa có lời mời đang chờ
          </h3>
          <p class="text-xs sm:text-sm text-gray-500 dark:text-gray-400 mb-6">
            Bạn chưa gửi lời mời kết bạn nào đang chờ phản hồi.
          </p>
          <a href="{{ route('friends.index', ['tab' => 'suggestions']) }}" class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs sm:text-sm shadow-sm transition active:scale-95">
            <span>✨ Tìm kiếm bạn bè</span>
          </a>
        </div>
      @endif

    <!-- TAB 4: GỢI Ý KẾT BẠN -->
    @elseif($tab === 'suggestions')
      @if($suggestions && $suggestions->count() > 0)
        <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-4">
          @foreach($suggestions as $suggestedUser)
            @php
              $isSameClass = Auth::user()->class_name && Auth::user()->class_name === $suggestedUser->class_name;
            @endphp
            <div class="bg-white/95 dark:bg-gray-800/95 backdrop-blur-md rounded-2xl border border-gray-100 dark:border-gray-700/80 p-5 shadow-2xs hover:shadow-md transition-all flex flex-col justify-between">
              <div>
                <div class="flex items-start gap-3.5">
                  <a href="{{ route('users.show', $suggestedUser) }}" class="shrink-0 hover:opacity-90 transition">
                    <x-user-avatar :user="$suggestedUser" size="w-12 h-12" text-size="text-base" class="shadow-2xs" />
                  </a>
                  <div class="min-w-0 flex-1">
                    <a href="{{ route('users.show', $suggestedUser) }}" class="font-bold text-sm text-gray-900 dark:text-gray-100 hover:text-blue-600 dark:hover:text-blue-400 truncate block">
                      {{ $suggestedUser->name }}
                    </a>
                    <div class="text-[11px] text-gray-500 dark:text-gray-400 truncate mt-0.5">
                      {{ $suggestedUser->class_name ?? ($suggestedUser->academic_title ?? 'Thành viên') }}
                    </div>

                    @if($isSameClass)
                      <span class="inline-flex items-center mt-1 px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-300">
                        Cùng lớp {{ $suggestedUser->class_name }}
                      </span>
                    @else
                      <div class="mt-1 flex items-center gap-1.5 text-[11px] text-amber-600 dark:text-amber-400 font-semibold">
                        <span>★</span>
                        <span>{{ number_format($suggestedUser->display_reputation) }} điểm</span>
                      </div>
                    @endif
                  </div>
                </div>
              </div>

              <div class="mt-4 pt-3 border-t border-gray-100 dark:border-gray-700/60">
                <form method="POST" action="{{ route('friends.request', $suggestedUser) }}">
                  @csrf
                  <button type="submit"
                          class="w-full inline-flex items-center justify-center gap-1.5 px-3 py-1.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs shadow-xs transition active:scale-95">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"/></svg>
                    <span>Thêm bạn bè</span>
                  </button>
                </form>
              </div>
            </div>
          @endforeach
        </div>

        <div class="mt-6">
          {{ $suggestions->links() }}
        </div>
      @else
        <div class="bg-white/95 dark:bg-gray-800/95 backdrop-blur-md rounded-2xl border border-gray-100 dark:border-gray-700/80 p-12 text-center max-w-lg mx-auto shadow-2xs">
          <div class="w-16 h-16 rounded-2xl bg-gray-50 dark:bg-gray-800 text-gray-400 flex items-center justify-center text-3xl mx-auto mb-4">
            ✨
          </div>
          <h3 class="text-base font-bold text-gray-900 dark:text-gray-100 mb-1">
            Không tìm thấy gợi ý nào mới
          </h3>
          <p class="text-xs sm:text-sm text-gray-500 dark:text-gray-400">
            Bạn đã kết nối hoặc gửi lời mời đến hầu hết mọi người trong diễn đàn!
          </p>
        </div>
      @endif
    @endif
  </div>
</x-app-layout>
