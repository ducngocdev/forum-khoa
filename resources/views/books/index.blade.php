<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 w-full">
            <div>
                <h2 class="text-xl sm:text-2xl font-black text-white leading-tight flex items-center gap-2">
                    <span>📖</span> Trao đổi giáo trình & Sách cũ
                </h2>
                <p class="text-xs sm:text-sm text-blue-100 mt-1">Mua lại hoặc nhận sách được tặng từ thầy cô và bạn học trong Khoa.</p>
            </div>
            @auth
                <a href="{{ route('books.create') }}" class="btn-shine inline-flex items-center gap-1.5 rounded-xl bg-white px-4.5 py-2 text-sm font-bold text-blue-700 shadow-md transition-all hover:bg-blue-50 hover:shadow-lg hover:scale-105 active:scale-95 shrink-0">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"/>
                    </svg>
                    Đăng tin sách
                </a>
            @endauth
        </div>
    </x-slot>

    <div class="max-w-7xl mx-auto py-8 px-4 sm:px-6 lg:px-8 space-y-6">
        <form method="GET" class="bg-white/90 dark:bg-gray-800/90 backdrop-blur-md rounded-2xl border border-gray-100 dark:border-gray-700/80 shadow-xs p-4 flex flex-col sm:flex-row gap-3">
            <div class="relative flex-1">
                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-gray-400">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                    </svg>
                </div>
                <input name="q" value="{{ request('q') }}" placeholder="Tìm tên sách, giáo trình hoặc tác giả..." class="w-full pl-9 pr-3 py-2 text-xs sm:text-sm bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-700 rounded-xl focus:ring-1 focus:ring-blue-500">
            </div>
            <select name="type" class="rounded-xl border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-900 text-xs sm:text-sm py-2 px-3">
                <option value="">Tất cả phân loại</option>
                <option value="sale" @selected(request('type') === 'sale')>Đang bán lại</option>
                <option value="giveaway" @selected(request('type') === 'giveaway')>Tặng miễn phí</option>
            </select>
            <button class="btn-shine px-5 py-2 rounded-xl bg-gradient-to-r from-blue-600 to-indigo-600 hover:from-blue-700 hover:to-indigo-700 text-white text-xs sm:text-sm font-bold transition-all shadow-sm">
                Lọc kết quả
            </button>
        </form>

        @if(session('status') === 'book-created')
            <div class="rounded-xl bg-emerald-50 dark:bg-emerald-950/50 border border-emerald-200 dark:border-emerald-800/60 px-4 py-3 text-sm text-emerald-700 dark:text-emerald-300 font-medium">
                ✓ Đã đăng thông tin sách thành công.
            </div>
        @elseif(session('status') === 'book-withdrawn')
            <div class="rounded-xl bg-amber-50 dark:bg-amber-950/50 border border-amber-200 dark:border-amber-800/60 px-4 py-3 text-sm text-amber-800 dark:text-amber-300 font-medium">
                ✓ Đã thu hồi bài đăng sách.
            </div>
        @endif

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
            @forelse($books as $book)
                <article id="book-{{ $book->id }}" class="reveal bg-white/90 dark:bg-gray-800/90 backdrop-blur-md rounded-2xl border border-gray-100 dark:border-gray-700/80 shadow-xs hover:shadow-lg hover:-translate-y-1 transition-all duration-300 p-5 flex flex-col justify-between">
                    <div>
                        @if($book->image_path)
                            <div class="mb-4 h-48 w-full overflow-hidden rounded-xl bg-gray-100 dark:bg-gray-700">
                                <img src="{{ asset('storage/' . $book->image_path) }}" alt="Ảnh sách {{ $book->title }}" class="h-full w-full object-cover transform hover:scale-105 transition-transform duration-300">
                            </div>
                        @endif
                        <div class="flex items-start justify-between gap-3">
                            <h3 class="font-extrabold text-gray-900 dark:text-white text-sm sm:text-base leading-snug">{{ $book->title }}</h3>
                            <span class="shrink-0 px-2.5 py-0.5 rounded-full text-xs font-bold {{ $book->type === 'giveaway' ? 'bg-emerald-50 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-700/60' : 'bg-blue-50 dark:bg-blue-950/60 text-blue-700 dark:text-blue-300 border border-blue-200 dark:border-blue-700/60' }}">
                                {{ $book->type === 'giveaway' ? '🎁 Tặng' : '🏷️ Bán' }}
                            </span>
                        </div>
                        <p class="text-xs text-gray-500 dark:text-gray-400 mt-1 font-medium">{{ $book->author ?: 'Chưa cập nhật tác giả' }}</p>
                        <p class="text-xs sm:text-sm text-gray-600 dark:text-gray-300 mt-3 line-clamp-3 leading-relaxed">{{ $book->description ?: 'Không có mô tả chi tiết.' }}</p>
                    </div>

                    <div class="mt-5 pt-3.5 border-t border-gray-100 dark:border-gray-700/60 text-xs space-y-1.5">
                        <div class="flex items-center justify-between">
                            <span class="text-gray-400">Tình trạng:</span>
                            <span class="font-semibold text-gray-700 dark:text-gray-300">{{ ['new' => 'Mới 100%', 'good' => 'Còn tốt (90%)', 'used' => 'Đã qua sử dụng'][$book->condition] ?? 'Đã qua sử dụng' }}</span>
                        </div>
                        <div class="flex items-center justify-between">
                            <span class="text-gray-400">Giá:</span>
                            <span class="font-black text-sm {{ $book->type === 'giveaway' ? 'text-emerald-600 dark:text-emerald-400' : 'text-blue-600 dark:text-blue-400' }}">
                                {{ $book->type === 'giveaway' ? 'Miễn phí' : number_format($book->price ?? 0) . ' đ' }}
                            </span>
                        </div>
                        <div class="pt-1 flex items-center justify-between text-[11px] text-gray-500 dark:text-gray-400">
                            <span>Đăng bởi <a class="font-bold text-blue-600 dark:text-blue-400 hover:underline" href="{{ route('users.show', $book->user) }}">{{ $book->user->name }}</a></span>
                            @if($book->contact)
                                <span class="text-gray-400">LH: {{ $book->contact }}</span>
                            @endif
                        </div>
                        @auth
                            @if(auth()->id() === $book->user_id || auth()->user()->isModerator())
                                <div class="pt-2 flex justify-end">
                                    @if(auth()->id() === $book->user_id)
                                        <form method="POST" action="{{ route('books.withdraw', $book) }}" onsubmit="return confirm('Thu hồi bài đăng sách này?');">
                                            @csrf
                                            <button type="submit" class="inline-flex items-center gap-1 rounded-lg border border-amber-200 bg-amber-50 px-2.5 py-1 text-[11px] font-semibold text-amber-700 transition hover:bg-amber-100 dark:border-amber-800/60 dark:bg-amber-950/40 dark:text-amber-300 dark:hover:bg-amber-900/50">
                                                Thu hồi
                                            </button>
                                        </form>
                                    @else
                                        <details class="w-full" @if(old('book_id') == $book->id) open @endif>
                                            <summary class="inline-flex cursor-pointer rounded-lg border border-amber-200 bg-amber-50 px-2.5 py-1 text-[11px] font-semibold text-amber-700 dark:border-amber-800/60 dark:bg-amber-950/40 dark:text-amber-300">
                                                Ẩn bài đăng sách
                                            </summary>
                                            <form method="POST" action="{{ route('books.withdraw', $book) }}" class="mt-2 w-full space-y-2 rounded-lg border border-amber-200 bg-amber-50 p-3 dark:border-amber-800/60 dark:bg-amber-950/30">
                                                @csrf
                                                <input type="hidden" name="book_id" value="{{ $book->id }}">
                                                <label for="book-withdrawal-reason-{{ $book->id }}" class="block text-[11px] font-semibold text-gray-600 dark:text-gray-300">Lý do ẩn</label>
                                                <textarea id="book-withdrawal-reason-{{ $book->id }}" name="moderation_reason" required minlength="5" maxlength="255" rows="2" class="w-full rounded-lg border-gray-200 text-xs dark:border-gray-700 dark:bg-gray-900" placeholder="Nhập lý do ẩn bài đăng">{{ old('book_id') == $book->id ? old('moderation_reason') : '' }}</textarea>
                                                @if(old('book_id') == $book->id)
                                                    @error('moderation_reason')
                                                        <p role="alert" class="text-xs font-medium text-red-700">{{ $message }}</p>
                                                    @enderror
                                                @endif
                                                <button type="submit" class="inline-flex items-center gap-1 rounded-lg border border-amber-200 bg-amber-50 px-2.5 py-1 text-[11px] font-semibold text-amber-700 transition hover:bg-amber-100 dark:border-amber-800/60 dark:bg-amber-950/40 dark:text-amber-300 dark:hover:bg-amber-900/50">
                                                    Xác nhận ẩn
                                                </button>
                                            </form>
                                        </details>
                                    @endif
                                </div>
                            @endif
                        @endauth
                    </div>
                    @auth
                        @if(auth()->id() !== $book->user_id)
                            <div class="mt-3 border-t border-gray-100 pt-3 dark:border-gray-700/60">
                                <details class="report-action">
                                    <summary><span>Báo cáo</span></summary>
                                    <form method="POST" action="{{ route('reports.store') }}">
                                        @csrf
                                        <input type="hidden" name="type" value="book">
                                        <input type="hidden" name="id" value="{{ $book->id }}">
                                        <input name="reason" required minlength="5" maxlength="255" placeholder="Lý do báo cáo">
                                        <button>Gửi</button>
                                    </form>
                                </details>
                            </div>
                        @endif
                    @endauth
                </article>
            @empty
                <div class="sm:col-span-2 lg:col-span-3 bg-white/90 dark:bg-gray-800/90 rounded-2xl border border-gray-100 dark:border-gray-700/80 p-12 text-center text-gray-400">
                    <div class="text-4xl mb-2">📚</div>
                    <h3 class="text-base font-bold text-gray-800 dark:text-gray-200">Chưa có sách nào phù hợp</h3>
                    <p class="text-xs text-gray-500 mt-1">Hãy là người đầu tiên đăng sách để trao đổi cùng bạn học!</p>
                </div>
            @endforelse
        </div>
        <div class="pt-4">
            {{ $books->links() }}
        </div>
    </div>
</x-app-layout>
