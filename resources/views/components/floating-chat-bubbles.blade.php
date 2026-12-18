@php
    $isAuth = auth()->check();
    $unreadMsg = $isAuth ? auth()->user()->unreadMessagesCount() : 0;
    $unreadNotif = $isAuth ? auth()->user()->unreadNotifications()->count() : 0;
@endphp

<div x-data="{
    isAuth: {{ $isAuth ? 'true' : 'false' }},
    activeBubble: null, // null | 'chat' | 'notif'
    unreadMessages: {{ $unreadMsg }},
    unreadNotifications: {{ $unreadNotif }},

    // Chat state
    view: 'conversations', // 'conversations' | 'chat' | 'search'
    conversations: [],
    loadingConversations: false,
    loadingMoreConversations: false,
    conversationPage: 0,
    hasMoreConversations: false,
    activePartner: null,
    messages: [],
    loadingMessages: false,
    fetchingMessages: false,
    fetchingPartnerId: null,
    messageRequestId: 0,
    syncingCounts: false,
    hasMoreMessages: false,
    oldestMessageId: null,
    loadingOlderMessages: false,
    isBlockedByMe: false,
    hasBlockedMe: false,
    chatError: '',
    newMessage: '',
    sendingMessage: false,
    searchQuery: '',
    searchResults: [],
    isSearching: false,
    filterConvText: '',

    // Notifications state
    notifications: [],
    loadingNotifications: false,

    init() {
        if (!this.isAuth) return;

        // Định kỳ kiểm tra tin nhắn & thông báo mới (tạm dừng khi tab ẩn)
        setInterval(() => {
            if (document.hidden) return;
            this.syncCounts();
            if (this.activeBubble === 'chat' && this.view === 'chat' && this.activePartner) {
                this.fetchMessages(this.activePartner.id, false);
            }
        }, 15000);

        document.addEventListener('visibilitychange', () => {
            if (!document.hidden) {
                this.syncCounts();
            }
        });

        // Lắng nghe sự kiện mở chat từ bất kỳ đâu (ví dụ trang cá nhân)
        window.addEventListener('open-chat', (e) => {
            this.activeBubble = 'chat';
            this.openDirectChat(e.detail.userId, e.detail.userName);
        });
    },

    toggleBubble(type) {
        if (this.activeBubble === type) {
            this.activeBubble = null;
            return;
        }
        this.activeBubble = type;

        if (!this.isAuth) return;

        if (type === 'chat') {
            if (this.view === 'chat' && this.activePartner) {
                this.fetchMessages(this.activePartner.id, true);
            } else {
                this.view = 'conversations';
                this.fetchConversations();
            }
        } else if (type === 'notif') {
            this.fetchNotifications();
        }
    },

    async syncCounts() {
        if (!this.isAuth || this.syncingCounts) return;
        this.syncingCounts = true;
        try {
            const res = await fetch('{{ route('chat.unread-counts') }}', {
                headers: { Accept: 'application/json' },
                credentials: 'same-origin',
            });
            if (!res.ok) throw new Error(`Count sync failed: ${res.status}`);
            const data = await res.json();
            this.unreadMessages = data.unread_messages;
            this.unreadNotifications = data.unread_notifications;
        } catch (e) {
            console.error(e);
        } finally {
            this.syncingCounts = false;
        }
    },

    async fetchConversations(reset = true) {
        if (this.loadingConversations || this.loadingMoreConversations) return;
        const page = reset ? 1 : this.conversationPage + 1;
        if (reset) this.chatError = '';
        this.loadingConversations = reset;
        this.loadingMoreConversations = !reset;
        try {
            const res = await fetch(`{{ route('chat.conversations') }}?page=${page}`);
            if (!res.ok) throw new Error(`Conversation load failed: ${res.status}`);
            const data = await res.json();
            this.conversations = reset ? data.conversations : [...this.conversations, ...data.conversations];
            this.conversationPage = page;
            this.hasMoreConversations = Boolean(data.has_more);
            this.chatError = '';
        } catch (e) {
            console.error(e);
            this.chatError = 'Không thể tải danh sách cuộc trò chuyện. Vui lòng thử lại.';
        } finally {
            this.loadingConversations = false;
            this.loadingMoreConversations = false;
        }
    },

    async openDirectChat(partnerId, partnerName = '') {
        this.activePartner = { id: partnerId, name: partnerName || 'Đang tải...' };
        this.chatError = '';
        this.hasMoreMessages = false;
        this.oldestMessageId = null;
        this.view = 'chat';
        await this.fetchMessages(partnerId, true);
    },

    async fetchMessages(partnerId, showLoading = true) {
        if (this.fetchingMessages && this.fetchingPartnerId === partnerId) return;
        const requestId = ++this.messageRequestId;
        this.fetchingMessages = true;
        this.fetchingPartnerId = partnerId;
        if (showLoading) this.loadingMessages = true;
        try {
            const res = await fetch(`/chat/messages/${partnerId}`);
            if (!res.ok) throw new Error(`Message load failed: ${res.status}`);
            const data = await res.json();
            if (requestId !== this.messageRequestId || this.activePartner?.id !== partnerId) return;
            this.activePartner = data.partner;
            this.messages = data.messages;
            this.hasMoreMessages = Boolean(data.has_more);
            this.oldestMessageId = data.oldest_id || null;
            this.isBlockedByMe = Boolean(data.is_blocked_by_me);
            this.hasBlockedMe = Boolean(data.has_blocked_me);
            if (showLoading) {
                this.$nextTick(() => this.scrollToBottom());
            }
        } catch (e) {
            console.error(e);
        } finally {
            if (requestId === this.messageRequestId) {
                this.fetchingMessages = false;
                this.fetchingPartnerId = null;
                if (showLoading) this.loadingMessages = false;
            }
        }
    },

    async reportMessage(messageId) {
        const reason = window.prompt('Vui lòng nêu lý do báo cáo (ít nhất 5 ký tự):');
        if (reason === null) return;
        if (reason.trim().length < 5) {
            this.chatError = 'Lý do báo cáo cần có ít nhất 5 ký tự.';
            return;
        }

        try {
            const res = await fetch(`/chat/messages/${messageId}/report`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content,
                    'Accept': 'application/json',
                },
                body: JSON.stringify({ reason: reason.trim() }),
            });
            if (!res.ok) {
                const error = await res.json().catch(() => ({}));
                throw new Error(error.message || 'Không thể gửi báo cáo tin nhắn.');
            }
            this.messages = this.messages.map(message =>
                message.id === messageId ? { ...message, is_reported: true } : message
            );
            this.chatError = '';
        } catch (e) {
            console.error(e);
            this.chatError = e.message || 'Không thể gửi báo cáo tin nhắn.';
        }
    },

    async recallMessage(messageId) {
        if (!window.confirm('Bạn có chắc muốn thu hồi tin nhắn này?')) return;

        try {
            const res = await fetch(`/chat/messages/${messageId}`, {
                method: 'DELETE',
                headers: {
                    'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content,
                    'Accept': 'application/json',
                },
            });
            if (!res.ok) {
                const error = await res.json().catch(() => ({}));
                throw new Error(error.message || 'Không thể thu hồi tin nhắn.');
            }
            this.messages = this.messages.filter(message => message.id !== messageId);
            this.chatError = '';
            this.fetchConversations();
        } catch (e) {
            console.error(e);
            this.chatError = e.message || 'Không thể thu hồi tin nhắn.';
        }
    },

    async loadOlderMessages() {
        if (!this.activePartner || !this.oldestMessageId || this.loadingOlderMessages) return;
        this.loadingOlderMessages = true;
        try {
            const res = await fetch(`/chat/messages/${this.activePartner.id}?before_id=${this.oldestMessageId}`);
            if (res.ok) {
                const data = await res.json();
                this.messages = [...data.messages, ...this.messages];
                this.hasMoreMessages = Boolean(data.has_more);
                this.oldestMessageId = data.oldest_id || this.oldestMessageId;
            }
        } catch (e) {
            console.error(e);
        } finally {
            this.loadingOlderMessages = false;
        }
    },

    async toggleBlockPartner() {
        if (!this.activePartner) return;
        const url = `/chat/block/${this.activePartner.id}`;
        const method = this.isBlockedByMe ? 'DELETE' : 'POST';
        try {
            const res = await fetch(url, {
                method,
                headers: {
                    'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content,
                    'Accept': 'application/json',
                },
            });
            if (res.ok) {
                const data = await res.json();
                this.isBlockedByMe = Boolean(data.is_blocked_by_me);
                this.chatError = '';
            }
        } catch (e) {
            console.error(e);
        }
    },

    async sendMessage() {
        const text = this.newMessage.trim();
        if (!text || !this.activePartner || this.sendingMessage) return;

        this.sendingMessage = true;
        this.chatError = '';

        try {
            const res = await fetch(`/chat/messages/${this.activePartner.id}`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content,
                    'Accept': 'application/json',
                },
                body: JSON.stringify({ body: text })
            });

            if (res.ok) {
                const data = await res.json();
                this.messages.push(data.message);
                this.newMessage = '';
                this.$nextTick(() => this.scrollToBottom());
            } else {
                const err = await res.json().catch(() => ({}));
                this.chatError = err.message || 'Không thể gửi tin nhắn.';
            }
        } catch (e) {
            console.error(e);
            this.chatError = 'Có lỗi kết nối khi gửi tin nhắn.';
        } finally {
            this.sendingMessage = false;
        }
    },

    async searchUsers() {
        const q = this.searchQuery.trim();
        if (q.length < 1) {
            this.searchResults = [];
            return;
        }
        this.isSearching = true;
        try {
            const res = await fetch(`/chat/search-users?q=${encodeURIComponent(q)}`);
            if (res.ok) {
                const data = await res.json();
                this.searchResults = data.users;
            }
        } catch (e) {
            console.error(e);
        } finally {
            this.isSearching = false;
        }
    },

    filteredConversations() {
        if (!this.filterConvText.trim()) return this.conversations;
        const q = this.filterConvText.toLowerCase();
        return this.conversations.filter(c =>
            c.partner.name.toLowerCase().includes(q) ||
            (c.last_message && c.last_message.body.toLowerCase().includes(q))
        );
    },

    scrollToBottom() {
        const container = this.$refs.chatMessagesContainer;
        if (container) {
            container.scrollTop = container.scrollHeight;
        }
    },

    async fetchNotifications() {
        this.loadingNotifications = true;
        try {
            const res = await fetch('{{ route('notifications.unread') }}');
            if (res.ok) {
                const data = await res.json();
                this.notifications = data.notifications;
                this.unreadNotifications = data.unread_count;
            }
        } catch (e) {
            console.error(e);
        } finally {
            this.loadingNotifications = false;
        }
    },

    async markNotification(id, targetUrl) {
        try {
            await fetch(`/notifications/${id}/read`, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content,
                    'Accept': 'application/json',
                }
            });
            this.notifications = this.notifications.filter(n => n.id !== id);
            this.unreadNotifications = Math.max(0, this.unreadNotifications - 1);
            if (targetUrl) window.location.href = targetUrl;
        } catch (e) {
            if (targetUrl) window.location.href = targetUrl;
        }
    },

    async markAllNotifications() {
        try {
            await fetch('{{ route('notifications.mark-all-read') }}', {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content,
                    'Accept': 'application/json',
                }
            });
            this.notifications = [];
            this.unreadNotifications = 0;
        } catch (e) {}
    }
}"
class="fixed bottom-6 right-6 z-50 flex flex-col items-end gap-3 pointer-events-none"
@keydown.escape.window="activeBubble = null">

    {{-- ==================== CỬA SỔ NỔI THÔNG BÁO ==================== --}}
    <div x-show="activeBubble === 'notif'"
         x-transition:enter="transition ease-out duration-200"
         x-transition:enter-start="opacity-0 translate-y-4 scale-95"
         x-transition:enter-end="opacity-100 translate-y-0 scale-100"
         x-transition:leave="transition ease-in duration-150"
         x-transition:leave-start="opacity-100 translate-y-0 scale-100"
         x-transition:leave-end="opacity-0 translate-y-4 scale-95"
         class="pointer-events-auto w-84 sm:w-96 rounded-2xl bg-white dark:bg-gray-900 border-2 border-gray-200 dark:border-gray-700 shadow-2xl overflow-hidden flex flex-col mb-1 text-gray-900 dark:text-gray-100"
         style="max-height: 520px; display: none;">

        {{-- Header Thông báo --}}
        <div class="px-4 py-3 bg-gradient-to-r from-amber-500 via-orange-500 to-amber-600 text-white flex items-center justify-between shrink-0 shadow-sm border-b border-orange-400/40">
            <div class="flex items-center gap-2">
                <div class="p-1 rounded-lg bg-white/20">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.3" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />
                    </svg>
                </div>
                <span class="font-bold text-sm">Thông báo mới</span>
                <template x-if="unreadNotifications > 0">
                    <span class="px-2 py-0.5 rounded-full text-[11px] bg-white text-orange-600 font-extrabold shadow-xs" x-text="unreadNotifications"></span>
                </template>
            </div>
            <div class="flex items-center gap-1.5">
                <template x-if="isAuth && notifications.length > 0">
                    <button type="button" @click="markAllNotifications()" class="text-[11px] font-medium px-2 py-0.5 rounded-md bg-white/20 hover:bg-white/30 text-white transition" title="Đánh dấu tất cả đã đọc">
                        Đã đọc hết
                    </button>
                </template>
                <button type="button" @click="activeBubble = null" class="p-1 rounded-lg hover:bg-white/20 text-white transition">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>
        </div>

        {{-- Body Thông báo (Mỗi thông báo nằm trong 1 khung riêng biệt) --}}
        <div class="p-3 overflow-y-auto flex-1 space-y-2.5 bg-gray-50/70 dark:bg-gray-950/50" style="max-height: 400px;">
            <template x-if="!isAuth">
                <div class="p-6 text-center text-sm space-y-3 rounded-xl border border-gray-200 dark:border-gray-800 bg-white dark:bg-gray-800">
                    <p class="text-gray-500 dark:text-gray-400">Vui lòng đăng nhập để nhận thông báo về câu trả lời và bình luận của bạn.</p>
                    <div class="flex items-center justify-center gap-2">
                        <a href="{{ route('login') }}" class="px-4 py-1.5 rounded-lg bg-orange-600 text-white font-semibold text-xs shadow-sm hover:bg-orange-700">Đăng nhập</a>
                        <a href="{{ route('register') }}" class="px-3 py-1.5 rounded-lg border border-gray-300 dark:border-gray-700 text-xs font-medium hover:bg-gray-100 dark:hover:bg-gray-800">Đăng ký</a>
                    </div>
                </div>
            </template>

            <template x-if="isAuth && loadingNotifications">
                <div class="py-10 text-center text-xs text-gray-400">Đang tải thông báo...</div>
            </template>

            <template x-if="isAuth && !loadingNotifications && notifications.length === 0">
                <div class="py-12 text-center space-y-2 rounded-xl border border-dashed border-gray-200 dark:border-gray-800 bg-white/60 dark:bg-gray-900/40">
                    <div class="text-3xl">🎉</div>
                    <p class="text-xs font-bold text-gray-800 dark:text-gray-200">Không có thông báo chưa đọc</p>
                    <p class="text-[11px] text-gray-400">Bạn đã cập nhật đầy đủ mọi thông tin!</p>
                </div>
            </template>

            {{-- Danh sách thông báo có KHUNG VIỀN RÕ RÀNG --}}
            <template x-if="isAuth && !loadingNotifications && notifications.length > 0">
                <div class="space-y-2">
                    <template x-for="item in notifications" :key="item.id">
                        <div @click="markNotification(item.id, item.data?.url)"
                             class="flex items-start gap-3 p-3 rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 hover:border-amber-400 dark:hover:border-amber-500 hover:shadow-md cursor-pointer transition text-xs relative group">

                            {{-- Biểu tượng theo loại thông báo --}}
                            <div class="w-7 h-7 rounded-lg flex items-center justify-center shrink-0 border mt-0.5"
                                 :class="{
                                     'bg-emerald-100 dark:bg-emerald-900/40 text-emerald-600 dark:text-emerald-400 border-emerald-200 dark:border-emerald-800/60': item.data?.type === 'accepted' || item.data?.type === 'friend_accepted' || item.data?.type === 'reputation_up',
                                     'bg-red-100 dark:bg-red-900/40 text-red-600 dark:text-red-400 border-red-200 dark:border-red-800/60': item.data?.type === 'reputation_deducted' || item.data?.type === 'content_removed' || item.data?.type === 'reported' || item.data?.type === 'moderation_report',
                                     'bg-amber-100 dark:bg-amber-900/40 text-amber-600 dark:text-amber-400 border-amber-200 dark:border-amber-800/60': !['accepted', 'friend_accepted', 'reputation_up', 'reputation_deducted', 'content_removed', 'reported', 'moderation_report'].includes(item.data?.type)
                                 }">
                                <span x-text="({
                                    accepted: '✓',
                                    answer: '💬',
                                    comment: '💭',
                                    reputation_up: '▲',
                                    reputation_deducted: '▼',
                                    content_removed: '🚫',
                                    reported: '⚠',
                                    moderation_report: '🛡',
                                    friend_request: '👥',
                                    friend_accepted: '🤝'
                                })[item.data?.type] || '🔔'"></span>
                            </div>

                            <div class="flex-1 min-w-0">
                                <div class="flex items-center justify-between gap-1">
                                    <p class="font-bold text-gray-900 dark:text-gray-100 truncate text-[12px]" x-text="item.data?.title || 'Thông báo'"></p>
                                    <span class="w-2 h-2 rounded-full bg-orange-500 shrink-0"></span>
                                </div>
                                <p class="text-gray-600 dark:text-gray-300 line-clamp-2 mt-1 text-[11px] leading-relaxed" x-text="item.data?.message || ''"></p>
                                <div class="flex items-center justify-between gap-1 mt-2 text-[10px] text-gray-400">
                                    <span x-text="item.created_at_human"></span>
                                    <span class="text-orange-500 font-semibold group-hover:underline">Xem chi tiết →</span>
                                </div>
                            </div>
                        </div>
                    </template>
                </div>
            </template>
        </div>

        {{-- Footer Thông báo --}}
        <template x-if="isAuth">
            <div class="px-4 py-2.5 border-t border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-900 text-center">
                <a href="{{ route('notifications.index') }}" class="text-xs font-bold text-orange-600 dark:text-orange-400 hover:underline inline-flex items-center gap-1">
                    <span>Xem toàn bộ lịch sử thông báo</span>
                    <span>→</span>
                </a>
            </div>
        </template>
    </div>

    {{-- ==================== CỬA SỔ NỔI CHAT RIÊNG ==================== --}}
    <div x-show="activeBubble === 'chat'"
         x-transition:enter="transition ease-out duration-200"
         x-transition:enter-start="opacity-0 translate-y-4 scale-95"
         x-transition:enter-end="opacity-100 translate-y-0 scale-100"
         x-transition:leave="transition ease-in duration-150"
         x-transition:leave-start="opacity-100 translate-y-0 scale-100"
         x-transition:leave-end="opacity-0 translate-y-4 scale-95"
         class="pointer-events-auto w-84 sm:w-96 rounded-2xl bg-white dark:bg-gray-900 border-2 border-gray-200 dark:border-gray-700 shadow-2xl overflow-hidden flex flex-col mb-1 text-gray-900 dark:text-gray-100"
         style="height: 530px; display: none;">

        {{-- 1. HEADER CHAT --}}
        <div class="px-4 py-3 bg-gradient-to-r from-blue-600 via-indigo-600 to-purple-600 text-white flex items-center justify-between shrink-0 shadow-sm border-b border-indigo-400/30">
            <div class="flex items-center gap-2 min-w-0">
                <template x-if="view === 'chat' || view === 'search'">
                    <button type="button" @click="view = 'conversations'; fetchConversations();" class="p-1 rounded-lg hover:bg-white/20 text-white transition -ml-1 mr-1" title="Quay lại danh sách hội thoại">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M15 19l-7-7 7-7"/></svg>
                    </button>
                </template>

                <template x-if="view === 'conversations'">
                    <div class="flex items-center gap-2">
                        <div class="p-1 rounded-lg bg-white/20">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.3" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z" />
                            </svg>
                        </div>
                        <span class="font-bold text-sm">Tin nhắn riêng</span>
                        <template x-if="unreadMessages > 0">
                            <span class="px-2 py-0.5 rounded-full text-[11px] bg-red-500 text-white font-extrabold shadow-xs" x-text="unreadMessages"></span>
                        </template>
                    </div>
                </template>

                <template x-if="view === 'chat' && activePartner">
                    <div class="flex items-center gap-2.5 min-w-0">
                        <div class="relative shrink-0">
                            <template x-if="activePartner.avatar_path">
                                <img :src="activePartner.avatar_path" class="w-7 h-7 rounded-full object-cover ring-2 ring-white/50">
                            </template>
                            <template x-if="!activePartner.avatar_path">
                                <div class="w-7 h-7 rounded-full bg-white/20 text-white font-bold flex items-center justify-center text-xs ring-2 ring-white/50" x-text="activePartner.name.charAt(0)"></div>
                            </template>
                            <span class="absolute -bottom-0.5 -right-0.5 w-2.5 h-2.5 rounded-full bg-emerald-400 border-2 border-indigo-700"></span>
                        </div>
                        <div class="min-w-0">
                            <p class="font-bold text-xs truncate leading-tight" x-text="activePartner.name"></p>
                            <p class="text-[10px] text-blue-100 truncate" x-text="activePartner.academic_title || ({ teacher: 'Giảng viên', moderator: 'Kiểm duyệt viên', admin: 'Quản trị viên', student: 'Sinh viên' }[activePartner.role] || '')"></p>
                        </div>
                    </div>
                </template>

                <template x-if="view === 'search'">
                    <span class="font-bold text-sm">Nhắn tin cho bạn mới</span>
                </template>
            </div>

            <div class="flex items-center gap-1.5 shrink-0">
                <template x-if="view === 'conversations' && isAuth">
                    <button type="button" @click="view = 'search'; searchQuery = ''; searchResults = []; $nextTick(() => $refs.userSearchInput.focus())" class="px-2 py-1 rounded-lg bg-white/20 hover:bg-white/30 text-white text-xs font-semibold flex items-center gap-1 transition" title="Tìm người để chat">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"/></svg>
                        <span>Tạo tin</span>
                    </button>
                </template>
                <template x-if="view === 'chat' && activePartner && isAuth">
                    <button type="button" @click="toggleBlockPartner()"
                            class="px-2 py-1 rounded-lg text-[11px] font-semibold transition"
                            :class="isBlockedByMe ? 'bg-emerald-500/80 hover:bg-emerald-500 text-white' : 'bg-white/15 hover:bg-red-500/80 text-white'"
                            x-text="isBlockedByMe ? 'Bỏ chặn' : 'Chặn'"></button>
                </template>
                <button type="button" @click="activeBubble = null" class="p-1 rounded-lg hover:bg-white/20 text-white transition">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>
        </div>

        {{-- 2. BODY CHAT --}}
        <div class="flex-1 flex flex-col min-h-0 bg-gray-50/70 dark:bg-gray-950/50">
            <template x-if="!isAuth">
                <div class="p-6 text-center text-sm space-y-3 my-auto rounded-xl border border-gray-200 dark:border-gray-800 bg-white dark:bg-gray-800 mx-4">
                    <div class="text-3xl">💬</div>
                    <p class="text-gray-700 dark:text-gray-200 font-bold">Đăng nhập để trao đổi học tập riêng</p>
                    <p class="text-gray-500 dark:text-gray-400 text-xs">Bạn có thể nhắn tin hỏi bài trực tiếp với bạn học và các thầy cô giảng viên.</p>
                    <div class="flex items-center justify-center gap-2 pt-2">
                        <a href="{{ route('login') }}" class="px-4 py-2 rounded-xl bg-blue-600 text-white font-semibold text-xs shadow-md hover:bg-blue-700">Đăng nhập</a>
                        <a href="{{ route('register') }}" class="px-4 py-2 rounded-xl border border-gray-300 dark:border-gray-600 text-xs font-semibold hover:bg-gray-100 dark:hover:bg-gray-700">Đăng ký</a>
                    </div>
                </div>
            </template>

            {{-- VIEW A: DANH SÁCH CUỘC HỘI THOẠI (CÁC MỤC ĐƯỢC TÁCH KHUNG RÕ RÀNG) --}}
            <template x-if="isAuth && view === 'conversations'">
                <div class="flex-1 flex flex-col min-h-0 p-3 space-y-2.5">

                    {{-- Ô lọc tìm kiếm trong danh sách đã chat --}}
                    <div class="relative shrink-0">
                        <input type="text"
                               x-model="filterConvText"
                               placeholder="Lọc cuộc trò chuyện..."
                               class="w-full text-xs rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 px-3 py-1.5 pl-8 focus:ring-1 focus:ring-blue-500 focus:border-blue-500 outline-none shadow-xs text-gray-900 dark:text-gray-100 placeholder-gray-400">
                        <svg class="w-3.5 h-3.5 text-gray-400 absolute left-2.5 top-2.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                    </div>

                    {{-- Danh sách hộp thư --}}
                    <div class="flex-1 overflow-y-auto space-y-2 pr-0.5">
                        <template x-if="chatError">
                            <p class="rounded-xl border border-red-200 bg-red-50 p-3 text-center text-xs text-red-700 dark:border-red-900 dark:bg-red-950/40 dark:text-red-300" role="alert" x-text="chatError"></p>
                        </template>

                        <template x-if="loadingConversations">
                            <div class="py-12 text-center text-xs text-gray-400">Đang tải cuộc trò chuyện...</div>
                        </template>

                        <template x-if="!loadingConversations && !chatError && conversations.length === 0">
                            <div class="py-12 text-center space-y-2.5 rounded-xl border border-dashed border-gray-200 dark:border-gray-800 bg-white/70 dark:bg-gray-900/50 p-4">
                                <div class="text-3xl">✉️</div>
                                <p class="text-xs font-bold text-gray-800 dark:text-gray-200">Chưa có tin nhắn riêng nào</p>
                                <p class="text-[11px] text-gray-400 max-w-xs mx-auto">Bấm nút "Tạo tin" ở trên hoặc vào trang cá nhân của bạn học để bắt đầu trao đổi!</p>
                                <button type="button" @click="view = 'search'" class="mt-2 inline-flex items-center gap-1 px-3.5 py-1.5 rounded-xl bg-blue-600 text-white text-xs font-semibold shadow-sm hover:bg-blue-700">
                                    <span>Tìm bạn học ngay</span>
                                </button>
                            </div>
                        </template>

                        {{-- TỪNG CUỘC TRÒ CHUYỆN ĐƯỢC TÁCH THÀNH 1 KHUNG RIÊNG BIỆT (CARD) --}}
                        <template x-if="!loadingConversations && conversations.length > 0">
                            <div class="space-y-2">
                                <template x-for="c in filteredConversations()" :key="c.partner.id">
                                    <div @click="openDirectChat(c.partner.id, c.partner.name)"
                                         class="flex items-center gap-3 p-3 rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 hover:border-blue-400 dark:hover:border-blue-500 hover:shadow-md cursor-pointer transition text-xs relative group"
                                         :class="{ 'border-l-4 border-l-blue-600 dark:border-l-blue-500 bg-blue-50/30 dark:bg-blue-950/20': c.unread_count > 0 }">

                                        {{-- Avatar người chat --}}
                                        <div class="relative shrink-0">
                                            <template x-if="c.partner.avatar_path">
                                                <img :src="c.partner.avatar_path" class="w-10 h-10 rounded-full object-cover border border-gray-200 dark:border-gray-700">
                                            </template>
                                            <template x-if="!c.partner.avatar_path">
                                                <div class="w-10 h-10 rounded-full bg-gradient-to-tr from-blue-500 via-indigo-600 to-purple-600 text-white font-bold flex items-center justify-center text-sm shadow-xs" x-text="c.partner.name.charAt(0)"></div>
                                            </template>
                                            <template x-if="c.unread_count > 0">
                                                <span class="absolute -top-1 -right-1 w-3 h-3 rounded-full bg-red-500 border-2 border-white dark:border-gray-900"></span>
                                            </template>
                                        </div>

                                        {{-- Chi tiết hội thoại --}}
                                        <div class="flex-1 min-w-0">
                                            <div class="flex items-center justify-between gap-1">
                                                <div class="flex items-center gap-1.5 min-w-0">
                                                    <span class="font-bold text-gray-900 dark:text-gray-100 truncate text-[12px]" x-text="c.partner.name"></span>
                                                    <template x-if="c.partner.role === 'teacher'">
                                                        <span class="px-1.5 py-0.2 rounded text-[9px] font-semibold bg-sky-100 dark:bg-sky-950 text-sky-700 dark:text-sky-300 border border-sky-200 dark:border-sky-800 shrink-0">
                                                            Giảng viên
                                                        </span>
                                                    </template>
                                                </div>
                                                <span class="text-[10px] text-gray-400 shrink-0 font-medium" x-text="c.last_message ? c.last_message.created_at_human : ''"></span>
                                            </div>

                                            <div class="flex items-center justify-between gap-1.5 mt-1">
                                                <p class="text-gray-500 dark:text-gray-400 truncate text-[11px]" :class="{ 'font-semibold text-gray-900 dark:text-gray-100': c.unread_count > 0 }">
                                                    <span class="text-gray-400" x-text="c.last_message && c.last_message.is_mine ? 'Bạn: ' : ''"></span>
                                                    <span x-text="c.last_message ? c.last_message.body : 'Chưa có tin nhắn'"></span>
                                                </p>
                                                <template x-if="c.unread_count > 0">
                                                    <span class="px-2 py-0.5 rounded-full text-[10px] bg-red-600 text-white font-black shrink-0 shadow-xs" x-text="c.unread_count"></span>
                                                </template>
                                            </div>
                                        </div>
                                    </div>
                                </template>
                            </div>
                        </template>
                        <template x-if="hasMoreConversations">
                            <button type="button" @click="fetchConversations(false)" :disabled="loadingMoreConversations"
                                    class="w-full rounded-lg border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 px-3 py-2 text-xs font-semibold text-blue-600 dark:text-blue-400 disabled:opacity-50">
                                <span x-text="loadingMoreConversations ? 'Đang tải...' : 'Tải thêm hội thoại'"></span>
                            </button>
                        </template>
                    </div>
                </div>
            </template>

            {{-- VIEW B: TÌM KIẾM THÀNH VIÊN ĐỂ CHAT --}}
            <template x-if="isAuth && view === 'search'">
                <div class="flex-1 flex flex-col p-3 space-y-3 overflow-hidden">
                    <div class="relative shrink-0">
                        <input x-ref="userSearchInput"
                               type="text"
                               x-model="searchQuery"
                               @input.debounce.300ms="searchUsers()"
                               placeholder="Gõ tên sinh viên hoặc giảng viên..."
                               class="w-full text-xs rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 px-3 py-2 pl-8 focus:ring-1 focus:ring-blue-500 focus:border-blue-500 outline-none shadow-xs text-gray-900 dark:text-gray-100 placeholder-gray-400">
                        <svg class="w-4 h-4 text-gray-400 absolute left-2.5 top-2.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                    </div>

                    <div class="flex-1 overflow-y-auto space-y-2">
                        <template x-if="isSearching">
                            <div class="py-8 text-center text-xs text-gray-400">Đang tìm kiếm thành viên...</div>
                        </template>

                        <template x-if="!isSearching && searchQuery && searchResults.length === 0">
                            <div class="py-8 text-center text-xs text-gray-400">Không tìm thấy thành viên phù hợp.</div>
                        </template>

                        <template x-for="u in searchResults" :key="u.id">
                            <div @click="openDirectChat(u.id, u.name)"
                                 class="flex items-center gap-3 p-3 rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 hover:border-blue-400 dark:hover:border-blue-500 hover:shadow-md cursor-pointer transition">
                                <template x-if="u.avatar_path">
                                    <img :src="u.avatar_path" class="w-9 h-9 rounded-full object-cover shrink-0 border border-gray-200 dark:border-gray-700">
                                </template>
                                <template x-if="!u.avatar_path">
                                    <div class="w-9 h-9 rounded-full bg-gradient-to-tr from-blue-500 to-indigo-600 text-white font-bold flex items-center justify-center text-xs shrink-0" x-text="u.name.charAt(0)"></div>
                                </template>
                                <div class="min-w-0 flex-1">
                                    <p class="font-bold text-xs truncate text-gray-900 dark:text-gray-100" x-text="u.name"></p>
                                    <p class="text-[10px] text-gray-400 truncate mt-0.5" x-text="u.academic_title || ({ teacher: 'Giảng viên', moderator: 'Kiểm duyệt viên', admin: 'Quản trị viên', student: 'Sinh viên' }[u.role] || '')"></p>
                                </div>
                                <span class="px-2.5 py-1 rounded-lg bg-blue-50 dark:bg-blue-950/60 text-blue-600 dark:text-blue-400 border border-blue-200 dark:border-blue-800 text-[11px] font-bold shrink-0">
                                    Nhắn tin
                                </span>
                            </div>
                        </template>
                    </div>
                </div>
            </template>

            {{-- VIEW C: CỬA SỔ CHAT TRỰC TIẾP --}}
            <template x-if="isAuth && view === 'chat'">
                <div class="flex-1 flex flex-col min-h-0">
                    {{-- Khung cuộn tin nhắn có viền phân cách --}}
                    <div x-ref="chatMessagesContainer" class="flex-1 overflow-y-auto p-3 space-y-2.5">
                        <template x-if="!loadingMessages && hasMoreMessages">
                            <div class="text-center pb-1">
                                <button type="button" @click="loadOlderMessages()" :disabled="loadingOlderMessages"
                                        class="px-3 py-1 rounded-full text-[11px] font-semibold bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 text-blue-600 dark:text-blue-400 hover:bg-blue-50 transition">
                                    <span x-text="loadingOlderMessages ? 'Đang tải...' : 'Tải tin nhắn cũ hơn'"></span>
                                </button>
                            </div>
                        </template>

                        <template x-if="loadingMessages">
                            <div class="py-12 text-center text-xs text-gray-400">Đang tải cuộc trò chuyện...</div>
                        </template>

                        <template x-if="!loadingMessages && messages.length === 0">
                            <div class="py-12 text-center space-y-1.5 rounded-xl border border-dashed border-gray-200 dark:border-gray-800 bg-white/60 dark:bg-gray-900/40 p-4">
                                <div class="text-3xl">👋</div>
                                <p class="text-xs font-bold text-gray-800 dark:text-gray-200">Bắt đầu trò chuyện!</p>
                                <p class="text-[11px] text-gray-400">Hãy gửi lời chào đầu tiên để cùng thảo luận học tập.</p>
                            </div>
                        </template>

                        <template x-for="m in messages" :key="m.id">
                            <div class="flex flex-col" :class="m.is_mine ? 'items-end' : 'items-start'">
                                <div class="max-w-[82%] rounded-2xl px-3.5 py-2 text-xs leading-relaxed shadow-xs"
                                     :class="m.is_mine
                                        ? 'bg-gradient-to-r from-blue-600 via-indigo-600 to-blue-700 text-white rounded-br-xs'
                                        : 'bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 text-gray-900 dark:text-gray-100 rounded-bl-xs'">
                                    <p class="whitespace-pre-wrap break-words" x-text="m.body"></p>
                                </div>
                                <div class="flex items-center gap-2 mt-1 px-1">
                                    <span class="text-[9px] text-gray-400 font-medium" x-text="m.created_at_human"></span>
                                    <template x-if="m.is_mine">
                                        <button type="button" @click.stop="recallMessage(m.id)"
                                                class="text-[9px] text-gray-400 hover:text-red-500 dark:hover:text-red-400 transition-colors">
                                            Thu hồi
                                        </button>
                                    </template>
                                    <template x-if="!m.is_mine && !m.is_reported">
                                        <button type="button" @click.stop="reportMessage(m.id)"
                                                class="text-[9px] text-gray-400 hover:text-red-600 dark:hover:text-red-400">
                                            Báo cáo
                                        </button>
                                    </template>
                                    <template x-if="m.is_reported">
                                        <span class="text-[9px] text-amber-600 dark:text-amber-400">Đã báo cáo</span>
                                    </template>
                                </div>
                            </div>
                        </template>
                    </div>

                    {{-- Ô nhập tin nhắn có khung viền rõ ràng --}}
                    <div class="p-2.5 bg-white dark:bg-gray-900 border-t border-gray-200 dark:border-gray-700 shrink-0">
                        <template x-if="activePartner?.is_banned">
                            <p class="text-center text-[11px] text-amber-600 dark:text-amber-400 font-medium py-1">Tài khoản này đang bị tạm khóa, không thể nhắn tin.</p>
                        </template>
                        <template x-if="!activePartner?.is_banned && (isBlockedByMe || hasBlockedMe)">
                            <p class="text-center text-[11px] text-red-600 dark:text-red-400 font-medium py-1"
                               x-text="isBlockedByMe ? 'Bạn đã chặn người dùng này. Bấm \"Bỏ chặn\" ở trên để nhắn lại.' : 'Bạn không thể gửi tin nhắn cho người dùng này.'"></p>
                        </template>
                        <template x-if="chatError">
                            <p class="text-[11px] text-red-600 dark:text-red-400 font-medium mb-1.5" x-text="chatError"></p>
                        </template>
                        <form x-show="!activePartner?.is_banned && !isBlockedByMe && !hasBlockedMe" @submit.prevent="sendMessage()" class="flex items-center gap-2">
                            <input type="text"
                                   x-model="newMessage"
                                   placeholder="Nhập tin nhắn..."
                                   class="flex-1 text-xs rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 px-3.5 py-2.5 focus:bg-white dark:focus:bg-gray-800 focus:ring-1 focus:ring-blue-500 outline-none text-gray-900 dark:text-gray-100">
                            <button type="submit"
                                    :disabled="!newMessage.trim() || sendingMessage"
                                    class="p-2.5 rounded-xl bg-blue-600 text-white hover:bg-blue-700 disabled:opacity-50 transition shadow-sm shrink-0"
                                    title="Gửi tin nhắn">
                                <svg class="w-4 h-4 transform rotate-90" fill="currentColor" viewBox="0 0 20 20">
                                    <path d="M10.894 2.553a1 1 0 00-1.788 0l-7 14a1 1 0 001.169 1.409l5-1.429A1 1 0 009 15.571V11a1 1 0 112 0v4.571a1 1 0 00.725.962l5 1.428a1 1 0 001.17-1.408l-7-14z"/>
                                </svg>
                            </button>
                        </form>
                    </div>
                </div>
            </template>
        </div>
    </div>

    {{-- ==================== CẶP BONG BÓNG GÓC PHẢI DƯỚI ==================== --}}
    <div class="flex flex-col items-center gap-3 pointer-events-auto">
        {{-- BONG BÓNG 1: THÔNG BÁO (NOTIFICATION BUBBLE) --}}
        <button type="button"
                @click="toggleBubble('notif')"
                class="relative w-12 h-12 sm:w-13 sm:h-13 rounded-full shadow-xl flex items-center justify-center bg-gradient-to-tr from-amber-500 to-orange-500 hover:from-amber-600 hover:to-orange-600 text-white transition-all transform hover:scale-105 active:scale-95 focus:outline-none focus:ring-4 focus:ring-orange-300/40"
                :class="{ 'ring-4 ring-orange-400/60 scale-105': activeBubble === 'notif' }"
                title="Thông báo của bạn"
                aria-label="Mở bảng thông báo">
            <svg class="w-5 h-5 sm:w-6 sm:h-6" :class="{ 'animate-bounce': unreadNotifications > 0 }" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />
            </svg>
            <template x-if="unreadNotifications > 0">
                <span class="absolute -top-1 -right-1 flex h-5 min-w-5 px-1 items-center justify-center rounded-full bg-red-600 text-[10px] font-black text-white ring-2 ring-white dark:ring-gray-900 shadow-md animate-pulse"
                      x-text="unreadNotifications > 99 ? '99+' : unreadNotifications">
                </span>
            </template>
        </button>

        {{-- BONG BÓNG 2: NHẮN TIN (CHAT BUBBLE) --}}
        <button type="button"
                @click="toggleBubble('chat')"
                class="relative w-13 h-13 sm:w-14 sm:h-14 rounded-full shadow-2xl flex items-center justify-center bg-gradient-to-tr from-blue-600 via-indigo-600 to-purple-600 hover:from-blue-700 hover:to-indigo-700 text-white transition-all transform hover:scale-105 active:scale-95 focus:outline-none focus:ring-4 focus:ring-blue-300/40"
                :class="{ 'ring-4 ring-indigo-400/60 scale-105': activeBubble === 'chat' }"
                title="Nhắn tin riêng"
                aria-label="Mở cửa sổ nhắn tin">
            <svg class="w-6 h-6 sm:w-7 sm:h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z" />
            </svg>
            <template x-if="unreadMessages > 0">
                <span class="absolute -top-1 -right-1 flex h-5 min-w-5 px-1 items-center justify-center rounded-full bg-red-600 text-[10px] font-black text-white ring-2 ring-white dark:ring-gray-900 shadow-md animate-pulse"
                      x-text="unreadMessages > 99 ? '99+' : unreadMessages">
                </span>
            </template>
        </button>
    </div>
</div>
