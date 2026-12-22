<?php

namespace App\Http\Controllers;

use App\Models\{DirectMessage, Report, User, UserBlock};
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ChatController extends Controller
{
    /** Lấy danh sách các cuộc hội thoại gần đây */
    public function conversations(Request $r): JsonResponse
    {
        $userId = $r->user()->id;
        $page = max(1, $r->integer('page', 1));
        $sub = DB::table('direct_messages')
            ->selectRaw('CASE WHEN sender_id = ? THEN receiver_id ELSE sender_id END AS partner_id', [$userId])
            ->addSelect('id')
            ->selectRaw('CASE WHEN receiver_id = ? AND read_at IS NULL THEN 1 ELSE 0 END AS is_unread', [$userId])
            ->where('is_hidden', false)
            ->where(function ($query) use ($userId) {
                $query->where('sender_id', $userId)->orWhere('receiver_id', $userId);
            });

        $conversationStats = DB::query()
            ->fromSub($sub, 'dm')
            ->select('partner_id')
            ->selectRaw('MAX(id) AS last_message_id')
            ->selectRaw('SUM(is_unread) AS unread_count')
            ->groupBy('partner_id')
            ->orderByDesc('last_message_id')
            ->paginate(30, ['*'], 'page', $page);

        $pageStats = $conversationStats->getCollection();
        $partnerIds = $pageStats->pluck('partner_id');
        $partners = User::whereIn('id', $partnerIds)->get()->keyBy('id');
        $lastMessages = DirectMessage::whereIn('id', $pageStats->pluck('last_message_id'))
            ->get()
            ->keyBy('id');
        $blockedPartnerIds = UserBlock::query()
            ->where(function ($query) use ($userId, $partnerIds) {
                $query->where('blocker_id', $userId)->whereIn('blocked_id', $partnerIds);
            })
            ->orWhere(function ($query) use ($userId, $partnerIds) {
                $query->where('blocked_id', $userId)->whereIn('blocker_id', $partnerIds);
            })
            ->get(['blocker_id', 'blocked_id'])
            ->map(fn (UserBlock $block) => $block->blocker_id === $userId ? $block->blocked_id : $block->blocker_id)
            ->flip();

        $conversations = $pageStats->map(function ($stats) use ($userId, $partners, $lastMessages, $blockedPartnerIds) {
            $partnerId = $stats->partner_id;
            $partner = $partners->get($partnerId);
            if (! $partner) {
                return null;
            }

            $lastMessage = $lastMessages->get($stats->last_message_id);

            return [
                'partner' => [
                    'id' => $partner->id,
                    'name' => $partner->name,
                    'avatar_path' => $partner->avatar_path ? asset('storage/' . $partner->avatar_path) : null,
                    'role' => $partner->role_assigned ? $partner->role : null,
                    'academic_title' => $partner->academic_title,
                    'is_banned' => (bool) $partner->is_banned,
                    'is_blocked' => $blockedPartnerIds->has($partnerId),
                ],
                'last_message' => $lastMessage ? [
                    'body' => $lastMessage->body,
                    'is_mine' => $lastMessage->sender_id === $userId,
                    'created_at_human' => $lastMessage->created_at->diffForHumans(),
                    'created_at' => $lastMessage->created_at->toIso8601String(),
                ] : null,
                'unread_count' => (int) $stats->unread_count,
            ];
        })->filter()->sortByDesc(fn ($c) => $c['last_message']['created_at'] ?? '')->values();

        return response()->json([
            'conversations' => $conversations,
            'has_more' => $conversationStats->hasMorePages(),
            'next_page' => $conversationStats->hasMorePages() ? $conversationStats->currentPage() + 1 : null,
        ]);
    }

    /** Lấy lịch sử tin nhắn với 1 người (hỗ trợ phân trang before_id) và đánh dấu đã đọc */
    public function messages(Request $r, User $partner): JsonResponse
    {
        $userId = $r->user()->id;
        abort_if($partner->id === $userId, 422, 'Không thể xem tin nhắn với chính mình.');

        $beforeId = $r->integer('before_id');

        if ($beforeId <= 0) {
            DirectMessage::where('sender_id', $partner->id)
                ->where('receiver_id', $userId)
                ->where('is_hidden', false)
                ->whereNull('read_at')
                ->update(['read_at' => now()]);
        }

        $batch = DirectMessage::betweenUsers($userId, $partner->id)
            ->where('is_hidden', false)
            ->when($beforeId > 0, fn ($query) => $query->where('id', '<', $beforeId))
            ->orderByDesc('id')
            ->limit(31)
            ->get();

        $hasMore = $batch->count() > 30;
        $reportedIds = Report::query()
            ->where('reporter_id', $userId)
            ->where('reportable_type', DirectMessage::class)
            ->where('status', 'pending')
            ->whereIn('reportable_id', $batch->pluck('id'))
            ->pluck('reportable_id')
            ->flip();
        $messages = $batch->take(30)->reverse()->values()->map(fn (DirectMessage $m) => [
            'id' => $m->id,
            'sender_id' => $m->sender_id,
            'body' => $m->body,
            'is_mine' => $m->sender_id === $userId,
            'is_reported' => $reportedIds->has($m->id),
            'created_at_human' => $m->created_at->format('H:i, d/m'),
            'read' => $m->read_at !== null,
        ]);

        $isBlockedByMe = UserBlock::where('blocker_id', $userId)->where('blocked_id', $partner->id)->exists();
        $hasBlockedMe = UserBlock::where('blocker_id', $partner->id)->where('blocked_id', $userId)->exists();

        return response()->json([
            'partner' => [
                'id' => $partner->id,
                'name' => $partner->name,
                'avatar_path' => $partner->avatar_path ? asset('storage/' . $partner->avatar_path) : null,
                'role' => $partner->role_assigned ? $partner->role : null,
                'academic_title' => $partner->academic_title,
                'profile_url' => route('users.show', $partner),
                'is_banned' => (bool) $partner->is_banned,
            ],
            'messages' => $messages,
            'has_more' => $hasMore,
            'oldest_id' => $messages->first()['id'] ?? null,
            'is_blocked_by_me' => $isBlockedByMe,
            'has_blocked_me' => $hasBlockedMe,
        ]);
    }

    /** Gửi tin nhắn mới cho 1 người */
    public function send(Request $r, User $partner): JsonResponse
    {
        $userId = $r->user()->id;
        abort_if($partner->id === $userId, 422, 'Không thể gửi tin nhắn cho chính mình.');
        abort_if($partner->is_banned, 422, 'Tài khoản người nhận hiện đang bị tạm khóa.');
        abort_if(UserBlock::existsBetween($userId, $partner->id), 403, 'Không thể gửi tin nhắn do một trong hai người đã chặn liên lạc.');

        $d = $r->validate([
            'body' => 'required|string|min:1|max:2000',
        ]);

        $message = DirectMessage::create([
            'sender_id' => $userId,
            'receiver_id' => $partner->id,
            'body' => trim($d['body']),
        ]);

        return response()->json([
            'success' => true,
            'message' => [
                'id' => $message->id,
                'sender_id' => $message->sender_id,
                'body' => $message->body,
                'is_mine' => true,
                'created_at_human' => $message->created_at->format('H:i, d/m'),
                'read' => false,
            ],
        ]);
    }

    /** Thu hồi (ẩn) tin nhắn do chính người dùng đã gửi */
    public function destroy(Request $r, DirectMessage $message): JsonResponse
    {
        abort_unless($message->sender_id === $r->user()->id, 403, 'Bạn chỉ có thể thu hồi tin nhắn của chính mình.');
        abort_if($message->is_hidden, 404, 'Tin nhắn đã được thu hồi.');

        $message->update(['is_hidden' => true]);

        return response()->json([
            'success' => true,
            'message_id' => $message->id,
        ]);
    }

    public function block(Request $r, User $user): JsonResponse|RedirectResponse
    {
        $currentUser = $r->user();
        abort_if($currentUser->id === $user->id, 422, 'Không thể tự chặn chính mình.');

        UserBlock::firstOrCreate([
            'blocker_id' => $currentUser->id,
            'blocked_id' => $user->id,
        ]);

        if ($r->expectsJson() || $r->ajax()) {
            return response()->json(['success' => true, 'is_blocked_by_me' => true]);
        }

        return back()->with('status', "Đã chặn tin nhắn từ {$user->name}.");
    }

    public function unblock(Request $r, User $user): JsonResponse|RedirectResponse
    {
        UserBlock::where('blocker_id', $r->user()->id)
            ->where('blocked_id', $user->id)
            ->delete();

        if ($r->expectsJson() || $r->ajax()) {
            return response()->json(['success' => true, 'is_blocked_by_me' => false]);
        }

        return back()->with('status', "Đã bỏ chặn {$user->name}.");
    }

    /** Lấy số lượng chưa đọc của cả Tin nhắn và Thông báo để đồng bộ bong bóng */
    public function unreadCounts(Request $r): JsonResponse|RedirectResponse
    {
        if (! $r->expectsJson()) {
            return redirect()->route('questions.index');
        }

        return response()->json([
            'unread_messages' => $r->user()->unreadMessagesCount(),
            'unread_notifications' => $r->user()->unreadNotifications()->count(),
        ]);
    }

    /** Tìm kiếm thành viên để mở cuộc trò chuyện mới */
    public function searchUsers(Request $r): JsonResponse
    {
        $userId = $r->user()->id;
        $term = trim((string) $r->query('q', ''));
        if (mb_strlen($term) < 1) {
            return response()->json(['users' => []]);
        }

        $blockedIds = UserBlock::where('blocker_id', $userId)->pluck('blocked_id')
            ->merge(UserBlock::where('blocked_id', $userId)->pluck('blocker_id'))
            ->unique()
            ->all();

        $users = User::where('id', '!=', $userId)
            ->where('is_banned', false)
            ->whereNotIn('id', $blockedIds)
            ->where('name', 'like', '%' . $term . '%')
            ->limit(10)
            ->get(['id', 'name', 'avatar_path', 'role', 'role_assigned', 'academic_title'])
            ->map(fn (User $u) => [
                'id' => $u->id,
                'name' => $u->name,
                'avatar_path' => $u->avatar_path ? asset('storage/' . $u->avatar_path) : null,
                'role' => $u->role_assigned ? $u->role : null,
                'academic_title' => $u->academic_title,
            ]);

        return response()->json(['users' => $users]);
    }
}
