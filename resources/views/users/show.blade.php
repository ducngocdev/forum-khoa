<x-app-layout>
  <x-slot name="header">
    <div class="flex items-center justify-between gap-4">
      <div class="flex items-center gap-3">
      <x-user-avatar :user="$user" size="w-12 h-12" text-size="text-lg" class="shadow-sm" />
      <div>
        <div class="flex items-center gap-2">
          <h2 class="text-xl font-bold text-gray-900 leading-tight">{{ $user->name }}</h2>
          <x-user-role-badge :user="$user" />
        </div>
        <p class="text-xs text-gray-500 mt-0.5">Tham gia từ {{ $user->created_at ? $user->created_at->format('d/m/Y') : 'N/A' }}</p>
        <p class="text-xs text-gray-600 mt-1">{{ collect([$user->academic_title, $user->class_name, $user->study_year])->filter()->join(' · ') }}</p>
      </div>
      </div>
      @auth
        @if(auth()->id() === $user->id)
          <a href="{{ route('profile.edit') }}" class="inline-flex items-center px-3 py-2 rounded-lg bg-blue-600 text-white text-sm font-semibold hover:bg-blue-700">
            Chỉnh sửa hồ sơ
          </a>
        @else
          <div class="flex items-center gap-2">
            @if($friendshipStatus === 'friends')
              <div class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl bg-emerald-50 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800 text-xs sm:text-sm font-bold shadow-xs">
                <svg class="w-4 h-4 text-emerald-600 dark:text-emerald-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                <span>Bạn bè</span>
              </div>
              <form method="POST" action="{{ route('friends.unfriend', $user) }}" onsubmit="return confirm('Bạn có chắc chắn muốn hủy kết bạn với {{ addslashes($user->name) }} không?')">
                @csrf
                @method('DELETE')
                <button type="submit" class="inline-flex items-center px-3 py-2 rounded-xl border border-gray-200 dark:border-gray-700 text-gray-600 dark:text-gray-300 hover:text-red-600 dark:hover:text-red-400 hover:bg-red-50 dark:hover:bg-red-950/30 text-xs sm:text-sm font-semibold transition active:scale-95" title="Hủy kết bạn">
                  <span>Hủy bạn</span>
                </button>
              </form>
            @elseif($friendshipStatus === 'sent_pending')
              <form method="POST" action="{{ route('friends.cancel', $user) }}">
                @csrf
                @method('DELETE')
                <button type="submit" class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl border border-gray-300 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 text-gray-700 dark:text-gray-200 text-xs sm:text-sm font-semibold hover:bg-gray-100 dark:hover:bg-gray-700 transition active:scale-95">
                  <span class="w-2 h-2 rounded-full bg-amber-400 animate-ping"></span>
                  <span>Đã gửi lời mời · Hủy</span>
                </button>
              </form>
            @elseif($friendshipStatus === 'received_pending')
              <form method="POST" action="{{ route('friends.accept', $user) }}">
                @csrf
                <button type="submit" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-blue-600 text-white text-xs sm:text-sm font-bold hover:bg-blue-700 shadow-xs transition active:scale-95">
                  <span>✓ Đồng ý kết bạn</span>
                </button>
              </form>
              <form method="POST" action="{{ route('friends.decline', $user) }}">
                @csrf
                <button type="submit" class="inline-flex items-center px-3 py-2 rounded-xl border border-gray-200 dark:border-gray-700 text-gray-600 dark:text-gray-300 text-xs sm:text-sm font-semibold hover:bg-gray-100 dark:hover:bg-gray-800 transition active:scale-95">
                  <span>Từ chối</span>
                </button>
              </form>
            @else
              <form method="POST" action="{{ route('friends.request', $user) }}">
                @csrf
                <button type="submit" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-blue-600 text-white text-xs sm:text-sm font-bold hover:bg-blue-700 shadow-xs transition active:scale-95">
                  <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"/></svg>
                  <span>Thêm bạn bè</span>
                </button>
              </form>
            @endif

            <button type="button"
                    onclick="window.dispatchEvent(new CustomEvent('open-chat', { detail: { userId: {{ $user->id }}, userName: '{{ addslashes($user->name) }}' } }))"
                    class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-gradient-to-r from-blue-600 to-indigo-600 text-white text-xs sm:text-sm font-semibold shadow-sm hover:from-blue-700 hover:to-indigo-700 transition active:scale-95">
              <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"/>
              </svg>
              <span>Nhắn tin</span>
            </button>
          </div>
        @endif
      @endauth
    </div>
  </x-slot>

  <div class="max-w-5xl mx-auto py-8 px-4 sm:px-6 space-y-6">
    @if(session('status'))
      <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-semibold text-emerald-800">
        {{ session('status') === 'profile-updated' ? 'Đã lưu thông tin hồ sơ thành công.' : session('status') }}
      </div>
    @endif
    @if(session('info'))
      <div class="rounded-xl border border-blue-200 bg-blue-50 px-4 py-3 text-sm font-semibold text-blue-800">
        {{ session('info') }}
      </div>
    @endif
    @if(session('error'))
      <div class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm font-semibold text-red-800">
        {{ session('error') }}
      </div>
    @endif

    <section class="bg-white border border-gray-100 rounded-xl shadow-sm p-6">
      <div class="flex items-center justify-between gap-3 mb-4">
        <h3 class="font-bold text-gray-900">Thông tin cá nhân</h3>
        @if(!$user->academic_title && !$user->class_name && !$user->study_year && !$user->bio)
          <span class="text-xs text-gray-500">Chưa cập nhật</span>
        @endif
      </div>
      <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
        <div class="rounded-lg bg-gray-50 p-3">
          <div class="text-xs text-gray-500">Vai trò / học vị</div>
          <div class="mt-1 text-sm font-semibold text-gray-900">{{ $user->academic_title ?: '' }}</div>
        </div>
        <div class="rounded-lg bg-gray-50 p-3">
          <div class="text-xs text-gray-500">Lớp / đơn vị</div>
          <div class="mt-1 text-sm font-semibold text-gray-900">{{ $user->class_name ?: 'Không áp dụng' }}</div>
        </div>
        <div class="rounded-lg bg-gray-50 p-3">
          <div class="text-xs text-gray-500">Kinh nghiệm</div>
          <div class="mt-1 text-sm font-semibold text-gray-900">{{ $user->study_year ?: 'Chưa cập nhật' }}</div>
        </div>
      </div>
      @if($user->bio)
        <div class="mt-4 pt-4 border-t border-gray-100">
          <div class="text-xs text-gray-500">Giới thiệu bản thân</div>
          <p class="mt-1 text-sm text-gray-700 whitespace-pre-line">{{ $user->bio }}</p>
        </div>
      @endif
    </section>
    <!-- Hàng thống kê cá nhân -->
    <div class="grid grid-cols-2 sm:grid-cols-4 gap-4">
      <div class="bg-white border border-gray-100 rounded-xl p-5 shadow-sm flex items-center gap-4">
        <div class="w-12 h-12 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center shrink-0">
          <svg class="w-6 h-6" fill="currentColor" viewBox="0 0 20 20">
            <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/>
          </svg>
        </div>
        <div>
          <div class="text-xs text-gray-500 font-medium">Điểm uy tín</div>
          <div class="text-2xl font-bold text-gray-900">{{ number_format($user->display_reputation) }}</div>
        </div>
      </div>

      <div class="bg-white border border-gray-100 rounded-xl p-5 shadow-sm flex items-center gap-4">
        <div class="w-12 h-12 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center shrink-0">
          <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z"/>
          </svg>
        </div>
        <div>
          <div class="text-xs text-gray-500 font-medium">Câu trả lời</div>
          <div class="text-2xl font-bold text-gray-900">{{ number_format($answersCount) }}</div>
        </div>
      </div>

      <div class="bg-white border border-gray-100 rounded-xl p-5 shadow-sm flex items-center gap-4">
        <div class="w-12 h-12 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center shrink-0">
          <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
          </svg>
        </div>
        <div>
          <div class="text-xs text-gray-500 font-medium">Được chấp nhận</div>
          <div class="text-2xl font-bold text-gray-900">{{ number_format($acceptedAnswersCount) }}</div>
        </div>
      </div>

      <div class="bg-white border border-gray-100 rounded-xl p-5 shadow-sm flex items-center gap-4">
        <div class="w-12 h-12 rounded-xl bg-purple-50 text-purple-600 flex items-center justify-center shrink-0">
          <span class="text-xl">👥</span>
        </div>
        <div>
          <div class="text-xs text-gray-500 font-medium">Bạn bè</div>
          <div class="text-2xl font-bold text-gray-900">{{ number_format($friendsCount) }}</div>
        </div>
      </div>
    </div>

    <!-- Danh sách bạn bè -->
    <section class="bg-white border border-gray-100 rounded-xl shadow-sm p-6">
      <div class="flex items-center justify-between gap-3 mb-4 pb-2 border-b border-gray-100">
        <h3 class="text-base font-bold text-gray-900 flex items-center gap-2">
          <span>👥</span>
          <span>Bạn bè ({{ $friendsCount }})</span>
        </h3>
        @if(auth()->id() === $user->id)
          <a href="{{ route('friends.index') }}" class="text-xs font-semibold text-blue-600 hover:text-blue-700 hover:underline">
            Quản lý bạn bè →
          </a>
        @endif
      </div>
      @if($friends && $friends->count() > 0)
        <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 gap-3">
          @foreach($friends as $fr)
            <div class="flex items-center gap-2.5 p-2.5 rounded-xl border border-gray-100 hover:border-blue-200 hover:bg-blue-50/30 transition">
              <a href="{{ route('users.show', $fr) }}" class="shrink-0">
                <x-user-avatar :user="$fr" size="w-9 h-9" text-size="text-xs" />
              </a>
              <div class="min-w-0 flex-1">
                <a href="{{ route('users.show', $fr) }}" class="text-xs font-bold text-gray-900 hover:text-blue-600 truncate block">
                  {{ $fr->name }}
                </a>
                <p class="text-[10px] text-gray-400 truncate">{{ $fr->class_name ?? 'Thành viên' }}</p>
              </div>
            </div>
          @endforeach
        </div>
      @else
        <p class="text-sm text-gray-500 py-2">Chưa có bạn bè nào được hiển thị.</p>
      @endif
    </section>

    <!-- Bài viết gần đây -->
    <section class="bg-white border border-gray-100 rounded-xl shadow-sm p-6">
      <h3 class="text-base font-bold text-gray-900 mb-4 pb-2 border-b border-gray-100 flex items-center gap-2">
        <svg class="w-5 h-5 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8.228 9c.549-1.165 2.03-2 3.772-2 2.21 0 4 1.343 4 3 0 1.4-1.278 2.575-3.006 2.907-.542.104-.994.54-.994 1.093m0 3h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
        </svg>
        Bài viết gần đây
      </h3>
      <div class="divide-y divide-gray-100">
        @forelse($questions as $question)
          <div class="py-3 flex items-center justify-between gap-4">
            <a href="{{ route('questions.show', $question) }}" class="text-sm font-semibold text-gray-800 hover:text-blue-600 transition-colors">
              {{ $question->title }}
            </a>
            <span class="text-xs text-gray-400 shrink-0">{{ $question->created_at->diffForHumans() }}</span>
          </div>
        @empty
          <p class="text-sm text-gray-500 py-3">Thành viên này chưa đăng bài nào.</p>
        @endforelse
      </div>
    </section>

    <section class="bg-white border border-gray-100 rounded-xl shadow-sm p-6">
      <h3 class="text-base font-bold text-gray-900 mb-4 pb-2 border-b border-gray-100">Lịch sử trả lời</h3>
      <div class="divide-y divide-gray-100">
        @forelse($answers as $answer)
          <div class="py-3 flex items-center justify-between gap-4">
            <a href="{{ route('questions.show', $answer->question) }}" class="text-sm font-semibold text-gray-800 hover:text-blue-600">{{ $answer->question->title }}</a>
            <span class="text-xs text-gray-400 shrink-0">{{ $answer->created_at->diffForHumans() }}</span>
          </div>
        @empty
          <p class="text-sm text-gray-500 py-3">Thành viên này chưa trả lời câu hỏi nào.</p>
        @endforelse
      </div>
    </section>

    @if(auth()->id() === $user->id)
      <section id="saved-items" class="bg-white border border-gray-100 rounded-xl shadow-sm p-6">
        <h3 class="text-base font-bold text-gray-900 mb-4 pb-2 border-b border-gray-100">Bài đăng và câu trả lời đã lưu</h3>
        <div class="divide-y divide-gray-100">
          @forelse($savedItems as $savedItem)
            @if($savedItem->question)
              <div class="py-4">
                <div class="mb-1 text-xs font-semibold uppercase tracking-wide text-blue-600">Bài đăng</div>
                <a href="{{ route('questions.show', $savedItem->question) }}" class="text-sm font-semibold text-gray-900 hover:text-blue-600">
                  {{ $savedItem->question->title }}
                </a>
                <p class="mt-1 text-sm text-gray-600">{{ \Illuminate\Support\Str::limit(strip_tags($savedItem->question->body), 180) }}</p>
              </div>
            @elseif($savedItem->answer)
              <div class="py-4">
                <div class="mb-1 text-xs font-semibold uppercase tracking-wide text-emerald-600">Câu trả lời</div>
                <a href="{{ route('questions.show', $savedItem->answer->question) }}#answer-{{ $savedItem->answer->id }}" class="text-sm font-semibold text-gray-900 hover:text-blue-600">
                  {{ $savedItem->answer->question->title }}
                </a>
                <p class="mt-1 text-sm text-gray-600">{{ \Illuminate\Support\Str::limit(strip_tags($savedItem->answer->body), 180) }}</p>
              </div>
            @endif
          @empty
            <p class="py-3 text-sm text-gray-500">Bạn chưa lưu bài đăng hoặc câu trả lời nào.</p>
          @endforelse
        </div>
      </section>
    @endif

    <section class="bg-white border border-gray-100 rounded-xl shadow-sm p-6">
      <div class="flex items-center justify-between mb-4">
        <h3 class="text-base font-bold text-gray-900">Sách đang đăng</h3>
        <a href="{{ route('books.index') }}" class="text-sm text-blue-600 hover:underline">Xem chợ sách</a>
      </div>
      <div class="grid sm:grid-cols-2 gap-3">
        @forelse($books as $book)
          <div class="border border-gray-100 rounded-lg p-3">
            <div class="font-semibold text-sm text-gray-900">{{ $book->title }}</div>
            <div class="text-xs text-gray-500 mt-1">{{ $book->type === 'giveaway' ? 'Cho tặng' : number_format($book->price ?? 0) . ' đ' }}</div>
          </div>
        @empty
          <p class="text-sm text-gray-500">Chưa đăng sách nào.</p>
        @endforelse
      </div>
    </section>

    <!-- Lịch sử điểm uy tín -->
    <section class="bg-white border border-gray-100 rounded-xl shadow-sm p-6">
      <h3 class="text-base font-bold text-gray-900 mb-4 pb-2 border-b border-gray-100 flex items-center gap-2">
        <svg class="w-5 h-5 text-amber-500" fill="currentColor" viewBox="0 0 20 20">
          <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm1-12a1 1 0 10-2 0v4a1 1 0 00.293.707l2.828 2.829a1 1 0 101.415-1.415L11 9.586V6z" clip-rule="evenodd"/>
        </svg>
        Lịch sử điểm uy tín
      </h3>
      @php
        $labels = [
          'vote' => 'Được bình chọn',
          'vote_cancelled' => 'Hủy bình chọn',
          'vote_changed' => 'Đổi bình chọn',
          'accepted' => 'Câu trả lời được chấp nhận',
          'accept' => 'Chấp nhận câu trả lời',
          'unaccept' => 'Bị bỏ chấp nhận',
          'content_removed' => 'Nội dung bị ẩn do vi phạm',
          'content_restored' => 'Nội dung được khôi phục (hoàn điểm)',
        ];
      @endphp
      <div class="divide-y divide-gray-100">
        @forelse($logs as $log)
          <div class="flex justify-between items-center py-3">
            <div>
              <div class="text-sm font-medium text-gray-800">{{ $labels[$log->action] ?? $log->action }}</div>
              <div class="text-xs text-gray-400 mt-0.5">{{ $log->created_at->diffForHumans() }}</div>
            </div>
            <div class="font-bold text-sm px-2.5 py-1 rounded-lg {{ $log->points > 0 ? 'bg-emerald-50 text-emerald-700' : ($log->points < 0 ? 'bg-red-50 text-red-700' : 'bg-gray-50 text-gray-600') }}">
              {{ $log->points > 0 ? '+' : '' }}{{ $log->points }}
            </div>
          </div>
        @empty
          <p class="text-sm text-gray-500 py-3">Chưa có lịch sử điểm uy tín.</p>
        @endforelse
      </div>
    </section>
  </div>
</x-app-layout>
