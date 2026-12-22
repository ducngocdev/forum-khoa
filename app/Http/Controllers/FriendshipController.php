<?php

namespace App\Http\Controllers;

use App\Models\Friendship;
use App\Models\User;
use App\Notifications\FriendAcceptedNotification;
use App\Notifications\FriendRequestNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class FriendshipController extends Controller
{
    /**
     * Danh sách bạn bè, lời mời, và gợi ý kết bạn
     */
    public function index(Request $request): View
    {
        $user = $request->user();
        $tab = $request->query('tab', 'friends');
        $q = trim((string) $request->query('q', ''));

        $friendsCount = $user->friendsCount();
        $requestsCount = $user->pendingReceivedRequestsCount();
        $sentCount = $user->sentFriendRequests()->where('status', 'pending')->count();

        $friends = null;
        $receivedRequests = null;
        $sentRequests = null;
        $suggestions = null;

        if ($tab === 'requests') {
            $receivedRequests = Friendship::with('user')
                ->where('friend_id', $user->id)
                ->where('status', 'pending')
                ->when($q, function ($query) use ($q) {
                    $query->whereHas('user', fn ($sub) => $sub->where('name', 'like', "%{$q}%"));
                })
                ->latest()
                ->paginate(12)
                ->withQueryString();
        } elseif ($tab === 'sent') {
            $sentRequests = Friendship::with('friend')
                ->where('user_id', $user->id)
                ->where('status', 'pending')
                ->when($q, function ($query) use ($q) {
                    $query->whereHas('friend', fn ($sub) => $sub->where('name', 'like', "%{$q}%"));
                })
                ->latest()
                ->paginate(12)
                ->withQueryString();
        } elseif ($tab === 'suggestions') {
            $excludeIds = array_unique(array_merge(
                [$user->id],
                $user->getFriendIds(),
                Friendship::where('user_id', $user->id)->pluck('friend_id')->all(),
                Friendship::where('friend_id', $user->id)->pluck('user_id')->all()
            ));

            $suggestions = User::whereNotIn('id', $excludeIds)
                ->where('is_banned', false)
                ->when($q, fn ($query) => $query->where('name', 'like', "%{$q}%"))
                ->when($user->class_name, function ($query) use ($user) {
                    $query->orderByRaw("CASE WHEN class_name = ? THEN 0 ELSE 1 END", [$user->class_name]);
                })
                ->orderByDesc('reputation')
                ->paginate(12)
                ->withQueryString();
        } else {
            $tab = 'friends';
            $friends = $user->friendsQuery()
                ->when($q, fn ($query) => $query->where('name', 'like', "%{$q}%"))
                ->orderBy('name')
                ->paginate(12)
                ->withQueryString();
        }

        return view('friends.index', compact(
            'tab',
            'q',
            'friendsCount',
            'requestsCount',
            'sentCount',
            'friends',
            'receivedRequests',
            'sentRequests',
            'suggestions'
        ));
    }

    /**
     * Gửi lời mời kết bạn
     */
    public function sendRequest(Request $request, User $user): RedirectResponse
    {
        $currentUser = $request->user();

        if ($currentUser->id === $user->id) {
            return back()->with('error', 'Bạn không thể gửi lời mời kết bạn cho chính mình.');
        }

        if ($user->is_banned) {
            return back()->with('error', 'Tài khoản người dùng này đang bị tạm khóa.');
        }

        if ($currentUser->isBlockedWith($user)) {
            return back()->with('error', 'Không thể gửi lời mời kết bạn do một trong hai người đã chặn liên lạc.');
        }

        $existing = Friendship::between($currentUser->id, $user->id)->first();

        if ($existing) {
            if ($existing->status === 'accepted') {
                return back()->with('info', 'Hai bạn đã là bạn bè rồi.');
            }

            if ($existing->user_id === $currentUser->id) {
                return back()->with('info', 'Bạn đã gửi lời mời kết bạn trước đó rồi.');
            }

            // Nếu người kia đã từng gửi lời mời cho mình thì tự động chấp nhận luôn
            $existing->update(['status' => 'accepted']);
            $user->notify(new FriendAcceptedNotification($currentUser));

            return back()->with('status', 'Đã chấp nhận lời mời kết bạn từ ' . $user->name . '!');
        }

        Friendship::create([
            'user_id' => $currentUser->id,
            'friend_id' => $user->id,
            'status' => 'pending',
        ]);

        $user->notify(new FriendRequestNotification($currentUser));

        return back()->with('status', 'Đã gửi lời mời kết bạn tới ' . $user->name . '.');
    }

    /**
     * Chấp nhận lời mời kết bạn
     */
    public function acceptRequest(Request $request, User $user): Response
    {
        $currentUser = $request->user();

        if ($user->is_banned) {
            return $this->friendRequestResponse($request, 'Tài khoản người dùng này đang bị tạm khóa.', true, 422);
        }

        if ($currentUser->isBlockedWith($user)) {
            return $this->friendRequestResponse($request, 'Không thể chấp nhận kết bạn do đang có chặn liên lạc.', true, 422);
        }

        $friendship = Friendship::where('user_id', $user->id)
            ->where('friend_id', $currentUser->id)
            ->where('status', 'pending')
            ->first();

        if (!$friendship) {
            return $this->friendRequestResponse($request, 'Không tìm thấy lời mời kết bạn tương ứng.', true, 404);
        }

        $friendship->update(['status' => 'accepted']);

        $user->notify(new FriendAcceptedNotification($currentUser));

        return $this->friendRequestResponse($request, 'Bạn và ' . $user->name . ' hiện đã trở thành bạn bè!');
    }

    /**
     * Từ chối lời mời kết bạn
     */
    public function declineRequest(Request $request, User $user): Response
    {
        $currentUser = $request->user();

        $friendship = Friendship::where('user_id', $user->id)
            ->where('friend_id', $currentUser->id)
            ->where('status', 'pending')
            ->first();

        if ($friendship) {
            $friendship->delete();
        }

        return $this->friendRequestResponse($request, 'Đã từ chối lời mời kết bạn từ ' . $user->name . '.');
    }

    private function friendRequestResponse(
        Request $request,
        string $message,
        bool $isError = false,
        int $status = 200
    ): Response {
        if ($request->expectsJson()) {
            return response()->json(['message' => $message], $status);
        }

        return back()->with($isError ? 'error' : 'status', $message);
    }

    /**
     * Hủy lời mời kết bạn đã gửi
     */
    public function cancelRequest(Request $request, User $user): RedirectResponse
    {
        $currentUser = $request->user();

        $friendship = Friendship::where('user_id', $currentUser->id)
            ->where('friend_id', $user->id)
            ->where('status', 'pending')
            ->first();

        if ($friendship) {
            $friendship->delete();
        }

        return back()->with('status', 'Đã hủy lời mời kết bạn tới ' . $user->name . '.');
    }

    /**
     * Hủy kết bạn
     */
    public function unfriend(Request $request, User $user): RedirectResponse
    {
        $currentUser = $request->user();

        $friendship = Friendship::between($currentUser->id, $user->id)
            ->where('status', 'accepted')
            ->first();

        if ($friendship) {
            $friendship->delete();
            return back()->with('status', 'Đã hủy kết bạn với ' . $user->name . '.');
        }

        return back()->with('info', 'Hai bạn hiện không phải là bạn bè.');
    }
}
