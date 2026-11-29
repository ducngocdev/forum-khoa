<?php

namespace App\Http\Controllers;

use App\Models\DirectMessage;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ChatController extends Controller
{
    /** Lấy danh sách các cuộc hội thoại gần đây */
    public function conversations(Request $r): JsonResponse
    {
        $userId = $r->user()->id;

        $partnerIds = DirectMessage::where('sender_id', $userId)
            ->pluck('receiver_id')
            ->merge(DirectMessage::where('receiver_id', $userId)->pluck('sender_id'))
            ->unique()
            ->values();

        $partners = User::whereIn('id', $partnerIds)->get()->keyBy('id');

        $conversations = $partnerIds->map(function ($partnerId) use ($userId, $partners) {
            $partner = $partners->get($partnerId);
            if (!$partner) return null;

            $lastMessage = DirectMessage::betweenUsers($userId, $partnerId)->latest()->first();
            $unreadCount = DirectMessage::where('sender_id', $partnerId)
                ->where('receiver_id', $userId)
                ->whereNull('read_at')
                ->count();

            return [
                'partner' => [
                    'id' => $partner->id,
                    'name' => $partner->name,
                    'avatar_path' => $partner->avatar_path ? asset('storage/' . $partner->avatar_path) : null,
                    'role' => $partner->role,
                    'academic_title' => $partner->academic_title,
                ],
                'last_message' => $lastMessage ? [
                    'body' => $lastMessage->body,
                    'is_mine' => $lastMessage->sender_id === $userId,
                    'created_at_human' => $lastMessage->created_at->diffForHumans(),
                    'created_at' => $lastMessage->created_at->toIso8601String(),
                ] : null,
                'unread_count' => $unreadCount,
            ];
        })->filter()->sortByDesc(fn ($c) => $c['last_message']['created_at'] ?? '')->values();

        return response()->json(['conversations' => $conversations]);
    }

    /** Lấy lịch sử tin nhắn với 1 người và đánh dấu đã đọc */
    public function messages(Request $r, User $partner): JsonResponse
    {
        $userId = $r->user()->id;
        abort_if($partner->id === $userId, 422, 'Không thể xem tin nhắn với chính mình.');

        // Đánh dấu các tin nhắn đối phương gửi cho mình là đã đọc
        DirectMessage::where('sender_id', $partner->id)
            ->where('receiver_id', $userId)
            ->whereNull('read_at')
            ->update(['read_at' => now()]);

        $messages = DirectMessage::betweenUsers($userId, $partner->id)
            ->orderBy('created_at', 'asc')
            ->limit(100)
            ->get()
            ->map(fn (DirectMessage $m) => [
                'id' => $m->id,
                'sender_id' => $m->sender_id,
                'body' => $m->body,
                'is_mine' => $m->sender_id === $userId,
                'created_at_human' => $m->created_at->format('H:i, d/m'),
                'read' => $m->read_at !== null,
            ]);

        return response()->json([
            'partner' => [
                'id' => $partner->id,
                'name' => $partner->name,
                'avatar_path' => $partner->avatar_path ? asset('storage/' . $partner->avatar_path) : null,
                'role' => $partner->role,
                'academic_title' => $partner->academic_title,
                'profile_url' => route('users.show', $partner),
            ],
            'messages' => $messages,
        ]);
    }

    /** Gửi tin nhắn mới cho 1 người */
    public function send(Request $r, User $partner): JsonResponse
    {
        $userId = $r->user()->id;
        abort_if($partner->id === $userId, 422, 'Không thể gửi tin nhắn cho chính mình.');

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

    /** Lấy số lượng chưa đọc của cả Tin nhắn và Thông báo để đồng bộ bong bóng */
    public function unreadCounts(Request $r): JsonResponse
    {
        return response()->json([
            'unread_messages' => $r->user()->unreadMessagesCount(),
            'unread_notifications' => $r->user()->unreadNotifications()->count(),
        ]);
    }

    /** Tìm kiếm thành viên để mở cuộc trò chuyện mới */
    public function searchUsers(Request $r): JsonResponse
    {
        $term = trim((string) $r->query('q', ''));
        if (mb_strlen($term) < 1) {
            return response()->json(['users' => []]);
        }

        $users = User::where('id', '!=', $r->user()->id)
            ->where('is_banned', false)
            ->where('name', 'like', '%' . $term . '%')
            ->limit(10)
            ->get(['id', 'name', 'avatar_path', 'role', 'academic_title'])
            ->map(fn (User $u) => [
                'id' => $u->id,
                'name' => $u->name,
                'avatar_path' => $u->avatar_path ? asset('storage/' . $u->avatar_path) : null,
                'role' => $u->role,
                'academic_title' => $u->academic_title,
            ]);

        return response()->json(['users' => $users]);
    }
}
