<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
            <div>
                <h1 class="text-xl font-bold text-gray-900">Quản lý tài khoản</h1>
                <p class="text-sm text-gray-500 mt-1">Xem, khóa, mở khóa hoặc xóa tài khoản thành viên.</p>
            </div>
            <span class="text-sm text-gray-500">Chỉ quản trị viên</span>
        </div>
    </x-slot>

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 space-y-5">
        @if(session('status'))
            <div role="status" class="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
                {{ session('status') }}
            </div>
        @endif
        @if($errors->has('account'))
            <div role="alert" class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
                {{ $errors->first('account') }}
            </div>
        @endif

        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
            <div class="bg-white rounded-xl border border-gray-100 shadow-sm p-4">
                <div class="text-2xl font-bold text-gray-900">{{ number_format($totalUsers) }}</div>
                <div class="text-sm text-gray-500">Tổng tài khoản</div>
            </div>
            <div class="bg-white rounded-xl border border-gray-100 shadow-sm p-4">
                <div class="text-2xl font-bold text-emerald-600">{{ number_format($totalUsers - $lockedUsers) }}</div>
                <div class="text-sm text-gray-500">Đang hoạt động</div>
            </div>
            <div class="bg-white rounded-xl border border-gray-100 shadow-sm p-4">
                <div class="text-2xl font-bold text-amber-600">{{ number_format($lockedUsers) }}</div>
                <div class="text-sm text-gray-500">Đã khóa</div>
            </div>
        </div>

        <section class="bg-white rounded-xl border border-gray-100 shadow-sm overflow-hidden">
            <form method="GET" action="{{ route('admin.users.index') }}" class="p-4 border-b border-gray-100 flex flex-col sm:flex-row gap-3">
                <label class="sr-only" for="user-search">Tìm theo tên hoặc email</label>
                <input id="user-search" type="search" name="search" value="{{ request('search') }}" placeholder="Tìm theo tên hoặc email..."
                       class="flex-1 rounded-lg border-gray-300 text-sm focus:border-blue-500 focus:ring-blue-500">
                <label class="sr-only" for="user-status">Lọc theo trạng thái</label>
                <select id="user-status" name="status" class="rounded-lg border-gray-300 text-sm focus:border-blue-500 focus:ring-blue-500">
                    <option value="all" @selected(request('status', 'all') === 'all')>Tất cả trạng thái</option>
                    <option value="active" @selected(request('status') === 'active')>Đang hoạt động</option>
                    <option value="locked" @selected(request('status') === 'locked')>Đã khóa</option>
                </select>
                <button class="inline-flex justify-center rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700">Lọc tài khoản</button>
            </form>
            <div class="px-4 py-2 bg-gray-50/70 border-b border-gray-100 text-xs text-gray-500 flex items-center justify-between">
                <span>Đang hiển thị <strong>{{ number_format($users->count()) }}</strong> / <strong>{{ number_format($users->total()) }}</strong> tài khoản phù hợp</span>
                @if(request()->filled('search') || (request('status', 'all') !== 'all'))
                    <a href="{{ route('admin.users.index') }}" class="text-blue-600 hover:underline font-medium">Xóa bộ lọc</a>
                @endif
            </div>

            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-100 text-sm">
                    <thead class="bg-gray-50 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">
                        <tr>
                            <th scope="col" class="px-4 py-3">Thành viên</th>
                            <th scope="col" class="px-4 py-3">Vai trò</th>
                            <th scope="col" class="px-4 py-3">Điểm uy tín</th>
                            <th scope="col" class="px-4 py-3">Trạng thái</th>
                            <th scope="col" class="px-4 py-3">Ngày tham gia</th>
                            <th scope="col" class="px-4 py-3 text-right">Thao tác</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse($users as $user)
                            <tr class="align-middle">
                                <td class="px-4 py-3">
                                    <a href="{{ route('users.show', $user) }}" class="font-semibold text-gray-900 hover:text-blue-600">{{ $user->name }}</a>
                                    <div class="text-xs text-gray-500 mt-0.5">{{ $user->email }}</div>
                                    <div class="text-[11px] text-gray-400 mt-0.5">ID: {{ $user->id }}</div>
                                </td>
                                <td class="px-4 py-3">
                                    @php($roleLabels = ['admin' => 'Quản trị viên', 'moderator' => 'Kiểm duyệt viên', 'teacher' => 'Giảng viên', 'student' => 'Sinh viên'])
                                    @php($roleClasses = [
                                        'admin' => 'bg-violet-50 text-violet-700',
                                        'moderator' => 'bg-blue-50 text-blue-700',
                                        'teacher' => 'bg-sky-50 text-sky-700',
                                        'student' => 'bg-gray-100 text-gray-700',
                                    ])
                                    @if($user->role_assigned)
                                        <span class="inline-flex rounded-full px-2.5 py-1 text-xs font-medium {{ $roleClasses[$user->role] ?? 'bg-gray-100 text-gray-700' }}">
                                            {{ $roleLabels[$user->role] ?? $user->role }}
                                        </span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-gray-700">{{ number_format($user->display_reputation) }}</td>
                                <td class="px-4 py-3">
                                    <span class="inline-flex rounded-full px-2.5 py-1 text-xs font-semibold {{ $user->is_banned ? 'bg-red-50 text-red-700' : 'bg-emerald-50 text-emerald-700' }}">
                                        {{ $user->is_banned ? 'Đã khóa' : 'Hoạt động' }}
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-gray-500 whitespace-nowrap">{{ $user->created_at?->format('d/m/Y') ?? '—' }}</td>
                                <td class="px-4 py-3">
                                    <div class="flex flex-wrap justify-end items-center gap-2">
                                        @if(auth()->id() === $user->id)
                                            <span class="text-xs text-gray-400 self-center">Tài khoản của bạn</span>
                                        @else
                                            @if($user->role === 'admin')
                                                <span class="text-xs text-gray-400 self-center" title="Vai trò quản trị viên không thể thay đổi">Vai trò đã khóa</span>
                                            @else
                                                <form method="POST" action="{{ route('admin.users.role', $user) }}" class="inline-flex items-center gap-1">
                                                    @csrf
                                                    @method('PATCH')
                                                    <label class="sr-only" for="role-{{ $user->id }}">Vai trò cho {{ $user->name }}</label>
                                                    <select id="role-{{ $user->id }}" name="role" class="rounded-lg border-gray-300 py-1 pl-2 pr-7 text-xs focus:border-blue-500 focus:ring-blue-500">
                                                        <option value="" @selected(!$user->role_assigned)>Chưa gán</option>
                                                        @foreach($roleLabels as $roleValue => $roleText)
                                                            <option value="{{ $roleValue }}" @selected($user->role_assigned && $user->role === $roleValue)>{{ $roleText }}</option>
                                                        @endforeach
                                                    </select>
                                                    <button class="rounded-lg border border-blue-200 px-2.5 py-1.5 text-xs font-semibold text-blue-700 hover:bg-blue-50">Lưu quyền</button>
                                                </form>
                                            @endif
                                            @if($user->is_banned)
                                                <form method="POST" action="{{ route('admin.users.unlock', $user) }}">
                                                    @csrf
                                                    @method('PATCH')
                                                    <button class="rounded-lg border border-emerald-200 px-3 py-1.5 text-xs font-semibold text-emerald-700 hover:bg-emerald-50">Mở khóa</button>
                                                </form>
                                            @else
                                                <form method="POST" action="{{ route('admin.users.lock', $user) }}">
                                                    @csrf
                                                    @method('PATCH')
                                                    <button class="rounded-lg border border-amber-200 px-3 py-1.5 text-xs font-semibold text-amber-700 hover:bg-amber-50">Khóa</button>
                                                </form>
                                            @endif
                                            <form method="POST" action="{{ route('admin.users.destroy', $user) }}" onsubmit="return confirm('Xóa vĩnh viễn tài khoản này cùng câu hỏi, câu trả lời và nội dung liên quan?')">
                                                @csrf
                                                @method('DELETE')
                                                <button class="rounded-lg border border-red-200 px-3 py-1.5 text-xs font-semibold text-red-700 hover:bg-red-50">Xóa</button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-4 py-10 text-center text-gray-500">Không tìm thấy tài khoản phù hợp.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($users->hasPages())
                <div class="border-t border-gray-100 p-4">{{ $users->links() }}</div>
            @endif
        </section>

        <section class="bg-white rounded-xl border border-gray-100 shadow-sm overflow-hidden">
            <div class="px-4 py-3 border-b border-gray-100 flex items-center justify-between">
                <h2 class="text-sm font-bold text-gray-900">Nhật ký quản trị (Audit Log)</h2>
                <span class="text-xs text-gray-400">15 thao tác gần nhất</span>
            </div>
            <div class="divide-y divide-gray-100 text-sm">
                @forelse($auditLogs ?? collect() as $log)
                    <div class="px-4 py-3 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-1">
                        <div>
                            <span class="font-semibold text-gray-900">{{ $log->actor?->name ?? 'Hệ thống' }}</span>
                            <span class="text-gray-600">— {{ $log->reason ?? $log->action }}</span>
                            @if($log->target_label)
                                <span class="font-medium text-blue-700">({{ $log->target_label }})</span>
                            @endif
                        </div>
                        <span class="text-xs text-gray-400 whitespace-nowrap">{{ $log->created_at->diffForHumans() }}</span>
                    </div>
                @empty
                    <p class="px-4 py-6 text-center text-xs text-gray-400">Chưa có thao tác quản trị nào được ghi nhận.</p>
                @endforelse
            </div>
        </section>
    </div>
</x-app-layout>
