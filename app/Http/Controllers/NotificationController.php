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

        return redirect($this->localNotificationUrl($notification->data['url'] ?? null));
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
            $data = $n->data;
            if (isset($data['url'])) {
                $data['url'] = $this->localNotificationUrl($data['url']);
            }

            return [
                'id' => $n->id,
                'data' => $data,
                'read_at' => $n->read_at,
                'created_at_human' => $n->created_at->diffForHumans(),
            ];
        });

        return response()->json([
            'unread_count' => $unreadCount,
            'notifications' => $latest,
        ]);
    }

    private function localNotificationUrl(mixed $url): string
    {
        if (! is_string($url) || $url === '') {
            return route('notifications.index', [], false);
        }

        $parts = parse_url($url);
        if ($parts === false
            || ! isset($parts['path'])
            || ! str_starts_with($parts['path'], '/')
            || str_starts_with($parts['path'], '//')
            || str_contains($parts['path'], '\\')) {
            return route('notifications.index', [], false);
        }

        return $parts['path']
            . (isset($parts['query']) ? '?' . $parts['query'] : '')
            . (isset($parts['fragment']) ? '#' . $parts['fragment'] : '');
    }
}
