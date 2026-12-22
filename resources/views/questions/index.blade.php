<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 w-full">
            <div>
                <h2 class="text-xl sm:text-2xl font-black text-white leading-tight flex items-center gap-2">
                    <span>💬</span> Danh sách câu hỏi & Thảo luận
                </h2>
                <p class="text-xs sm:text-sm text-blue-100 mt-1">
                    Cùng sinh viên & giảng viên trao đổi kiến thức, giải quyết bài tập và tháo gỡ khó khăn học tập.
                </p>
            </div>
            @auth
                <a href="{{ route('questions.create') }}"
                   class="btn-shine group inline-flex items-center justify-center gap-2 whitespace-nowrap rounded-full bg-white/95 px-5 py-2.5 text-sm font-bold text-blue-700 ring-1 ring-white/80 shadow-[0_8px_20px_-4px_rgba(15,23,42,0.28)] transition-all duration-200 hover:-translate-y-0.5 hover:bg-white hover:text-blue-800 hover:shadow-[0_12px_24px_-4px_rgba(15,23,42,0.35)] active:translate-y-0 shrink-0">
                    <span class="inline-flex h-5 w-5 items-center justify-center rounded-full bg-blue-100 text-blue-700 transition-transform duration-200 group-hover:rotate-90 group-hover:bg-blue-600 group-hover:text-white">
                        <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"/>
                        </svg>
                    </span>
                    <span>Đăng bài</span>
                </a>
            @endauth
        </div>
    </x-slot>

    <div class="max-w-7xl mx-auto py-8 px-4 sm:px-6 lg:px-8">
        <div class="flex gap-6 items-start">

            {{-- ===== SIDEBAR LỌC BÊN TRÁI ===== --}}
            <aside class="hidden lg:block w-56 shrink-0 sticky top-20 z-20 space-y-1">
                <form method="GET" action="{{ route('questions.index') }}" id="filter-form">

                    {{-- Tiêu đề sidebar --}}
                    <div class="flex items-center justify-between mb-3 px-1">
                        <span class="text-xs font-bold text-gray-500 uppercase tracking-widest">Bộ lọc</span>
                        @if(request()->hasAny(['q', 'subject', 'tag', 'post_type', 'sort', 'filter']))
                            <a href="{{ route('questions.index') }}" class="text-[11px] text-red-500 hover:text-red-700 font-medium hover:underline">
                                Xóa lọc
                            </a>
                        @endif
                    </div>

                    {{-- Ô tìm kiếm --}}
                    <div class="flex items-center gap-1 mb-3">
                        <div class="relative z-50 min-w-0 flex-1" data-question-search>
                            <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-gray-400">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                                </svg>
                            </div>
                            <input id="question-search" type="search" name="q" value="{{ request('q') }}"
                                   autocomplete="off" enterkeyhint="search" aria-label="Tìm kiếm câu hỏi"
                                   aria-controls="question-search-results" aria-expanded="false"
                                   data-question-search-input data-suggestions-url="{{ route('questions.search-suggestions') }}"
                                   maxlength="100"
                                   placeholder="Tìm kiếm..."
                                   class="w-full pl-8 pr-2 py-2 text-xs bg-white border border-gray-200 rounded-lg focus:ring-1 focus:ring-blue-500 focus:border-blue-500 shadow-sm">
                            <div id="question-search-results" data-question-search-results role="region"
                                 aria-label="Gợi ý bài viết" hidden
                                 class="absolute left-0 top-full z-50 mt-1 w-[min(48rem,calc(100vw-2rem))] max-h-[70vh] overflow-y-auto rounded-xl border-2 border-blue-200 bg-white p-2 shadow-2xl ring-2 ring-blue-100"></div>
                        </div>
                        <button id="question-search-submit" type="submit" aria-label="Tìm kiếm" title="Tìm kiếm"
                                class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-lg border border-blue-200 bg-blue-50 text-blue-700 transition-colors hover:bg-blue-100 focus-visible:outline focus-visible:outline-2 focus-visible:outline-blue-500">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m21 21-4.35-4.35m1.35-5.65a7 7 0 1 1-14 0 7 7 0 0 1 14 0Z"/>
                            </svg>
                        </button>
                    </div>

                    {{-- Nhóm: Sắp xếp --}}
                    <div class="bg-white rounded-xl border border-gray-100 shadow-sm overflow-hidden mb-2">
                        <div class="px-3 py-2 bg-gray-50 border-b border-gray-100">
                            <span class="text-[10px] font-bold text-gray-400 uppercase tracking-wider">Sắp xếp</span>
                        </div>
                        <div class="p-1.5 space-y-0.5">
                            @foreach([
                                '' => 'Mới nhất',
                                'votes' => 'Nhiều phiếu nhất',
                                'views' => 'Nhiều lượt xem nhất',
                            ] as $val => $label)
                                <label class="flex items-center gap-2 px-2 py-1.5 rounded-lg cursor-pointer text-xs transition-colors {{ (request('sort', '') === $val) ? 'bg-blue-50 text-blue-700 font-semibold' : 'text-gray-600 hover:bg-gray-50' }}">
                                    <input type="radio" name="sort" value="{{ $val }}"
                                           @checked(request('sort', '') === $val)
                                           onchange="this.form.submit()"
                                           class="accent-blue-600 w-3 h-3 shrink-0">
                                    {{ $label }}
                                </label>
                            @endforeach
                        </div>
                    </div>

                    {{-- Nhóm: Loại bài --}}
                    <div class="bg-white rounded-xl border border-gray-100 shadow-sm overflow-hidden mb-2">
                        <div class="px-3 py-2 bg-gray-50 border-b border-gray-100">
                            <span class="text-[10px] font-bold text-gray-400 uppercase tracking-wider">Loại bài</span>
                        </div>
                        <div class="p-1.5 space-y-0.5">
                            @foreach([
                                '' => 'Tất cả',
                                'question' => 'Thắc mắc',
                                'share' => 'Chia sẻ',
                            ] as $val => $label)
                                <label class="flex items-center gap-2 px-2 py-1.5 rounded-lg cursor-pointer text-xs transition-colors {{ (request('post_type', '') === $val) ? 'bg-blue-50 text-blue-700 font-semibold' : 'text-gray-600 hover:bg-gray-50' }}">
                                    <input type="radio" name="post_type" value="{{ $val }}"
                                           @checked(request('post_type', '') === $val)
                                           onchange="this.form.submit()"
                                           class="accent-blue-600 w-3 h-3 shrink-0">
                                    {{ $label }}
                                </label>
                            @endforeach
                        </div>
                    </div>

                    {{-- Nhóm: Thẻ --}}
                    @if($tags->isNotEmpty())
                    <div class="bg-white rounded-xl border border-gray-100 shadow-sm overflow-hidden mb-2">
                        <div class="px-3 py-2 bg-gray-50 border-b border-gray-100">
                            <span class="text-[10px] font-bold text-gray-400 uppercase tracking-wider">Thẻ</span>
                        </div>
                        <div class="p-2 max-h-48 overflow-y-auto">
                            <select name="tag" onchange="this.form.submit()"
                                    class="w-full text-xs border border-gray-200 rounded-lg py-1.5 px-2 focus:ring-1 focus:ring-blue-500 bg-white">
                                <option value="">Mọi thẻ</option>
                                @foreach($tags as $t)
                                    <option value="{{ $t->slug }}" @selected(request('tag') == $t->slug)>#{{ $t->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    @endif

                    {{-- Nhóm: Môn học --}}
                    @if(isset($groupedSubjects) && $groupedSubjects->isNotEmpty())
                    <div class="bg-white rounded-xl border border-gray-100 shadow-sm overflow-hidden mb-2" x-data="{ searchSubject: '' }">
                        <div class="px-3 py-2 bg-gray-50 border-b border-gray-100 flex items-center justify-between">
                            <span class="text-[10px] font-bold text-gray-400 uppercase tracking-wider">Môn học</span>
                            @if(request('subject'))
                                <a href="{{ route('questions.index', request()->except('subject', 'page')) }}"
                                   class="text-[10px] text-blue-500 hover:underline">Bỏ chọn</a>
                            @endif
                        </div>
                        <div class="p-2 border-b border-gray-100">
                            <input type="text" x-model="searchSubject" placeholder="Tìm mã hoặc tên môn..."
                                   class="w-full text-xs rounded-lg border border-gray-200 px-2 py-1.5 focus:ring-1 focus:ring-blue-500 focus:border-blue-500 outline-none">
                        </div>
                        <div class="p-1.5 space-y-2 max-h-60 overflow-y-auto">
                            @foreach($groupedSubjects as $category => $items)
                                <div>
                                    <div class="text-[10px] font-bold text-gray-400 uppercase tracking-wider px-2 py-1">{{ $category }}</div>
                                    <div class="space-y-0.5">
                                        @foreach($items as $sub)
                                            <label x-show="!searchSubject || '{{ strtolower($sub->code . ' ' . $sub->name) }}'.includes(searchSubject.toLowerCase())"
                                                   class="flex items-center justify-between gap-1 px-2 py-1.5 rounded-lg cursor-pointer text-xs transition-colors {{ request('subject') == $sub->id ? 'bg-blue-50 text-blue-700 font-semibold' : 'text-gray-600 hover:bg-gray-50' }}">
                                                <div class="flex items-center gap-2 min-w-0">
                                                    <input type="radio" name="subject" value="{{ $sub->id }}"
                                                           @checked(request('subject') == $sub->id)
                                                           onchange="this.form.submit()"
                                                           class="accent-blue-600 w-3 h-3 shrink-0">
                                                    <span class="font-mono text-[11px] font-medium text-gray-700">{{ $sub->code }}</span>
                                                </div>
                                                <span class="text-[10px] text-gray-400 truncate max-w-[120px]" title="{{ $sub->name }}">{{ $sub->name }}</span>
                                            </label>
                                        @endforeach
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                    @elseif($subjects->isNotEmpty())
                    <div class="bg-white rounded-xl border border-gray-100 shadow-sm overflow-hidden mb-2">
                        <div class="px-3 py-2 bg-gray-50 border-b border-gray-100 flex items-center justify-between">
                            <span class="text-[10px] font-bold text-gray-400 uppercase tracking-wider">Môn học</span>
                            @if(request('subject'))
                                <a href="{{ route('questions.index', request()->except('subject', 'page')) }}"
                                   class="text-[10px] text-blue-500 hover:underline">Bỏ chọn</a>
                            @endif
                        </div>
                        <div class="p-1.5 space-y-0.5 max-h-52 overflow-y-auto">
                            @foreach($subjects as $sub)
                                <label class="flex items-center gap-2 px-2 py-1.5 rounded-lg cursor-pointer text-xs transition-colors {{ request('subject') == $sub->id ? 'bg-blue-50 text-blue-700 font-semibold' : 'text-gray-600 hover:bg-gray-50' }}">
                                    <input type="radio" name="subject" value="{{ $sub->id }}"
                                           @checked(request('subject') == $sub->id)
                                           onchange="this.form.submit()"
                                           class="accent-blue-600 w-3 h-3 shrink-0">
                                    <span class="truncate">{{ $sub->code }} · {{ $sub->name }}</span>
                                </label>
                            @endforeach
                        </div>
                    </div>
                    @endif

                    {{-- Chưa có đáp án --}}
                    <label class="flex items-center gap-2 px-3 py-2.5 bg-white rounded-xl border border-gray-100 shadow-sm cursor-pointer text-xs text-gray-600 hover:bg-gray-50 transition-colors">
                        <input type="checkbox" name="filter" value="unanswered"
                               @checked(request('filter') === 'unanswered')
                               onchange="this.form.submit()"
                               class="rounded accent-blue-600 w-3.5 h-3.5 shrink-0">
                        <span class="{{ request('filter') === 'unanswered' ? 'font-semibold text-blue-700' : '' }}">Chưa có đáp án</span>
                    </label>

                    {{-- Nút tìm kiếm (fallback khi JS tắt) --}}
                    <noscript>
                        <button type="submit" class="mt-2 w-full py-2 bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold rounded-lg transition-colors">
                            Áp dụng
                        </button>
                    </noscript>
                </form>
            </aside>

            {{-- ===== NỘI DUNG CHÍNH ===== --}}
            <div class="flex-1 min-w-0 space-y-5">
                @if($errors->any())
                    <div role="alert" class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm font-medium text-red-700">
                        {{ $errors->first() }}
                    </div>
                @endif
                @if(session('status'))
                    <div role="status" class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-700">
                        {{ session('status') }}
                    </div>
                @endif

                {{-- Thanh tìm kiếm nhanh trên mobile --}}
                <div class="lg:hidden bg-white rounded-xl border border-gray-100 shadow-sm p-3">
                    <form method="GET" action="{{ route('questions.index') }}" class="flex gap-2">
                        @foreach(request()->except('q', 'page') as $key => $val)
                            <input type="hidden" name="{{ $key }}" value="{{ $val }}">
                        @endforeach
                        <div class="relative z-50 flex-1" data-question-search>
                            <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-gray-400">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                                </svg>
                            </div>
                            <input id="question-search-mobile" type="search" name="q" value="{{ request('q') }}"
                                   autocomplete="off" enterkeyhint="search" aria-label="Tìm kiếm bài viết"
                                   aria-controls="question-search-mobile-results" aria-expanded="false"
                                   data-question-search-input data-suggestions-url="{{ route('questions.search-suggestions') }}"
                                   maxlength="100"
                                   placeholder="Tìm kiếm bài viết..."
                                   class="w-full pl-9 pr-3 py-2 text-sm border border-gray-300 rounded-lg focus:ring-1 focus:ring-blue-500 focus:border-blue-500">
                            <div id="question-search-mobile-results" data-question-search-results role="region"
                                 aria-label="Gợi ý bài viết" hidden
                                 class="absolute left-0 top-full z-50 mt-1 w-[min(48rem,calc(100vw-2rem))] max-h-[70vh] overflow-y-auto rounded-xl border-2 border-blue-200 bg-white p-2 shadow-2xl ring-2 ring-blue-100"></div>
                        </div>
                        <button type="submit" class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white text-sm font-medium rounded-lg transition-colors shadow-sm shrink-0">
                            Tìm
                        </button>
                    </form>
                </div>

                {{-- Danh sách bài viết --}}
                <div class="space-y-3">
                    @forelse($questions as $q)
                        <x-question-card :question="$q" />
                    @empty
                        <div class="bg-white rounded-xl border border-gray-100 p-10 text-center shadow-sm">
                            <svg class="w-12 h-12 text-gray-400 mx-auto mb-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9.172 16.172a4 4 0 015.656 0M9 10h.01M15 10h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                            </svg>
                            <h3 class="text-base font-semibold text-gray-900">Không tìm thấy bài viết nào</h3>
                            <p class="text-sm text-gray-500 mt-1">Hãy thử tìm với từ khóa khác hoặc đăng bài mới.</p>
                            @auth
                                <div class="mt-4">
                                    <a href="{{ route('questions.create') }}" class="inline-flex items-center px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white text-sm font-medium rounded-lg">
                                        Đăng bài ngay
                                    </a>
                                </div>
                            @endauth
                        </div>
                    @endforelse
                </div>

                {{-- Phân trang --}}
                <div class="pt-2">
                    {{ $questions->links() }}
                </div>
            </div>

            {{-- ===== SIDEBAR PHẢI ===== --}}
            <aside class="hidden xl:block w-52 shrink-0 sticky top-20 space-y-4">

                {{-- Thẻ phổ biến --}}
                <div class="bg-white rounded-xl border border-gray-100 shadow-sm p-4">
                    <h3 class="text-xs font-bold text-gray-500 uppercase tracking-widest mb-3">Thẻ phổ biến</h3>
                    <div class="flex flex-wrap gap-1.5">
                        @forelse($popularTags as $tag)
                            <a href="{{ route('questions.index', ['tag' => $tag->slug]) }}"
                               class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[11px] font-medium transition-all {{ request('tag') == $tag->slug ? 'bg-blue-600 text-white' : 'bg-blue-50 text-blue-700 hover:bg-blue-100' }}">
                                #{{ $tag->name }}
                                <span class="opacity-60">({{ $tag->questions_count }})</span>
                            </a>
                        @empty
                            <p class="text-xs text-gray-400">Chưa có thẻ nào.</p>
                        @endforelse
                    </div>
                </div>

                {{-- Top 5 uy tín --}}
                <div class="bg-white rounded-xl border border-gray-100 shadow-sm p-4">
                    <h3 class="text-xs font-bold text-gray-500 uppercase tracking-widest mb-3">Top 5 Uy tín</h3>
                    <div class="divide-y divide-gray-100">
                        @forelse($topUsers as $index => $u)
                            <div class="py-2 first:pt-0 last:pb-0 flex items-center justify-between gap-2">
                                <div class="flex items-center gap-2 min-w-0">
                                    <x-user-avatar :user="$u" size="w-7 h-7" text-size="text-xs" />
                                    <a href="{{ route('users.show', $u->id) }}" class="text-xs font-semibold text-gray-900 hover:text-blue-600 truncate">
                                        {{ $u->name }}
                                    </a>
                                </div>
                                <span class="text-[11px] font-bold text-amber-600 bg-amber-50 px-1.5 py-0.5 rounded border border-amber-200 shrink-0">
                                    ★ {{ $u->display_reputation }}
                                </span>
                            </div>
                        @empty
                            <p class="text-xs text-gray-400">Chưa có người dùng nổi bật.</p>
                        @endforelse
                    </div>
                </div>

            </aside>

        </div>
    </div>

</x-app-layout>
