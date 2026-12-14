<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class NotificationController extends Controller
{
    public function index(Request $r)
    {
        $notifications = $r->user()->notifications()->paginate(15);
        return view('notifications.index', compact('notifications'));
    }

    public function markAsRead(Request $r, string $id)
    {
        $notification = $r->user()->notifications()->where('id', $id)->firstOrFail();
        $notification->markAsRead();

        if ($r->expectsJson() || $r->ajax()) {
            return response()->json(['success' => true]);
        }

        $url = $notification->data['url'] ?? route('notifications.index');
        return redirect($url);
    }

    public function markAllAsRead(Request $r)
    {
        $r->user()->unreadNotifications->markAsRead();

        if ($r->expectsJson() || $r->ajax()) {
            return response()->json(['success' => true]);
        }

        return back()->with('status', 'Đã đánh dấu tất cả thông báo là đã đọc.');
    }

    public function unread(Request $r)
    {
        $user = $r->user();
        $unreadCount = $user->unreadNotifications()->count();
        $latest = $user->unreadNotifications()->take(10)->get()->map(function ($n) {
            return [
                'id' => $n->id,
                'data' => $n->data,
                'read_at' => $n->read_at,
                'created_at_human' => $n->created_at->diffForHumans(),
            ];
        });

        return response()->json([
            'unread_count' => $unreadCount,
            'notifications' => $latest,
        ]);
    }
}
