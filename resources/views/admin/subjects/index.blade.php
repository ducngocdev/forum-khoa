<x-app-layout>
    <x-slot name="header">
        <div>
            <h1 class="text-xl font-bold text-gray-900">Quản lý môn học phần</h1>
            <p class="mt-1 text-sm text-gray-500">Thêm môn học để thành viên chọn khi đăng câu hỏi hoặc bài viết.</p>
        </div>
    </x-slot>

    <div class="mx-auto max-w-7xl space-y-5 px-4 py-6 sm:px-6 lg:px-8">
        @if(session('status'))
            <div role="status" class="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
                {{ session('status') }}
            </div>
        @endif

        <section class="rounded-xl border border-gray-100 bg-white p-5 shadow-sm">
            <h2 class="text-base font-bold text-gray-900">Thêm môn học</h2>
            <form method="POST" action="{{ route('admin.subjects.store') }}" class="mt-4 grid gap-4 sm:grid-cols-3">
                @csrf
                <div>
                    <label for="subject-code" class="mb-1 block text-sm font-medium text-gray-700">Mã môn học</label>
                    <input id="subject-code" name="code" value="{{ old('code') }}" required maxlength="50"
                           class="w-full rounded-lg border-gray-300 text-sm focus:border-blue-500 focus:ring-blue-500">
                    @error('code')
                        <p role="alert" class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>
                <div>
                    <label for="subject-name" class="mb-1 block text-sm font-medium text-gray-700">Tên môn học</label>
                    <input id="subject-name" name="name" value="{{ old('name') }}" required maxlength="255"
                           class="w-full rounded-lg border-gray-300 text-sm focus:border-blue-500 focus:ring-blue-500">
                    @error('name')
                        <p role="alert" class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>
                <div class="flex items-end">
                    <button class="w-full rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700 sm:w-auto">
                        Thêm môn học
                    </button>
                </div>
            </form>
        </section>

        <section class="overflow-hidden rounded-xl border border-gray-100 bg-white shadow-sm">
            <div class="border-b border-gray-100 px-5 py-3">
                <h2 class="text-base font-bold text-gray-900">Danh sách môn học</h2>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-100 text-sm">
                    <thead class="bg-gray-50 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">
                        <tr>
                            <th scope="col" class="px-5 py-3">Mã môn</th>
                            <th scope="col" class="px-5 py-3">Tên môn học</th>
                            <th scope="col" class="px-5 py-3 text-right">Thao tác</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse($subjects as $subject)
                            <tr>
                                <td class="px-5 py-3" colspan="2">
                                    <form method="POST" action="{{ route('admin.subjects.update', $subject) }}" class="flex flex-col gap-2 sm:flex-row">
                                        @csrf
                                        @method('PATCH')
                                        <label class="sr-only" for="edit-code-{{ $subject->id }}">Mã môn học</label>
                                        <input id="edit-code-{{ $subject->id }}" name="code" value="{{ $subject->code }}" required maxlength="50"
                                               class="w-full rounded-lg border-gray-300 font-mono text-sm focus:border-blue-500 focus:ring-blue-500 sm:w-36">
                                        <label class="sr-only" for="edit-name-{{ $subject->id }}">Tên môn học</label>
                                        <input id="edit-name-{{ $subject->id }}" name="name" value="{{ $subject->name }}" required maxlength="255"
                                               class="w-full rounded-lg border-gray-300 text-sm focus:border-blue-500 focus:ring-blue-500">
                                        <button class="shrink-0 rounded-lg border border-blue-200 px-3 py-2 text-xs font-semibold text-blue-700 hover:bg-blue-50">
                                            Lưu
                                        </button>
                                    </form>
                                </td>
                                <td class="px-5 py-3 text-right">
                                    <form method="POST" action="{{ route('admin.subjects.destroy', $subject) }}"
                                          onsubmit="return confirm('Xóa môn học này? Các bài viết đang dùng môn học sẽ chuyển sang trạng thái chưa chọn môn.')">
                                        @csrf
                                        @method('DELETE')
                                        <button class="rounded-lg border border-red-200 px-3 py-1.5 text-xs font-semibold text-red-700 hover:bg-red-50">
                                            Xóa
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="3" class="px-5 py-8 text-center text-gray-500">Chưa có môn học nào.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>
</x-app-layout>
