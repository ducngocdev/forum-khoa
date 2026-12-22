<x-app-layout>
    <!-- Hero Section với Phối cảnh Không gian & Chiều sâu Hiện đại -->
    <div class="home-hero relative overflow-visible bg-gradient-to-br from-blue-900 via-indigo-900 to-slate-900 text-white shadow-xl">
        <!-- Lớp phối cảnh hiệu ứng ánh sáng (Hero Scenery Aurora) -->
        <div class="home-hero__scenery" aria-hidden="true">
            <div class="hero-aurora-glow"></div>
        </div>

        <div class="home-hero__content max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10 sm:py-14 relative z-10">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-center">
                <!-- Nội dung chính Hero bên trái -->
                <div class="lg:col-span-7 space-y-5">
                    <h1 class="text-3xl sm:text-4xl lg:text-5xl font-black tracking-tight leading-tight">
                        Bạn hỏi <span class="text-transparent bg-clip-text bg-gradient-to-r from-amber-300 via-yellow-200 to-sky-300">tôi trả lời</span>
                    </h1>

                    <p class="text-sm sm:text-base text-blue-100/90 leading-relaxed max-w-xl font-normal">
                        Nơi sinh viên và giảng viên cùng nhau giải đáp thắc mắc chuyên ngành, trao đổi phương pháp học tập và chia sẻ giáo trình bổ ích.
                    </p>

                    <!-- Form tìm kiếm lớn & Nút đăng bài -->
                    <div class="pt-2 flex flex-col sm:flex-row items-stretch sm:items-center gap-3">
                        <form action="{{ route('questions.index') }}" method="GET" class="relative flex-1 group" data-question-search>
                            <div class="flex items-center rounded-xl border border-white/20 bg-white/95 shadow-lg transition-all duration-200 focus-within:ring-2 focus-within:ring-blue-400">
                                <span class="ml-3.5 flex shrink-0 items-center text-blue-300 transition-colors group-focus-within:text-blue-500" aria-hidden="true">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                                    </svg>
                                </span>
                                <input id="home-question-search" type="search" name="q" autocomplete="off" enterkeyhint="search"
                                       aria-label="Tìm kiếm câu hỏi" aria-controls="home-question-search-results" aria-expanded="false"
                                       data-question-search-input data-suggestions-url="{{ route('questions.search-suggestions') }}"
                                       maxlength="100"
                                       placeholder="Tìm kiếm câu hỏi, môn học, từ khóa..."
                                       class="w-full min-w-0 appearance-none rounded-xl border-0 bg-transparent py-3 pl-3 pr-2 text-sm text-gray-900 placeholder-gray-400 shadow-none focus:outline-none focus:ring-0 sm:text-base">
                                <button type="submit" aria-label="Tìm kiếm" title="Tìm kiếm"
                                        class="mr-1.5 inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-lg text-blue-700 transition-colors hover:bg-blue-100 focus-visible:outline focus-visible:outline-2 focus-visible:outline-blue-500">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                                    </svg>
                                </button>
                            </div>
                            <div id="home-question-search-results" data-question-search-results role="region"
                                 aria-label="Gợi ý bài viết" hidden
                                 class="absolute left-0 top-full z-50 mt-2 w-[min(48rem,calc(100vw-2rem))] max-h-[70vh] overflow-y-auto rounded-xl border-2 border-blue-200 bg-white p-2 text-gray-900 shadow-2xl ring-2 ring-blue-100"></div>
                        </form>

                        @auth
                            <a href="{{ route('questions.create') }}" class="btn-shine inline-flex items-center justify-center px-6 py-3 border border-transparent rounded-xl font-bold text-sm sm:text-base text-white bg-gradient-to-r from-blue-600 via-indigo-600 to-blue-700 hover:from-blue-500 hover:to-indigo-500 shadow-lg hover:shadow-blue-500/35 hover:scale-[1.02] active:scale-95 transition-all duration-200 shrink-0">
                                <svg class="w-5 h-5 mr-1.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.4" d="M12 4v16m8-8H4"/>
                                </svg>
                                Đăng bài
                            </a>
                        @else
                            <a href="{{ route('register') }}" class="btn-shine inline-flex items-center justify-center px-6 py-3 border border-transparent rounded-xl font-bold text-sm sm:text-base text-white bg-gradient-to-r from-blue-600 via-indigo-600 to-blue-700 hover:from-blue-500 hover:to-indigo-500 shadow-lg hover:shadow-blue-500/35 hover:scale-[1.02] active:scale-95 transition-all duration-200 shrink-0">
                                <svg class="w-5 h-5 mr-1.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.4" d="M12 4v16m8-8H4"/>
                                </svg>
                                Tham gia ngay
                            </a>
                        @endauth
                    </div>
                </div>

                <!-- Phối cảnh 3D Floating Feature Cards bên phải (Hiển thị trên màn hình lớn) -->
                <div class="hidden lg:grid lg:col-span-5 grid-cols-1 gap-3 relative">
                    <div class="hero-feature-card hero-feature-card--1 p-3.5 rounded-2xl bg-white/10 backdrop-blur-md border border-white/15 flex items-center gap-3.5 shadow-lg transform hover:-translate-y-1 transition duration-300">
                        <div class="w-11 h-11 rounded-xl bg-gradient-to-br from-amber-400 to-amber-600 flex items-center justify-center text-white shrink-0 shadow-md">
                            <span class="text-xl">💡</span>
                        </div>
                        <div>
                            <h4 class="text-sm font-bold text-white">100% Học thuật chính quy</h4>
                            <p class="text-xs text-blue-200 mt-0.5">Thảo luận bám sát chương trình đào tạo của Khoa</p>
                        </div>
                    </div>

                    <div class="hero-feature-card hero-feature-card--2 p-3.5 rounded-2xl bg-white/10 backdrop-blur-md border border-white/15 flex items-center gap-3.5 shadow-lg transform translate-x-4 hover:translate-x-3 transition duration-300">
                        <div class="w-11 h-11 rounded-xl bg-gradient-to-br from-emerald-400 to-teal-600 flex items-center justify-center text-white shrink-0 shadow-md">
                            <span class="text-xl">⚡</span>
                        </div>
                        <div>
                            <h4 class="text-sm font-bold text-white">Giải đáp nhanh chóng</h4>
                            <p class="text-xs text-blue-200 mt-0.5">Được cộng đồng và các cố vấn phản hồi kịp thời</p>
                        </div>
                    </div>

                    <div class="hero-feature-card hero-feature-card--3 p-3.5 rounded-2xl bg-white/10 backdrop-blur-md border border-white/15 flex items-center gap-3.5 shadow-lg transform hover:-translate-y-1 transition duration-300">
                        <div class="w-11 h-11 rounded-xl bg-gradient-to-br from-indigo-400 to-purple-600 flex items-center justify-center text-white shrink-0 shadow-md">
                            <span class="text-xl">📚</span>
                        </div>
                        <div>
                            <h4 class="text-sm font-bold text-white">Kho giáo trình & Sách cũ</h4>
                            <p class="text-xs text-blue-200 mt-0.5">Trao đổi sách học phần tiết kiệm và hiệu quả</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-8">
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
        <!-- Hàng thẻ thống kê phối màu sinh động & hiệu ứng Glassmorphism -->
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-5">
            <div class="reveal stagger-item stat-card group bg-white/90 dark:bg-gray-800/90 backdrop-blur-md rounded-2xl p-5 border border-gray-100 dark:border-gray-700/80 shadow-sm hover:shadow-md transition-all duration-300 flex items-center gap-4">
                <div class="w-12 h-12 rounded-2xl bg-gradient-to-br from-blue-500 to-blue-600 text-white flex items-center justify-center shrink-0 shadow-md shadow-blue-500/20 group-hover:scale-110 transition-transform duration-300">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8.228 9c.549-1.165 2.03-2 3.772-2 2.21 0 4 1.343 4 3 0 1.4-1.278 2.575-3.006 2.907-.542.104-.994.54-.994 1.093m0 3h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                </div>
                <div>
                    <div class="text-2xl sm:text-3xl font-black text-gray-900 dark:text-white stat-number">{{ number_format($totalQuestions) }}</div>
                    <div class="text-xs sm:text-sm font-medium text-gray-500 dark:text-gray-400 mt-0.5">Tổng bài thảo luận</div>
                </div>
            </div>

            <div class="reveal stagger-item stat-card group bg-white/90 dark:bg-gray-800/90 backdrop-blur-md rounded-2xl p-5 border border-gray-100 dark:border-gray-700/80 shadow-sm hover:shadow-md transition-all duration-300 flex items-center gap-4">
                <div class="w-12 h-12 rounded-2xl bg-gradient-to-br from-emerald-500 to-teal-600 text-white flex items-center justify-center shrink-0 shadow-md shadow-emerald-500/20 group-hover:scale-110 transition-transform duration-300">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                </div>
                <div>
                    <div class="text-2xl sm:text-3xl font-black text-gray-900 dark:text-white stat-number">{{ number_format($answeredQuestions) }}</div>
                    <div class="text-xs sm:text-sm font-medium text-gray-500 dark:text-gray-400 mt-0.5">Đã giải đáp chuẩn xác</div>
                </div>
            </div>

            <div class="reveal stagger-item stat-card group bg-white/90 dark:bg-gray-800/90 backdrop-blur-md rounded-2xl p-5 border border-gray-100 dark:border-gray-700/80 shadow-sm hover:shadow-md transition-all duration-300 flex items-center gap-4">
                <div class="w-12 h-12 rounded-2xl bg-gradient-to-br from-indigo-500 to-purple-600 text-white flex items-center justify-center shrink-0 shadow-md shadow-indigo-500/20 group-hover:scale-110 transition-transform duration-300">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"/>
                    </svg>
                </div>
                <div>
                    <div class="text-2xl sm:text-3xl font-black text-gray-900 dark:text-white stat-number">{{ number_format($totalMembers) }}</div>
                    <div class="text-xs sm:text-sm font-medium text-gray-500 dark:text-gray-400 mt-0.5">Thành viên đồng hành</div>
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-6 md:items-start">
            <!-- Cột nội dung chính bên trái -->
            <div class="md:col-span-2 space-y-6">
                <!-- Lọc nhanh theo thẻ -->
                <section class="reveal bg-white/90 dark:bg-gray-800/90 backdrop-blur-md rounded-2xl border border-gray-100 dark:border-gray-700/80 shadow-xs p-5">
                    <div class="flex items-start justify-between gap-3 mb-3.5">
                        <div>
                            <h2 class="text-sm sm:text-base font-extrabold text-gray-900 dark:text-white flex items-center gap-1.5">
                                <span class="text-blue-500">🏷️</span> Lọc câu hỏi theo thẻ chủ đề
                            </h2>
                            <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">Chọn nhanh chuyên đề hoặc công nghệ bạn quan tâm</p>
                        </div>
                        <a href="{{ route('questions.index') }}" class="text-xs font-semibold text-blue-600 dark:text-blue-400 hover:underline shrink-0">
                            Xem tất cả &rarr;
                        </a>
                    </div>
                    <div class="flex flex-wrap gap-2">
                        @forelse($popularTags as $tag)
                            <a href="{{ route('questions.index', ['tag' => $tag->slug]) }}" class="tag-pill inline-flex items-center gap-1 px-3 py-1.5 rounded-full bg-blue-50/80 dark:bg-blue-950/50 hover:bg-blue-100 dark:hover:bg-blue-900/60 text-blue-700 dark:text-blue-300 text-xs font-semibold border border-blue-200/50 dark:border-blue-800/50 transition-all duration-150 hover:scale-105">
                                <span>#{{ $tag->name }}</span>
                                <span class="text-blue-400 dark:text-blue-400/80 text-[11px] font-normal">({{ $tag->questions_count }})</span>
                            </a>
                        @empty
                            <span class="text-sm text-gray-400">Chưa có thẻ nào.</span>
                        @endforelse
                    </div>
                </section>

                <!-- Danh sách câu hỏi mới nhất -->
                <section class="space-y-4">
                    <div class="flex items-center justify-between pb-1">
                        <div>
                            <h2 class="text-base sm:text-lg font-black text-gray-900 dark:text-white flex items-center gap-2">
                                <span class="relative flex h-2.5 w-2.5">
                                    <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-blue-500 opacity-75"></span>
                                    <span class="relative inline-flex rounded-full h-2.5 w-2.5 bg-blue-600"></span>
                                </span>
                                Câu hỏi & Bài viết mới nhất
                            </h2>
                            <p class="text-xs text-gray-500 dark:text-gray-400">Những bài viết và thắc mắc vừa được đăng tải</p>
                        </div>
                        <a href="{{ route('questions.index') }}" class="text-xs font-bold text-blue-600 dark:text-blue-400 hover:text-blue-700 dark:hover:text-blue-300 flex items-center gap-1">
                            Xem danh sách <span aria-hidden="true">&rarr;</span>
                        </a>
                    </div>
                    <div class="space-y-3.5">
                        @forelse($latestQuestions as $q)
                            <x-question-card :question="$q" />
                        @empty
                            <div class="bg-white/90 dark:bg-gray-800/90 rounded-2xl p-10 text-center text-gray-500 dark:text-gray-400 border border-gray-100 dark:border-gray-700/80 shadow-xs">
                                <div class="text-3xl mb-2">💬</div>
                                <h3 class="text-base font-bold text-gray-800 dark:text-gray-200">Chưa có câu hỏi nào</h3>
                                <p class="text-xs text-gray-500 mt-1">Hãy là người đầu tiên đặt câu hỏi để khởi đầu thảo luận!</p>
                            </div>
                        @endforelse
                    </div>
                </section>
            </div>

            <!-- Cột Sidebar bên phải -->
            <aside class="space-y-5">
                <!-- Đóng góp nổi bật (Bảng vàng) -->
                <section class="bg-white/90 dark:bg-gray-800/90 backdrop-blur-md rounded-2xl border border-gray-100 dark:border-gray-700/80 shadow-xs p-5">
                    <div class="mb-4">
                        <h2 class="text-sm sm:text-base font-extrabold text-gray-900 dark:text-white flex items-center gap-1.5">
                            <span>🏆</span> Bảng vàng đóng góp
                        </h2>
                        <p class="text-xs text-gray-500 dark:text-gray-400">Thành viên tích cực hỗ trợ giải đáp nhiều nhất</p>
                    </div>
                    <div class="divide-y divide-gray-100 dark:divide-gray-700/60">
                        @forelse($topContributors as $index => $u)
                            <div class="py-3 first:pt-0 last:pb-0 flex items-center justify-between gap-3 group">
                                <div class="flex items-center gap-3 min-w-0">
                                    <div class="relative shrink-0">
                                        <x-user-avatar :user="$u" size="w-9 h-9" text-size="text-xs" />
                                        @if($index === 0)
                                            <span class="absolute -top-1.5 -left-1.5 w-4 h-4 rounded-full flex items-center justify-center text-[10px] font-bold text-white bg-amber-500 shadow-sm ring-1 ring-white" title="Hạng 1">🥇</span>
                                        @elseif($index === 1)
                                            <span class="absolute -top-1.5 -left-1.5 w-4 h-4 rounded-full flex items-center justify-center text-[10px] font-bold text-white bg-slate-400 shadow-sm ring-1 ring-white" title="Hạng 2">🥈</span>
                                        @elseif($index === 2)
                                            <span class="absolute -top-1.5 -left-1.5 w-4 h-4 rounded-full flex items-center justify-center text-[10px] font-bold text-white bg-amber-700 shadow-sm ring-1 ring-white" title="Hạng 3">🥉</span>
                                        @endif
                                    </div>
                                    <div class="min-w-0">
                                        <a href="{{ route('users.show', $u->id) }}" class="text-xs sm:text-sm font-bold text-gray-900 dark:text-gray-100 group-hover:text-blue-600 dark:group-hover:text-blue-400 truncate block transition-colors">
                                            {{ $u->name }}
                                        </a>
                                        <div class="text-[11px] text-gray-500 dark:text-gray-400 mt-0.5">
                                            {{ $u->answers }} câu trả lời · <span class="text-emerald-600 dark:text-emerald-400 font-medium">{{ $u->accepted }} chấp nhận</span>
                                        </div>
                                    </div>
                                </div>
                                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-extrabold bg-amber-50 dark:bg-amber-950/60 text-amber-700 dark:text-amber-300 border border-amber-200 dark:border-amber-700/60 shrink-0">
                                    ★ {{ $u->display_reputation }}
                                </span>
                            </div>
                        @empty
                            <p class="text-gray-400 text-xs py-2">Chưa có người đóng góp.</p>
                        @endforelse
                    </div>
                </section>

                <!-- Thẻ cơ chế tích lũy uy tín -->
                <section class="bg-gradient-to-br from-blue-50 to-indigo-50/60 dark:from-blue-950/40 dark:to-indigo-950/40 border border-blue-200/60 dark:border-blue-800/60 rounded-2xl p-4.5 text-xs text-gray-700 dark:text-gray-300 shadow-2xs">
                    <div class="flex items-center gap-2 mb-1.5">
                        <span class="text-blue-600 dark:text-blue-400 text-base">⭐</span>
                        <h3 class="font-extrabold text-blue-900 dark:text-blue-200 text-xs uppercase tracking-wider">Cơ chế điểm uy tín</h3>
                    </div>
                    <p class="leading-relaxed text-gray-600 dark:text-gray-300">
                        Tham gia tích cực để nhận điểm: <strong class="text-blue-700 dark:text-blue-300">+5 đ</strong> khi bài viết/câu trả lời hữu ích (<strong class="text-rose-600 dark:text-rose-400">−5 đ</strong> nếu chưa đạt), <strong class="text-emerald-700 dark:text-emerald-400">+10 đ</strong> khi được chấp nhận làm đáp án chuẩn!
                    </p>
                </section>

                <!-- Môn học đào tạo -->
                <section class="bg-white/90 dark:bg-gray-800/90 backdrop-blur-md rounded-2xl border border-gray-100 dark:border-gray-700/80 shadow-xs p-5">
                    <div class="mb-3.5">
                        <h2 class="text-sm sm:text-base font-extrabold text-gray-900 dark:text-white flex items-center gap-1.5">
                            <span>📖</span> Môn học tiêu biểu
                        </h2>
                        <p class="text-xs text-gray-500 dark:text-gray-400">Khám phá câu hỏi theo các môn chuyên ngành</p>
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        @forelse($subjects->take(4) as $sub)
                            <a href="{{ route('questions.index', ['subject' => $sub->id]) }}" class="subject-card group p-3 rounded-xl border border-gray-200/80 dark:border-gray-700 bg-gray-50/50 dark:bg-gray-850/50 hover:bg-white dark:hover:bg-gray-800 hover:border-blue-400 dark:hover:border-blue-500 hover:shadow-md transition-all duration-200">
                                <span class="inline-block px-1.5 py-0.5 rounded text-[10px] font-bold bg-blue-100/80 dark:bg-blue-900/60 text-blue-800 dark:text-blue-200">{{ $sub->code }}</span>
                                <div class="mt-2 text-xs font-bold text-gray-800 dark:text-gray-200 group-hover:text-blue-600 dark:group-hover:text-blue-400 line-clamp-2 transition-colors" title="{{ $sub->name }}">{{ $sub->name }}</div>
                                <div class="mt-2 text-[10px] text-gray-500 dark:text-gray-400">
                                    <span class="font-bold text-blue-600 dark:text-blue-400">{{ $sub->total_questions }}</span> câu hỏi
                                </div>
                            </a>
                        @empty
                            <div class="col-span-2 bg-gray-50 dark:bg-gray-800/50 rounded-xl p-4 text-center text-gray-400 text-xs">Chưa có môn học.</div>
                        @endforelse
                    </div>
                    <a href="{{ route('questions.index') }}" class="inline-flex items-center gap-1 mt-3.5 text-xs font-bold text-blue-600 dark:text-blue-400 hover:text-blue-700 dark:hover:text-blue-300">
                        Xem tất cả môn học <span aria-hidden="true">&rarr;</span>
                    </a>
                </section>
            </aside>
        </div>
    </div>
</x-app-layout>
