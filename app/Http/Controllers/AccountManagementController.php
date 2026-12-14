<?php

namespace App\Http\Controllers;

use App\Models\{AuditLog, User};
use App\Notifications\ForumActivityNotification;
use App\Services\AcceptedAnswerService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AccountManagementController extends Controller
{
    private const ROLE_LABELS = [
        'student' => 'Sinh viên',
        'teacher' => 'Giảng viên',
        'moderator' => 'Kiểm duyệt viên',
        'admin' => 'Quản trị viên',
    ];

    public function index(Request $request)
    {
        abort_unless($request->user()->isAdmin(), 403);

        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', 'in:all,active,locked'],
        ]);

        $users = User::query()
            ->when($filters['search'] ?? null, function ($query, $search) {
                $query->where(function ($query) use ($search) {
                    $query->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                });
            })
            ->when(($filters['status'] ?? 'all') === 'active', fn ($query) => $query->where('is_banned', false))
            ->when(($filters['status'] ?? 'all') === 'locked', fn ($query) => $query->where('is_banned', true))
            ->orderByDesc('created_at')
            ->paginate(15)
            ->withQueryString();

        $totalUsers = User::count();
        $lockedUsers = User::where('is_banned', true)->count();
        $auditLogs = AuditLog::with('actor')
            ->where('action', 'like', 'account.%')
            ->latest()
            ->limit(15)
            ->get();

        return view('admin.users.index', compact('users', 'totalUsers', 'lockedUsers', 'auditLogs'));
    }

    public function updateRole(Request $request, User $user)
    {
        abort_unless($request->user()->isAdmin(), 403);

        $data = $request->validate([
            'role' => ['nullable', 'in:student,teacher,moderator,admin'],
        ]);

        if ($request->user()->is($user)) {
            return back()->withErrors(['account' => 'Bạn không thể tự thay đổi vai trò của chính mình.']);
        }

        if ($user->role === 'admin') {
            return back()->withErrors(['account' => 'Không thể thay đổi vai trò của tài khoản quản trị viên.']);
        }

        $oldRole = $user->role;
        $oldRoleAssigned = $user->role_assigned;
        $newRole = $data['role'] ?? null;
        $newRoleAssigned = $newRole !== null;
        $storedRole = $newRole ?? 'student';

        if ($oldRole === $storedRole && $oldRoleAssigned === $newRoleAssigned) {
            return back()->with('status', "Tài khoản {$user->name} đã ở vai trò này.");
        }

        $user->update([
            'role' => $storedRole,
            'role_assigned' => $newRoleAssigned,
        ]);

        $oldLabel = $oldRoleAssigned ? (self::ROLE_LABELS[$oldRole] ?? $oldRole) : 'Chưa gán';
        $newLabel = $newRoleAssigned ? (self::ROLE_LABELS[$newRole] ?? $newRole) : 'Chưa gán';

        AuditLog::record(
            $request->user(),
            'account.role_changed',
            $user,
            "{$user->name} ({$user->email})",
            "Đổi vai trò từ {$oldLabel} sang {$newLabel}",
            ['from' => $oldRoleAssigned ? $oldRole : null, 'to' => $newRoleAssigned ? $newRole : null]
        );

        $user->notify(new ForumActivityNotification(
            'role_changed',
            'Vai trò tài khoản của bạn đã được cập nhật',
            "Quản trị viên đã cập nhật vai trò của bạn từ {$oldLabel} sang {$newLabel}.",
            route('users.show', $user)
        ));

        return back()->with('status', "Đã cập nhật vai trò của {$user->name} thành {$newLabel}.");
    }

    public function lock(Request $request, User $user)
    {
        abort_unless($request->user()->isAdmin(), 403);

        if ($request->user()->is($user)) {
            return back()->withErrors(['account' => 'Bạn không thể tự khóa tài khoản quản trị của mình.']);
        }

        if ($user->is_banned) {
            return back()->with('status', 'Tài khoản này hiện đã bị khóa.');
        }

        if ($user->role === 'admin' && ! User::where('role', 'admin')->where('is_banned', false)->whereKeyNot($user->id)->exists()) {
            return back()->withErrors(['account' => 'Không thể khóa quản trị viên hoạt động cuối cùng.']);
        }

        $user->update(['is_banned' => true]);
        AuditLog::record($request->user(), 'account.locked', $user, "{$user->name} ({$user->email})", 'Khóa tài khoản');

        return back()->with('status', "Đã khóa tài khoản {$user->name}.");
    }

    public function unlock(Request $request, User $user)
    {
        abort_unless($request->user()->isAdmin(), 403);

        if (! $user->is_banned) {
            return back()->with('status', 'Tài khoản này hiện không bị khóa.');
        }

        $user->update(['is_banned' => false]);
        AuditLog::record($request->user(), 'account.unlocked', $user, "{$user->name} ({$user->email})", 'Mở khóa tài khoản');

        return back()->with('status', "Đã mở khóa tài khoản {$user->name}.");
    }

    public function destroy(Request $request, User $user)
    {
        abort_unless($request->user()->isAdmin(), 403);

        if ($request->user()->is($user)) {
            return back()->withErrors(['account' => 'Bạn không thể tự xóa tài khoản quản trị của mình.']);
        }

        $targetLabel = "{$user->name} ({$user->email})";
        $deleted = DB::transaction(function () use ($user) {
            if ($user->role === 'admin'
                && ! User::where('role', 'admin')->where('is_banned', false)->whereKeyNot($user->id)->exists()) {
                return false;
            }

            AcceptedAnswerService::clearForUser($user);
            $user->delete();

            return true;
        });

        if (! $deleted) {
            return back()->withErrors(['account' => 'Không thể xóa quản trị viên cuối cùng.']);
        }

        AuditLog::record($request->user(), 'account.deleted', null, $targetLabel, 'Xóa vĩnh viễn tài khoản');

        return back()->with('status', "Đã xóa tài khoản {$user->name} cùng nội dung liên quan.");
    }
}
