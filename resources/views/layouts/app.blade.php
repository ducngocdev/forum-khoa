<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <script>
            try {
                if (localStorage.getItem('forum-theme') === 'dark') {
                    document.documentElement.dataset.theme = 'dark';
                }
            } catch (error) {
                console.error('Không thể tải giao diện đã lưu.', error);
            }
        </script>

        <title>{{ config('app.name', 'Hỏi đáp Khoa') }}</title>
        <link rel="icon" href="{{ asset('logo.png') }}" type="image/png">

        <!-- Fonts (hỗ trợ đầy đủ dấu tiếng Việt sắc nét) -->
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@400;500;600;700;800&display=swap" rel="stylesheet" />

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="site-background font-sans antialiased text-gray-900 flex flex-col min-h-screen relative selection:bg-blue-600 selection:text-white">
        <!-- Scroll Progress Bar -->
        <div id="scroll-progress-bar" class="scroll-progress-bar" aria-hidden="true"></div>

        <!-- Ambient Atmospheric Scenery (Phối cảnh chiều sâu & Background Animation) -->
        <div class="ambient-scenery-wrapper" id="ambient-scenery" aria-hidden="true">
            <div class="ambient-orb ambient-orb--1"></div>
            <div class="ambient-orb ambient-orb--2"></div>
            <div class="ambient-orb ambient-orb--3"></div>
            <div class="ambient-orb ambient-orb--4"></div>
            <div class="ambient-orb ambient-orb--5"></div>
            <div class="ambient-aurora-wave"></div>
            <div class="sky-cloud sky-cloud--1"></div>
            <div class="sky-cloud sky-cloud--2"></div>
            <div class="sky-cloud sky-cloud--3"></div>
            <div class="ambient-grid-pattern"></div>
            <canvas id="ambient-particles-canvas" class="ambient-particles-canvas"></canvas>
        </div>

        <div class="site-content flex-1 flex flex-col">
            @include('layouts.navigation')

            @if(session('bookmark-message'))
                <div class="mx-auto mt-4 w-full max-w-7xl px-4 sm:px-6 lg:px-8" role="status">
                    <div class="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800 dark:border-emerald-800 dark:bg-emerald-950/40 dark:text-emerald-200">
                        {{ session('bookmark-message') }}
                    </div>
                </div>
            @endif

            <!-- Page Heading -->
            @isset($header)
                <header @class([
                    'page-header-glow border-b shadow-sm relative z-10 transition-colors',
                    'bg-gradient-to-r from-blue-700 via-blue-600 to-indigo-700 border-blue-800 text-white shadow-blue-900/10' => request()->routeIs('questions.index', 'stats', 'books.index'),
                    'bg-white/80 dark:bg-gray-900/80 backdrop-blur-md border-gray-100 dark:border-gray-800' => !request()->routeIs('questions.index', 'stats', 'books.index'),
                ])>
                    <div class="max-w-7xl mx-auto min-h-[76px] flex items-center px-4 sm:px-6 lg:px-8">
                        {{ $header }}
                    </div>
                </header>
            @endisset

            <!-- Page Content -->
            <main class="flex-1">
                {{ $slot }}
            </main>
        </div>

        <!-- Chân trang hiện đại & thẩm mỹ -->
        <footer class="site-content modern-footer border-t border-gray-200/80 dark:border-gray-800 mt-16 py-10 text-sm relative z-10">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="grid grid-cols-1 md:grid-cols-4 gap-8 mb-8">
                    <div class="md:col-span-2 space-y-3">
                        <div class="flex items-center gap-2.5">
                            <img src="{{ asset('logo.png') }}" alt="Logo" class="h-9 w-9 object-contain drop-shadow-sm">
                            <span class="font-extrabold text-lg tracking-tight bg-gradient-to-r from-blue-600 to-indigo-600 bg-clip-text text-transparent">
                                {{ config('app.name', 'Hỏi đáp Khoa') }}
                            </span>
                        </div>
                        <p class="text-xs sm:text-sm text-gray-500 dark:text-gray-400 max-w-md leading-relaxed">
                            Cộng đồng chia sẻ kiến thức, giải đáp bài tập, trao đổi học thuật và thư viện giáo trình sách cũ dành riêng cho sinh viên và giảng viên.
                        </p>
                        <div class="flex items-center gap-2 pt-1">
                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-medium bg-blue-50 dark:bg-blue-950/60 text-blue-700 dark:text-blue-300 border border-blue-200/60 dark:border-blue-800/60">
                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></span>
                                Hệ thống hoạt động 24/7
                            </span>
                        </div>
                    </div>

                    <div>
                        <h4 class="text-xs font-bold uppercase tracking-wider text-gray-700 dark:text-gray-300 mb-3">Điều hướng nhanh</h4>
                        <ul class="space-y-2 text-xs sm:text-sm text-gray-500 dark:text-gray-400">
                            <li><a href="{{ route('home') }}" class="hover:text-blue-600 dark:hover:text-blue-400 transition-colors flex items-center gap-1.5"><span>→</span> Trang chủ</a></li>
                            <li><a href="{{ route('questions.index') }}" class="hover:text-blue-600 dark:hover:text-blue-400 transition-colors flex items-center gap-1.5"><span>→</span> Diễn đàn hỏi đáp</a></li>
                            <li><a href="{{ route('books.index') }}" class="hover:text-blue-600 dark:hover:text-blue-400 transition-colors flex items-center gap-1.5"><span>→</span> Trao đổi giáo trình</a></li>
                            <li><a href="{{ route('stats') }}" class="hover:text-blue-600 dark:hover:text-blue-400 transition-colors flex items-center gap-1.5"><span>→</span> Bảng xếp hạng & Thống kê</a></li>
                        </ul>
                    </div>

                    <div>
                        <h4 class="text-xs font-bold uppercase tracking-wider text-gray-700 dark:text-gray-300 mb-3">Thông tin dự án</h4>
                        <ul class="space-y-2 text-xs sm:text-sm text-gray-500 dark:text-gray-400">
                            <li class="flex items-center gap-2">
                                <span class="text-blue-500">🎓</span> Khoa Công Nghệ Thông Tin
                            </li>
                            <li class="flex items-center gap-2">
                                <span class="text-indigo-500">💻</span> Đồ án niên luận chuyên ngành
                            </li>
                            <li class="flex items-center gap-2">
                                <span class="text-emerald-500">✨</span> Phiên bản nâng cấp giao diện 2.0
                            </li>
                        </ul>
                    </div>
                </div>

                <div class="pt-6 border-t border-gray-100 dark:border-gray-800/80 flex flex-col sm:flex-row items-center justify-between gap-3 text-xs text-gray-400">
                    <div class="flex items-center gap-2">
                        <span>&copy; {{ date('Y') }} {{ config('app.name', 'Hỏi đáp Khoa') }}. Bảo lưu mọi quyền.</span>
                    </div>
                    <div class="flex items-center gap-4">
                        <span class="inline-flex items-center gap-1 text-gray-400">
                            Thiết kế với <span class="text-rose-500 animate-pulse">❤</span> dành cho sinh viên
                        </span>
                    </div>
                </div>
            </div>
        </footer>

        <!-- Floating Back To Top Button -->
        <button id="back-to-top" class="back-to-top" aria-label="Lên đầu trang" title="Lên đầu trang">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 15l7-7 7 7"/>
            </svg>
        </button>

        <!-- 2 Bong bóng nổi góc dưới phải: 1 Thông báo & 1 Nhắn tin riêng -->
        <x-floating-chat-bubbles />
    </body>
</html>
