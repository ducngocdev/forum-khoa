<nav x-data="{ open: false }" class="site-navigation bg-white/85 dark:bg-gray-900/85 backdrop-blur-xl border-b border-gray-200/70 dark:border-gray-800/80 shadow-xs sticky top-0 z-50 transition-colors duration-200">
    <!-- Primary Navigation Menu -->
    <div class="relative z-10 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex justify-between h-16">
            <div class="flex items-center">
                <div class="shrink-0 flex items-center">
                    <a href="{{ route('home') }}" class="flex items-center gap-2.5 group">
                        <div class="relative flex items-center justify-center p-0.5 rounded-xl bg-gradient-to-tr from-blue-600 to-indigo-500 shadow-sm group-hover:shadow-blue-500/25 group-hover:scale-105 transition-all duration-200">
                            <img src="{{ asset('logo.png') }}" alt="Logo Bạn hỏi tôi trả lời" class="h-9 w-9 shrink-0 object-contain rounded-lg bg-white p-0.5">
                        </div>
                        <span class="text-sm sm:text-base font-extrabold bg-gradient-to-r from-blue-600 via-indigo-600 to-blue-700 bg-clip-text text-transparent tracking-tight group-hover:opacity-90 transition-opacity whitespace-nowrap">
                            {{ config('app.name', 'Bạn hỏi tôi trả lời') }}
                        </span>
                    </a>
                </div>

                <!-- Navigation Links -->
                <div class="hidden items-center gap-1.5 sm:-my-px sm:ms-6 sm:flex whitespace-nowrap">
                    <x-nav-link :href="route('home')" :active="request()->routeIs('home')">
                        Trang chủ
                    </x-nav-link>
                    <x-nav-link :href="route('questions.index')" :active="request()->routeIs('questions.*')">
                        Hỏi đáp
                    </x-nav-link>
                    <x-nav-link :href="route('stats')" :active="request()->routeIs('stats')">
                        Thống kê
                    </x-nav-link>
                    <x-nav-link :href="route('books.index')" :active="request()->routeIs('books.*')">
                        Sách cũ
                    </x-nav-link>
                    @auth
                        <x-nav-link :href="route('friends.index')" :active="request()->routeIs('friends.*')" class="relative">
                            <span>Bạn bè</span>
                            @if(Auth::user()->pendingReceivedRequestsCount() > 0)
                                <span class="ms-1.5 px-1.5 py-0.2 rounded-full text-[10px] font-black bg-red-600 text-white">
                                    {{ Auth::user()->pendingReceivedRequestsCount() }}
                                </span>
                            @endif
                        </x-nav-link>
                        @if(auth()->user()->isModerator())
                            <x-nav-link :href="route('moderation')" :active="request()->routeIs('moderation')">
                                Kiểm duyệt
                            </x-nav-link>
                        @endif
                        @if(auth()->user()->isAdmin())
                            <x-nav-link :href="route('admin.users.index')" :active="request()->routeIs('admin.users.*')">
                                Tài khoản
                            </x-nav-link>
                        @endif
                    @endauth
                </div>
            </div>

            <!-- Settings Dropdown / Login links + Nút Đặt câu hỏi cho người đã đăng nhập -->
            <div class="hidden sm:flex sm:items-center sm:ms-4 sm:gap-2.5 whitespace-nowrap">
                <button type="button" data-theme-toggle class="theme-toggle" aria-label="Bật giao diện tối" aria-pressed="false">
                    <svg class="theme-toggle__moon" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M20.5 15.5A8.5 8.5 0 0 1 8.5 3.5a8.6 8.6 0 1 0 12 12Z"/></svg>
                    <svg class="theme-toggle__sun" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true"><circle cx="12" cy="12" r="4" stroke-width="1.8"/><path stroke-linecap="round" stroke-width="1.8" d="M12 2v2m0 16v2M4.93 4.93l1.42 1.42m11.3 11.3 1.42 1.42M2 12h2m16 0h2M4.93 19.07l1.42-1.42m11.3-11.3 1.42-1.42"/></svg>
                    <span data-theme-label>Sáng/Tối</span>
                </button>
                @auth
                    <!-- Nút Đặt câu hỏi màu xanh nổi bật cho người đã đăng nhập -->
                    @unless(request()->routeIs('home', 'admin.users.*'))
                        <a href="{{ route('questions.create') }}" class="btn-shine inline-flex shrink-0 items-center whitespace-nowrap px-3.5 py-1.5 border border-transparent text-xs font-bold rounded-lg text-white bg-gradient-to-r from-blue-600 via-indigo-600 to-blue-700 hover:from-blue-700 hover:to-indigo-700 shadow-sm hover:shadow-blue-500/30 hover:scale-[1.02] active:scale-95 transition-all duration-200">
                            <svg class="w-4 h-4 mr-1.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M12 4v16m8-8H4"/>
                            </svg>
                            Đăng bài
                        </a>
                    @endunless

                    <!-- Notification Bell Dropdown -->
                    <div class="relative" x-data="{
                        open: false,
                        unreadCount: {{ Auth::user()->unreadNotifications()->count() }},
                        notifications: [],
                        loaded: false,
                        loading: false,
                        async fetchNotifications() {
                            if (this.loaded) return;
                            this.loading = true;
                            try {
                                const res = await fetch('{{ route('notifications.unread') }}');
                                const data = await res.json();
                                this.unreadCount = data.unread_count;
                                this.notifications = data.notifications;
                                this.loaded = true;
                            } catch (e) {
                                console.error(e);
                            } finally {
                                this.loading = false;
                            }
                        },
                        async markAllRead() {
                            try {
                                await fetch('{{ route('notifications.mark-all-read') }}', {
                                    method: 'POST',
                                    headers: {
                                        'X-CSRF-TOKEN': document.querySelector('meta[name=\'csrf-token\']').getAttribute('content'),
                                        'Accept': 'application/json'
                                    }
                                });
                                this.unreadCount = 0;
                                this.notifications.forEach(n => n.read_at = new Date().toISOString());
                            } catch (e) {
                                console.error(e);
                            }
                        }
                    }">
                        <button @click="open = !open; if(open) fetchNotifications()" type="button" class="relative p-2 text-gray-500 dark:text-gray-400 hover:text-blue-600 dark:hover:text-blue-400 rounded-lg hover:bg-gray-100 dark:hover:bg-gray-800 transition" aria-label="Thông báo">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/>
                            </svg>
                            <span x-show="unreadCount > 0" x-text="unreadCount > 9 ? '9+' : unreadCount" class="absolute top-1 right-1 flex items-center justify-center min-w-[18px] h-[18px] px-1 text-[10px] font-bold text-white bg-red-600 rounded-full shadow-xs"></span>
                        </button>

                        <div x-show="open" @click.outside="open = false" x-cloak class="absolute right-0 mt-2 w-80 sm:w-96 rounded-2xl bg-white dark:bg-gray-800 shadow-xl border border-gray-100 dark:border-gray-700 py-2 z-50 overflow-hidden">
                            <div class="px-4 py-2.5 border-b border-gray-100 dark:border-gray-700/60 flex items-center justify-between">
                                <div class="flex items-center gap-1.5 font-bold text-sm text-gray-900 dark:text-gray-100">
                                    <span>🔔 Thông báo</span>
                                    <span x-show="unreadCount > 0" class="text-xs font-semibold px-1.5 py-0.5 rounded-full bg-blue-100 dark:bg-blue-900/60 text-blue-700 dark:text-blue-300" x-text="unreadCount + ' mới'"></span>
                                </div>
                                <button x-show="unreadCount > 0" @click="markAllRead()" type="button" class="text-xs font-semibold text-blue-600 dark:text-blue-400 hover:underline">
                                    Đã đọc tất cả
                                </button>
                            </div>

                            <div class="max-h-80 overflow-y-auto divide-y divide-gray-100 dark:divide-gray-700/50">
                                <template x-if="loading">
                                    <div class="py-8 text-center text-xs text-gray-400">Đang tải thông báo...</div>
                                </template>
                                <template x-if="!loading && notifications.length === 0">
                                    <div class="py-8 text-center text-xs text-gray-400">Không có thông báo mới</div>
                                </template>
                                <template x-for="item in notifications" :key="item.id">
                                    <a :href="item.data.url || '{{ route('notifications.index') }}'" class="block px-4 py-3 hover:bg-gray-50 dark:hover:bg-gray-750 transition" :class="{'bg-blue-50/50 dark:bg-blue-950/20': !item.read_at}">
                                        <div class="flex items-start justify-between gap-2">
                                            <p class="text-xs font-bold" :class="!item.read_at ? 'text-blue-900 dark:text-blue-200' : 'text-gray-800 dark:text-gray-200'" x-text="item.data.title"></p>
                                            <span class="text-[10px] text-gray-400 whitespace-nowrap" x-text="item.created_at_human"></span>
                                        </div>
                                        <p class="text-xs text-gray-600 dark:text-gray-400 mt-0.5 line-clamp-2" x-text="item.data.message"></p>
                                    </a>
                                </template>
                            </div>

                            <div class="px-4 py-2 border-t border-gray-100 dark:border-gray-700/60 bg-gray-50/60 dark:bg-gray-800/80 text-center">
                                <a href="{{ route('notifications.index') }}" class="text-xs font-semibold text-blue-600 dark:text-blue-400 hover:underline">
                                    Xem tất cả thông báo →
                                </a>
                            </div>
                        </div>
                    </div>

                    <x-dropdown align="right" width="48">
                        <x-slot name="trigger">
                            <button class="inline-flex items-center whitespace-nowrap px-2.5 py-1.5 border border-gray-200/80 dark:border-gray-700 text-sm leading-4 font-medium rounded-lg text-gray-700 dark:text-gray-200 bg-white/80 dark:bg-gray-800/80 hover:bg-gray-50 dark:hover:bg-gray-700/80 focus:outline-none transition ease-in-out duration-150 shadow-2xs">
                                <x-user-avatar :user="Auth::user()" size="w-6 h-6" text-size="text-xs" class="mr-2" />
                                <div class="font-medium whitespace-nowrap text-xs sm:text-sm">{{ Auth::user()->name }}</div>
                                <span class="ms-1.5 text-[11px] font-bold whitespace-nowrap px-1.5 py-0.5 rounded-full bg-amber-50 dark:bg-amber-950/60 text-amber-700 dark:text-amber-300 border border-amber-200 dark:border-amber-700/60">
                                    ★ {{ Auth::user()->display_reputation }}
                                </span>
                                <div class="ms-1.5">
                                    <svg class="fill-current h-4 w-4 text-gray-400" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20">
                                        <path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd" />
                                    </svg>
                                </div>
                            </button>
                        </x-slot>

                        <x-slot name="content">
                            <x-dropdown-link :href="route('users.show', Auth::user())">
                                Trang cá nhân
                            </x-dropdown-link>
                            <x-dropdown-link :href="route('friends.index')">
                                Bạn bè ({{ Auth::user()->friendsCount() }})
                            </x-dropdown-link>
                            <x-dropdown-link :href="route('profile.edit')">
                                Cài đặt tài khoản
                            </x-dropdown-link>

                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <x-dropdown-link :href="route('logout')"
                                        onclick="event.preventDefault(); this.closest('form').submit();">
                                    Đăng xuất
                                </x-dropdown-link>
                            </form>
                        </x-slot>
                    </x-dropdown>
                @else
                    <a href="{{ route('login') }}" class="text-xs sm:text-sm font-semibold text-gray-600 dark:text-gray-300 hover:text-blue-600 dark:hover:text-blue-400 px-3 py-1.5 rounded-lg transition-colors">
                        Đăng nhập
                    </a>
                    @if (Route::has('register'))
                        <a href="{{ route('register') }}" class="btn-shine inline-flex items-center px-3.5 py-1.5 text-xs sm:text-sm font-semibold rounded-lg text-white bg-gradient-to-r from-blue-600 to-indigo-600 hover:from-blue-700 hover:to-indigo-700 shadow-sm hover:shadow-blue-500/25 active:scale-95 transition-all">
                            Đăng ký
                        </a>
                    @endif
                @endauth
            </div>

            <!-- Hamburger -->
            <div class="-me-2 flex items-center sm:hidden">
                <button @click="open = ! open" class="inline-flex items-center justify-center p-2 rounded-md text-gray-400 hover:text-gray-500 hover:bg-gray-100 focus:outline-none focus:bg-gray-100 focus:text-gray-500 transition duration-150 ease-in-out">
                    <svg class="h-6 w-6" stroke="currentColor" fill="none" viewBox="0 0 24 24">
                        <path :class="{'hidden': open, 'inline-flex': ! open }" class="inline-flex" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                        <path :class="{'hidden': ! open, 'inline-flex': open }" class="hidden" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
        </div>
    </div>

    <div class="navigation-rain" aria-hidden="true">
        @for ($drop = 0; $drop < 48; $drop++)
            <span style="left: {{ ($drop * 37) % 100 }}%; animation-delay: -{{ ($drop * 173) % 1800 }}ms; animation-duration: {{ 850 + ($drop * 97) % 900 }}ms; height: {{ 12 + ($drop * 5) % 15 }}px"></span>
        @endfor
    </div>

    <!-- Responsive Navigation Menu -->
    <div :class="{'block': open, 'hidden': ! open}" class="relative z-10 hidden sm:hidden bg-white border-b border-gray-200">
        <div class="pt-2 pb-3 space-y-1">
            <div class="px-4 py-2">
                <button type="button" data-theme-toggle class="theme-toggle" aria-label="Bật giao diện tối" aria-pressed="false">
                    <svg class="theme-toggle__moon" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M20.5 15.5A8.5 8.5 0 0 1 8.5 3.5a8.6 8.6 0 1 0 12 12Z"/></svg>
                    <svg class="theme-toggle__sun" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true"><circle cx="12" cy="12" r="4" stroke-width="1.8"/><path stroke-linecap="round" stroke-width="1.8" d="M12 2v2m0 16v2M4.93 4.93l1.42 1.42m11.3 11.3 1.42 1.42M2 12h2m16 0h2M4.93 19.07l1.42-1.42m11.3-11.3 1.42-1.42"/></svg>
                    <span data-theme-label>Sáng/Tối</span>
                </button>
            </div>
            <x-responsive-nav-link :href="route('home')" :active="request()->routeIs('home')">
                Trang chủ
            </x-responsive-nav-link>
            <x-responsive-nav-link :href="route('questions.index')" :active="request()->routeIs('questions.*')">
                Hỏi đáp
            </x-responsive-nav-link>
            <x-responsive-nav-link :href="route('stats')" :active="request()->routeIs('stats')">
                Thống kê
            </x-responsive-nav-link>
            <x-responsive-nav-link :href="route('books.index')" :active="request()->routeIs('books.*')">
                Sách cũ
            </x-responsive-nav-link>
            @auth
                <x-responsive-nav-link :href="route('friends.index')" :active="request()->routeIs('friends.*')" class="flex items-center justify-between">
                    <span class="flex items-center gap-2">
                        <span>👥</span> Bạn bè
                    </span>
                    @if(Auth::user()->pendingReceivedRequestsCount() > 0)
                        <span class="px-2 py-0.5 text-xs font-bold text-white bg-red-600 rounded-full">
                            {{ Auth::user()->pendingReceivedRequestsCount() }}
                        </span>
                    @endif
                </x-responsive-nav-link>
                <x-responsive-nav-link :href="route('notifications.index')" :active="request()->routeIs('notifications.*')" class="flex items-center justify-between">
                    <span class="flex items-center gap-2">
                        <span>🔔</span> Thông báo
                    </span>
                    @if(Auth::user()->unreadNotifications()->count() > 0)
                        <span class="px-2 py-0.5 text-xs font-bold text-white bg-red-600 rounded-full">
                            {{ Auth::user()->unreadNotifications()->count() }}
                        </span>
                    @endif
                </x-responsive-nav-link>
                @if(auth()->user()->isModerator())
                    <x-responsive-nav-link :href="route('moderation')" :active="request()->routeIs('moderation')">
                        Kiểm duyệt
                    </x-responsive-nav-link>
                @endif
                @if(auth()->user()->isAdmin())
                    <x-responsive-nav-link :href="route('admin.users.index')" :active="request()->routeIs('admin.users.*')">
                        Quản lý tài khoản
                    </x-responsive-nav-link>
                @endif
                <div class="px-4 pt-2">
                    <a href="{{ route('questions.create') }}" class="w-full inline-flex items-center justify-center px-4 py-2 border border-transparent text-sm font-semibold rounded-lg text-white bg-blue-600 hover:bg-blue-700 shadow-sm">
                        + Đăng bài
                    </a>
                </div>
            @endauth
        </div>

        <div class="pt-4 pb-3 border-t border-gray-200">
            @auth
                <div class="px-4 flex items-center gap-3">
                    <x-user-avatar :user="Auth::user()" size="w-9 h-9" text-size="text-sm" />
                    <div>
                        <div class="font-medium text-base text-gray-800">{{ Auth::user()->name }}</div>
                        <div class="font-medium text-xs text-gray-500">{{ Auth::user()->email }} · {{ Auth::user()->display_reputation }} điểm</div>
                    </div>
                </div>

                <div class="mt-3 space-y-1">
                    <x-responsive-nav-link :href="route('users.show', Auth::user())">
                        Trang cá nhân
                    </x-responsive-nav-link>
                    <x-responsive-nav-link :href="route('profile.edit')">
                        Cài đặt tài khoản
                    </x-responsive-nav-link>

                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <x-responsive-nav-link :href="route('logout')"
                                onclick="event.preventDefault(); this.closest('form').submit();">
                            Đăng xuất
                        </x-responsive-nav-link>
                    </form>
                </div>
            @else
                <div class="space-y-1">
                    <x-responsive-nav-link :href="route('login')">Đăng nhập</x-responsive-nav-link>
                    @if (Route::has('register'))
                        <x-responsive-nav-link :href="route('register')">Đăng ký</x-responsive-nav-link>
                    @endif
                </div>
            @endauth
        </div>
    </div>
</nav>
